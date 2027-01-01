@php($k = $getState())
<div class="kp">
    <div class="kp-baris">
        <div class="kp-kiri">
            <div class="kp-kode" title="{{ $k['kode'] }}">{{ $k['kode'] }}</div>
            <div class="kp-kecil">{{ $k['waktu'] }}</div>
        </div>
        <span class="kp-label kp-{{ $k['warna'] }}">{{ $k['status'] }}</span>
    </div>

    <div class="kp-baris kp-garis">
        <span class="kp-label kp-abu">{{ $k['layanan'] }}</span>
        <strong>{{ $k['harga'] }}</strong>
    </div>

    <dl class="kp-data">
        @foreach (['Pelanggan' => 'pelanggan', 'Ambil' => 'ambil', 'Antar' => 'antar', 'Driver' => 'driver'] as $judul => $kunci)
            <dt>{{ $judul }}</dt>
            <dd title="{{ $k[$kunci] }}"><span>{{ $k[$kunci] }}</span></dd>
        @endforeach
    </dl>

    <div class="kp-catatan">
        @if ($k['ditolak'])
            <div class="kp-info kp-merah" title="{{ $k['ditolak'] }}">{{ $k['ditolak'] }}</div>
        @endif
        @if ($k['penugasan'])
            <div class="kp-info kp-kuning" title="{{ $k['penugasan'] }}">{{ $k['penugasan'] }}</div>
        @endif
    </div>
</div>