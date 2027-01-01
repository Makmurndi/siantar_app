<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RideDispatchSettingResource\Pages;
use App\Models\RideDispatchSetting;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RideDispatchSettingResource extends Resource
{
    protected static ?string $model = RideDispatchSetting::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Pengaturan Penugasan Driver';

    protected static ?string $modelLabel = 'Pengaturan Penugasan Driver';

    protected static ?string $pluralModelLabel = 'Pengaturan Penugasan Driver';

    protected static ?int $navigationSort = 5;

    /**
     * Sembunyikan resource dari navigasi Filament.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    /**
     * Pastikan resource tidak menghasilkan item navigasi.
     */
    public static function getNavigationItems(): array
    {
        return [];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Toggle::make('auto_dispatch_enabled')
                ->label('Aktifkan penugasan otomatis')
                ->helperText(
                    'Aktif: jika Admin belum memilih driver sampai waktu tunggu habis, sistem yang mencarikan. Admin tetap bisa memilih atau mengganti driver selama belum ada yang menerima. Nonaktif: hanya Admin yang memilih.'
                )
                ->default(true)
                ->required(),

            Section::make('Pengaturan Durasi')
                ->schema([

                    TextInput::make('offer_duration_minutes')
                        ->label('Batas waktu respons driver')
                        ->helperText(
                            'Penawaran kedaluwarsa jika driver tidak merespons.'
                        )
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(60)
                        ->suffix('menit')
                        ->required(),

                    TextInput::make('auto_dispatch_after_minutes')
                        ->label('Waktu Admin memilih driver')
                        ->helperText(
                            'Makanan: sejak warung menekan Terima. Ojek/mobil: sejak pesanan dibuat. Isi 0 agar sistem langsung mencari.'
                        )
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(120)
                        ->suffix('menit')
                        ->required(),

                ]),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                ToggleColumn::make('auto_dispatch_enabled')
                    ->label('Otomatis')
                    ->onColor('success')
                    ->offColor('danger')
                    ->tooltip(
                        'Aktif/nonaktifkan penugasan otomatis langsung dari sini'
                    ),

                TextColumn::make('offer_duration_minutes')
                    ->label('Respons')
                    ->suffix(' menit'),

                TextColumn::make('auto_dispatch_after_minutes')
                    ->label('Mulai otomatis')
                    ->suffix(' menit'),

                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),

            ])
            ->recordActions([

                EditAction::make()
                    ->label('Ubah pengaturan')
                    ->modalHeading('Pengaturan Penugasan Driver')
                    ->modalSubmitActionLabel('Simpan pengaturan'),

            ])
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageRideDispatchSettings::route('/'),
        ];
    }
}
