<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\{Jastip, Rating};
use App\Services\JastipDispatchService;
use Illuminate\Http\Request;

class JastipController extends Controller
{
    private const AKTIF = ['ditawar', 'diproses', 'diantar'];

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Jastip::with(['user', 'rating', 'driverProfile.user'])->latest()->limit(30);

        if ($user->role === 'customer') {
            $query->where('user_id', $user->id);
        } else {
            $driver = $user->driverProfile;
            abort_unless($driver, 403);
            $bisa = $driver->status === 'tersedia' && ! $driver->sedangBertugas() && $this->motor($driver);
            $query->where(fn ($q) => $q->where('driver_profile_id', $driver->id)
                ->when($bisa, fn ($q) => $q->orWhere(fn ($q) => $q->where('status', 'menunggu')
                    ->where('offered_driver_id', $driver->id)
                    ->where('offered_at', '>', now()->subSeconds(JastipDispatchService::TAWARAN)))));
        }

        return response()->json(['data' => $query->get()->map(function (Jastip $j) {
            $setuju = in_array($j->status, ['diproses', 'diantar']);

            return [
                'id' => $j->id,
                'items' => $j->items,
                'address' => $j->address,
                'rating' => $j->rating?->score,
                'rating_comment' => $j->rating?->comment,
                'ongkos' => $j->ongkos,
                'distance_km' => $j->distance_km,
                'rate_per_km' => $this->tarifMotor()?->rate_per_km ?? 0,
                'status' => $j->status,
                'customer' => $j->user?->name,
                'customer_phone' => $setuju ? $j->user?->phone : null,
                'driver' => $j->driverProfile?->user?->name,
                'driver_phone' => $setuju ? $j->driverProfile?->user?->phone : null,
            ];
        })]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'customer', 403);

        $data = $request->validate([
            'address' => 'required|string|max:255',
            'items' => 'required|array|min:1|max:20',
            'items.*.name' => 'required|string|max:150',
            'items.*.qty' => 'required|integer|min:1|max:99',
            'items.*.note' => 'nullable|string|max:255',
        ]);

        Jastip::create($data + ['user_id' => $request->user()->id]);

        return response()->json(['message' => 'Jastip terkirim.'], 201);
    }

    private function denganHarga(Jastip $jastip, array $prices): string
    {
        abort_unless(count($prices) === count($jastip->items), 422, 'Isi harga semua barang.');

        // Update lewat query tidak memakai cast, jadi dijadikan JSON di sini.
        return json_encode(array_map(
            fn ($item, $price) => ['price' => (int) $price] + $item,
            array_values($jastip->items),
            array_values($prices)
        ));
    }

    /** Tarif motor yang sama dengan SiAntar Jek: reguler, atau malam pukul 21.00-05.00. */
    private function tarifMotor(): ?\App\Models\RideTariff
    {
        $jam = (int) now()->format('H');

        return \App\Models\RideTariff::findTariff('motor', $jam >= 21 || $jam < 5 ? 'malam' : 'reguler');
    }

    private function hitungOngkos(float $km): int
    {
        $tarif = $this->tarifMotor();
        abort_unless($tarif && $tarif->rate_per_km > 0, 422, 'Tarif motor belum diatur oleh admin.');

        return $tarif->calculate($km);
    }

    private function motor($driver): bool
    {
        return $driver->vehicles()->where('type', 'motor')->where('status', 'aktif')->exists();
    }

    public function rate(Request $request, Jastip $jastip)
    {
        abort_unless($jastip->user_id === $request->user()->id, 403);
        abort_unless($jastip->status === 'selesai' && $jastip->driver_profile_id, 422, 'Jastip belum selesai.');
        $data = $request->validate(['score' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:500']);

        Rating::updateOrCreate(['jastip_id' => $jastip->id], $data + [
            'user_id' => $request->user()->id,
            'driver_profile_id' => $jastip->driver_profile_id,
        ]);

        return response()->json(['message' => 'Terima kasih atas penilaiannya.']);
    }

    public function action(Request $request, Jastip $jastip)
    {
        $data = $request->validate([
            'action' => 'required|in:tawar,lewati,nota,selesai,batal',
            'distance_km' => 'required_if:action,nota|numeric|min:0.1|max:200',
            'prices' => 'required_if:action,nota|array',
            'prices.*' => 'integer|min:100|max:10000000',
        ]);
        $user = $request->user();
        $action = $data['action'];

        if ($user->role === 'customer') {
            abort_unless($jastip->user_id === $user->id, 403);
            [$from, $change] = match ($action) {
                'batal' => [['menunggu'], ['status' => 'dibatalkan']],
                default => abort(403),
            };
        } else {
            $driver = $user->driverProfile;
            abort_unless($driver, 403);

            if ($action === 'lewati') {
                abort_unless($jastip->offered_driver_id === $driver->id, 403);
                // Dianggap kedaluwarsa, scheduler mencari driver berikutnya.
                $jastip->update(['offered_at' => now()->subSeconds(JastipDispatchService::TAWARAN)]);

                return response()->json(['message' => 'Tawaran dilewati.']);
            }

            if ($action === 'tawar') {
                abort_unless($jastip->offered_driver_id === $driver->id, 422, 'Tawaran ini sudah tidak berlaku.');
                abort_if(
                    $driver->status !== 'tersedia' || $driver->sedangBertugas() || ! $this->motor($driver)
                        || Jastip::where('driver_profile_id', $driver->id)->whereIn('status', self::AKTIF)->exists(),
                    422,
                    'Jastip khusus driver motor yang online dan tidak sedang bertugas.'
                );
                [$from, $change] = [['menunggu'], ['status' => 'diproses', 'driver_profile_id' => $driver->id]];
            } else {
                abort_unless($jastip->driver_profile_id === $driver->id, 403);
                [$from, $change] = match ($action) {
                    'nota' => [['diproses', 'diantar'], [
                        'status' => 'diantar',
                        'ongkos' => $this->hitungOngkos((float) $data['distance_km']),
                        'distance_km' => $data['distance_km'],
                        'items' => $this->denganHarga($jastip, $data['prices']),
                    ]],
                    'selesai' => [['diantar'], ['status' => 'selesai']],
                    'batal' => [['diproses'], ['status' => 'dibatalkan']],
                    default => abort(403),
                };
            }
        }

        // Update bersyarat, supaya dua driver tidak mengambil jastip yang sama.
        $ok = Jastip::whereKey($jastip->id)->whereIn('status', $from)->update($change);
        abort_unless($ok, 422, 'Status jastip sudah berubah. Muat ulang.');

        return response()->json(['message' => 'Berhasil.']);
    }
}