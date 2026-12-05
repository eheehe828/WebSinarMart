<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $hanyaMenipis = $request->query('menipis', '1') === '1';

        $barang = Barang::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(fn ($sub) => $sub->where('nama', 'like', "%{$q}%")
                    ->orWhere('kode', 'like', "%{$q}%"));
            })
            ->when($hanyaMenipis, fn ($query) => $query->stokMenipis())
            ->orderByRaw('(stok - stok_minimum) asc')
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $jumlahMenipis = Barang::stokMenipis()->count();

        // Barang yang sudah difakturkan pemasok tetapi belum diverifikasi Pemilik
        // ditandai "dalam penerimaan" agar tidak dipesan ulang (Activity D3.2).
        $dalamPenerimaan = DB::table('detail_penerimaan as dp')
            ->join('penerimaan as p', 'p.id', '=', 'dp.penerimaan_id')
            ->where('p.status_verifikasi', 'menunggu')
            ->selectRaw('dp.kode_barang, SUM(dp.jumlah_faktur) as total')
            ->groupBy('dp.kode_barang')
            ->pluck('total', 'kode_barang');

        return view('stok.index', compact('barang', 'q', 'hanyaMenipis', 'jumlahMenipis', 'dalamPenerimaan'));
    }
}
