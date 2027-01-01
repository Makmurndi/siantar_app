<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VehicleResource\Pages;
use App\Models\Vehicle;
use BackedEnum;
use Filament\Actions\{BulkActionGroup, DeleteAction, DeleteBulkAction, EditAction};
use Filament\Forms\Components\{DatePicker, Select, TextInput};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?string $navigationLabel = 'Manajemen Kendaraan';
    protected static ?string $modelLabel = 'Kendaraan';
    protected static ?string $pluralModelLabel = 'Kendaraan';
    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('driverProfile.user');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('driver_profile_id')->label('Driver')
                ->relationship('driverProfile', 'id', modifyQueryUsing: fn (Builder $query) => $query->with('user'))
                ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name)
                ->preload()->required(),
            TextInput::make('plate_number')->label('Plat nomor')->required()->maxLength(15)->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn ($state) => strtoupper($state)),
            Select::make('type')->label('Jenis')->options(Vehicle::TYPE)->default('motor')->required(),
            TextInput::make('brand')->label('Merek / tipe')->required()->maxLength(50),
            TextInput::make('year')->label('Tahun')->numeric()->minValue(1990)->maxValue((int) date('Y') + 1),
            TextInput::make('color')->label('Warna')->maxLength(30),
            Select::make('status')->options(Vehicle::STATUS)->default('aktif')->required(),
            DatePicker::make('tax_expires_at')->label('STNK berlaku s.d.'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vehicles.plate_number')
    ->label('Kendaraan')
    ->listWithLineBreaks()
    ->placeholder('-')
    ->sortable(false)
    ->searchable(false),
                TextColumn::make('type')->label('Jenis')->badge()->formatStateUsing(fn ($state) => Vehicle::TYPE[$state] ?? $state),
                TextColumn::make('brand')->label('Merek')->searchable(),
                TextColumn::make('driverProfile.user.name')->label('Driver')->placeholder('-'),
                TextColumn::make('status')->badge()
                    ->color(fn ($state) => match ($state) { 'aktif' => 'success', 'servis' => 'warning', default => 'gray' })
                    ->formatStateUsing(fn ($state) => Vehicle::STATUS[$state] ?? $state),
                TextColumn::make('tax_expires_at')->label('STNK s.d.')->date('d M Y')
                    ->color(fn ($state) => $state && $state->isPast() ? 'danger' : null),
            ])
            ->filters([
                SelectFilter::make('status')->options(Vehicle::STATUS),
                SelectFilter::make('type')->label('Jenis')->options(Vehicle::TYPE),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageVehicles::route('/')];
    }
}
