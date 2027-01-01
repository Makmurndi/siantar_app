<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\User;
use BackedEnum;
use Filament\Actions\{BulkActionGroup, DeleteAction, DeleteBulkAction, EditAction};
use Filament\Forms\Components\{Hidden, Textarea, TextInput, Toggle};
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\{TextColumn, ToggleColumn};
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CustomerResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?string $navigationLabel = 'Manajemen Pelanggan';
    protected static ?string $modelLabel = 'Pelanggan';
    protected static ?string $pluralModelLabel = 'Pelanggan';
    protected static ?int $navigationSort = 1;

    /** Pelanggan = users dengan role "customer". */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', 'customer');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('role')->default('customer'),
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            TextInput::make('phone')->label('No. HP')->tel()->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('email')->email()->required()->maxLength(100)->unique(ignoreRecord: true),
            TextInput::make('password')->label('Kata sandi')->password()->revealable()->minLength(8)
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state)),
            Toggle::make('is_active')->label('Aktif')->default(true),
            Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                \Filament\Tables\Columns\ImageColumn::make('photo_path')->label('Foto')->disk('public')->circular(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('phone')->label('No. HP')->searchable()->copyable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('orders_count')->counts('orders')->label('Pesanan')->sortable(),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Aktif')])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->before(function ($record, DeleteAction $action) {
                    if ($record->orders()->exists()) {
                        Notification::make()->title('Pelanggan tidak bisa dihapus karena sudah punya pesanan.')->danger()->send();
                        $action->halt();
                    }
                }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCustomers::route('/')];
    }
}
