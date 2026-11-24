<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'values' => [
                'site_name' => Setting::get('site_name', config('suki.name')),
                'whatsapp' => Setting::get('whatsapp', config('suki.whatsapp')),
                'margin_percent' => Setting::get('margin_percent', 5),
                'price_rounding' => Setting::get('price_rounding', 100),
                'announcement' => Setting::get('announcement', ''),
                'maintenance' => Setting::get('maintenance', '0'),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:40'],
            'whatsapp' => ['required', 'string', 'regex:/^[0-9+\s\-]{9,20}$/'],
            'margin_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'price_rounding' => ['required', Rule::in(['1', '100', '500', '1000'])],
            'announcement' => ['nullable', 'string', 'max:200'],
        ], [
            'whatsapp.regex' => 'Nomor WhatsApp tidak valid, contoh: 6281234567890',
        ]);

        foreach ($data as $key => $value) {
            Setting::put($key, $value);
        }

        Setting::put('maintenance', $request->boolean('maintenance') ? '1' : '0');

        return back()->with('success', 'Pengaturan disimpan. Margin baru berlaku saat sinkron produk berikutnya.');
    }
}
