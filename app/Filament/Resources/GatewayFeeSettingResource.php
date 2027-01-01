<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GatewayFeeSettingResource\Pages;
use App\Models\GatewayFeeSetting;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class GatewayFeeSettingResource extends Resource
{
    protected static ?string $model = GatewayFeeSetting::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calculator';
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';
    protected static ?string $navigationLabel = 'Referensi Biaya Midtrans';
    protected static ?string $modelLabel = 'Referensi Biaya Midtrans';
    protected static ?string $pluralModelLabel = 'Referensi Biaya Midtrans';
    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Tarif merchant dari Midtrans')
                ->description('Isi berdasarkan dashboard atau kontrak akun Midtrans. Data ini hanya referensi biaya usaha, tidak ditambahkan ke tagihan customer.')
                ->schema([
                    TextInput::make('label')->label('Metode')->disabled()->dehydrated(false),
                    TextInput::make('percentage')->label('Persentase biaya')->numeric()->minValue(0)->maxValue(100)->suffix('%')->nullable(),
                    TextInput::make('fixed_amount')->label('Biaya tetap')->numeric()->integer()->minValue(0)->prefix('Rp')->nullable(),
                    Toggle::make('tax_included')->label('Persentase sudah termasuk pajak')->nullable(),
                    DateTimePicker::make('verified_at')->label('Tanggal diverifikasi')->seconds(false)->nullable(),
                    Textarea::make('notes')->label('Catatan / sumber tarif')->rows(3)->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('label')->label('Metode')->weight('bold'),
            TextColumn::make('percentage')->label('Persentase')->formatStateUsing(fn ($state) => $state === null ? 'Belum diverifikasi' : $state . '%'),
            TextColumn::make('fixed_amount')->label('Biaya tetap')->money('IDR', locale: 'id')->placeholder('-'),
            TextColumn::make('tax_included')->label('Pajak')->formatStateUsing(fn ($state) => $state === null ? 'Belum diketahui' : ($state ? 'Termasuk' : 'Belum termasuk')),
            TextColumn::make('verified_at')->label('Diverifikasi')->dateTime('d M Y H:i')->placeholder('Belum diverifikasi'),
        ])->recordActions([
            EditAction::make()->label('Perbarui referensi')->modalHeading('Perbarui tarif Midtrans'),
        ])->paginated(false)->defaultSort('id');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageGatewayFeeSettings::route('/')];
    }
}
