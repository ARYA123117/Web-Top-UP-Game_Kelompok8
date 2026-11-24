<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class MidtransCheck extends Command
{
    protected $signature = 'suki:midtrans-check {order_id? : order_id Midtrans (default: pesanan terakhir)}';

    protected $description = 'Diagnosa koneksi Midtrans: cek key, akses API, dan status satu pesanan';

    public function handle(): int
    {
        $key = (string) config('suki.midtrans.server_key');
        $prod = (bool) config('suki.midtrans.is_production');
        $base = $prod ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        $this->line('Mode app      : '.config('suki.mode').' / UI '.config('suki.payment_ui'));
        $this->line('Lingkungan    : '.($prod ? 'PRODUCTION' : 'sandbox'));
        $this->line('Server key    : '.($key === '' ? '(KOSONG!)' : substr($key, 0, 10).'... ('.strlen($key).' karakter)'));
        $this->line('Client key    : '.(config('suki.midtrans.client_key') ? 'terisi' : '(KOSONG!)'));

        if ($key === '') {
            return self::FAILURE;
        }

        $client = Http::withBasicAuth($key, '')->withUserAgent('Mozilla/5.0 (compatible; SukiCell/1.0)')->acceptJson()->timeout(20);

        $orderId = $this->argument('order_id') ?: Order::query()->latest()->value('pay_ref') ?: Order::query()->latest()->value('invoice_no');
        $ids = array_filter([$orderId, 'TEST-TIDAK-ADA-123']);

        $tokens = array_filter(array_merge(
            [Order::query()->latest()->value('snap_token')],
            (array) ((Order::query()->latest()->first()?->pay_data ?? [])['snap_tokens'] ?? []),
        ));
        $snapHost = $prod ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';

        $ids = array_merge($tokens, $ids);

        foreach ($ids as $id) {
            $this->newLine();
            $this->info("GET {$snapHost}/snap/v1/transactions/{$id}/status  (host Snap)");

            try {
                $res = $client->get($snapHost.'/snap/v1/transactions/'.rawurlencode($id).'/status');
                $this->line('HTTP '.$res->status());
                $this->line(mb_substr(trim(strip_tags($res->body())), 0, 600));
            } catch (\Throwable $e) {
                $this->error('Gagal terhubung: '.$e->getMessage());
            }
        }

        foreach ($ids as $id) {
            $this->newLine();
            $this->info("GET {$base}/v2/{$id}/status");

            try {
                $res = $client->get($base.'/v2/'.rawurlencode($id).'/status');
                $this->line('HTTP '.$res->status());
                $this->line(mb_substr(trim(strip_tags($res->body())), 0, 600));
            } catch (\Throwable $e) {
                $this->error('Gagal terhubung: '.$e->getMessage());
            }
        }

        $this->newLine();
        $this->line('Arti: "TEST-TIDAK-ADA" harus membalas status_code 404 (itu normal, artinya key & akses OK).');
        $this->line('      401 = Server Key salah / tertukar. 403 = akses diblokir. Error SSL = sertifikat PHP (curl.cainfo) belum diatur.');

        return self::SUCCESS;
    }
}
