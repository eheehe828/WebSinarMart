<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PurchaseOrder;
use App\Models\ReturPemasok;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenerimaanController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $penerimaan = Penerimaan::with(['pemasok', 'details', 'pembuat', 'purchaseOrder'])
            ->when($status, fn ($query) => $query->where('status_verifikasi', $status))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $returPemasok = ReturPemasok::with(['barang', 'penerimaan.pemasok'])
            ->latest('id')
            ->limit(10)
            ->get();

        return view('penerimaan.index', compact('penerimaan', 'status', 'returPemasok'));
    }

    /**
     * Daftar pembayaran pengadaan untuk Pemilik: status tunai/utang/lunas
     * beserta jatuh tempo dan aksi pelunasan (LKPD B62-B63).
     */
    public function pembayaranIndex(Request $request)
    {
        $status = $request->query('status');

        // Hanya faktur yang sudah disetujui yang menimbulkan kewajiban bayar.
        $penerimaan = Penerimaan::with(['pemasok', 'details.barang', 'pelunas'])
            ->where('status_verifikasi', 'disetujui')
            ->when($status === 'utang', fn ($query) => $query->where('status_bayar', 'utang')->whereNull('dilunasi_pada'))
            ->when($status === 'lunas', fn ($query) => $query->where(fn ($sub) => $sub->where('status_bayar', 'tunai')->orWhereNotNull('dilunasi_pada')))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $dasar = Penerimaan::where('status_verifikasi', 'disetujui');

        $ringkasan = [
            'total_utang' => (clone $dasar)->where('status_bayar', 'utang')->whereNull('dilunasi_pada')
                ->get()->sum(fn (Penerimaan $item) => $item->totalNilai()),
            'jumlah_utang' => (clone $dasar)->where('status_bayar', 'utang')->whereNull('dilunasi_pada')->count(),
            'total_lunas' => (clone $dasar)->where(fn ($query) => $query->where('status_bayar', 'tunai')->orWhereNotNull('dilunasi_pada'))
                ->get()->sum(fn (Penerimaan $item) => $item->totalNilai()),
        ];

        return view('penerimaan.pembayaran', compact('penerimaan', 'status', 'ringkasan'));
    }

    public function create(Request $request)
    {
        $pemasok = Pemasok::orderBy('nama')->get();
        $barang = Barang::aktif()->orderBy('nama')->get();
        $poTerpilih = null;
        if ($request->filled('po')) {
            $poTerpilih = PurchaseOrder::with(['details.barang', 'pemasok'])
                ->find($request->integer('po'));
        }

        return view('penerimaan.create', compact('pemasok', 'barang', 'poTerpilih'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'po_id' => ['nullable', 'exists:purchase_order,id'],
            'no_faktur' => ['required', 'string', 'max:50', Rule::unique('penerimaan', 'no_faktur')],
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'tanggal' => ['required', 'date'],
            'status_bayar' => ['required', 'in:tunai,utang'],
            'jatuh_tempo' => ['nullable', 'date', 'after_or_equal:tanggal'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode' => ['required', 'exists:barang,kode'],
            'items.*.jumlah_faktur' => ['required', 'integer', 'min:1'],
            'items.*.jumlah_baik' => ['required', 'integer', 'min:0'],
            'items.*.jumlah_rusak' => ['required', 'integer', 'min:0'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'no_faktur.unique' => 'Nomor faktur sudah pernah dicatat.',
            'items.required' => 'Minimal satu barang pada faktur harus dicatat.',
        ]);

        foreach ($data['items'] as $index => $item) {
            if ((int) $item['jumlah_baik'] + (int) $item['jumlah_rusak'] !== (int) $item['jumlah_faktur']) {
                return back()->withErrors([
                    "items.{$index}.jumlah_rusak" => 'Jumlah baik + jumlah rusak harus sama dengan jumlah faktur.',
                ])->withInput();
            }
        }

        $jatuhTempo = null;
        if ($data['status_bayar'] === 'utang') {
            $jatuhTempo = ! empty($data['jatuh_tempo'])
                ? $data['jatuh_tempo']
                : Carbon::parse($data['tanggal'])->addDays(30)->toDateString();
        }

        $penerimaan = DB::transaction(function () use ($data, $jatuhTempo) {
            $penerimaan = Penerimaan::create([
                'po_id' => $data['po_id'] ?? null,
                'no_faktur' => $data['no_faktur'],
                'pemasok_id' => $data['pemasok_id'],
                'tanggal' => $data['tanggal'],
                'status_verifikasi' => 'menunggu',
                'status_bayar' => $data['status_bayar'],
                'jatuh_tempo' => $jatuhTempo,
                'dibuat_oleh' => auth()->id(),
            ]);

            foreach ($data['items'] as $item) {
                $penerimaan->details()->create([
                    'kode_barang' => $item['kode'],
                    'jumlah_faktur' => (int) $item['jumlah_faktur'],
                    'jumlah_baik' => (int) $item['jumlah_baik'],
                    'jumlah_rusak' => (int) $item['jumlah_rusak'],
                    'catatan' => $item['catatan'] ?? null,
                ]);
            }

            JejakPerubahan::catat(
                'penerimaan',
                'CATAT_PENERIMAAN',
                null,
                json_encode([
                    'no_faktur' => $data['no_faktur'],
                    'total_baik' => collect($data['items'])->sum('jumlah_baik'),
                    'total_rusak' => collect($data['items'])->sum('jumlah_rusak'),
                    'status_bayar' => $data['status_bayar'],
                ]),
                'Penerimaan dicatat. Stok jual BELUM ditambah sampai diverifikasi Pemilik.'
            );

            return $penerimaan;
        });

        return redirect()->route('penerimaan.show', $penerimaan)
            ->with('status', 'Penerimaan dicatat dengan status Menunggu Verifikasi. Stok jual belum bertambah.');
    }

    public function show(Penerimaan $penerimaan)
    {
        $penerimaan->load(['pemasok', 'details.barang', 'pembuat', 'verifikator', 'pelunas', 'purchaseOrder', 'returPemasok.barang']);

        return view('penerimaan.show', compact('penerimaan'));
    }

    /**
     * Pemilik mencatat pelunasan utang dagang ke pemasok.
     * Status faktur berubah menjadi lunas dan tercatat di jejak perubahan.
     */
    public function lunasi(Request $request, Penerimaan $penerimaan)
    {
        if ($penerimaan->status_verifikasi !== 'disetujui') {
            return back()->withErrors([
                'status_bayar' => 'Penerimaan harus disetujui sebelum pembayaran utang dicatat.',
            ]);
        }

        if ($penerimaan->status_bayar !== 'utang') {
            return back()->withErrors([
                'status_bayar' => 'Faktur ini bukan utang dagang.',
            ]);
        }

        if ($penerimaan->dilunasi_pada !== null) {
            return back()->withErrors([
                'status_bayar' => 'Utang dagang ini sudah dilunasi.',
            ]);
        }

        $data = $request->validate([
            'catatan_bayar' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($penerimaan, $data) {
            $terkunci = Penerimaan::lockForUpdate()->findOrFail($penerimaan->id);

            $terkunci->update([
                'dilunasi_pada' => now()->toDateString(),
                'dilunasi_oleh' => auth()->id(),
                'catatan_bayar' => $data['catatan_bayar'] ?? null,
            ]);

            JejakPerubahan::catat(
                'penerimaan',
                'PELUNASAN_UTANG',
                'status_bayar=utang',
                'status_bayar=lunas; dilunasi_pada='.now()->toDateString(),
                "Faktur {$terkunci->no_faktur} dilunasi Pemilik.".($data['catatan_bayar'] ? ' Catatan: '.$data['catatan_bayar'] : '')
            );
        });

        return redirect()->route('penerimaan.show', $penerimaan)
            ->with('status', 'Pembayaran utang dagang dicatat. Status faktur kini lunas.');
    }

    public function verifikasi(Request $request, Penerimaan $penerimaan)
    {
        $request->validate([
            'keputusan' => ['required', 'in:disetujui,ditolak'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        $keputusan = $request->input('keputusan');
        $alasan = $request->input('alasan');

        if ($keputusan === 'ditolak' && ! $alasan) {
            return back()->withErrors(['alasan' => 'Alasan penolakan wajib diisi.'])->withInput();
        }

        DB::transaction(function () use ($penerimaan, $keputusan, $alasan) {
            $terkunci = Penerimaan::lockForUpdate()->findOrFail($penerimaan->id);
            $terkunci->load('details');

            if ($terkunci->status_verifikasi !== 'menunggu') {
                abort(422, 'Penerimaan ini sudah diverifikasi.');
            }

            if ($keputusan === 'disetujui') {
                foreach ($terkunci->details as $detail) {
                    $barang = Barang::whereKey($detail->kode_barang)->lockForUpdate()->first();
                    $stokLama = $barang->stok;

                    if ((int) $detail->jumlah_baik > 0) {
                        $barang->increment('stok', (int) $detail->jumlah_baik);
                        $barang->refresh();

                        JejakPerubahan::catat(
                            'barang',
                            'VERIFIKASI_PENERIMAAN',
                            'stok='.$stokLama,
                            'stok='.$barang->stok,
                            "Penerimaan {$terkunci->no_faktur} disetujui. Hanya jumlah baik ({$detail->jumlah_baik}) yang menambah stok."
                        );
                    }

                    if ((int) $detail->jumlah_rusak > 0) {
                        ReturPemasok::create([
                            'penerimaan_id' => $terkunci->id,
                            'kode_barang' => $detail->kode_barang,
                            'jumlah' => (int) $detail->jumlah_rusak,
                            'alasan' => 'Barang rusak saat penerimaan'.($detail->catatan ? ': '.$detail->catatan : ''),
                            'status' => 'menunggu',
                        ]);
                    }
                }

                $terkunci->update([
                    'status_verifikasi' => 'disetujui',
                    'diverifikasi_oleh' => auth()->id(),
                ]);

                if ($terkunci->po_id) {
                    PurchaseOrder::whereKey($terkunci->po_id)->update(['status' => 'selesai']);
                }

                JejakPerubahan::catat(
                    'penerimaan',
                    'SETUJUI_PENERIMAAN',
                    'status=menunggu',
                    'status=disetujui',
                    'Pemilik menyetujui penerimaan. Stok bertambah hanya sebesar jumlah baik; jumlah rusak masuk retur pemasok.'
                );
            } else {
                $terkunci->update([
                    'status_verifikasi' => 'ditolak',
                    'diverifikasi_oleh' => auth()->id(),
                ]);

                JejakPerubahan::catat(
                    'penerimaan',
                    'TOLAK_PENERIMAAN',
                    'status=menunggu',
                    'status=ditolak',
                    $alasan
                );
            }
        });

        return redirect()->route('penerimaan.show', $penerimaan)
            ->with('status', $keputusan === 'disetujui'
                ? 'Penerimaan disetujui. Stok baik bertambah dan barang rusak masuk daftar retur pemasok.'
                : 'Penerimaan ditolak. Tidak ada stok yang ditambahkan.');
    }
}
