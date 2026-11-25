<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas toko
    |--------------------------------------------------------------------------
    | Nama & nomor WhatsApp bisa diubah juga dari Admin > Pengaturan.
    | Nilai di sini dipakai sebagai nilai awal (default).
    */
    'name' => env('SUKI_NAME', 'Suki Cell'),
    'whatsapp' => env('SUKI_WHATSAPP', '6281234567890'),

    /*
    |--------------------------------------------------------------------------
    | Akun admin awal (dibuat oleh `php artisan migrate --seed`)
    |--------------------------------------------------------------------------
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin Suki'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Mode pesanan
    |--------------------------------------------------------------------------
    | manual : pesanan dicatat, pelanggan dikirim ke WhatsApp admin, admin yang
    |          menandai dibayar/selesai. Tanpa Midtrans & Digiflazz (gratis).
    | semi   : bayar otomatis via Midtrans (sandbox gratis), item dikirim MANUAL
    |          oleh admin lalu ditandai selesai. Tanpa Digiflazz.
    | auto   : bayar otomatis via Midtrans + kirim item otomatis via Digiflazz.
    */
    'mode' => env('SUKI_MODE', 'manual'),
    // Mode semi: true = setelah dibayar, pengiriman item DISIMULASIKAN (pesanan langsung berstatus berhasil),
    // seperti toko sungguhan. Cocok untuk demo. false = admin menandai selesai secara manual.
    'demo_delivery' => (bool) env('SUKI_DEMO_DELIVERY', true),
    'manual_expiry_hours' => (int) env('SUKI_MANUAL_EXPIRY_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Cek nickname
    |--------------------------------------------------------------------------
    | provider: isan (gratis, tanpa key, bawaan) | kokinpay (butuh API key) | off
    | isan_url: ganti jika kamu men-deploy sendiri instance isan (Cloudflare Workers).
    */
    'nickname' => [
        'provider' => env('SUKI_NICK_PROVIDER', 'isan'),
        'isan_url' => env('ISAN_BASE_URL', 'https://api.isan.eu.org/nickname'),
    ],

    'kokinpay' => [
        'api_key' => env('KOKINPAY_API_KEY'),
        'endpoint' => env('KOKINPAY_ENDPOINT', 'https://api.kokinpay.com/v1/check-nickname'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pembayaran
    |--------------------------------------------------------------------------
    */
    // custom = tampilan bayar buatan sendiri (QRIS / Virtual Account, lewat Midtrans Core API)
    // snap   = popup bawaan Midtrans (lebih lengkap: kartu, e-wallet, dll, tapi tampilannya tidak bisa diubah)
    'payment_ui' => env('SUKI_PAYMENT_UI', 'custom'),

    // true = coba Midtrans Core API dulu (QR/VA tampil langsung). Banyak jaringan menolak host api.* (403),
    // jadi bawaannya false: semua metode memakai tampilan Snap yang ditanam di dalam popup.
    'core_api' => (bool) env('SUKI_CORE_API', false),

    'payment_expiry_minutes' => (int) env('SUKI_PAYMENT_EXPIRY', 60),

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Supplier top up (Digiflazz)
    |--------------------------------------------------------------------------
    */
    'digiflazz' => [
        'username' => env('DIGIFLAZZ_USERNAME'),
        'api_key' => env('DIGIFLAZZ_API_KEY'),
        'webhook_secret' => env('DIGIFLAZZ_WEBHOOK_SECRET'),
        'base_url' => env('DIGIFLAZZ_BASE_URL', 'https://api.digiflazz.com/v1'),
        // true = mode development (transaksi tidak benar-benar diproses supplier)
        'testing' => (bool) env('DIGIFLAZZ_TESTING', true),
    ],

];
