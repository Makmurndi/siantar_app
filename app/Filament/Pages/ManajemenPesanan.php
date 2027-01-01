<?php

namespace App\Filament\Pages;

use App\Filament\Resources\{OrderResource, RideDispatchSettingResource, RideOrderResource};
use App\Models\{AssignmentQueue, DriverProfile, DriverRejection, Order, RideDispatchSetting, RideOrder, RideOrderOffer};
use App\Models\Jastip;
use App\Services\{DriverSuggestionService, FoodDispatchService, JastipDispatchService};
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ManajemenPesanan extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static string|UnitEnum|null $navigationGroup = 'Operasional';
    protected static ?string $navigationLabel = 'Manajemen Pesanan';
    protected static ?string $slug = 'manajemen-pesanan';
    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.manajemen-pesanan';

    private const STATUS = [
        'menunggu' => 'Menunggu', 'ditawar' => 'Menunggu Persetujuan Ongkos', 'diproses' => 'Diproses', 'diantar' => 'Diantar',
        'diterima' => 'Driver Menerima', 'menuju_penjemputan' => 'Menuju Penjemputan',
        'perjalanan' => 'Dalam Perjalanan', 'selesai' => 'Selesai',
        'batal' => 'Batal', 'dibatalkan' => 'Dibatalkan', 'gagal' => 'Gagal',
    ];

    public function getTitle(): string
    {
        return 'Manajemen Pesanan';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('buatPesanan')->label('Buat pesanan makanan')->icon('heroicon-o-plus')
                ->url(OrderResource::getUrl('create')),
            Action::make('pengaturan')->label('Pengaturan Penugasan')->icon('heroicon-o-cog-6-tooth')
                ->color('gray')->url(RideDispatchSettingResource::getUrl('index')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => AssignmentQueue::combined())
            ->defaultSort('created_at', 'desc')
            ->poll('5s')
            // Tampilan kartu: tidak ada tabel lebar, jadi tidak perlu geser ke samping.
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->columns([
                // Filament hanya menampilkan kartu bila kolom dibungkus layout.
                Stack::make([
                    ViewColumn::make('code')
                        ->view('filament.columns.kartu-pesanan')
                        ->searchable(['code', 'customer_name', 'driver_name'])
                        ->state(function (AssignmentQueue $record): array {
                            $names = DriverRejection::names($record->type, $record->record_id);

                            return [
                                'kode' => $record->code,
                                'waktu' => $record->created_at?->format('d M Y, H:i'),
                                'status' => self::STATUS[$record->status] ?? $record->status,
                                'warna' => match ($record->status) {
                                    'selesai' => 'hijau', 'batal', 'dibatalkan', 'gagal' => 'merah',
                                    'menunggu' => 'kuning', default => 'biru',
                                },
                                'layanan' => ucfirst($record->service),
                                'harga' => 'Rp ' . number_format((float) $record->amount, 0, ',', '.'),
                                'pelanggan' => $record->customer_name ?: '-',
                                'ambil' => $record->origin ?: '-',
                                'antar' => $record->destination ?: '-',
                                'driver' => $record->driver_name ?: 'Belum ada driver',
                                'ditolak' => $names ? 'Ditolak driver: ' . implode(', ', $names) : null,
                                'penugasan' => $this->assignmentInfo($record),
                            ];
                        }),
                ]),
            ])
            ->filters([
                Filter::make('perlu_driver')->label('Hanya yang perlu driver')->toggle()
                    ->query(fn (Builder $query) => $query->whereNull('driver_profile_id')->where(fn (Builder $q) => $q
                        ->where(fn (Builder $f) => $f->where('type', 'food')->where('status', 'diproses'))
                        ->orWhere(fn (Builder $f) => $f->whereIn('type', ['ride', 'jastip'])->where('status', 'menunggu')))),
                SelectFilter::make('service')->label('Layanan')
                    ->options(['makanan' => 'Makanan', 'motor' => 'Motor', 'mobil' => 'Mobil', 'jastip' => 'Jastip']),
                SelectFilter::make('status')->options(self::STATUS),
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                Action::make('pilihDriver')
                    ->label(fn (AssignmentQueue $record) => $this->offeredDriverId($record) ? 'Ganti Driver' : 'Pilih Driver')
                    ->icon('heroicon-o-user-plus')->button()
                    ->visible(fn (AssignmentQueue $record) => $record->needsDriver())
                    ->modalHeading(fn (AssignmentQueue $record) => 'Pilih driver untuk ' . $record->code)
                    ->modalDescription(fn (AssignmentQueue $record) => ($record->type === 'food' ? 'Pesanan makanan khusus driver motor. ' : '')
                        . 'Driver paling atas paling cocok. Driver harus menekan Terima. Tawaran yang sedang berjalan akan diganti.')
                    ->modalSubmitActionLabel('Kirim tawaran')
                    ->schema(function (AssignmentQueue $record): array {
                        $drivers = $this->driverOptions($record);

                        if (! $drivers) {
                            return [TextEntry::make('kosong')->hiddenLabel()
                                ->state('Belum ada driver yang bisa dipilih. ' . ($record->type === 'jastip'
                                    ? 'Butuh driver motor yang online, bebas, dan belum pernah ditawari jastip ini.'
                                    : app(DriverSuggestionService::class)->alasan($record)))];
                        }

                        return [
                            Radio::make('driver_profile_id')->label('Driver tersedia')->required()
                                ->options(array_map(fn (array $d) => $d['label'], $drivers))
                                ->descriptions(array_map(fn (array $d) => $d['description'], $drivers))
                                ->default(array_key_first($drivers)),
                        ];
                    })
                    ->action(function (AssignmentQueue $record, array $data): void {
                        if (! empty($data['driver_profile_id'])) {
                            $this->assign($record, (int) $data['driver_profile_id']);
                        }
                    }),

                Action::make('detail')->label('Detail')->icon('heroicon-o-eye')->color('gray')
                    ->visible(fn (AssignmentQueue $record) => $record->type === 'ride')
                    ->modalHeading(fn (AssignmentQueue $record) => 'Detail ' . $record->code)
                    ->modalContent(fn (AssignmentQueue $record) => $this->rideDetail($record))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),

                Action::make('buka')->label('Detail')->icon('heroicon-o-pencil-square')->color('gray')
                    ->visible(fn (AssignmentQueue $record) => $record->type === 'food')
                    ->url(fn (AssignmentQueue $record) => OrderResource::getUrl('edit', ['record' => $record->record_id])),

                Action::make('detailJastip')->label('Detail')->icon('heroicon-o-eye')->color('gray')
                    ->visible(fn (AssignmentQueue $record) => $record->type === 'jastip')
                    ->modalHeading(fn (AssignmentQueue $record) => 'Detail ' . $record->code)
                    ->modalContent(function (AssignmentQueue $record) {
                        $j = Jastip::with('user')->findOrFail($record->record_id);
                        $barang = collect($j->items)->map(fn ($i) => '<li>' . e($i['qty'] . 'x ' . $i['name'])
                            . (empty($i['note']) ? '' : ' (' . e($i['note']) . ')') . '</li>')->implode('');

                        return new HtmlString('<p>Pelanggan: ' . e(($j->user?->name ?? '-') . ' / ' . ($j->user?->phone ?? '-'))
                            . '</p><p>Antar ke: ' . e($j->address) . '</p><ul>' . $barang . '</ul>');
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),

                Action::make('batalJastip')->label('Batalkan')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (AssignmentQueue $record) => $record->type === 'jastip'
                        && in_array($record->status, ['menunggu', 'ditawar', 'diproses', 'diantar'], true))
                    ->requiresConfirmation()
                    ->action(fn (AssignmentQueue $record) => Jastip::whereKey($record->record_id)->update(['status' => 'dibatalkan'])),

                Action::make('batalRide')->label('Batalkan')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (AssignmentQueue $record) => $record->type === 'ride'
                        && in_array($record->status, ['menunggu', 'diterima', 'menuju_penjemputan', 'perjalanan'], true))
                    ->requiresConfirmation()
                    ->action(fn (AssignmentQueue $record) => RideOrderResource::cancelOrder(RideOrder::findOrFail($record->record_id))),
            ]);
    }

    /** Driver yang sedang ditawari dan belum menjawab. */
    private function offeredDriverId(AssignmentQueue $row): ?int
    {
        if (! $row->needsDriver()) {
            return null;
        }

        if ($row->type === 'jastip') {
            return Jastip::whereKey($row->record_id)
                ->where('offered_at', '>', now()->subSeconds(JastipDispatchService::TAWARAN))
                ->value('offered_driver_id');
        }

        return $row->type === 'food'
            ? Order::whereKey($row->record_id)->where('offer_expires_at', '>', now())->value('offered_driver_id')
            : RideOrderOffer::where('ride_order_id', $row->record_id)->where('status', 'pending')
                ->where('expires_at', '>', now())->value('driver_profile_id');
    }

    /** Siapa yang sedang bertugas mencarikan driver. */
    private function assignmentInfo(AssignmentQueue $row): ?string
    {
        if (! $row->needsDriver()) {
            return null;
        }

        $offeredTo = $this->offeredDriverId($row);
        if ($offeredTo) {
            return 'Menunggu respons ' . (DriverProfile::find($offeredTo)?->user?->name ?? 'driver');
        }

        $settings = RideDispatchSetting::current();
        if (! $settings->auto_dispatch_enabled) {
            return 'Silakan pilih driver';
        }

        $deadline = ($row->ready_at ?? $row->created_at)->copy()->addMinutes($settings->auto_dispatch_after_minutes);

        return $deadline->isFuture()
            ? 'Pilih driver, otomatis dalam ' . gmdate('i:s', (int) abs(now()->diffInSeconds($deadline)))
            : 'Sistem mencari driver, Anda tetap bisa memilih';
    }

    private function driverOptions(AssignmentQueue $row): array
    {
        if ($row->type === 'jastip') {
            $tried = Jastip::find($row->record_id)?->tried ?? [];

            return app(JastipDispatchService::class)->kandidat()->whereNotIn('id', $tried)->with('user')->get()
                ->mapWithKeys(fn (DriverProfile $d) => [$d->id => [
                    'label' => $d->user?->name ?? 'Driver',
                    'description' => $d->user?->phone ?? '-',
                ]])->all();
        }

        return app(DriverSuggestionService::class)->for($row);
    }

    private function assign(AssignmentQueue $row, int $driverId): void
    {
        try {
            if ($row->type === 'ride') {
                RideOrderResource::sendManualOffer(RideOrder::findOrFail($row->record_id), $driverId, replacePending: true);
                Notification::make()->title('Tawaran dikirim, menunggu driver menerima')->success()->send();

                return;
            }

            if ($row->type === 'jastip') {
                app(JastipDispatchService::class)->tawarkan(Jastip::findOrFail($row->record_id), $driverId);
                Notification::make()->title('Tawaran dikirim, menunggu driver menerima')->success()->send();

                return;
            }

            // Makanan: sama seperti ojek/mobil, driver harus menekan Terima.
            app(FoodDispatchService::class)->offerManually($row->record_id, $driverId);
            Notification::make()->title('Tawaran dikirim, menunggu driver menerima')->success()->send();
        } catch (\RuntimeException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    private function rideDetail(AssignmentQueue $row): HtmlString
    {
        $ride = RideOrder::with(['customer', 'offers.driverProfile.user'])->findOrFail($row->record_id);
        $offers = $ride->offers->sortByDesc('id')
            ->map(fn ($o) => ($o->driverProfile?->user?->name ?? '-') . ' (' . $o->status . ', ' . $o->source . ')')
            ->implode('; ');

        $lines = [
            'Pelanggan' => ($ride->customer?->name ?? '-') . ' / ' . ($ride->customer?->phone ?? '-'),
            'Penjemputan' => $ride->pickup_address,
            'Tujuan' => $ride->destination_address,
            'Driver' => $row->driver_name ?? 'Belum ditugaskan',
            'Riwayat tawaran' => $offers ?: 'Belum ada',
        ];

        return new HtmlString(collect($lines)
            ->map(fn ($value, $label) => '<p><strong>' . e($label) . ':</strong> ' . e($value) . '</p>')
            ->implode(''));
    }
}