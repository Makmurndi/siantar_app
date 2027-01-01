<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MerchantResource\Pages;
use App\Filament\Resources\MerchantResource\RelationManagers\ProductsRelationManager;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use BackedEnum;
use Filament\Actions\{DeleteAction, EditAction};
use Filament\Forms\Components\{FileUpload, Textarea, TextInput, TimePicker, Toggle};
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\{IconColumn, ImageColumn, TextColumn};
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class MerchantResource extends Resource
{
    protected static ?string $model = Merchant::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?string $navigationLabel = 'Mitra & Menu Makanan';
    protected static ?string $modelLabel = 'Mitra';
    protected static ?string $pluralModelLabel = 'Mitra';
    protected static ?int $navigationSort = 4;

    /** Menu ini juga aktif saat membuka tab Verifikasi UMKM. */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [static::getRouteBaseName() . '.*', MerchantApplicationResource::getRouteBaseName() . '.*'];
    }

    public static function getNavigationBadge(): ?string
    {
        $menunggu = MerchantApplication::where('status', 'pending')->count();

        return $menunggu ? (string) $menunggu : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pengajuan UMKM menunggu verifikasi';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data mitra')->schema([
                TextInput::make('name')->label('Nama toko / warung')->required()->maxLength(100),
                TextInput::make('owner_name')->label('Pemilik')->maxLength(100),
                TextInput::make('phone')->label('No. HP')->tel()->maxLength(20),
                TextInput::make('commission_percent')->label('Komisi')->numeric()->suffix('%')->default(10)->minValue(0)->maxValue(100)->required(),
                TimePicker::make('opens_at')->label('Jam buka')->seconds(false),
                TimePicker::make('closes_at')->label('Jam tutup')->seconds(false),
                Textarea::make('address')->label('Alamat')->required()->rows(2)->columnSpanFull(),
                TextInput::make('latitude')->label('Latitude lokasi toko')->numeric()->helperText('Koordinat toko untuk menghitung jarak rute jalan.'),
                TextInput::make('longitude')->label('Longitude lokasi toko')->numeric()->helperText('Isi dari titik lokasi pada peta.'),
                FileUpload::make('image')->label('Foto mitra')->image()->disk('public')->visibility('public')->directory('merchants')->imageEditor()->columnSpanFull(),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label('Foto')->disk('public')->circular(),
                TextColumn::make('name')->label('Mitra')->searchable()->sortable(),
                TextColumn::make('phone')->label('No. HP'),
                TextColumn::make('products_count')->counts('products')->label('Jumlah menu')->sortable(),
                TextColumn::make('commission_percent')->label('Komisi')->suffix('%'),
                TextColumn::make('opens_at')->label('Buka')->time('H:i')->placeholder('-'),
                TextColumn::make('closes_at')->label('Tutup')->time('H:i')->placeholder('-'),
                TextColumn::make('ratings_avg_merchant_score')->avg('ratings', 'merchant_score')->label('Rating warung')
                    ->formatStateUsing(fn ($state) => '★ ' . number_format((float) $state, 1, ',', '.'))
                    ->description(fn (Merchant $record) => $record->ratings()->whereNotNull('merchant_score')->count() . ' penilaian')
                    ->placeholder('Belum dinilai')->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Aktif')])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->before(function ($record, DeleteAction $action) {
                    if ($record->orders()->exists()) {
                        Notification::make()->title('Mitra sudah punya pesanan, nonaktifkan saja.')->danger()->send();
                        $action->halt();
                    }
                }),
            ]);
    }

    public static function getRelations(): array
    {
        return [ProductsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMerchants::route('/'),
            'create' => Pages\CreateMerchant::route('/create'),
            'edit' => Pages\EditMerchant::route('/{record}/edit'),
        ];
    }
}
