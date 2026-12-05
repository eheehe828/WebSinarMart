<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JejakPerubahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $filter = $request->query('filter');

        $barang = Barang::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('kode', 'like', "%{$q}%")
                        ->orWhere('nama', 'like', "%{$q}%")
                        ->orWhere('kategori', 'like', "%{$q}%");
                });
            })
            ->when($filter === 'menipis', fn ($query) => $query->stokMenipis())
            ->when($filter === 'nonaktif', fn ($query) => $query->where('aktif', false))
            ->when($filter === 'aktif', fn ($query) => $query->where('aktif', true))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('barang.index', compact('barang', 'q', 'filter'));
    }

    public function create()
    {
        return view('barang.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('barang', 'kode')],
            'nama' => ['required', 'string', 'max:120'],
            'kategori' => ['required', 'string', 'max:60'],
            'satuan' => ['required', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
        ], [
            'kode.required' => 'Kode barcode wajib diisi.',
            'kode.unique' => 'Kode barcode sudah digunakan',
            'nama.required' => 'Nama barang wajib diisi.',
            'kategori.required' => 'Kategori wajib diisi.',
            'satuan.required' => 'Satuan wajib diisi.',
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'stok.required' => 'Stok awal wajib diisi.',
            'stok.integer' => 'Stok awal harus berupa angka bulat.',
        ]);

        // Harga jual ditetapkan oleh Pemilik. Nilai awal disamakan dengan
        // harga beli agar aturan harga jual >= harga beli tetap terpenuhi.
        $data['harga_jual'] = $data['harga_beli'];
        $data['stok_minimum'] = 0;
        $data['aktif'] = true;

        $barang = Barang::create($data);

        JejakPerubahan::catat(
            'barang',
            'TAMBAH_BARANG',
            null,
            json_encode($barang->only(['kode', 'nama', 'harga_beli', 'harga_jual', 'stok'])),
            'Pendaftaran barang baru oleh Admin Gudang.'
        );

        return redirect()->route('barang.index')
            ->with('status', "Barang {$barang->nama} berhasil ditambahkan. Harga jual menunggu penetapan Pemilik.");
    }

    public function show(Barang $barang)
    {
        $riwayat = $barang->detailTransaksi()
            ->with('transaksi')
            ->latest('id')
            ->limit(15)
            ->get();

        $totalTerjual = (int) $barang->detailTransaksi()->sum('jumlah');
        $totalOmzet = (float) $barang->detailTransaksi()
            ->selectRaw('COALESCE(SUM(jumlah * harga_satuan), 0) as omzet')
            ->value('omzet');

        return view('barang.show', compact('barang', 'riwayat', 'totalTerjual', 'totalOmzet'));
    }

    public function edit(Barang $barang)
    {
        return view('barang.edit', compact('barang'));
    }

    public function update(Request $request, Barang $barang)
    {
        $pengguna = auth()->user();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'kategori' => ['required', 'string', 'max:60'],
            'satuan' => ['required', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
        ], [
            'nama.required' => 'Nama barang wajib diisi.',
            'kategori.required' => 'Kategori wajib diisi.',
            'satuan.required' => 'Satuan wajib diisi.',
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'stok.integer' => 'Stok harus berupa angka bulat.',
        ]);

        $sebelum = $barang->only(['nama', 'kategori', 'satuan', 'harga_beli', 'harga_jual', 'stok', 'stok_minimum', 'aktif']);
        $this->setKonteksTrigger($request->input('alasan_harga') ?: 'Pembaruan data barang oleh '.$pengguna->nama.'.');

        if ($pengguna->isPemilik()) {
            $hargaJual = (float) $request->input('harga_jual', $barang->harga_jual);
            $stokMinimum = (int) $request->input('stok_minimum', $barang->stok_minimum);
            $otorisasi = $request->boolean('otorisasi_harga');
            $alasanHarga = trim((string) $request->input('alasan_harga'));

            if ($hargaJual < 0) {
                return back()->withErrors(['harga_jual' => 'Harga jual tidak boleh negatif.'])->withInput();
            }

            if ($hargaJual < (float) $data['harga_beli'] && ! $otorisasi) {
                return back()->withErrors([
                    'harga_jual' => 'Harga jual tidak boleh lebih rendah dari harga beli tanpa otorisasi khusus Pemilik.',
                ])->withInput();
            }

            if ($hargaJual < (float) $data['harga_beli'] && $alasanHarga === '') {
                return back()->withErrors([
                    'alasan_harga' => 'Alasan otorisasi wajib diisi ketika harga jual di bawah harga beli.',
                ])->withInput();
            }

            $data['harga_jual'] = $hargaJual;
            $data['stok_minimum'] = max(0, $stokMinimum);

            if ($hargaJual < (float) $data['harga_beli']) {
                JejakPerubahan::catat(
                    'barang',
                    'OTORISASI_HARGA_DI_BAWAH_HARGA_BELI',
                    'harga_jual='.$barang->harga_jual,
                    'harga_jual='.$hargaJual,
                    $alasanHarga
                );
            }
        } else {
            // Admin Gudang tidak berwenang mengubah harga jual dan stok minimum.
            if ((float) $data['harga_beli'] > (float) $barang->harga_jual) {
                return back()->withErrors([
                    'harga_beli' => 'Harga beli melebihi harga jual yang berlaku. Minta Pemilik menetapkan harga jual terlebih dahulu.',
                ])->withInput();
            }
        }

        $barang->update($data);

        JejakPerubahan::catat(
            'barang',
            'UBAH_BARANG',
            json_encode($sebelum),
            json_encode($barang->fresh()->only(['nama', 'kategori', 'satuan', 'harga_beli', 'harga_jual', 'stok', 'stok_minimum', 'aktif'])),
            'Pembaruan data barang. Riwayat transaksi lama tetap memakai harga saat transaksi.'
        );

        return redirect()->route('barang.show', $barang)->with('status', 'Data barang berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Barang $barang)
    {
        $request->validate([
            'aktif' => ['required', 'boolean'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        $aktifBaru = $request->boolean('aktif');
        $statusLama = $barang->aktif;

        $barang->update(['aktif' => $aktifBaru]);

        JejakPerubahan::catat(
            'barang',
            $aktifBaru ? 'AKTIFKAN_BARANG' : 'NONAKTIFKAN_BARANG',
            'aktif='.(int) $statusLama,
            'aktif='.(int) $aktifBaru,
            $request->input('alasan') ?: 'Perubahan status barang oleh Pemilik.'
        );

        return back()->with('status', $aktifBaru
            ? 'Barang berhasil diaktifkan kembali.'
            : 'Barang dinonaktifkan. Barang tidak tampil di kasir, tetapi riwayat penjualan tetap utuh.');
    }

    public function updateHarga(Request $request, Barang $barang)
    {
        $data = $request->validate([
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'otorisasi_harga' => ['nullable', 'boolean'],
            'alasan_harga' => ['nullable', 'string', 'max:255'],
        ]);

        if ((float) $data['harga_jual'] < (float) $barang->harga_beli && ! $request->boolean('otorisasi_harga')) {
            return back()->withErrors([
                'harga_jual' => 'Harga jual tidak boleh lebih rendah dari harga beli tanpa otorisasi khusus Pemilik.',
            ])->withInput();
        }

        if ((float) $data['harga_jual'] < (float) $barang->harga_beli && empty($data['alasan_harga'])) {
            return back()->withErrors([
                'alasan_harga' => 'Alasan otorisasi wajib diisi.',
            ])->withInput();
        }

        $lama = $barang->only(['harga_jual', 'stok_minimum']);
        $this->setKonteksTrigger($data['alasan_harga'] ?? 'Penetapan harga oleh '.auth()->user()->nama.'.');
        $barang->update([
            'harga_jual' => $data['harga_jual'],
            'stok_minimum' => $data['stok_minimum'],
        ]);

        JejakPerubahan::catat(
            'barang',
            'TETAPKAN_HARGA',
            json_encode($lama),
            json_encode($barang->only(['harga_jual', 'stok_minimum'])),
            $data['alasan_harga'] ?? 'Penetapan harga jual dan batas stok minimum oleh Pemilik.'
        );

        return back()->with('status', 'Harga jual dan batas stok minimum berhasil disimpan.');
    }

    /**
     * Mengisi variabel sesi MySQL yang dipakai trigger tg_barang_au agar
     * jejak perubahan harga mencatat pengguna dan alasan yang tepat.
     */
    private function setKonteksTrigger(?string $alasan = null): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('SET @pengguna_id = ?', [auth()->id()]);
        DB::statement('SET @alasan_ubah = ?', [$alasan]);
    }
}
