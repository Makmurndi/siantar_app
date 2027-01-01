<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages;
use App\Models\{Order, Payment};
use BackedEnum;
use Filament\Actions\{BulkActionGroup, DeleteAction, DeleteBulkAction, EditAction};
use Filament\Forms\Components\{DateTimePicker, Select, TextInput};
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';
    protected static ?string $navigationLabel = 'Pembayaran';
    protected static ?string $modelLabel = 'Pembayaran';
    protected static ?string $pluralModelLabel = 'Pembayaran';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('order_id')->label('Pesanan')->relationship('order', 'code')
                ->searchable()->preload()->live()
                ->required(fn (?Payment $record) => ! $record?->ride_order_id)
                ->visible(fn (?Payment $record) => ! $record?->ride_order_id)
                ->afterStateUpdated(fn ($state, Set $set) => $set('amount', Order::find($state)?->total ?? 0)),
            Select::make('method')->label('Metode')->options(Payment::METHOD)->default('tunai')->required(),
            TextInput::make('amount')->label('Jumlah')->numeric()->prefix('Rp')->required(),
            Select::make('status')->options(Payment::STATUS)->default('belum_bayar')->required(),
            TextInput::make('reference')->label('No. referensi / bukti')->maxLength(100),
            DateTimePicker::make('paid_at')->label('Dibayar pada')->helperText('Kosongkan: otomatis terisi saat status Lunas.'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('kode')->label('Pesanan')
                    ->state(fn (Payment $record) => $record->order?->code ?? $record->rideOrder?->code)
                    ->searchable(query: fn ($query, string $search) => $query->where(fn ($q) => $q
                        ->whereHas('order', fn ($o) => $o->where('code', 'like', "%{$search}%"))
                        ->orWhereHas('rideOrder', fn ($r) => $r->where('code', 'like', "%{$search}%")))),
                TextColumn::make('pelanggan')->label('Pelanggan')
                    ->state(fn (Payment $record) => $record->order?->customer?->name ?? $record->rideOrder?->customer?->name),
                TextColumn::make('method')->label('Metode')->badge()->formatStateUsing(fn ($state) => Payment::METHOD[$state] ?? $state),
                TextColumn::make('amount')->label('Jumlah')->money('IDR', locale: 'id')->sortable(),
                TextColumn::make('status')->badge()
                    ->color(fn ($state) => match ($state) { 'lunas' => 'success', 'gagal' => 'danger', 'refund' => 'info', default => 'warning' })
                    ->formatStateUsing(fn ($state) => Payment::STATUS[$state] ?? $state),
                TextColumn::make('paid_at')->label('Dibayar')->dateTime('d M Y H:i')->placeholder('-')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Payment::STATUS),
                SelectFilter::make('method')->label('Metode')->options(Payment::METHOD),
                \Filament\Tables\Filters\Filter::make('perlu_refund')->label('Belum direfund (pesanan batal)')->toggle()
                    ->query(fn ($query) => $query->where('status', 'lunas')->where('method', '!=', 'tunai')
                        ->where(fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', 'batal'))
                            ->orWhereHas('rideOrder', fn ($r) => $r->where('status', 'batal')))),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePayments::route('/')];
    }
}
