<x-filament-panels::page>
    <style>
        /* Semua bagian kartu punya tinggi tetap supaya kartu sama besar. */
        /* Tombol tetap di dalam kartu: diberi jarak tepi dan boleh turun baris. */
        .fi-ta-content-grid .fi-ta-record { min-width: 0; overflow: hidden; }
        .fi-ta-content-grid .fi-ta-record-content-ctn { min-width: 0; padding: .75rem; }
        .fi-ta-content-grid .fi-ta-actions {
            display: flex; flex-wrap: wrap !important; justify-content: flex-start; align-items: center;
            gap: .5rem .75rem; margin: 0; padding: .625rem 0 0; border-top: 1px solid rgb(128 128 128 / .25);
        }
        .kp { width: 100%; min-width: 0; font-size: .75rem; line-height: 1.1rem; }
        .kp-baris { display: flex; justify-content: space-between; align-items: center; gap: .75rem; }
        .kp-kiri { min-width: 0; }
        .kp-kode, .kp-info { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .kp-kode { font-weight: 700; }
        .kp-kecil, .kp dt { font-size: .6875rem; opacity: .65; }
        .kp-garis { margin: .5rem 0; padding: .375rem 0; border-block: 1px solid rgb(128 128 128 / .25); }
        .kp-label { flex-shrink: 0; padding: .125rem .5rem; border-radius: .375rem; font-size: .75rem; font-weight: 600; white-space: nowrap; }
        .kp-data { display: grid; grid-template-columns: 4rem minmax(0, 1fr); gap: .25rem .5rem; margin: 0; }
        .kp dd { margin: 0; height: 2.2rem; min-width: 0; }
        .kp dd span { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; overflow-wrap: anywhere; }
        .kp-catatan { height: 3.25rem; margin-top: .5rem; display: flex; flex-direction: column; gap: .25rem; }
        .kp-info { padding: .15rem .5rem; border-radius: .375rem; font-size: .6875rem; }
        .kp-hijau { background: rgb(34 197 94 / .15); color: #15803d; }
        .kp-merah { background: rgb(239 68 68 / .15); color: #b91c1c; }
        .kp-kuning { background: rgb(245 158 11 / .18); color: #b45309; }
        .kp-biru { background: rgb(59 130 246 / .15); color: #1d4ed8; }
        .kp-abu { background: rgb(128 128 128 / .15); }
        .dark .kp-hijau { color: #4ade80; }
        .dark .kp-merah { color: #f87171; }
        .dark .kp-kuning { color: #fbbf24; }
        .dark .kp-biru { color: #60a5fa; }
    </style>

    {{ $this->table }}
</x-filament-panels::page>