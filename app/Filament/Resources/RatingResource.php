<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RatingResource\Pages;
use App\Models\{DriverProfile, Merchant, Rating};
use BackedEnum;
use Filament\Actions\{BulkActionGroup, DeleteAction, DeleteBulkAction, EditAction};
use Filament\Forms\Components\{Select, Textarea};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RatingResource extends Resource
{
    protected static ?string $model = Rating::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';
    protected static string|UnitEnum|null $navigationGroup = 'Operasional';
    protected static ?string $navigationLabel = 'Penilaian';
    protected static ?string $modelLabel = 'Penilaian';
    protected static ?string $pluralModelLabel = 'Penilaian';
    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['order', 'rideOrder', 'customer', 'driverProfile.user', 'merchant']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('order_id')->label('Pesanan (selesai)')
                ->relationship('order', 'code', modifyQueryUsing: fn (Builder $query) => $query->where('status', 'selesai'))
                ->searchable()->preload()->required(fn (?Rating $record) => ! $record?->ride_order_id)->unique(ignoreRecord: true),
            Select::make('user_id')->label('Pemberi nilai (pelanggan)')
                ->relationship('customer', 'name', modifyQueryUsing: fn (Builder $query) => $query->where('role', 'customer'))
                ->searchable()->preload()->required(),
            Select::make('driver_profile_id')->label('Driver yang dinilai')
                ->relationship('driverProfile', 'id', modifyQueryUsing: fn (Builder $query) => $query->with('user'))
                ->getOptionLabelFromRecordUsing(fn (DriverProfile $record) => $record->user?->name)
                ->preload()->nullable(),
            Select::make('merchant_id')->label('Resto yang dinilai')
                ->relationship('merchant', 'name')->searchable()->preload()->nullable(),
            Select::make('score')->label('Nilai')
                ->options([1 => '1 - Sangat buruk', 2 => '2 - Buruk', 3 => '3 - Cukup', 4 => '4 - Baik', 5 => '5 - Sangat baik'])
                ->required(),
            Textarea::make('comment')->label('Komentar driver')->rows(2),
            Select::make('merchant_score')->label('Nilai resto')->options([1 => '1 - Sangat buruk', 2 => '2 - Buruk', 3 => '3 - Cukup', 4 => '4 - Baik', 5 => '5 - Sangat baik'])->nullable(),
            Textarea::make('merchant_comment')->label('Ulasan resto')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('kode')->label('Pesanan')->state(fn (Rating $record) => $record->order?->code ?? $record->rideOrder?->code),
                TextColumn::make('customer.name')->label('Pelanggan'),
                TextColumn::make('driverProfile.user.name')->label('Driver')->placeholder('-'),
                TextColumn::make('merchant.name')->label('Resto')->placeholder('-'),
                TextColumn::make('score')->label('Nilai driver')->formatStateUsing(fn ($state) => (int) $state > 0 ? str_repeat('★', (int) $state) . str_repeat('☆', 5 - (int) $state) : '-')->sortable(),
                TextColumn::make('comment')->label('Komentar driver')->limit(50)->placeholder('-'),
                TextColumn::make('merchant_score')->label('Nilai resto')->formatStateUsing(fn ($state) => $state ? str_repeat('★', (int) $state) . str_repeat('☆', 5 - (int) $state) : '-')->sortable(),
                TextColumn::make('merchant_comment')->label('Ulasan resto')->limit(50)->placeholder('-'),
                TextColumn::make('created_at')->label('Tanggal')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('score')->label('Nilai')->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5']),
                SelectFilter::make('driver_profile_id')->label('Driver')
                    ->options(fn () => DriverProfile::with('user')->get()->pluck('user.name', 'id')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRatings::route('/')];
    }
}
