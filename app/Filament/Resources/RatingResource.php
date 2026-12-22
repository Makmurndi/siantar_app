<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RatingResource\Pages;
use App\Models\{DriverProfile, Rating};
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
    protected static ?string $navigationLabel = 'Penilaian Driver';
    protected static ?string $modelLabel = 'Penilaian';
    protected static ?string $pluralModelLabel = 'Penilaian';
    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['order', 'customer', 'driverProfile.user']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('order_id')->label('Pesanan (selesai)')
                ->relationship('order', 'code', modifyQueryUsing: fn (Builder $q) => $q->where('status', 'selesai'))
                ->searchable()->preload()->required()->unique(ignoreRecord: true),
            Select::make('user_id')->label('Pemberi nilai (pelanggan)')
                ->relationship('customer', 'name', modifyQueryUsing: fn (Builder $q) => $q->where('role', 'customer'))
                ->searchable()->preload()->required(),
            Select::make('driver_profile_id')->label('Driver yang dinilai')
                ->relationship('driverProfile', 'id', modifyQueryUsing: fn (Builder $q) => $q->with('user'))
                ->getOptionLabelFromRecordUsing(fn (DriverProfile $r) => $r->user?->name)
                ->preload()->required(),
            Select::make('score')->label('Nilai')
                ->options([1 => '1 - Sangat buruk', 2 => '2 - Buruk', 3 => '3 - Cukup', 4 => '4 - Baik', 5 => '5 - Sangat baik'])
                ->required(),
            Textarea::make('comment')->label('Komentar')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.code')->label('Pesanan')->searchable(),
                TextColumn::make('customer.name')->label('Pelanggan'),
                TextColumn::make('driverProfile.user.name')->label('Driver'),
                TextColumn::make('score')->label('Nilai')->formatStateUsing(fn ($state) => str_repeat('★', (int) $state) . str_repeat('☆', 5 - (int) $state))->sortable(),
                TextColumn::make('comment')->label('Komentar')->limit(50)->placeholder('-'),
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
