<?php

namespace App\Services;

use App\Models\Shift;
use App\Models\Transaksi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    /**
     * Rekap shift berdasarkan data transaksi yang tersimpan.
     *
     * @return array<string, mixed>
     */
    public function ringkasan(Shift $shift): array
    {
        $transaksi = Transaksi::with('details')
            ->where('shift_id', $shift->id)
            ->orderBy('waktu')
            ->get();

        $perMetode = $transaksi->groupBy('metode_bayar')->map(
            fn (Collection $items) => (float) $items->sum('total')
        );

        $penjualanTunai = (float) ($perMetode['tunai'] ?? 0);
        $penjualanQris = (float) ($perMetode['qris'] ?? 0);
        $penjualanTransfer = (float) ($perMetode['transfer'] ?? 0);
        $totalPenjualan = (float) $transaksi->sum('total');

        $pengeluaran = $shift->pengeluaran()->sum('jumlah');

        // Retur tunai yang sudah disetujui pada shift ini mengurangi uang laci.
        // Nilai diambil dari harga jual saat transaksi (snapshot detail_transaksi).
        $returTunai = (float) DB::table('retur as r')
            ->join('transaksi as t', 't.id', '=', 'r.transaksi_id')
            ->join('detail_transaksi as dt', function ($join) {
                $join->on('dt.transaksi_id', '=', 'r.transaksi_id')
                    ->on('dt.kode_barang', '=', 'r.kode_barang');
            })
            ->where('t.shift_id', $shift->id)
            ->where('r.status', 'disetujui')
            ->where('r.tindakan', 'uang_kembali')
            ->selectRaw('COALESCE(SUM(dt.harga_satuan * r.jumlah), 0) as nilai')
            ->value('nilai');

        $totalKoreksi = (float) $shift->koreksi()->sum('nilai_koreksi');
        $uangSeharusnya = (float) $shift->modal_awal + $penjualanTunai - $returTunai - (float) $pengeluaran + $totalKoreksi;

        return [
            'transaksi' => $transaksi,
            'jumlah_transaksi' => $transaksi->count(),
            'penjualan_tunai' => $penjualanTunai,
            'penjualan_qris' => $penjualanQris,
            'penjualan_transfer' => $penjualanTransfer,
            'total_penjualan' => $totalPenjualan,
            'pengeluaran' => (float) $pengeluaran,
            'retur_tunai' => $returTunai,
            'total_koreksi' => $totalKoreksi,
            'uang_seharusnya' => $uangSeharusnya,
            'uang_fisik' => $shift->uang_fisik !== null ? (float) $shift->uang_fisik : null,
            'selisih' => $shift->uang_fisik !== null
                ? round((float) $shift->uang_fisik - $uangSeharusnya, 2)
                : null,
            'jumlah_duplikat' => $transaksi->where('status', 'diduga_duplikat')->count(),
        ];
    }
}
