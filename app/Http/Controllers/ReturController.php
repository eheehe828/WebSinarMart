<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Retur;
use App\Models\Transaksi;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = auth()->user();
        $status = $request->query('status');

        $retur = Retur::with(['transaksi.shift.kasir', 'barang', 'penyetuju'])
            ->when($pengguna->isKasir(), fn ($query) => $query->whereHas(
                'transaksi.shift',
                fn ($sub) => $sub->where('kasir_id', $pengguna->id)
            ))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('retur.index', compact('retur', 'status'));
    }

    public function create(Request $request)
    {
        $nomor = trim((string) $request->query('no_transaksi'));
        $transaksi = null;
        $sisa = [];
        $errorRetur = null;
        $barangPengganti = Barang::aktif()->orderBy('nama')->get();

        if ($nomor !== '') {
            $transaksi = Transaksi::with(['details.barang', 'shift.kasir'])
                ->where('no_transaksi', $nomor)
                ->first();

            if (! $transaksi) {
                $errorRetur = 'Nomor transaksi tidak ditemukan.';
            } else {
                $this->pastikanAkses($transaksi);

                if (now()->greaterThan($transaksi->waktu->copy()->addDays(2))) {
                    $errorRetur = 'Retur ditolak: sudah melewati batas maksimal 2 hari setelah pembelian.';
                } else {
                    foreach ($transaksi->details as $detail) {
                        $sudah = Retur::where('transaksi_id', $transaksi->id)
                            ->where('kode_barang', $detail->kode_barang)
                            ->where('status', '!=', 'ditolak')
                            ->sum('jumlah');

                        $sisa[$detail->kode_barang] = max(0, (int) $detail->jumlah - (int) $sudah);
                    }
                }
            }
        }

        return view('retur.create', compact('nomor', 'transaksi', 'sisa', 'errorRetur', 'barangPengganti'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'no_transaksi' => ['required', 'string'],
            'kode_barang' => ['required', 'string'],
            'kode_pengganti' => ['nullable', 'string', 'exists:barang,kode'],
            'jumlah_pengganti' => ['nullable', 'integer', 'min:1'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:255'],
            'tindakan' => ['required', 'in:uang_kembali,tukar_barang'],
            'layak_jual' => ['nullable', 'boolean'],
        ], [
            'no_transaksi.required' => 'Nomor transaksi wajib diisi.',
            'alasan.required' => 'Alasan retur wajib diisi.',
            'kode_pengganti.required' => 'Barang pengganti wajib dipilih untuk tukar barang.',
            'jumlah_pengganti.required' => 'Jumlah barang pengganti wajib diisi.',
        ]);

        if ($data['tindakan'] === 'tukar_barang' && empty($data['kode_pengganti'])) {
            return back()->withErrors([
                'kode_pengganti' => 'Barang pengganti wajib dipilih untuk tukar barang.',
            ])->withInput();
        }

        if ($data['tindakan'] === 'tukar_barang' && empty($data['jumlah_pengganti'])) {
            return back()->withErrors([
                'jumlah_pengganti' => 'Jumlah barang pengganti wajib diisi.',
            ])->withInput();
        }

        $transaksi = Transaksi::with('details')->where('no_transaksi', $data['no_transaksi'])->first();

        if (! $transaksi) {
            return back()->withErrors(['no_transaksi' => 'Nomor transaksi tidak ditemukan.'])->withInput();
        }

        $this->pastikanAkses($transaksi);

        if (now()->greaterThan($transaksi->waktu->copy()->addDays(2))) {
            return back()->withErrors([
                'no_transaksi' => 'Retur ditolak: sudah melewati batas maksimal 2 hari setelah pembelian.',
            ])->withInput();
        }

        $detail = $transaksi->details->firstWhere('kode_barang', $data['kode_barang']);

        if (! $detail) {
            return back()->withErrors(['kode_barang' => 'Barang tersebut tidak ada pada transaksi ini.'])->withInput();
        }

        $sudah = Retur::where('transaksi_id', $transaksi->id)
            ->where('kode_barang', $data['kode_barang'])
            ->where('status', '!=', 'ditolak')
            ->sum('jumlah');

        if ((int) $data['jumlah'] > (int) $detail->jumlah - (int) $sudah) {
            return back()->withErrors([
                'jumlah' => 'Jumlah retur melebihi kuantitas yang masih dapat diretur.',
            ])->withInput();
        }

        DB::transaction(function () use ($data, $transaksi) {
            $nomor = NumberGenerator::harian('retur', 'no_retur', 'RTR', now());

            $retur = Retur::create([
                'no_retur' => $nomor,
                'transaksi_id' => $transaksi->id,
                'kode_barang' => $data['kode_barang'],
                'kode_pengganti' => $data['tindakan'] === 'tukar_barang' ? $data['kode_pengganti'] : null,
                'jumlah_pengganti' => $data['tindakan'] === 'tukar_barang' ? (int) $data['jumlah_pengganti'] : null,
                'jumlah' => (int) $data['jumlah'],
                'alasan' => $data['alasan'],
                'tindakan' => $data['tindakan'],
                'layak_jual' => (bool) ($data['layak_jual'] ?? false),
                'status' => 'menunggu',
            ]);

            JejakPerubahan::catat(
                'retur',
                'AJUKAN_RETUR',
                null,
                "no_retur={$nomor}; transaksi={$transaksi->no_transaksi}; kode={$data['kode_barang']}; jumlah={$data['jumlah']}",
                'Kasir mengajukan retur dan menunggu persetujuan Pemilik.'
            );
        });

        return redirect()->route('retur.index')
            ->with('status', 'Retur berhasil diajukan ke antrean persetujuan Pemilik. Stok belum berubah.');
    }

    public function show(Retur $retur)
    {
        $retur->load(['transaksi.shift.kasir', 'transaksi.details.barang', 'barang', 'barangPengganti', 'penyetuju']);
        $this->pastikanAkses($retur->transaksi);

        return view('retur.show', compact('retur'));
    }

    public function setujui(Retur $retur)
    {
        if ($retur->status !== 'menunggu') {
            return back()->withErrors(['status' => 'Retur ini sudah diproses.']);
        }

        DB::transaction(function () use ($retur) {
            $terkunci = Retur::lockForUpdate()->findOrFail($retur->id);
            $terkunci->load(['transaksi.details', 'barang', 'barangPengganti']);
            $detail = $terkunci->transaksi->details->firstWhere('kode_barang', $terkunci->kode_barang);

            if ($terkunci->tindakan === 'tukar_barang') {
                $kodePengganti = $terkunci->kode_pengganti ?: $terkunci->kode_barang;
                $jumlahPengganti = (int) ($terkunci->jumlah_pengganti ?: $terkunci->jumlah);

                // Stok barang pengganti selalu diperiksa lalu dikurangi.
                // Jika barang retur layak jual, stok barang asal akan
                // dikembalikan pada langkah berikutnya sehingga tukar barang
                // dengan item yang sama menghasilkan perubahan stok bersih nol.
                $pengganti = Barang::whereKey($kodePengganti)->lockForUpdate()->first();

                if (! $pengganti || $pengganti->stok < $jumlahPengganti) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'kode_pengganti' => 'Stok barang pengganti tidak mencukupi untuk tukar barang.',
                    ]);
                }

                $stokPenggantiLama = $pengganti->stok;
                $pengganti->decrement('stok', $jumlahPengganti);

                JejakPerubahan::catat(
                    'barang',
                    'RETUR_TUKAR_BARANG',
                    'stok='.$stokPenggantiLama,
                    'stok='.$pengganti->fresh()->stok,
                    "Retur {$terkunci->no_retur}: {$jumlahPengganti} unit {$kodePengganti} diserahkan sebagai barang pengganti."
                );
            }

            if ($terkunci->layak_jual) {
                $barang = Barang::whereKey($terkunci->kode_barang)->lockForUpdate()->first();
                $stokLama = $barang->stok;
                $barang->increment('stok', (int) $terkunci->jumlah);

                JejakPerubahan::catat(
                    'barang',
                    'RETUR_LAYAK_JUAL',
                    'stok='.$stokLama,
                    'stok='.$barang->fresh()->stok,
                    "Retur {$terkunci->no_retur} disetujui; barang layak jual kembali ke stok."
                );
            } else {
                $nilaiKerugian = $detail ? (float) $detail->harga_beli * (int) $terkunci->jumlah : 0;

                JejakPerubahan::catat(
                    'retur',
                    'KERUGIAN_RETUR',
                    null,
                    'nilai_kerugian='.$nilaiKerugian,
                    "Retur {$terkunci->no_retur}: barang tidak layak jual dicatat sebagai biaya kerusakan dan TIDAK menambah stok jual."
                );
            }

            if ($terkunci->tindakan === 'uang_kembali') {
                JejakPerubahan::catat(
                    'retur',
                    'RETUR_UANG_KEMBALI',
                    null,
                    'nilai_pengembalian='.$terkunci->nilaiPengembalian(),
                    "Retur {$terkunci->no_retur}: uang dikembalikan ke pembeli dan mengurangi kas laci shift terkait."
                );
            }

            $terkunci->update([
                'status' => 'disetujui',
                'disetujui_oleh' => auth()->id(),
            ]);

            JejakPerubahan::catat(
                'retur',
                'SETUJUI_RETUR',
                'status=menunggu',
                'status=disetujui',
                'Pemilik menyetujui retur pelanggan.'
            );
        });

        return redirect()->route('retur.show', $retur)
            ->with('status', $retur->layak_jual
                ? 'Retur disetujui. Barang layak jual dikembalikan ke stok.'
                : 'Retur disetujui. Barang tidak layak jual dicatat sebagai kerugian dan tidak menambah stok.');
    }

    public function tolak(Request $request, Retur $retur)
    {
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:255'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        if ($retur->status !== 'menunggu') {
            return back()->withErrors(['status' => 'Retur ini sudah diproses.']);
        }

        $retur->update([
            'status' => 'ditolak',
            'disetujui_oleh' => auth()->id(),
        ]);

        JejakPerubahan::catat(
            'retur',
            'TOLAK_RETUR',
            'status=menunggu',
            'status=ditolak',
            $data['alasan_penolakan']
        );

        return redirect()->route('retur.show', $retur)->with('status', 'Retur ditolak.');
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
