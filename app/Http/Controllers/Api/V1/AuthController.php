<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $user = User::create($request->validated());
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(LoginRequest $request)
    {
        $guard = Auth::guard('web');

        if (! $guard->attempt($request->validated(), $request->boolean('remember'))) {
            return response()->json(['message' => 'Email atau password salah.'], 422);
        }
        if (! $guard->user()->is_active) {
            $guard->logout();
            return response()->json(['message' => 'Akun dinonaktifkan.'], 403);
        }
        $request->session()->regenerate();

        return new UserResource($guard->user());
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function me(Request $request)
    {
        return new UserResource($request->user());
    }
}
