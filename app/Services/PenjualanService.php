<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenjualanService
{
    /**
     * Menyimpan transaksi penjualan beserta detail, pemotongan stok, dan
     * pemeriksaan idempotensi. Mengembalikan [transaksi, created].
     *
     * @return array{transaksi: Transaksi, created: bool}
     */
    public function checkout(Pengguna $pengguna, array $data): array
    {
        $kunci = trim((string) ($data['kunci_idempoten'] ?? '')) ?: null;

        if ($kunci) {
            $existing = Transaksi::where('kunci_idempoten', $kunci)->first();
            if ($existing) {
                return ['transaksi' => $existing->load('details'), 'created' => false];
            }
        }

        $items = collect($data['items'] ?? [])
            ->map(fn ($item) => [
                'kode' => (string) ($item['kode'] ?? $item['kode_barang'] ?? ''),
                'jumlah' => (int) ($item['jumlah'] ?? 0),
            ])
            ->filter(fn ($item) => $item['kode'] !== '' && $item['jumlah'] > 0)
            ->values();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Keranjang belanja masih kosong.']);
        }

        $metode = (string) ($data['metode_bayar'] ?? 'tunai');
        if (! in_array($metode, ['tunai', 'qris', 'transfer'], true)) {
            throw ValidationException::withMessages(['metode_bayar' => 'Metode pembayaran tidak valid.']);
        }

        $waktu = isset($data['waktu']) ? Carbon::parse($data['waktu']) : now();
        $referensi = trim((string) ($data['referensi_bayar'] ?? '')) ?: null;

        if ($metode !== 'tunai' && ! $referensi) {
            throw ValidationException::withMessages([
                'referensi_bayar' => 'Nomor referensi pembayaran non-tunai wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($pengguna, $data, $items, $metode, $waktu, $referensi, $kunci) {
            // Idempotensi diperiksa kembali di dalam transaksi untuk menangani
            // dua permintaan yang datang hampir bersamaan.
            if ($kunci) {
                $existing = Transaksi::where('kunci_idempoten', $kunci)->lockForUpdate()->first();
                if ($existing) {
                    return ['transaksi' => $existing->load('details'), 'created' => false];
                }
            }

            $shift = isset($data['shift_id'])
                ? Shift::whereKey($data['shift_id'])->lockForUpdate()->first()
                : $pengguna->shiftAktif();

            if (! $shift || ! $shift->isAktif()) {
                throw ValidationException::withMessages([
                    'shift' => 'Shift kasir belum dibuka atau sudah ditutup.',
                ]);
            }

            if ($pengguna->isKasir() && (int) $shift->kasir_id !== (int) $pengguna->id) {
                throw ValidationException::withMessages(['shift' => 'Shift bukan milik kasir yang sedang login.']);
            }

            $barang = Barang::whereIn('kode', $items->pluck('kode'))
                ->lockForUpdate()
                ->get()
                ->keyBy('kode');

            $subtotal = 0.0;
            $baris = [];

            foreach ($items as $item) {
                /** @var Barang|null $produk */
                $produk = $barang->get($item['kode']);

                if (! $produk || ! $produk->aktif) {
                    throw ValidationException::withMessages([
                        'items' => "Barang {$item['kode']} tidak ditemukan atau sudah nonaktif.",
                    ]);
                }

                if ($item['jumlah'] > $produk->stok) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Jumlah melebihi stok yang tersedia',
                    ]);
                }

                $harga = (float) $produk->harga_jual;
                $subtotal += $harga * $item['jumlah'];

                $baris[] = [
                    'kode_barang' => $produk->kode,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $harga,
                    'harga_beli' => (float) $produk->harga_beli,
                ];
            }

            $diskonOtomatis = $subtotal > 100000 ? round($subtotal * 0.05, 2) : 0.0;
            $diskonManual = 0.0;

            if ($pengguna->isPemilik() && isset($data['diskon_manual'])) {
                $diskonManual = max(0, (float) $data['diskon_manual']);
                if ($diskonManual > $subtotal - $diskonOtomatis) {
                    throw ValidationException::withMessages(['diskon_manual' => 'Diskon manual melebihi nilai belanja.']);
                }
            }

            $diskon = $diskonOtomatis + $diskonManual;
            $total = round($subtotal - $diskon, 2);
            $nominal = (float) ($data['nominal_bayar'] ?? 0);

            if ($nominal < $total) {
                throw ValidationException::withMessages([
                    'nominal_bayar' => $metode === 'tunai'
                        ? 'Nominal tunai kurang dari total tagihan.'
                        : 'Nominal pembayaran kurang dari total tagihan.',
                ]);
            }

            $kembalian = round($nominal - $total, 2);

            $duplikat = $this->cariDuplikat($shift->id, $waktu, $total, $baris);

            $transaksi = Transaksi::create([
                'no_transaksi' => NumberGenerator::harian('transaksi', 'no_transaksi', 'TRX', $waktu),
                'kunci_idempoten' => $kunci,
                'shift_id' => $shift->id,
                'waktu' => $waktu,
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total' => $total,
                'metode_bayar' => $metode,
                'nominal_bayar' => $nominal,
                'kembalian' => $kembalian,
                'referensi_bayar' => $referensi,
                'status' => $duplikat ? 'diduga_duplikat' : 'lunas',
            ]);

            foreach ($baris as $barisItem) {
                // Trigger database tg_detail_transaksi_ai yang mengurangi stok
                // barang secara atomik, sekaligus menjaga stok tidak negatif.
                $transaksi->details()->create($barisItem);
            }

            if ($duplikat) {
                // Menurut Bukti Kejadian 2, kedua transaksi yang rinciannya
                // hampir sama ditandai "diduga duplikat" agar Pemilik meninjau
                // keduanya. Trigger DB mengizinkan lunas -> diduga_duplikat.
                $duplikat->update(['status' => 'diduga_duplikat']);

                JejakPerubahan::catat(
                    'transaksi',
                    'TANDAI_DUPLIKAT_OTOMATIS',
                    "transaksi_id={$duplikat->id}",
                    "transaksi_id={$transaksi->id}",
                    'Rincian, total, shift, dan waktu transaksi berdekatan (≤ 2 menit) sehingga sistem menandai kedua transaksi sebagai diduga duplikat.'
                );
            }

            return ['transaksi' => $transaksi->fresh(['details.barang', 'shift.kasir']), 'created' => true];
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $baris
     */
    private function cariDuplikat(int $shiftId, Carbon $waktu, float $total, array $baris): ?Transaksi
    {
        $kandidat = Transaksi::with('details')
            ->where('shift_id', $shiftId)
            ->where('status', 'lunas')
            ->whereBetween('waktu', [$waktu->copy()->subMinutes(2), $waktu->copy()->addMinutes(2)])
            ->where('total', $total)
            ->get();

        $tanda = collect($baris)
            ->map(fn ($item) => $item['kode_barang'].':'.$item['jumlah'])
            ->sort()
            ->values()
            ->all();

        return $kandidat->first(function (Transaksi $transaksi) use ($tanda) {
            $tandaKandidat = $transaksi->details
                ->map(fn ($detail) => $detail->kode_barang.':'.$detail->jumlah)
                ->sort()
                ->values()
                ->all();

            return $tanda === $tandaKandidat;
        });
    }
}
