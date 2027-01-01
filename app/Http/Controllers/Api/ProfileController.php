<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $u = $request->user();

        return response()->json([
            'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone,
            'photo_url' => $u->photo_url,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);
        unset($data['photo']);

        $old = $user->photo_path;
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('profile-photos', 'public');
        }
        $user->forceFill($data)->save();
        if ($old && $old !== $user->photo_path) {
            Storage::disk('public')->delete($old);
        }

        return $this->show($request);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:sanctum'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();

        return response()->json(['message' => 'Password diganti.']);
    }

    public function photo(string $file)
    {
        $path = 'profile-photos/'.basename($file);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }
}
