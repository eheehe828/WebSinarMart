<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Penerimaan;
use App\Models\PurchaseOrder;
use App\Models\Retur;
use App\Models\ReturPemasok;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\ShiftService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(ShiftService $shiftService)
    {
        $pengguna = auth()->user();

        return match ($pengguna->peran) {
            'pemilik' => $this->dashboardPemilik($shiftService),
            'admin_gudang' => $this->dashboardAdmin(),
            'kasir' => $this->dashboardKasir($shiftService),
            'pemasok' => $this->dashboardPemasok(),
            default => abort(403),
        };
    }

    private function dashboardPemilik(ShiftService $shiftService)
    {
        $hariIni = now()->toDateString();

        $transaksiHariIni = Transaksi::whereDate('waktu', $hariIni)->where('status', 'lunas');
        $penjualanHariIni = (float) $transaksiHariIni->sum('total');
        $jumlahTransaksi = (clone $transaksiHariIni)->count();

        $labaKotor = (float) DB::table('detail_transaksi as dt')
            ->join('transaksi as t', 't.id', '=', 'dt.transaksi_id')
            ->whereDate('t.waktu', $hariIni)
            ->where('t.status', 'lunas')
            ->selectRaw('COALESCE(SUM((dt.harga_satuan - dt.harga_beli) * dt.jumlah), 0) as laba')
            ->value('laba');

        $terlaris = DB::table('detail_transaksi as dt')
            ->join('transaksi as t', 't.id', '=', 'dt.transaksi_id')
            ->join('barang as b', 'b.kode', '=', 'dt.kode_barang')
            ->where('t.status', 'lunas')
            ->whereDate('t.waktu', '>=', now()->subDays(30)->toDateString())
            ->groupBy('b.kode', 'b.nama')
            ->selectRaw('b.kode, b.nama, SUM(dt.jumlah) as qty, SUM(dt.jumlah * dt.harga_satuan) as omzet')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        $stokMenipis = Barang::stokMenipis()->orderByRaw('stok - stok_minimum')->limit(8)->get();
        $penerimaanMenunggu = Penerimaan::with('pemasok')
            ->where('status_verifikasi', 'menunggu')
            ->latest('tanggal')
            ->limit(5)
            ->get();
        $returMenunggu = Retur::with(['barang', 'transaksi'])
            ->where('status', 'menunggu')
            ->latest('id')
            ->limit(5)
            ->get();
        $duplikat = Transaksi::with('shift.kasir')
            ->where('status', 'diduga_duplikat')
            ->latest('waktu')
            ->limit(5)
            ->get();
        $shiftTerbuka = Shift::with('kasir')->whereNull('waktu_tutup')->where('terkunci', false)->get();
        $shiftTerakhir = Shift::with('kasir')->whereNotNull('waktu_tutup')->latest('waktu_tutup')->first();
        $ringkasanShiftTerakhir = $shiftTerakhir ? $shiftService->ringkasan($shiftTerakhir) : null;

        $grafik = collect(range(6, 0))->map(function (int $mundur) {
            $tanggal = now()->subDays($mundur);

            return [
                'label' => $tanggal->translatedFormat('d M'),
                'total' => (float) Transaksi::whereDate('waktu', $tanggal->toDateString())
                    ->where('status', 'lunas')
                    ->sum('total'),
            ];
        });

        return view('dashboard.pemilik', compact(
            'penjualanHariIni',
            'jumlahTransaksi',
            'labaKotor',
            'terlaris',
            'stokMenipis',
            'penerimaanMenunggu',
            'returMenunggu',
            'duplikat',
            'shiftTerbuka',
            'shiftTerakhir',
            'ringkasanShiftTerakhir',
            'grafik',
        ));
    }

    private function dashboardAdmin()
    {
        $stokMenipis = Barang::stokMenipis()->orderByRaw('stok - stok_minimum')->limit(10)->get();
        $totalBarang = Barang::count();
        $totalAktif = Barang::where('aktif', true)->count();
        $penerimaanMenunggu = Penerimaan::with('pemasok')
            ->where('status_verifikasi', 'menunggu')
            ->latest('tanggal')
            ->limit(8)
            ->get();
        $poAktif = \App\Models\PurchaseOrder::with(['pemasok', 'details'])
            ->where('status', 'menunggu_penerimaan')
            ->latest('tanggal')
            ->limit(8)
            ->get();

        return view('dashboard.admin', compact(
            'stokMenipis',
            'totalBarang',
            'totalAktif',
            'penerimaanMenunggu',
            'poAktif',
        ));
    }

    private function dashboardPemasok()
    {
        $pemasokId = auth()->user()->pemasok_id;
        abort_if(! $pemasokId, 403, 'Akses Ditolak: akun pemasok belum terhubung ke data pemasok.');

        $poTerbaru = PurchaseOrder::with(['details'])
            ->where('pemasok_id', $pemasokId)
            ->latest('tanggal')
            ->latest('id')
            ->limit(6)
            ->get();

        $penerimaan = Penerimaan::with(['details'])
            ->where('pemasok_id', $pemasokId)
            ->latest('tanggal')
            ->latest('id')
            ->limit(6)
            ->get();

        $klaim = ReturPemasok::with(['barang', 'penerimaan'])
            ->whereHas('penerimaan', fn ($query) => $query->where('pemasok_id', $pemasokId))
            ->latest('id')
            ->limit(6)
            ->get();

        return view('dashboard.pemasok', [
            'pemasok' => auth()->user()->pemasok,
            'poTerbaru' => $poTerbaru,
            'penerimaan' => $penerimaan,
            'klaim' => $klaim,
            'totalPo' => PurchaseOrder::where('pemasok_id', $pemasokId)->count(),
            'poMenunggu' => PurchaseOrder::where('pemasok_id', $pemasokId)->where('status', 'menunggu_penerimaan')->count(),
            'penerimaanMenunggu' => Penerimaan::where('pemasok_id', $pemasokId)->where('status_verifikasi', 'menunggu')->count(),
            'klaimTerbuka' => ReturPemasok::whereHas('penerimaan', fn ($query) => $query->where('pemasok_id', $pemasokId))
                ->whereIn('status', ['menunggu', 'diklaim'])
                ->count(),
        ]);
    }

    private function dashboardKasir(ShiftService $shiftService)
    {
        $shiftAktif = auth()->user()->shiftAktif();
        $ringkasan = $shiftAktif ? $shiftService->ringkasan($shiftAktif) : null;

        $transaksiHariIni = Transaksi::whereDate('waktu', now()->toDateString())
            ->where('status', 'lunas')
            ->whereHas('shift', fn ($q) => $q->where('kasir_id', auth()->id()));

        return view('dashboard.kasir', [
            'shiftAktif' => $shiftAktif,
            'ringkasan' => $ringkasan,
            'jumlahTransaksiHariIni' => (clone $transaksiHariIni)->count(),
            'penjualanHariIni' => (float) (clone $transaksiHariIni)->sum('total'),
            'transaksiTerakhir' => Transaksi::with(['shift.kasir'])
                ->whereHas('shift', fn ($q) => $q->where('kasir_id', auth()->id()))
                ->latest('waktu')
                ->limit(8)
                ->get(),
        ]);
    }
}
