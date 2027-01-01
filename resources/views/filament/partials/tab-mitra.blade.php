<x-filament::tabs>
    <x-filament::tabs.item tag="a" :href="$urlMitra" :active="! $verifikasi" icon="heroicon-o-building-storefront">
        Daftar Mitra & Menu
    </x-filament::tabs.item>
    <x-filament::tabs.item tag="a" :href="$urlVerifikasi" :active="$verifikasi" icon="heroicon-o-clipboard-document-check" :badge="$menunggu ?: null">
        Verifikasi UMKM
    </x-filament::tabs.item>
</x-filament::tabs>
