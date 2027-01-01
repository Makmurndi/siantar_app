<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Pendaftaran khusus pelanggan.
     * Akun driver, admin, dan owner dibuat melalui panel admin.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $user = new User();

        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'address' => $data['address'] ?? null,
            'role' => 'customer',
            'is_active' => true,
        ])->save();

        return response()->json([
            'token' => $user->createToken('mobile')->plainTextToken,
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * Login menggunakan email atau nomor HP.
     *
     * Mendukung:
     * - customer
     * - driver
     * - admin
     * - owner
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['login'])
            ->orWhere('phone', $data['login'])
            ->first();

        if (
            ! $user ||
            ! Hash::check($data['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'login' => 'Email/No. HP atau kata sandi salah.',
            ]);
        }

        // Memeriksa status akun dan role.
        if (
            ! $user->is_active ||
            ! in_array(
                $user->role,
                ['customer', 'driver', 'merchant', 'admin', 'owner'],
                true
            )
        ) {
            abort(
                403,
                'Akun tidak aktif atau tidak memiliki akses aplikasi.'
            );
        }

        // Driver harus mempunyai profil yang aktif.
        if (
            $user->role === 'driver' &&
            ! $user->driverProfile?->is_active
        ) {
            abort(
                403,
                'Profil driver belum aktif. Hubungi admin.'
            );
        }

        // Memuat profil sesuai role.
        $user->load('driverProfile.vehicles', 'merchant');

        if ($user->role === 'merchant' && ! $user->merchant?->is_active) {
            abort(403, 'Toko Mitra belum aktif. Hubungi Admin.');
        }

        return response()->json([
            'token' => $user->createToken(
                $data['device_name'] ?? 'mobile'
            )->plainTextToken,

            'user' => new UserResource($user),
        ]);
    }

    /**
     * Logout dan menghapus token yang sedang digunakan.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()
            ->currentAccessToken()
            ->delete();

        return response()->json([
            'message' => 'Berhasil keluar.',
        ]);
    }

    /**
     * Mengambil profil pengguna yang sedang login.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource(
            $request->user()->load('driverProfile.vehicles', 'merchant')
        );
    }

    /**
     * Memperbarui profil pengguna.
     */
    public function update(Request $request): UserResource
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],

            'phone' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],

            'address' => [
                'sometimes',
                'nullable',
                'string',
                'max:500',
            ],
        ]);

        $user->forceFill($data)->save();

        return new UserResource(
            $user->load('driverProfile.vehicles', 'merchant')
        );
    }

    /** Login/daftar pelanggan memakai ID token Google. */
    public function google(Request $request): JsonResponse
    {
        $data = $request->validate(['id_token' => ['required', 'string']]);
        $res = \Illuminate\Support\Facades\Http::get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $data['id_token']]);
        $g = $res->json();

        abort_unless(
            $res->ok() && config('google.client_id')
                && ($g['aud'] ?? null) === config('google.client_id')
                && ($g['email_verified'] ?? null) === 'true',
            401,
            'Token Google tidak valid.'
        );

        $user = User::where('email', $g['email'])->first();

        if (! $user) {
            $user = new User();
            $user->forceFill([
                'name' => $g['name'] ?? $g['email'],
                'email' => $g['email'],
                'password' => Hash::make(\Illuminate\Support\Str::random(40)),
                'role' => 'customer',
                'is_active' => true,
            ])->save();
        }

        // Akun driver, admin, dan mitra tetap masuk dengan password.
        abort_unless($user->role === 'customer' && $user->is_active, 403, 'Akun ini tidak bisa masuk dengan Google.');

        return response()->json([
            'token' => $user->createToken('mobile')->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }
}
