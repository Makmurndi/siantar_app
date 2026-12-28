<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use BackedEnum;
use Filament\Actions\{DeleteAction, EditAction};
use Filament\Forms\Components\{DateTimePicker, FileUpload, Select, TextInput, Toggle};
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\{ImageColumn, IconColumn, TextColumn};
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?string $navigationLabel = 'Banner Promosi';
    protected static ?string $modelLabel = 'Banner';
    protected static ?string $pluralModelLabel = 'Banner Promosi';
    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Konten promosi')->schema([
                TextInput::make('title')->label('Judul (opsional)')->maxLength(120),
                FileUpload::make('image')->label('Gambar banner')->image()->required()->disk('public')->visibility('public')->directory('banners')->imageEditor()->columnSpanFull(),
                Select::make('placement')->label('Tampilkan di')->options(['top' => 'Banner utama beranda', 'food' => 'Banner promosi Food'])->required()->default('top'),
                TextInput::make('target_url')->label('Tautan tujuan (opsional)')->url(),
                TextInput::make('sort_order')->label('Urutan tampil')->numeric()->default(0)->required(),
                Toggle::make('is_active')->label('Aktif')->default(true),
                DateTimePicker::make('starts_at')->label('Mulai tayang'),
                DateTimePicker::make('ends_at')->label('Akhir tayang'),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('image')->label('Banner')->disk('public')->height(55),
            TextColumn::make('title')->label('Judul')->searchable()->placeholder('Tanpa judul'),
            TextColumn::make('placement')->label('Penempatan')->badge()->formatStateUsing(fn ($state) => $state === 'food' ? 'Promosi Food' : 'Beranda'),
            TextColumn::make('sort_order')->label('Urutan')->sortable(),
            IconColumn::make('is_active')->label('Aktif')->boolean(),
        ])->filters([SelectFilter::make('placement')->options(['top' => 'Beranda', 'food' => 'Promosi Food'])])
          ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListBanners::route('/'), 'create' => Pages\CreateBanner::route('/create'), 'edit' => Pages\EditBanner::route('/{record}/edit')];
    }
}
