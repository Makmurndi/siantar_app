<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RideOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MidtransController extends Controller
{
    /** Pilihan pelanggan => kode Midtrans (harus aktif juga di dashboard). */
    private const CHANNELS = ['qris' => 'other_qris', 'dana' => 'dana', 'ovo' => 'ovo', 'gopay' => 'gopay'];

    /** Metode non-tunai terakhir yang dipilih untuk pesanan ini. */
    private function chosen(Order|RideOrder $target): ?string
    {
        return $target->payments()->whereIn('method', array_keys(self::CHANNELS))->latest('id')->value('method');
    }

    private function host(string $name): string
    {
        return 'https://'.$name.(config('midtrans.production') ? '' : '.sandbox').'.midtrans.com';
    }

    public function snap(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_if($order->status === 'batal' || $order->paid_amount >= $order->total, 422, 'Tidak bisa dibayar.');
        abort_unless(config('midtrans.server_key'), 503, 'Midtrans belum dikonfigurasi.');
        $id = 'MT-'.$order->id.'-'.time();
        $method = $this->chosen($order);
        $res = Http::withBasicAuth(config('midtrans.server_key'), '')->acceptJson()
            ->post($this->host('app').'/snap/v1/transactions', [
                'transaction_details' => ['order_id' => $id, 'gross_amount' => (int) $order->total],
                // Hanya metode pilihan, supaya halaman Midtrans langsung ke metode itu.
                'enabled_payments' => $method ? [self::CHANNELS[$method]] : array_values(self::CHANNELS),
                'expiry' => ['unit' => 'minutes', 'duration' => Order::PAYMENT_MINUTES],
            ])->throw()->json();
        // Percobaan lama tidak digugurkan agar pembayaran dari tautan lama tetap tercatat.
        $order->payments()->create(['method' => $method ?? 'qris', 'amount' => $order->total, 'status' => 'belum_bayar', 'reference' => $id]);

        return response()->json(['redirect_url' => $res['redirect_url']]);
    }

    public function sync(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        // Cek semua percobaan: pelanggan bisa saja membayar lewat tautan yang lama.
        $payments = $order->payments()->where('reference', 'like', 'MT-%')->latest('id')->get();
        abort_if($payments->isEmpty(), 404, 'Belum ada transaksi Midtrans.');
        foreach ($payments as $payment) {
            $res = Http::withBasicAuth(config('midtrans.server_key'), '')->acceptJson()
                ->get($this->host('api').'/v2/'.$payment->reference.'/status')->json();
            $this->apply($payment, $res ?? []);
        }

        return response()->json(['status' => $order->paid_amount >= $order->total ? 'lunas' : $payments->first()->status]);
    }

    public function snapRide(Request $request, RideOrder $rideOrder)
    {
        abort_unless((int) $rideOrder->user_id === (int) $request->user()->id, 404);
        abort_if($rideOrder->status === 'batal' || $rideOrder->paid_amount >= $rideOrder->total_amount, 422, 'Tidak bisa dibayar.');
        abort_unless(config('midtrans.server_key'), 503, 'Midtrans belum dikonfigurasi.');
        $id = 'MT-RIDE-'.$rideOrder->id.'-'.time();
        $method = $this->chosen($rideOrder);
        $res = Http::withBasicAuth(config('midtrans.server_key'), '')->acceptJson()
            ->post($this->host('app').'/snap/v1/transactions', [
                'transaction_details' => ['order_id' => $id, 'gross_amount' => (int) $rideOrder->total_amount],
                // Hanya metode pilihan, supaya halaman Midtrans langsung ke metode itu.
                'enabled_payments' => $method ? [self::CHANNELS[$method]] : array_values(self::CHANNELS),
                'expiry' => ['unit' => 'minutes', 'duration' => Order::PAYMENT_MINUTES],
            ])->throw()->json();
        $rideOrder->payments()->create(['method' => $method ?? 'qris', 'amount' => $rideOrder->total_amount, 'status' => 'belum_bayar', 'reference' => $id]);

        return response()->json(['redirect_url' => $res['redirect_url']]);
    }

    public function syncRide(Request $request, RideOrder $rideOrder)
    {
        abort_unless((int) $rideOrder->user_id === (int) $request->user()->id, 404);
        $payments = $rideOrder->payments()->where('reference', 'like', 'MT-%')->latest('id')->get();
        abort_if($payments->isEmpty(), 404, 'Belum ada transaksi Midtrans.');
        foreach ($payments as $payment) {
            $res = Http::withBasicAuth(config('midtrans.server_key'), '')->acceptJson()
                ->get($this->host('api').'/v2/'.$payment->reference.'/status')->json();
            $this->apply($payment, $res ?? []);
        }

        return response()->json(['status' => $rideOrder->paid_amount >= $rideOrder->total_amount ? 'lunas' : $payments->first()->status]);
    }

    public function notification(Request $request)
    {
        $sign = hash('sha512', $request->input('order_id').$request->input('status_code').$request->input('gross_amount').config('midtrans.server_key'));
        abort_unless(hash_equals($sign, (string) $request->input('signature_key')), 403);
        $payment = Payment::where('reference', $request->input('order_id'))->firstOrFail();
        $this->apply($payment, $request->all());

        return response()->json(['ok' => true]);
    }

    private function apply(Payment $payment, array $data): void
    {
        $s = $data['transaction_status'] ?? '';
        if ($s === 'settlement' || ($s === 'capture' && ($data['fraud_status'] ?? '') === 'accept')) {
            if (! in_array($payment->status, ['lunas', 'refund'])) {
                $type = $data['payment_type'] ?? '';
                $method = match (true) {
                    // Pilihan pelanggan dipertahankan (GoPay bisa dilaporkan sebagai "qris").
                    isset(self::CHANNELS[$payment->method]) => $payment->method,
                    in_array($type, ['bank_transfer', 'echannel', 'permata']) => 'transfer',
                    in_array($type, ['gopay', 'shopeepay', 'dana', 'ovo']) => 'ewallet',
                    $type === 'qris' => 'qris',
                    default => $payment->method,
                };
                $payment->update(['status' => 'lunas', 'paid_at' => now(), 'method' => $method]);
                // Gugurkan tagihan non-Midtrans (mis. tunai) agar tidak tercatat lunas dua kali.
                ($payment->ride_order_id ? $payment->rideOrder : $payment->order)->payments()->where('status', 'belum_bayar')
                    ->where(fn ($q) => $q->whereNull('reference')->orWhere('reference', 'not like', 'MT-%'))
                    ->update(['status' => 'gagal']);
            }
        } elseif (in_array($s, ['deny', 'cancel', 'expire'])) {
            if ($payment->status === 'belum_bayar') {
                $payment->update(['status' => 'gagal']);
            }
        } elseif ($s === 'refund') {
            $payment->update(['status' => 'refund']);
        }
    }
}
