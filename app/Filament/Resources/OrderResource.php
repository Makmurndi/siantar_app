<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers\StatusHistoriesRelationManager;
use App\Models\{DriverProfile, FoodProduct, Order, RideDispatchSetting};
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use BackedEnum;
use Filament\Actions\{Action, BulkActionGroup, DeleteAction, DeleteBulkAction, EditAction};
use Filament\Forms\Components\{Repeater, Select, Textarea, TextInput};
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\{Get, Set};
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static string|UnitEnum|null $navigationGroup = 'Operasional';
    protected static ?string $navigationLabel = 'Manajemen Pesanan';
    protected static ?string $modelLabel = 'Pesanan';
    protected static ?string $pluralModelLabel = 'Pesanan';
    protected static ?string $recordTitleAttribute = 'code';
    protected static ?int $navigationSort = 1;

    /** Digantikan oleh halaman gabungan "Manajemen Pesanan". */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['customer', 'merchant', 'driverProfile.user']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pesanan')->schema([
                Select::make('user_id')->label('Pelanggan')
                    ->relationship('customer', 'name', modifyQueryUsing: fn (Builder $query) => $query->where('role', 'customer'))
                    ->searchable()->preload()->required(),
                Select::make('merchant_id')->label('Mitra')
                    ->relationship('merchant', 'name', modifyQueryUsing: fn (Builder $query) => $query->where('is_active', true))
                    ->searchable()->preload()->required()->live()
                    ->afterStateUpdated(fn (Set $set) => $set('items', [])),
                Select::make('driver_profile_id')->label('Driver')
                    ->relationship('driverProfile', 'id', modifyQueryUsing: fn (Builder $query) => $query->with('user')->where('is_active', true))
                    ->getOptionLabelFromRecordUsing(fn (DriverProfile $record) => $record->user?->name)
                    ->preload()->placeholder('Belum ditugaskan')
                    ->disabled()->helperText('Pilih driver lewat tombol Pilih Driver di Manajemen Pesanan.'),
                Select::make('status')->options(Order::STATUS)->default('menunggu')->required(),
                Textarea::make('delivery_address')->label('Alamat tujuan')->required()->rows(2)->columnSpanFull(),
                TextInput::make('distance_km')->label('Jarak')->numeric()->step(0.1)->minValue(0.1)->suffix('km')->default(1)->required(),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                TextInput::make('subtotal')->prefix('Rp')->disabled()->dehydrated(false)->visibleOn('edit'),
                TextInput::make('delivery_fee')->label('Ongkir')->prefix('Rp')->disabled()->dehydrated(false)->visibleOn('edit'),
                TextInput::make('total')->prefix('Rp')->disabled()->dehydrated(false)->visibleOn('edit'),
            ])->columns(2)->columnSpanFull(),

            Section::make('Item pesanan')->description('Subtotal, ongkir (tarif aktif), dan total dihitung otomatis saat disimpan.')->schema([
                Repeater::make('items')->label('Menu dipesan')->relationship()->schema([
                    Select::make('food_product_id')->label('Menu')->required()->live()->columnSpan(2)
                        ->options(fn (Get $get) => FoodProduct::where('merchant_id', $get('../../merchant_id'))
                            ->where('is_available', true)->pluck('name', 'id'))
                        ->afterStateUpdated(fn ($state, Set $set) => $set('price', FoodProduct::find($state)?->price ?? 0)),
                    TextInput::make('quantity')->label('Jumlah')->numeric()->minValue(1)->default(1)->required(),
                    TextInput::make('price')->label('Harga')->numeric()->prefix('Rp')->required(),
                ])->columns(4)->minItems(1)->defaultItems(1)->addActionLabel('Tambah menu'),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->copyable()->weight('bold'),
                TextColumn::make('created_at')->label('Tanggal')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable(),
                TextColumn::make('merchant.name')->label('Mitra'),
                TextColumn::make('driverProfile.user.name')->label('Driver')->placeholder('Belum ditugaskan'),
                TextColumn::make('distance_km')->label('Jarak')->suffix(' km'),
                TextColumn::make('total')->money('IDR', locale: 'id')->sortable(),
                TextColumn::make('status')->badge()
                    ->color(fn ($state) => match ($state) {
                        'diproses' => 'info', 'diantar' => 'warning', 'selesai' => 'success', 'batal' => 'danger', default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => Order::STATUS[$state] ?? $state),
                TextColumn::make('paid_state')->label('Pembayaran')->badge()
                    ->state(fn (Order $record) => $record->total > 0 && $record->paid_amount >= $record->total ? 'Lunas' : 'Belum lunas')
                    ->color(fn ($state) => $state === 'Lunas' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->options(Order::STATUS),
                SelectFilter::make('merchant_id')->label('Mitra')->relationship('merchant', 'name'),
                SelectFilter::make('driver_profile_id')->label('Driver')
                    ->options(fn () => DriverProfile::with('user')->get()->pluck('user.name', 'id')),
            ])
            ->poll('10s')
            ->recordActions([
                // Penugasan manual: hanya saat otomatis nonaktif dan warung sudah menerima.
                Action::make('pilihDriver')->label('Pilih Driver')->icon('heroicon-o-user-plus')
                    ->visible(fn (Order $record) => $record->status === 'diproses' && ! $record->driver_profile_id
                        && ! RideDispatchSetting::current()->auto_dispatch_enabled)
                    ->schema([
                        Select::make('driver_profile_id')->label('Driver tersedia')->required()
                            ->options(fn () => DriverProfile::with('user')->where('is_active', true)
                                ->where('status', 'tersedia')->get()->pluck('user.name', 'id')),
                    ])
                    ->action(fn (Order $record, array $data) => DB::transaction(function () use ($record, $data) {
                        $order = Order::whereKey($record->id)->lockForUpdate()->first();
                        $driver = DriverProfile::whereKey($data['driver_profile_id'])->lockForUpdate()->first();
                        if ($order->status !== 'diproses' || $order->driver_profile_id || $driver?->status !== 'tersedia') {
                            Notification::make()->title('Pesanan atau driver sudah berubah')->danger()->send();
                            return;
                        }
                        $order->update(['driver_profile_id' => $driver->id, 'offered_driver_id' => null, 'offer_expires_at' => null]);
                        $driver->update(['status' => 'mengantar']);
                    })),
                EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getRelations(): array
    {
        return [StatusHistoriesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
