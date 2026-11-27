<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Support\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return new UserResource($request->user());
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        // Hanya name & email. Role tidak bisa diubah dari sini.
        $user->update($data);

        return new UserResource($user->fresh());
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $new = $request->file('photo')->store('avatars', 'public');

        ImageStore::delete($user->profile_image);
        $user->update(['profile_image' => $new]);

        return new UserResource($user->fresh());
    }

    public function removePhoto(Request $request)
    {
        $user = $request->user();

        ImageStore::delete($user->profile_image);
        $user->update(['profile_image' => null]);

        return new UserResource($user->fresh());
    }
}
