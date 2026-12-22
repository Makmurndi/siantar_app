<?php

namespace App\Filament\Resources\MerchantResource\RelationManagers;

use Filament\Actions\{CreateAction, DeleteAction, EditAction};
use Filament\Forms\Components\{FileUpload, Select, Textarea, TextInput, Toggle};
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\{ImageColumn, TextColumn, ToggleColumn};
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';
    protected static ?string $title = 'Menu Makanan';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama menu')->required()->maxLength(100),
            Select::make('food_category_id')->label('Kategori')->relationship('category', 'name')
                ->required()->searchable()->preload()
                ->createOptionForm([TextInput::make('name')->label('Nama kategori')->required()->unique('food_categories', 'name')]),
            TextInput::make('price')->label('Harga')->numeric()->prefix('Rp')->minValue(0)->required(),
            Toggle::make('is_available')->label('Tersedia')->default(true),
            FileUpload::make('image')->label('Foto')->image()->disk('public')->visibility('public')->directory('menu')->columnSpanFull(),
            Textarea::make('description')->label('Deskripsi')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                ImageColumn::make('image')->label('Foto')->disk('public')->circular(),
                TextColumn::make('name')->label('Menu')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Kategori')->badge(),
                TextColumn::make('price')->label('Harga')->money('IDR', locale: 'id')->sortable(),
                ToggleColumn::make('is_available')->label('Tersedia'),
            ])
            ->filters([SelectFilter::make('food_category_id')->label('Kategori')->relationship('category', 'name')])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
