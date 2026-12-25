<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RideOrderResource\Pages;
use App\Models\DriverProfile;
use App\Models\RideOrder;
use App\Models\RideOrderOffer;
use App\Models\RideDispatchSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class RideOrderResource extends Resource
{
    protected static ?string $model = RideOrder::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map';
    protected static string|UnitEnum|null $navigationGroup = 'Operasional';
    protected static ?string $navigationLabel = 'Penugasan Driver';
    protected static ?string $modelLabel = 'Pesanan Perjalanan';
    protected static ?string $pluralModelLabel = 'Penugasan Driver';
    protected static ?string $recordTitleAttribute = 'code';
    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'customer',
                'driverProfile.user',
                'offers' => fn ($query) => $query->latest(),
                'offers.driverProfile.user',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    /**
     * Klik dua kali pada kolom tabel untuk membuka popup Detail.
     */
    private static function doubleClickAttributes(RideOrder $record): array
    {
        return [
            'x-on:dblclick.stop' =>
                '$wire.mountTableAction(\'detail\', \'' . $record->getKey() . '\')',
            'class' => 'cursor-pointer select-none',
            'title' => 'Klik dua kali untuk melihat detail pesanan',
        ];
    }

    /**
     * Status yang masih dapat dibatalkan oleh admin.
     */
    private static function canCancel(RideOrder $record): bool
    {
        return in_array($record->status, [
            'menunggu',
            'diterima',
            'menuju_penjemputan',
            'perjalanan',
        ], true);
    }

    /**
     * Proses pembatalan pesanan.
     */
    private static function cancelOrder(RideOrder $record): void
    {
        DB::transaction(function () use ($record): void {

            $order = RideOrder::query()
                ->whereKey($record->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! self::canCancel($order)) {
                throw new \RuntimeException(
                    'Pesanan ini sudah tidak dapat dibatalkan.'
                );
            }

            // Kembalikan status driver jika sedang bertugas.
            if ($order->driver_profile_id) {
                $driver = DriverProfile::query()
                    ->whereKey($order->driver_profile_id)
                    ->lockForUpdate()
                    ->first();

                if ($driver && $driver->status === 'mengantar') {
                    $driver->update([
                        'status' => 'tersedia',
                    ]);
                }
            }

            // Batalkan tawaran driver yang masih aktif.
            $order->offers()
                ->whereIn('status', ['pending', 'accepted'])
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);

            // Ubah status pesanan.
            $order->update([
                'status' => 'dibatalkan',
            ]);
        }, 3);

        Notification::make()
            ->title('Pesanan berhasil dibatalkan')
            ->body('Pesanan telah dibatalkan.')
            ->success()
            ->send();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')

            // REFRESH OTOMATIS SETIAP 3 DETIK
            ->poll('3s')

            ->columns([

                TextColumn::make('code')
                    ->label('Kode Pesanan')
                    ->searchable()
                    ->copyable()
                    ->weight('bold')
                    ->size('sm')
                    ->description(fn (RideOrder $record) =>
                        $record->created_at?->format('d M Y, H:i')
                    )
                    ->width('160px')
                    ->extraAttributes(fn (RideOrder $record) =>
                        self::doubleClickAttributes($record)
                    ),

                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->placeholder('-')
                    ->weight('medium')
                    ->size('sm')
                    ->extraAttributes(fn (RideOrder $record) =>
                        self::doubleClickAttributes($record)
                    ),

                TextColumn::make('service_type')
                    ->label('Layanan')
                    ->badge()
                    ->formatStateUsing(fn ($state) =>
                        $state === 'motor' ? 'Motor' : 'Mobil'
                    )
                    ->color(fn ($state) =>
                        $state === 'motor' ? 'info' : 'success'
                    )
                    ->extraAttributes(fn (RideOrder $record) =>
                        self::doubleClickAttributes($record)
                    ),

                TextColumn::make('driverProfile.user.name')
                    ->label('Driver')
                    ->placeholder('Belum ditugaskan')
                    ->searchable()
                    ->size('sm')
                    ->wrap()
                    ->extraAttributes(fn (RideOrder $record) =>
                        self::doubleClickAttributes($record)
                    ),

                TextColumn::make('fare')
                    ->label('Tarif')
                    ->money('IDR', locale: 'id')
                    ->weight('semibold')
                    ->size('sm')
                    ->extraAttributes(fn (RideOrder $record) =>
                        self::doubleClickAttributes($record)
                    ),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'menunggu' => 'Menunggu Driver',
                        'diterima' => 'Driver Menerima',
                        'menuju_penjemputan' => 'Menuju Penjemputan',
                        'perjalanan' => 'Dalam Perjalanan',
                        'selesai' => 'Selesai',
                        'batal', 'dibatalkan' => 'Dibatalkan',
                        'gagal' => 'Gagal',
                        default => str($state)->replace('_', ' ')->title(),
                    })
                    ->color(fn ($state) => match ($state) {
                        'selesai' => 'success',
                        'batal', 'dibatalkan', 'gagal' => 'danger',
                        'menunggu' => 'warning',
                        default => 'info',
                    })
                    ->extraAttributes(fn (RideOrder $record) =>
                        self::doubleClickAttributes($record)
                    ),
            ])

            ->filters([
                SelectFilter::make('service_type')
                    ->label('Jenis Layanan')
                    ->options([
                        'motor' => 'Motor',
                        'mobil' => 'Mobil',
                    ]),

                SelectFilter::make('status')
                    ->label('Status Pesanan')
                    ->options([
                        'menunggu' => 'Menunggu Driver',
                        'diterima' => 'Driver Menerima',
                        'menuju_penjemputan' => 'Menuju Penjemputan',
                        'perjalanan' => 'Dalam Perjalanan',
                        'selesai' => 'Selesai',
                        'dibatalkan' => 'Dibatalkan',
                        'gagal' => 'Gagal',
                    ]),
            ])

            ->recordActions([

                /*
                 * POPUP DETAIL PESANAN
                 */
                Action::make('detail')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->color('primary')
                    ->size('sm')
                    ->button()

                    ->modalHeading(fn (RideOrder $record) =>
                        'Detail Pesanan ' . $record->code
                    )
                    ->modalDescription(
                        'Informasi lengkap pesanan perjalanan SiAntarFood.'
                    )
                    ->modalIcon('heroicon-o-clipboard-document-list')
                    ->modalWidth('3xl')
                    ->modalCancelActionLabel('Tutup')

                    /*
                     * Tombol utama popup untuk penugasan manual.
                     */
                    ->modalSubmitAction(
                        fn (Action $action, RideOrder $record) => $action
                            ->label('Kirim Tawaran Driver')
                            ->icon('heroicon-o-paper-airplane')
                            ->color('success')
                            ->visible(self::canManuallyAssign($record))
                    )

                    /*
                     * Tombol Batal Pesanan berada di footer popup Detail.
                     */
                    ->extraModalFooterActions([

                        Action::make('cancelOrder')
                            ->label('Batal Pesanan')
                            ->icon('heroicon-o-x-circle')
                            ->color('danger')
                            ->visible(fn (RideOrder $record) =>
                                self::canCancel($record)
                            )
                            ->requiresConfirmation()
                            ->modalHeading('Batalkan Pesanan?')
                            ->modalDescription(
                                'Apakah kamu yakin ingin membatalkan pesanan ini? Tawaran driver terkait juga akan dibatalkan.'
                            )
                            ->modalSubmitActionLabel('Ya, Batalkan')
                            ->modalCancelActionLabel('Kembali')
                            ->action(function (RideOrder $record): void {
                                self::cancelOrder($record);
                            }),

                    ])

                    ->schema([

                        Section::make('Informasi Pesanan')
                            ->description('Ringkasan informasi perjalanan.')
                            ->icon('heroicon-o-document-text')
                            ->compact()
                            ->schema([
                                Grid::make(2)->schema([

                                    TextEntry::make('code')
                                        ->label('Kode Pesanan')
                                        ->copyable()
                                        ->weight('bold')
                                        ->size('sm'),

                                    TextEntry::make('created_at')
                                        ->label('Waktu Pemesanan')
                                        ->dateTime('d M Y, H:i')
                                        ->size('sm'),

                                    TextEntry::make('service_type')
                                        ->label('Jenis Layanan')
                                        ->badge()
                                        ->formatStateUsing(fn ($state) =>
                                            $state === 'motor' ? 'Motor' : 'Mobil'
                                        )
                                        ->color(fn ($state) =>
                                            $state === 'motor' ? 'info' : 'success'
                                        )
                                        ->size('sm'),

                                    TextEntry::make('fare')
                                        ->label('Total Tarif')
                                        ->money('IDR', locale: 'id')
                                        ->weight('bold')
                                        ->color('success')
                                        ->size('sm'),

                                    TextEntry::make('status')
                                        ->label('Status Pesanan')
                                        ->badge()
                                        ->formatStateUsing(fn ($state) => match ($state) {
                                            'menunggu' => 'Menunggu Driver',
                                            'diterima' => 'Driver Menerima',
                                            'menuju_penjemputan' => 'Menuju Penjemputan',
                                            'perjalanan' => 'Dalam Perjalanan',
                                            'selesai' => 'Selesai',
                                            'batal', 'dibatalkan' => 'Dibatalkan',
                                            'gagal' => 'Gagal',
                                            default => str($state)->replace('_', ' ')->title(),
                                        })
                                        ->color(fn ($state) => match ($state) {
                                            'selesai' => 'success',
                                            'batal', 'dibatalkan', 'gagal' => 'danger',
                                            'menunggu' => 'warning',
                                            default => 'info',
                                        })
                                        ->size('sm'),
                                ]),
                            ]),

                        Section::make('Informasi Pelanggan')
                            ->icon('heroicon-o-user')
                            ->compact()
                            ->schema([
                                Grid::make(2)->schema([

                                    TextEntry::make('customer.name')
                                        ->label('Nama Pelanggan')
                                        ->placeholder('-')
                                        ->weight('medium')
                                        ->size('sm'),

                                    TextEntry::make('customer.phone')
                                        ->label('Nomor Telepon')
                                        ->placeholder('-')
                                        ->size('sm'),
                                ]),
                            ]),

                        Section::make('Rute Perjalanan')
                            ->description('Lokasi penjemputan dan tujuan pelanggan.')
                            ->icon('heroicon-o-map-pin')
                            ->compact()
                            ->schema([

                                TextEntry::make('pickup_address')
                                    ->label('Lokasi Penjemputan')
                                    ->placeholder('-')
                                    ->size('sm')
                                    ->columnSpanFull()
                                    ->wrap(),

                                TextEntry::make('destination_address')
                                    ->label('Lokasi Tujuan')
                                    ->placeholder('-')
                                    ->size('sm')
                                    ->columnSpanFull()
                                    ->wrap(),
                            ]),

                        Section::make('Informasi Driver')
                            ->icon('heroicon-o-truck')
                            ->compact()
                            ->schema([
                                Grid::make(2)->schema([

                                    TextEntry::make('driverProfile.user.name')
                                        ->label('Driver Ditugaskan')
                                        ->placeholder('Belum ditugaskan')
                                        ->size('sm'),

                                    TextEntry::make('offers_count')
                                        ->label('Jumlah Tawaran')
                                        ->state(fn (RideOrder $record) =>
                                            $record->offers->count() . ' tawaran'
                                        )
                                        ->size('sm'),

                                    TextEntry::make('latest_offer_status')
                                        ->label('Status Tawaran Terakhir')
                                        ->state(fn (RideOrder $record) =>
                                            match ($record->offers->first()?->status) {
                                                'pending' => 'Menunggu Respons',
                                                'accepted' => 'Diterima',
                                                'rejected' => 'Ditolak',
                                                'expired' => 'Kedaluwarsa',
                                                'cancelled' => 'Dibatalkan',
                                                default => 'Belum Ada Tawaran',
                                            }
                                        )
                                        ->badge()
                                        ->color(fn (RideOrder $record) =>
                                            match ($record->offers->first()?->status) {
                                                'pending' => 'warning',
                                                'accepted' => 'success',
                                                'rejected', 'expired', 'cancelled' => 'danger',
                                                default => 'gray',
                                            }
                                        )
                                        ->size('sm'),
                                ]),
                            ]),

                        Section::make('Riwayat Tawaran Driver')
                            ->icon('heroicon-o-clock')
                            ->compact()
                            ->collapsed()
                            ->schema([

                                TextEntry::make('offer_history')
                                    ->hiddenLabel()
                                    ->size('sm')
                                    ->state(function (RideOrder $record) {

                                        if ($record->offers->isEmpty()) {
                                            return 'Belum ada tawaran driver.';
                                        }

                                        return $record->offers
                                            ->map(function ($offer) {

                                                $driverName = $offer->driverProfile?->user?->name
                                                    ?? 'Driver tidak ditemukan';

                                                $status = match ($offer->status) {
                                                    'pending' => 'Menunggu Respons',
                                                    'accepted' => 'Diterima',
                                                    'rejected' => 'Ditolak',
                                                    'expired' => 'Kedaluwarsa',
                                                    'cancelled' => 'Dibatalkan',
                                                    default => $offer->status,
                                                };

                                                $source = $offer->source === 'manual'
                                                    ? 'Manual'
                                                    : 'Otomatis';

                                                return $driverName
                                                    . ' — '
                                                    . $status
                                                    . ' ('
                                                    . $source
                                                    . ')';
                                            })
                                            ->implode("\n");
                                    })
                                    ->listWithLineBreaks()
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Penugasan Driver Manual')
                            ->description(
                                'Pilih driver yang tersedia. Driver harus menerima tawaran sebelum pesanan ditugaskan.'
                            )
                            ->icon('heroicon-o-user-plus')
                            ->compact()
                            ->visible(fn (RideOrder $record) =>
                                self::canManuallyAssign($record)
                            )
                            ->schema([

                                Select::make('driver_profile_id')
                                    ->label('Pilih Driver')
                                    ->placeholder('Cari dan pilih driver')
                                    ->searchable()
                                    ->required()
                                    ->options(fn (RideOrder $record): array =>
                                        self::availableDriverOptions($record)
                                    )
                                    ->helperText(
                                        'Hanya driver aktif yang tersedia dan memiliki kendaraan sesuai layanan.'
                                    ),
                            ]),
                    ])

                    /*
                     * Proses kirim tawaran driver manual.
                     */
                    ->action(function (RideOrder $record, array $data): void {

                        if (empty($data['driver_profile_id'])) {
                            return;
                        }

                        $settings = RideDispatchSetting::current();

                        DB::transaction(function () use ($record, $data, $settings): void {

                            $order = RideOrder::query()
                                ->whereKey($record->getKey())
                                ->lockForUpdate()
                                ->firstOrFail();

                            if (
                                $order->status !== 'menunggu'
                                || $order->driver_profile_id !== null
                            ) {
                                throw new \RuntimeException(
                                    'Pesanan sudah tidak tersedia untuk ditugaskan.'
                                );
                            }

                            $hasPendingOffer = $order->offers()
                                ->where('status', 'pending')
                                ->where('expires_at', '>', now())
                                ->exists();

                            if ($hasPendingOffer) {
                                throw new \RuntimeException(
                                    'Pesanan masih memiliki tawaran aktif.'
                                );
                            }

                            $driver = DriverProfile::query()
                                ->whereKey($data['driver_profile_id'])
                                ->lockForUpdate()
                                ->firstOrFail();

                            if (
                                ! $driver->is_active
                                || $driver->status !== 'tersedia'
                            ) {
                                throw new \RuntimeException(
                                    'Driver tidak aktif atau sedang tidak tersedia.'
                                );
                            }

                            if (
                                ! $driver->user
                                || ! $driver->user->is_active
                                || $driver->user->role !== 'driver'
                            ) {
                                throw new \RuntimeException(
                                    'Akun driver tidak aktif atau tidak valid.'
                                );
                            }

                            $hasMatchingVehicle = $driver->vehicles()
                                ->where('type', $order->service_type)
                                ->where('status', 'aktif')
                                ->exists();

                            if (! $hasMatchingVehicle) {
                                throw new \RuntimeException(
                                    'Driver tidak memiliki kendaraan aktif yang sesuai.'
                                );
                            }

                            $hasOtherPendingOffer = RideOrderOffer::query()
                                ->where('driver_profile_id', $driver->id)
                                ->where('status', 'pending')
                                ->where('expires_at', '>', now())
                                ->exists();

                            if ($hasOtherPendingOffer) {
                                throw new \RuntimeException(
                                    'Driver sedang memiliki tawaran perjalanan lain.'
                                );
                            }

                            $order->offers()
                                ->where('driver_profile_id', $driver->id)
                                ->where('status', 'pending')
                                ->where('expires_at', '<=', now())
                                ->update([
                                    'status' => 'expired',
                                    'updated_at' => now(),
                                ]);

                            RideOrderOffer::create([
                                'ride_order_id' => $order->id,
                                'driver_profile_id' => $driver->id,
                                'offered_by' => auth()->id(),
                                'source' => 'manual',
                                'status' => 'pending',
                                'expires_at' => now()->addMinutes(
                                    $settings->offer_duration_minutes
                                ),
                            ]);
                        }, 3);

                        Notification::make()
                            ->title('Tawaran manual berhasil dikirim')
                            ->body(
                                'Driver akan menerima tawaran di aplikasi dan harus memilih Terima atau Tolak.'
                            )
                            ->success()
                            ->send();
                    }),

            ], position: RecordActionsPosition::BeforeColumns)

            ->emptyStateHeading('Belum ada pesanan perjalanan')
            ->emptyStateDescription(
                'Pesanan perjalanan pelanggan akan muncul di halaman ini.'
            );
    }

    /**
     * Periksa apakah pesanan masih bisa menerima tawaran manual.
     */
    private static function canManuallyAssign(RideOrder $record): bool
    {
        return $record->status === 'menunggu'
            && $record->driver_profile_id === null
            && ! $record->offers()
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->exists();
    }

    /**
     * Ambil daftar driver yang tersedia sesuai jenis layanan.
     */
    private static function availableDriverOptions(RideOrder $record): array
    {
        return DriverProfile::query()
            ->with(['user', 'vehicles'])
            ->where('is_active', true)
            ->where('status', 'tersedia')
            ->whereHas('user', fn (Builder $query) => $query
                ->where('role', 'driver')
                ->where('is_active', true)
            )
            ->whereHas('vehicles', fn (Builder $query) => $query
                ->where('type', $record->service_type)
                ->where('status', 'aktif')
            )
            ->whereDoesntHave('rideOrderOffers', fn (Builder $query) => $query
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
            )
            ->orderBy('id')
            ->get()
            ->mapWithKeys(function (DriverProfile $driver) use ($record): array {

                $vehicle = $driver->vehicles
                    ->first(fn ($item) =>
                        $item->status === 'aktif'
                        && $item->type === $record->service_type
                    );

                $name = $driver->user?->name
                    ?? 'Driver #' . $driver->id;

                $vehicleInfo = $vehicle
                    ? ' — ' . $vehicle->name . ' (' . $vehicle->plate_number . ')'
                    : '';

                return [
                    $driver->id => $name . $vehicleInfo,
                ];
            })
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRideOrders::route('/'),
        ];
    }
}
