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

    public function download(Request $request)
    {
        [$from, $to] = $this->range($request);
        $base = 'laporan-topup-'.$from->format('Ymd').'-'.$to->format('Ymd');

        if (class_exists(\ZipArchive::class)) {
            return $this->downloadXlsx($from, $to, $base.'.xlsx');
        }

        return $this->downloadHtmlExcel($from, $to, $base.'.xls'); // cadangan jika ekstensi zip PHP mati
    }

    /** File .xlsx asli: lebar kolom sudah diatur, header tebal berwarna, baris pertama dibekukan. */
    private function downloadXlsx(Carbon $from, Carbon $to, string $name)
    {
        $esc = fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $cell = fn (string $ref, $v, int $style = 0) => '<c r="'.$ref.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'.$esc($v).'</t></is></c>';

        $head = ['Tanggal', 'Jenis Game', 'Jenis Transaksi', 'Keterangan Top Up'];
        $cols = ['A', 'B', 'C', 'D'];
        $rows = '<row r="1" ht="22" customHeight="1">';
        foreach ($head as $i => $h) {
            $rows .= $cell($cols[$i].'1', $h, 1);
        }
        $rows .= '</row>';

        $n = 1;
        foreach ($this->rows($from, $to) as $row) {
            $n++;
            $rows .= '<row r="'.$n.'">';
            foreach ($row as $i => $v) {
                $rows .= $cell($cols[$i].$n, $v, 2);
            }
            $rows .= '</row>';
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<cols><col min="1" max="1" width="19" customWidth="1"/><col min="2" max="2" width="24" customWidth="1"/><col min="3" max="3" width="20" customWidth="1"/><col min="4" max="4" width="85" customWidth="1"/></cols>'
            .'<sheetData>'.$rows.'</sheetData>'
            .'<autoFilter ref="A1:D'.max($n, 1).'"/></worksheet>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF6D28D9"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFD4D4D8"/></left><right style="thin"><color rgb="FFD4D4D8"/></right><top style="thin"><color rgb="FFD4D4D8"/></top><bottom style="thin"><color rgb="FFD4D4D8"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml' => $sheet,
            'xl/styles.xml' => $styles,
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'lap');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE | \ZipArchive::CREATE);
        foreach ($files as $path => $xml) {
            $zip->addFromString($path, $xml);
        }
        $zip->close();

        return response()->download($tmp, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** Cadangan: tabel HTML yang dibuka Excel dengan lebar kolom teratur. */
    private function downloadHtmlExcel(Carbon $from, Carbon $to, string $name): StreamedResponse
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
