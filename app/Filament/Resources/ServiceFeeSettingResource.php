<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceFeeSettingResource\Pages;
use App\Models\ServiceFeeSetting;
use BackedEnum;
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

class ServiceFeeSettingResource extends Resource
{
    protected static ?string $model = ServiceFeeSetting::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';
    protected static ?string $navigationLabel = 'Biaya Layanan SiAntar';
    protected static ?string $modelLabel = 'Biaya Layanan SiAntar';
    protected static ?string $pluralModelLabel = 'Biaya Layanan SiAntar';
    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Biaya layanan aplikasi')
                ->description('Biaya tetap per pesanan yang ditampilkan terpisah kepada pelanggan. Nilainya sama untuk COD maupun pembayaran digital.')
                ->schema([
                    TextInput::make('label')->label('Nama biaya')->required()->maxLength(80),
                    TextInput::make('amount')->label('Nominal biaya')->numeric()->integer()->minValue(0)->maxValue(100000)->prefix('Rp')->required(),
                    Toggle::make('is_active')->label('Aktifkan biaya layanan')->default(true)->required(),
                    Toggle::make('ppn_active')->label('Pungut PPN (hanya jika usaha sudah PKP)'),
                    TextInput::make('ppn_rate')->label('Tarif PPN efektif')->numeric()->integer()->minValue(0)->maxValue(100)->suffix('%')->default(11)->required(),
                ])->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('label')->label('Nama biaya')->weight('bold'),
            TextColumn::make('amount')->label('Nominal')->money('IDR', locale: 'id_ID'),
            ToggleColumn::make('is_active')->label('Aktif'),
            TextColumn::make('updated_at')->label('Terakhir diubah')->dateTime('d M Y H:i'),
        ])->recordActions([
            \Filament\Actions\EditAction::make()->label('Atur biaya')->modalHeading('Pengaturan Biaya Layanan SiAntar')->modalSubmitActionLabel('Simpan pengaturan'),
        ])->paginated(false)->defaultSort('id');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageServiceFeeSettings::route('/')];
    }
}
