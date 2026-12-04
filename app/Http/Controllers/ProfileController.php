<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()->load('warehouse')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s()]{6,20}$/'],
        ]);
        $request->user()->update($data);          // hanya name & phone (mass assignment aman)
        ActivityLogger::log('profile.update', 'Memperbarui profil');
        return back()->with('success', 'Profil diperbarui.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
        ]);
        $request->user()->update(['password' => $request->input('password')]);   // cast "hashed"
        $request->session()->regenerate();
        ActivityLogger::log('profile.password', 'Mengganti password');
        return back()->with('success', 'Password berhasil diganti.');
    }
}
