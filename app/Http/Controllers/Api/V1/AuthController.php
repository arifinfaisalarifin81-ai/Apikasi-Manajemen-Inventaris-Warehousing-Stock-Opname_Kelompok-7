<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'], 'password' => ['required', 'string', 'max:100'],
            'device_name' => ['nullable', 'string', 'max:60'],
        ]);
        $user = User::with('warehouse')->where('email', $data['email'])->first();

        // Pesan seragam: tidak membocorkan apakah akun ada
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'Kredensial tidak valid.']);
        }

        // Token Sanctum: abilities sesuai role, kedaluwarsa 12 jam
        $token = $user->createToken($data['device_name'] ?? 'api', ["role:{$user->roleSlug()}"], now()->addHours(12));
        ActivityLogger::log('api.login', 'Login via API', null, $user->id);

        return response()->json(['token' => $token->plainTextToken, 'token_type' => 'Bearer', 'user' => $this->userData($user)]);
    }

    public function me(Request $request)
    {
        return response()->json($this->userData($request->user()->load('warehouse')));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logout berhasil.']);
    }

    private function userData(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->roleSlug(),
            'permissions' => $u->getAllPermissions()->pluck('name'),
            'warehouse' => $u->warehouse ? ['id' => $u->warehouse->id, 'code' => $u->warehouse->code, 'name' => $u->warehouse->name] : null];
    }
}
