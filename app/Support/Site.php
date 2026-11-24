<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Info situs yang dipakai di banyak tampilan ($site di Blade).
 * Dibuat "lazy" supaya database hanya disentuh saat dipakai.
 */
class Site
{
    public function name(): string
    {
        return (string) Setting::get('site_name', config('suki.name'));
    }

    public function whatsapp(): string
    {
        return preg_replace('/\D/', '', (string) Setting::get('whatsapp', config('suki.whatsapp')));
    }

    public function waLink(?string $text = null): string
    {
        $url = 'https://wa.me/'.$this->whatsapp();

        return $text ? $url.'?text='.rawurlencode($text) : $url;
    }

    public function announcement(): ?string
    {
        $text = trim((string) Setting::get('announcement', ''));

        return $text !== '' ? $text : null;
    }

    /** Mode manual: pesanan dikonfirmasi admin lewat WhatsApp (tanpa payment gateway). */
    public function manual(): bool
    {
        return config('suki.mode') === 'manual';
    }

    /** Mode auto: Midtrans + Digiflazz (item dikirim otomatis). */
    public function auto(): bool
    {
        return config('suki.mode') === 'auto';
    }

    public function maintenance(): bool
    {
        return Setting::get('maintenance', '0') === '1';
    }
}
