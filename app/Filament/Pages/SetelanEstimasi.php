<?php

namespace App\Filament\Pages;

use App\Http\Controllers\Api\EtaSettingController;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;

class SetelanEstimasi extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = 'Estimasi Waktu';
    protected static ?string $title = 'Estimasi Waktu';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('atur')->label('Atur estimasi')
                ->fillForm(fn () => app(EtaSettingController::class)->show()->getData(true))
                ->schema([
            TextInput::make('confirm')->label('Warung konfirmasi')->numeric()->integer()->minValue(1)->maxValue(180)->suffix('menit')->required(),
            TextInput::make('cook')->label('Menyiapkan makanan')->numeric()->integer()->minValue(1)->maxValue(180)->suffix('menit')->required(),
            TextInput::make('find_driver')->label('Mencari driver')->numeric()->integer()->minValue(1)->maxValue(180)->suffix('menit')->required(),
            TextInput::make('pickup')->label('Driver menjemput')->numeric()->integer()->minValue(1)->maxValue(180)->suffix('menit')->required(),
            TextInput::make('shop')->label('Belanja Jastip')->numeric()->integer()->minValue(1)->maxValue(180)->suffix('menit')->required(),
            TextInput::make('per_km')->label('Menit per kilometer')->numeric()->integer()->minValue(1)->maxValue(180)->suffix('menit')->required(),
            TextInput::make('default_trip')->label('Perjalanan jika jarak belum ada')->numeric()->integer()->minValue(1)->maxValue(180)->suffix('menit')->required(),
                ])
                ->action(function (array $data): void {
                    Storage::disk('local')->put('eta-settings.json', json_encode(array_map('intval', $data)));
                    Notification::make()->title('Estimasi tersimpan')->success()->send();
                }),
        ];
    }
}
