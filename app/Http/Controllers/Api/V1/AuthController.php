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
    /** Pendaftaran khusus pelanggan. Akun driver dibuat admin lewat panel. */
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
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
            'password' => Hash::make($data['password']), 'address' => $data['address'] ?? null,
            'role' => 'customer', 'is_active' => true,
        ])->save();

        return response()->json([
            'token' => $user->createToken('mobile')->plainTextToken,
            'user' => new UserResource($user),
        ], 201);
    }

    /** Login dengan email ATAU nomor HP. Dipakai aplikasi pelanggan dan aplikasi driver. */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['login'])->orWhere('phone', $data['login'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'Email/No. HP atau kata sandi salah.']);
        }
        if (! $user->is_active || ! in_array($user->role, ['customer', 'driver'], true)) {
            abort(403, 'Akun tidak aktif atau tidak dapat memakai aplikasi ini.');
        }
        if ($user->role === 'driver' && ! $user->driverProfile?->is_active) {
            abort(403, 'Profil driver belum aktif. Hubungi admin.');
        }

        return response()->json([
            'token' => $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken,
            'user' => new UserResource($user->load('driverProfile.vehicles')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('driverProfile.vehicles'));
    }

    public function update(Request $request): UserResource
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'phone' => ['sometimes', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);
        $user->forceFill($data)->save();

        return new UserResource($user->load('driverProfile.vehicles'));
    }
}
