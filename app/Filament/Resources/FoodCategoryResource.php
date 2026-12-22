<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FoodCategoryResource\Pages;
use App\Models\FoodCategory;
use BackedEnum;
use Filament\Actions\{DeleteAction, EditAction};
use Filament\Forms\Components\{Textarea, TextInput};
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FoodCategoryResource extends Resource
{
    protected static ?string $model = FoodCategory::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?string $navigationLabel = 'Kategori Makanan';
    protected static ?string $modelLabel = 'Kategori';
    protected static ?string $pluralModelLabel = 'Kategori Makanan';
    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama kategori')->required()->maxLength(60)->unique(ignoreRecord: true),
            Textarea::make('description')->label('Deskripsi')->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Kategori')->searchable()->sortable(),
                TextColumn::make('description')->label('Deskripsi')->limit(50)->placeholder('-'),
                TextColumn::make('products_count')->counts('products')->label('Jumlah produk')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->before(function ($record, DeleteAction $action) {
                    if ($record->products()->exists()) {
                        Notification::make()->title('Kategori masih dipakai oleh produk.')->danger()->send();
                        $action->halt();
                    }
                }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageFoodCategories::route('/')];
    }
}
