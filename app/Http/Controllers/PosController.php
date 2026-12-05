<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Services\PenjualanService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index()
    {
        $shift = auth()->user()->shiftAktif();

        if (! $shift) {
            return redirect()->route('shift.buka')
                ->with('status', 'Buka shift terlebih dahulu sebelum memulai transaksi penjualan.');
        }

        $produkAwal = Barang::aktif()
            ->where('stok', '>', 0)
            ->orderBy('nama')
            ->limit(12)
            ->get();

        return view('pos.index', compact('shift', 'produkAwal'));
    }

    public function cari(Request $request)
    {
        $q = trim((string) $request->query('q'));

        if ($q === '') {
            return response()->json(['data' => []]);
        }

        $barang = Barang::aktif()
            ->where(function ($query) use ($q) {
                $query->where('kode', 'like', "%{$q}%")
                    ->orWhere('nama', 'like', "%{$q}%");
            })
            ->orderByRaw('CASE WHEN kode = ? THEN 0 ELSE 1 END', [$q])
            ->orderBy('nama')
            ->limit(15)
            ->get()
            ->map(fn (Barang $item) => [
                'kode' => $item->kode,
                'nama' => $item->nama,
                'kategori' => $item->kategori,
                'satuan' => $item->satuan,
                'harga_jual' => (float) $item->harga_jual,
                'stok' => (int) $item->stok,
            ]);

        return response()->json(['data' => $barang]);
    }

    public function checkout(Request $request, PenjualanService $service)
    {
        $shift = auth()->user()->shiftAktif();

        if (! $shift) {
            return redirect()->route('shift.buka')
                ->withErrors(['shift' => 'Shift kasir belum dibuka.']);
        }

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode' => ['required', 'string', 'exists:barang,kode'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'metode_bayar' => ['required', 'in:tunai,qris,transfer'],
            'nominal_bayar' => ['required', 'numeric', 'min:0'],
            'referensi_bayar' => ['nullable', 'string', 'max:100'],
            'diskon_manual' => ['nullable', 'numeric', 'min:0'],
            'kunci_idempoten' => ['nullable', 'string', 'max:100'],
        ], [
            'items.required' => 'Keranjang belanja masih kosong.',
            'items.*.jumlah.min' => 'Jumlah barang minimal 1.',
        ]);

        $data['shift_id'] = $shift->id;

        $hasil = $service->checkout(auth()->user(), $data);

        if (! $hasil['created']) {
            return redirect()->route('transaksi.struk', $hasil['transaksi'])
                ->with('status', 'Transaksi sudah tersimpan sebelumnya (idempotensi). Tidak ada duplikasi data.');
        }

        return redirect()->route('transaksi.struk', $hasil['transaksi'])
            ->with('sukses_bayar', 'Pembayaran berhasil. Stok telah diperbarui dan struk siap dicetak.');
    }
}
