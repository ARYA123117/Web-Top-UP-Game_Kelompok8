<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class TrackController extends Controller
{
    public function index()
    {
        return view('track.index');
    }

    public function search(Request $request)
    {
        $data = $request->validate([
            'invoice' => ['required', 'string', 'max:40'],
        ], [
            'invoice.required' => 'Masukkan nomor invoice kamu.',
        ]);

        $invoice = strtoupper(trim($data['invoice']));

        if (! Order::query()->where('invoice_no', $invoice)->exists()) {
            return back()->withInput()->withErrors(['invoice' => 'Pesanan dengan nomor tersebut tidak ditemukan.']);
        }

        return redirect()->route('invoice.show', $invoice);
    }
}
