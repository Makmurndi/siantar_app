<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class RefundCancelledOrders extends Command
{
    protected $signature = 'payments:refund';

    protected $description = 'Refund otomatis pembayaran Midtrans pada pesanan batal';

    public function handle(): int
    {
        if (! config('midtrans.server_key')) {
            return self::SUCCESS;
        }
        $host = config('midtrans.production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        $payments = Payment::where('status', 'lunas')->where('reference', 'like', 'MT-%')
            ->where(fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', 'batal'))
                ->orWhereHas('rideOrder', fn ($r) => $r->where('status', 'batal')))
            ->get();

        foreach ($payments as $payment) {
            // Maksimal 3 percobaan, berjarak 10 menit. Sisanya ditangani admin.
            $tries = 'refund-tries-'.$payment->id;
            if (Cache::get($tries, 0) >= 3 || ! Cache::add('refund-wait-'.$payment->id, true, now()->addMinutes(10))) {
                continue;
            }
            Cache::put($tries, Cache::get($tries, 0) + 1, now()->addDays(60));

            try {
                $res = Http::withBasicAuth(config('midtrans.server_key'), '')->acceptJson()->timeout(20)
                    ->post($host.'/v2/'.$payment->reference.'/refund', [
                        // Kunci tetap: permintaan ulang tidak mengirim uang dua kali.
                        'refund_key' => 'RF-'.$payment->id,
                        'amount' => (int) $payment->amount,
                        'reason' => 'Pesanan dibatalkan',
                    ])->json();

                if (($res['status_code'] ?? null) === '200') {
                    $payment->update(['status' => 'refund']);
                } else {
                    Log::warning('Refund gagal', ['payment' => $payment->id, 'response' => $res]);
                }
            } catch (Throwable $e) {
                Log::warning('Refund gagal', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            }
        }

        return self::SUCCESS;
    }
}
