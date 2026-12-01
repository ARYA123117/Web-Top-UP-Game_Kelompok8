<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const METHODS = [
        'qris' => 'QRIS', 'gopay' => 'GoPay', 'shopeepay' => 'ShopeePay', 'credit_card' => 'Kartu Kredit', 'card' => 'Kartu Kredit',
        'bca_va' => 'VA BCA', 'bni_va' => 'VA BNI', 'bri_va' => 'VA BRI', 'permata_va' => 'VA Permata',
        'echannel' => 'VA Mandiri', 'mandiri' => 'VA Mandiri', 'bank_transfer' => 'Transfer Bank (VA)',
        'bca' => 'VA BCA', 'bni' => 'VA BNI', 'bri' => 'VA BRI', 'permata' => 'VA Permata',
    ];

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $query = $this->query($from, $to);

        return view('admin.report.index', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'count' => (clone $query)->count(),
            'total' => (int) (clone $query)->where('status', '!=', Order::REFUNDED)->sum('total'),
            'preview' => (clone $query)->with('game')->orderByRaw('COALESCE(paid_at, created_at) desc')->limit(15)->get(),
            'methods' => self::METHODS,
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $base = 'laporan-topup-'.$from->format('Ymd').'-'.$to->format('Ymd');

        if ($request->input('format') === 'xls') {
            return $this->downloadExcel($from, $to, $base.'.xls');
        }

        $sep = $request->input('sep') === 'comma' ? ',' : ';';

        return response()->streamDownload(function () use ($from, $to, $sep) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['Tanggal', 'Jenis Game', 'Jenis Transaksi', 'Keterangan Top Up'], $sep);

            foreach ($this->rows($from, $to) as $row) {
                // Tanggal ditulis sebagai teks (="...") agar Excel tidak menampilkan ##### saat kolom sempit
                fputcsv($out, ['="'.$row[0].'"', $this->safe($row[1]), $this->safe($row[2]), $this->safe($row[3])], $sep);
            }

            fclose($out);
        }, $base.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Excel (.xls berbasis tabel HTML) dengan lebar kolom sudah diatur, jadi tanggal tidak jadi #####. */
    private function downloadExcel(Carbon $from, Carbon $to, string $name): StreamedResponse
    {
        return response()->streamDownload(function () use ($from, $to) {
            echo "\xEF\xBB\xBF<html xmlns:x=\"urn:schemas-microsoft-com:office:excel\"><head><meta charset=\"UTF-8\">"
                .'<style>td,th{font-family:Calibri,Arial;font-size:11pt;vertical-align:top;mso-number-format:"\@"}th{background:#6d28d9;color:#fff;font-weight:bold;text-align:left}</style></head><body>'
                .'<table border="1" cellspacing="0" cellpadding="4">'
                .'<col width="150"><col width="170"><col width="170"><col width="520">'
                .'<tr><th>Tanggal</th><th>Jenis Game</th><th>Jenis Transaksi</th><th>Keterangan Top Up</th></tr>';

            foreach ($this->rows($from, $to) as $row) {
                echo '<tr>'.implode('', array_map(fn ($v) => '<td>'.e($v).'</td>', $row)).'</tr>';
            }

            echo '</table></body></html>';
        }, $name, ['Content-Type' => 'application/vnd.ms-excel; charset=UTF-8']);
    }

    /** @return \Generator<array{0:string,1:string,2:string,3:string}> */
    private function rows(Carbon $from, Carbon $to): \Generator
    {
        foreach ($this->query($from, $to)->orderByRaw('COALESCE(paid_at, created_at) asc')->cursor() as $o) {
            $when = $o->paid_at ?? $o->created_at;

            yield [
                $when->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                (string) $o->game_name,
                $this->method($o),
                $o->product_name.' | ID '.$o->customer_no
                    .' | Rp'.number_format($o->total, 0, ',', '.')
                    .' | '.$o->invoice_no.' | '.$o->label(),
            ];
        }
    }

    private function range(Request $request): array
    {
        $parse = function (?string $v, Carbon $default) {
            try {
                return $v ? Carbon::parse($v) : $default;
            } catch (\Throwable) {
                return $default;
            }
        };

        $from = $parse($request->input('from'), now()->startOfMonth())->startOfDay();
        $to = $parse($request->input('to'), now()->endOfMonth())->endOfDay();

        return $to->lt($from) ? [$to->copy()->startOfDay(), $from->copy()->endOfDay()] : [$from, $to];
    }

    /** Transaksi yang sudah dibayar (termasuk yang kemudian di-refund), berdasarkan tanggal bayar. */
    private function query(Carbon $from, Carbon $to)
    {
        return Order::query()
            ->whereNotNull('paid_at')
            ->whereIn('status', [Order::PAID, Order::PROCESSING, Order::SUCCESS, Order::REFUNDED])
            ->whereBetween('paid_at', [$from, $to]);
    }

    private function method(Order $o): string
    {
        $key = strtolower((string) ($o->pay_method ?: $o->payment_type));

        return self::METHODS[$key] ?? ($key !== '' ? strtoupper($key) : 'Midtrans');
    }

    /** Cegah rumus Excel (CSV injection) dari teks yang diketik pengguna. */
    private function safe(?string $v): string
    {
        $v = (string) $v;

        return $v !== '' && str_contains('=+-@', $v[0]) ? "'".$v : $v;
    }
}
