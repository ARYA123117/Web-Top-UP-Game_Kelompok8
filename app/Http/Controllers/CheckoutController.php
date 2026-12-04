<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\NicknameService;
use App\Services\OrderService;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class CheckoutController extends Controller
{
    public function store(Request $request, Game $game, OrderService $orders, Site $site, NicknameService $nick)
    {
        abort_unless($game->is_active, 404);

        if ($site->maintenance()) {
            return back()->withInput()->withErrors(['checkout' => 'Toko sedang maintenance. Silakan coba lagi beberapa saat lagi.']);
        }

        $zoneRules = ['string', 'max:30', 'regex:/^[A-Za-z0-9_\-]+$/'];
        $zoneRules[] = $game->needsZone() ? 'required' : 'nullable';
        if ($game->needsZone() && $game->zone_options) {
            $zoneRules[] = Rule::in(array_keys($game->zone_options));
        }

        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'account_id' => $game->idIsEmail()
                ? ['required', 'string', 'email:rfc', 'max:120']
                : ['required', 'string', 'max:40', 'regex:/^[\p{L}\p{N}_\-\.# ]+$/u'],
            'zone_id' => $zoneRules,
            'contact_whatsapp' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            'contact_email' => ['nullable', 'email', 'max:120'],
        ], [
            'product_id.required' => 'Pilih nominal top up terlebih dahulu.',
            'account_id.required' => 'Masukkan '.$game->id_label.' kamu.',
            'account_id.email' => 'Format email tidak valid, contoh: nama@gmail.com',
            'account_id.regex' => $game->id_label.' hanya boleh berisi huruf, angka, spasi, dan tanda - _ . #',
            'zone_id.required' => 'Lengkapi '.($game->zone_label ?: 'Zone').' kamu.',
            'zone_id.in' => 'Pilihan '.($game->zone_label ?: 'Zone').' tidak valid.',
            'zone_id.regex' => ($game->zone_label ?: 'Zone').' tidak valid.',
            'contact_whatsapp.required' => 'Nomor WhatsApp wajib diisi untuk bantuan jika ada kendala.',
            'contact_whatsapp.regex' => 'Format nomor WhatsApp tidak valid, contoh: 081234567890.',
            'contact_email.email' => 'Format email tidak valid.',
        ]);

        $product = $game->products()->sellable()->find($data['product_id']);

        if (! $product) {
            return back()->withInput()->withErrors(['product_id' => 'Produk tidak tersedia, pilih nominal lain.']);
        }

        // Cek nickname ke KokinPay (jika aktif). ID yang pasti salah ditolak;
        // jika layanan cek sedang bermasalah, pesanan tetap boleh lanjut tanpa nickname.
        $zone = $game->needsZone() ? ($data['zone_id'] ?? null) : null;
        $nickname = null;

        if ($nick->enabled($game)) {
            $check = $nick->check($game, $data['account_id'], $zone);

            if ($check['result'] === NicknameService::FOUND) {
                $nickname = $check['nickname'];
            } elseif ($check['result'] === NicknameService::NOT_FOUND) {
                return back()->withInput()->withErrors(['account_id' => $check['message']]);
            }
        }

        // Normalisasi nomor WA ke format 62xxxxxxxx
        $wa = preg_replace('/\D/', '', $data['contact_whatsapp']);
        $wa = str_starts_with($wa, '0') ? '62'.substr($wa, 1) : $wa;

        try {
            $order = $orders->create($game, $product, [
                'account_id' => $data['account_id'],
                'zone_id' => $zone,
                'nickname' => $nickname,
                'contact_whatsapp' => $wa,
                'contact_email' => $data['contact_email'] ?? null,
            ]);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors([
                'checkout' => 'Pembayaran belum bisa dibuat saat ini. Silakan coba lagi sebentar lagi.',
            ]);
        }

        return redirect()->route('invoice.show', ['invoice' => $order->invoice_no] + ($site->manual() ? [] : ['pay' => 1]));
    }
}
