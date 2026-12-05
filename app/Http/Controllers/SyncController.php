<?php

namespace App\Http\Controllers;

use App\Services\PenjualanService;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function transaksi(Request $request, PenjualanService $service)
    {
        $data = $request->validate([
            'kunci_idempoten' => ['required', 'string', 'max:100'],
            'shift_id' => ['nullable', 'integer', 'exists:shift,id'],
            'waktu' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode' => ['required', 'string', 'exists:barang,kode'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'metode_bayar' => ['required', 'in:tunai,qris,transfer'],
            'nominal_bayar' => ['required', 'numeric', 'min:0'],
            'referensi_bayar' => ['nullable', 'string', 'max:100'],
        ], [
            'kunci_idempoten.required' => 'Kunci idempoten wajib dikirim untuk sinkronisasi offline.',
        ]);

        $hasil = $service->checkout($request->user(), $data);

        return response()->json([
            'message' => $hasil['created']
                ? 'Transaksi offline berhasil disinkronkan.'
                : 'Transaksi sudah ada. Sinkronisasi idempoten tidak membuat duplikasi.',
            'created' => $hasil['created'],
            'data' => [
                'id' => $hasil['transaksi']->id,
                'no_transaksi' => $hasil['transaksi']->no_transaksi,
                'total' => (float) $hasil['transaksi']->total,
                'status' => $hasil['transaksi']->status,
            ],
        ], $hasil['created'] ? 201 : 200);
    }
}
