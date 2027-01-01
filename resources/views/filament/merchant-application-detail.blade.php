<div class="space-y-4 text-sm">
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div><div class="font-semibold">Nama toko</div><div>{{ $record->store_name }}</div></div>
        <div><div class="font-semibold">Pemilik</div><div>{{ $record->owner_name }}</div></div>
        <div><div class="font-semibold">Nomor WhatsApp</div><div>{{ $record->phone }}</div></div>
        <div><div class="font-semibold">Alamat</div><div>{{ $record->address }}</div></div>
        <div class="md:col-span-2"><div class="font-semibold">Deskripsi usaha</div><div>{{ $record->description }}</div></div>
        <div><div class="font-semibold">Koordinat Maps</div><div>{{ $record->latitude }}, {{ $record->longitude }}</div><a class="text-primary-600 underline" target="_blank" href="https://www.google.com/maps?q={{ $record->latitude }},{{ $record->longitude }}">Buka lokasi peta</a></div>
        <div><div class="font-semibold">Catatan Admin</div><div>{{ $record->admin_note ?: '-' }}</div></div>
    </div>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @if($record->logo)<div><div class="mb-1 font-semibold">Logo toko</div><img class="max-h-48 rounded-xl object-contain" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->logo) }}"></div>@endif
        @if($record->cover_image)<div><div class="mb-1 font-semibold">Cover toko</div><img class="max-h-48 w-full rounded-xl object-cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->cover_image) }}"></div>@endif
    </div>
</div>
