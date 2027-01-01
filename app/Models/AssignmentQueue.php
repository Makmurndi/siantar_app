<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Baris gabungan (hanya baca) pesanan makanan + ojek/mobil untuk panel admin. */
class AssignmentQueue extends Model
{
    protected $table = 'assignment_queue';
    protected $primaryKey = 'row_key';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = ['created_at' => 'datetime', 'ready_at' => 'datetime'];

    public static function combined(): Builder
    {
        $key = fn (string $prefix, string $column) => DB::connection()->getDriverName() === 'sqlite'
            ? "'{$prefix}-' || {$column}"
            : "CONCAT('{$prefix}-', {$column})";

        // ready_at = kapan pesanan mulai butuh driver.
        $food = DB::table('orders as o')
            ->where('o.awaiting_payment', false)
            ->leftJoin('users as c', 'c.id', '=', 'o.user_id')
            ->leftJoin('merchants as m', 'm.id', '=', 'o.merchant_id')
            ->leftJoin('driver_profiles as dp', 'dp.id', '=', 'o.driver_profile_id')
            ->leftJoin('users as d', 'd.id', '=', 'dp.user_id')
            ->selectRaw($key('food', 'o.id') . " as row_key, 'food' as type, o.id as record_id, o.code, o.created_at,
                c.name as customer_name, 'makanan' as service, m.name as origin, o.delivery_address as destination,
                d.name as driver_name, o.driver_profile_id, o.total as amount, o.status,
                (select min(h.created_at) from order_status_histories h where h.order_id = o.id and h.status = 'diproses') as ready_at");

        $ride = DB::table('ride_orders as r')
            ->where('r.awaiting_payment', false)
            ->leftJoin('users as c', 'c.id', '=', 'r.user_id')
            ->leftJoin('driver_profiles as dp', 'dp.id', '=', 'r.driver_profile_id')
            ->leftJoin('users as d', 'd.id', '=', 'dp.user_id')
            ->selectRaw($key('ride', 'r.id') . " as row_key, 'ride' as type, r.id as record_id, r.code, r.created_at,
                c.name as customer_name, r.service_type as service, r.pickup_address as origin, r.destination_address as destination,
                d.name as driver_name, r.driver_profile_id, r.fare as amount, r.status,
                r.created_at as ready_at");

        $jastip = DB::table('jastips as j')
            ->leftJoin('users as c', 'c.id', '=', 'j.user_id')
            ->leftJoin('driver_profiles as dp', 'dp.id', '=', 'j.driver_profile_id')
            ->leftJoin('users as d', 'd.id', '=', 'dp.user_id')
            ->selectRaw($key('jastip', 'j.id') . " as row_key, 'jastip' as type, j.id as record_id, " . $key('JST', 'j.id') . " as code, j.created_at,
                c.name as customer_name, 'jastip' as service, 'Titip beli barang' as origin, j.address as destination,
                d.name as driver_name, j.driver_profile_id, j.ongkos as amount, j.status,
                coalesce(j.searching_since, j.created_at) as ready_at");

        return static::query()->fromSub($food->unionAll($ride)->unionAll($jastip), 'assignment_queue');
    }

    public function needsDriver(): bool
    {
        return ! $this->driver_profile_id
            && $this->status === ($this->type === 'food' ? 'diproses' : 'menunggu');
    }

    public function source(): Order|RideOrder|null
    {
        return $this->type === 'food' ? Order::find($this->record_id) : RideOrder::find($this->record_id);
    }
}
