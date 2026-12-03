<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function edit()
    {
        return view('admin.account', [
            'user' => Auth::user(),
            'maintenance' => Setting::get('maintenance', '0') === '1',
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'name' => ['required', 'string', 'max:60'],
            'new_password' => ['nullable', 'string', 'confirmed', Password::min(10)->letters()->numbers()],
        ], [
            'current_password.required' => 'Masukkan password kamu saat ini untuk konfirmasi.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak sama.',
            'new_password.min' => 'Password baru minimal 10 karakter.',
            'new_password.letters' => 'Password baru harus mengandung huruf.',
            'new_password.numbers' => 'Password baru harus mengandung angka.',
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini salah.']);
        }

        $user->name = $data['name'];
        if (! empty($data['new_password'])) {
            $user->password = Hash::make($data['new_password']);
        }
        $user->save();

        // sesi baru setelah kredensial berubah
        $request->session()->regenerate();

        return redirect()->route('admin.settings.edit')->with('status', 'Pengaturan akun disimpan.');
    }

    public function maintenance(Request $request)
    {
        $on = $request->boolean('maintenance');
        Setting::put('maintenance', $on ? '1' : '0');

        return redirect()->route('admin.settings.edit')->with(
            'status',
            $on ? 'Mode maintenance AKTIF: pembeli tidak bisa memesan sementara.' : 'Mode maintenance dimatikan: pemesanan dibuka kembali.'
        );
    }
}
