<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        [$dari, $sampai, $data] = $this->siapkanData($request);

        return view('laporan.index', array_merge($data, compact('dari', 'sampai')));
    }

    public function export(Request $request)
    {
        [$dari, $sampai, $data] = $this->siapkanData($request);

        $namaFile = 'laporan-sinar-mart-'.$dari.'-sampai-'.$sampai.'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN SINAR MART']);
            fputcsv($out, ['Ringkasan']);
            fputcsv($out, ['Total Omzet', $data['omzet']]);
            fputcsv($out, ['Jumlah Transaksi', $data['jumlahTransaksi']]);
            fputcsv($out, ['Laba Kotor', $data['labaKotor']]);
            fputcsv($out, ['Kerugian Retur', $data['kerugianRetur']]);
            fputcsv($out, []);

            fputcsv($out, ['Komposisi Metode Bayar']);
            fputcsv($out, ['Metode', 'Total', 'Jumlah Transaksi']);
            foreach ($data['komposisi'] as $metode => $baris) {
                fputcsv($out, [$metode, $baris['total'], $baris['jumlah']]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Laba Kotor per Barang']);
            fputcsv($out, ['Kode', 'Nama', 'Qty Terjual', 'Omzet', 'Laba Kotor']);
            foreach ($data['labaPerBarang'] as $baris) {
                fputcsv($out, [$baris->kode, $baris->nama, $baris->qty, $baris->omzet, $baris->laba]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Stok Menipis']);
            fputcsv($out, ['Kode', 'Nama', 'Stok', 'Stok Minimum']);
            foreach ($data['stokMenipis'] as $barang) {
                fputcsv($out, [$barang->kode, $barang->nama, $barang->stok, $barang->stok_minimum]);
            }

            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: string, 1: string, 2: array<string, mixed>}
     */
    private function siapkanData(Request $request): array
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        $dari = $request->filled('dari')
            ? Carbon::parse($request->query('dari'))->toDateString()
            : now()->startOfMonth()->toDateString();

        $sampai = $request->filled('sampai')
            ? Carbon::parse($request->query('sampai'))->toDateString()
            : now()->toDateString();

        $mulai = Carbon::parse($dari)->startOfDay();
        $akhir = Carbon::parse($sampai)->endOfDay();

        $dasar = Transaksi::whereBetween('waktu', [$mulai, $akhir])->where('status', 'lunas');

        $omzet = (float) (clone $dasar)->sum('total');
        $subtotal = (float) (clone $dasar)->sum('subtotal');
        $diskon = (float) (clone $dasar)->sum('diskon');
        $jumlahTransaksi = (clone $dasar)->count();

        $labaKotor = (float) DB::table('detail_transaksi as dt')
            ->join('transaksi as t', 't.id', '=', 'dt.transaksi_id')
            ->whereBetween('t.waktu', [$mulai, $akhir])
            ->where('t.status', 'lunas')
            ->selectRaw('COALESCE(SUM((dt.harga_satuan - dt.harga_beli) * dt.jumlah), 0) as laba')
            ->value('laba');

        $komposisiMentah = (clone $dasar)
            ->selectRaw('metode_bayar, COUNT(*) as jumlah, COALESCE(SUM(total), 0) as total')
            ->groupBy('metode_bayar')
            ->get()
            ->keyBy('metode_bayar');

        $komposisi = collect(['tunai', 'qris', 'transfer'])->mapWithKeys(function (string $metode) use ($komposisiMentah) {
            $baris = $komposisiMentah->get($metode);

            return [$metode => [
                'total' => (float) ($baris->total ?? 0),
                'jumlah' => (int) ($baris->jumlah ?? 0),
            ]];
        });

        $labaPerBarang = DB::table('detail_transaksi as dt')
            ->join('transaksi as t', 't.id', '=', 'dt.transaksi_id')
            ->join('barang as b', 'b.kode', '=', 'dt.kode_barang')
            ->whereBetween('t.waktu', [$mulai, $akhir])
            ->where('t.status', 'lunas')
            ->groupBy('b.kode', 'b.nama', 'b.satuan')
            ->selectRaw('b.kode, b.nama, b.satuan, SUM(dt.jumlah) as qty, SUM(dt.jumlah * dt.harga_satuan) as omzet, SUM((dt.harga_satuan - dt.harga_beli) * dt.jumlah) as laba')
            ->orderByDesc('laba')
            ->get();

        $terlaris = $labaPerBarang->sortByDesc('qty')->take(8)->values();

        $stokMenipis = Barang::stokMenipis()->orderByRaw('stok - stok_minimum')->get();

        $grafikHarian = DB::table('transaksi')
            ->whereBetween('waktu', [$mulai, $akhir])
            ->where('status', 'lunas')
            ->selectRaw('DATE(waktu) as tanggal, SUM(total) as total, COUNT(*) as jumlah')
            ->groupByRaw('DATE(waktu)')
            ->orderBy('tanggal')
            ->get();

        $kerugianRetur = (float) DB::table('retur as r')
            ->join('transaksi as t', 't.id', '=', 'r.transaksi_id')
            ->join('detail_transaksi as dt', function ($join) {
                $join->on('dt.transaksi_id', '=', 'r.transaksi_id')
                    ->on('dt.kode_barang', '=', 'r.kode_barang');
            })
            ->whereBetween('t.waktu', [$mulai, $akhir])
            ->where('r.status', 'disetujui')
            ->where('r.layak_jual', false)
            ->selectRaw('COALESCE(SUM(dt.harga_beli * r.jumlah), 0) as nilai')
            ->value('nilai');

        $transaksiTerakhir = (clone $dasar)->with('shift.kasir')->latest('waktu')->limit(10)->get();

        return [$dari, $sampai, [
            'omzet' => $omzet,
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'jumlahTransaksi' => $jumlahTransaksi,
            'rataRata' => $jumlahTransaksi > 0 ? $omzet / $jumlahTransaksi : 0,
            'labaKotor' => $labaKotor,
            'kerugianRetur' => $kerugianRetur,
            'komposisi' => $komposisi,
            'labaPerBarang' => $labaPerBarang,
            'terlaris' => $terlaris,
            'stokMenipis' => $stokMenipis,
            'grafikHarian' => $grafikHarian,
            'transaksiTerakhir' => $transaksiTerakhir,
        ]];
    }
}
