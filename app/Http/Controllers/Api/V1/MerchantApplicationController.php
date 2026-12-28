<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FoodProduct;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MerchantApplicationController extends Controller
{
    // Pengajuan dibuat oleh akun customer. Setelah disetujui, role berubah menjadi merchant.
    public function showMine(Request $request): JsonResponse
    {
        $application = MerchantApplication::where('user_id', $request->user()->id)->first();
        return response()->json(['data' => $application]);
    }

    public function submit(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'customer', 403, 'Pendaftaran hanya tersedia untuk akun Customer.');

        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'owner_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'opens_at' => ['nullable', 'date_format:H:i'],
            'closes_at' => ['nullable', 'date_format:H:i'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'logo' => ['required', 'image', 'max:3072'],
            'cover_image' => ['nullable', 'image', 'max:5120'],
            'menus' => ['required', 'array', 'min:1', 'max:50'],
            'menus.*.name' => ['required', 'string', 'max:150'],
            'menus.*.description' => ['nullable', 'string', 'max:1000'],
            'menus.*.price' => ['required', 'integer', 'min:1'],
            'menus.*.food_category_id' => ['required', 'integer', 'exists:food_categories,id'],
            'menus.*.image' => ['required', 'image', 'max:3072'],
        ]);

        $existing = MerchantApplication::where('user_id', $request->user()->id)->first();
        if ($existing && ! in_array($existing->status, ['revision', 'rejected'], true)) {
            return response()->json(['message' => 'Pengajuan Anda masih dalam proses atau sudah disetujui.', 'data' => $existing], 422);
        }

        $menuRows = $data['menus'];
        foreach ($menuRows as $i => &$menu) {
            if ($request->hasFile("menus.$i.image")) {
                $menu['image'] = $request->file("menus.$i.image")->store('merchant-applications/menus', 'public');
            }
        }
        unset($menu);

        $payload = collect($data)->except(['menus', 'logo', 'cover_image'])->all();
        $payload['menus'] = $menuRows;
        $payload['user_id'] = $request->user()->id;
        $payload['status'] = 'pending';
        $payload['admin_note'] = null;
        if ($request->hasFile('logo')) $payload['logo'] = $request->file('logo')->store('merchant-applications/logos', 'public');
        if ($request->hasFile('cover_image')) $payload['cover_image'] = $request->file('cover_image')->store('merchant-applications/covers', 'public');

        $application = MerchantApplication::updateOrCreate(['user_id' => $request->user()->id], $payload);
        return response()->json(['message' => 'Pengajuan Mitra berhasil dikirim dan menunggu verifikasi Admin.', 'data' => $application], 201);
    }

    public function adminIndex(): JsonResponse
    {
        $rows = MerchantApplication::with('user:id,name,email,phone')->latest()->paginate(20);
        $rows->getCollection()->transform(function ($application) {
            $application->logo_url = $application->logo ? Storage::disk('public')->url($application->logo) : null;
            $application->cover_image_url = $application->cover_image ? Storage::disk('public')->url($application->cover_image) : null;
            $application->menus = collect($application->menus ?? [])->map(function ($menu) {
                $menu['image_url'] = ! empty($menu['image']) ? Storage::disk('public')->url($menu['image']) : null;
                return $menu;
            })->all();
            return $application;
        });
        return response()->json(['data' => $rows]);
    }

    public function review(Request $request, MerchantApplication $application): JsonResponse
    {
        abort_if($application->status === 'approved', 409, 'Pengajuan yang sudah disetujui tidak dapat diproses ulang.');
        $data = $request->validate([
            'status' => ['required', Rule::in(['revision', 'approved', 'rejected'])],
            'admin_note' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $application, $data) {
            $application->refresh();
            $application->status = $data['status'];
            $application->admin_note = $data['admin_note'];
            $application->reviewed_by = $request->user()->id;
            $application->reviewed_at = now();
            $application->save();

            if ($data['status'] === 'approved') {
                $user = $application->user;
                $merchant = Merchant::firstOrNew(['user_id' => $user->id]);
                $merchant->fill([
                    'name' => $application->store_name,
                    'owner_name' => $application->owner_name,
                    'phone' => $application->phone,
                    'address' => $application->address,
                    'opens_at' => $application->opens_at,
                    'closes_at' => $application->closes_at,
                    'latitude' => $application->latitude,
                    'longitude' => $application->longitude,
                    'image' => $application->logo,
                    'cover_image' => $application->cover_image,
                    'is_active' => true,
                ]);
                $merchant->save();

                foreach (($application->menus ?? []) as $menu) {
                    FoodProduct::firstOrCreate(
                        ['merchant_id' => $merchant->id, 'name' => $menu['name']],
                        [
                            'food_category_id' => $menu['food_category_id'],
                            'description' => $menu['description'] ?? null,
                            'price' => $menu['price'],
                            'image' => $menu['image'] ?? null,
                            'is_available' => true,
                        ]
                    );
                }

                // Akun menjadi akun pedagang khusus, bukan akun customer ganda.
                $user->forceFill(['role' => 'merchant', 'is_active' => true])->save();
            }
        });

        return response()->json(['message' => 'Status pengajuan berhasil diperbarui.', 'data' => $application->fresh()->load('user:id,name,email,phone')]);
    }
}
