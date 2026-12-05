<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Models\Transaksi;
use Illuminate\Http\Request;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = auth()->user();
        $q = trim((string) $request->query('q'));

        $transaksi = Transaksi::with(['shift.kasir', 'details'])
            ->when($pengguna->isKasir(), fn ($query) => $query->whereHas(
                'shift',
                fn ($sub) => $sub->where('kasir_id', $pengguna->id)
            ))
            ->when($q !== '', fn ($query) => $query->where('no_transaksi', 'like', "%{$q}%"))
            ->when($request->filled('metode'), fn ($query) => $query->where('metode_bayar', $request->query('metode')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('dari'), fn ($query) => $query->whereDate('waktu', '>=', $request->query('dari')))
            ->when($request->filled('sampai'), fn ($query) => $query->whereDate('waktu', '<=', $request->query('sampai')))
            ->latest('waktu')
            ->paginate(12)
            ->withQueryString();

        return view('transaksi.index', compact('transaksi', 'q'));
    }

    public function show(Transaksi $transaksi)
    {
        $this->pastikanAkses($transaksi);
        $transaksi->load(['details.barang', 'shift.kasir', 'retur.barang', 'retur.penyetuju']);

        return view('transaksi.show', compact('transaksi'));
    }

    public function struk(Transaksi $transaksi)
    {
        $this->pastikanAkses($transaksi);
        $transaksi->load(['details.barang', 'shift.kasir']);

        return view('transaksi.struk', compact('transaksi'));
    }

    public function tandaiDuplikat(Request $request, Transaksi $transaksi)
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'alasan.required' => 'Alasan penandaan duplikat wajib diisi.',
        ]);

        if ($transaksi->status === 'diduga_duplikat') {
            return back()->withErrors(['alasan' => 'Transaksi ini sudah ditandai sebagai diduga duplikat.']);
        }

        $transaksi->update(['status' => 'diduga_duplikat']);

        JejakPerubahan::catat(
            'transaksi',
            'TANDAI_DUPLIKAT',
            'status=lunas',
            'status=diduga_duplikat',
            $data['alasan']
        );

        return back()->with('status', 'Transaksi ditandai sebagai diduga duplikat dan tercatat pada jejak perubahan.');
    }

    private function pastikanAkses(Transaksi $transaksi): void
    {
        $pengguna = auth()->user();

        if ($pengguna->isPemilik()) {
            return;
        }

        if ((int) $transaksi->shift?->kasir_id !== (int) $pengguna->id) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');
        }
    }
}
