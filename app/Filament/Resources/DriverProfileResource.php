<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DriverProfileResource\Pages;
use App\Models\DriverProfile;
use App\Models\User;
use App\Models\Vehicle;
use BackedEnum;
use Filament\Actions\{BulkActionGroup, DeleteAction, DeleteBulkAction, EditAction};
use Filament\Forms\Components\{FileUpload, Hidden, Repeater, Select, TextInput, Toggle};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\{IconColumn, ImageColumn, TextColumn};
use Filament\Tables\Filters\{SelectFilter, TernaryFilter};
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DriverProfileResource extends Resource
{
    protected static ?string $model = DriverProfile::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?string $navigationLabel = 'Manajemen Driver';
    protected static ?string $modelLabel = 'Driver';
    protected static ?string $pluralModelLabel = 'Driver';
    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'vehicles']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('Akun driver')
                ->options(fn () => User::query()
                    ->where('role', 'driver')
                    ->orderBy('name')
                    ->pluck('name', 'id'))
                ->searchable()
                ->preload()
                ->required()
                ->unique(ignoreRecord: true)
                ->createOptionForm([
                    Hidden::make('role')->default('driver'),
                    TextInput::make('name')->label('Nama')->required(),
                    TextInput::make('phone')->label('No. HP')
                        ->tel()->required()->unique('users', 'phone'),
                    TextInput::make('email')->email()
                        ->required()->unique('users', 'email'),
                    TextInput::make('password')->label('Kata sandi')
                        ->password()->revealable()->required()->minLength(8),
                ])
                ->createOptionUsing(function (array $data): int {
                    $user = User::create([
                        'name' => $data['name'],
                        'phone' => $data['phone'],
                        'email' => $data['email'],
                        'password' => $data['password'],
                        'role' => 'driver',
                        'is_active' => true,
                    ]);

                    return (int) $user->getKey();
                }),

            Select::make('status')
                ->options(DriverProfile::STATUS)
                ->default('offline')
                ->required(),

            FileUpload::make('photo')
                ->label('Foto driver')
                ->image()
                ->disk('public')
                ->visibility('public')
                ->directory('drivers')
                ->maxSize(4096)
                ->required()
                ->columnSpanFull(),

            Repeater::make('vehicles')
                ->label('Kendaraan')
                ->relationship()
                ->schema([
                    TextInput::make('plate_number')->label('Plat nomor')->required()->maxLength(15)
                        ->unique(ignoreRecord: true)
                        ->dehydrateStateUsing(fn ($state) => strtoupper($state)),
                    TextInput::make('brand')->label('Jenis motor')->placeholder('Beat, Vario, Supra')
                        ->datalist(['Beat', 'Vario', 'Scoopy', 'Supra', 'Revo', 'Mio', 'NMAX', 'PCX', 'Aerox'])
                        ->required()->maxLength(50),
                    Select::make('type')->label('Kategori')->options(Vehicle::TYPE)->default('motor')->required(),
                    TextInput::make('color')->label('Warna')->maxLength(30),
                ])
                ->columns(2)
                ->minItems(1)
                ->defaultItems(1)
                ->addActionLabel('Tambah kendaraan')
                ->columnSpanFull(),

            Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo')
                    ->label('Foto')
                    ->disk('public')
                    ->circular(),

                TextColumn::make('user.name')
                    ->label('Driver')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.phone')
                    ->label('No. HP'),

                TextColumn::make('vehicles.plate_number')
                    ->label('Kendaraan')
                    ->listWithLineBreaks()
                    ->placeholder('-'),

                TextColumn::make('vehicles.brand')
                    ->label('Jenis motor')
                    ->listWithLineBreaks()
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'tersedia' => 'success',
                        'mengantar' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(
                        fn ($state) => DriverProfile::STATUS[$state] ?? $state
                    ),

                TextColumn::make('average_rating')
                    ->label('Rating')
                    ->state(fn ($record) => $record?->average_rating !== null
                        ? number_format((float) $record->average_rating, 1) . ' ⭐'
                        : '-'),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(DriverProfile::STATUS),

                TernaryFilter::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageDriverProfiles::route('/'),
        ];
    }
}
