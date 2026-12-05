<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PurchaseOrder;
use App\Models\ReturPemasok;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PemasokPortalController extends Controller
{
    private function pemasokId(): int
    {
        $id = auth()->user()?->pemasok_id;

        if (! $id) {
            abort(403, 'Akses Ditolak: akun pemasok belum terhubung ke data pemasok.');
        }

        return (int) $id;
    }

    private function pastikanMilikPemasok(Penerimaan $penerimaan): void
    {
        if ((int) $penerimaan->pemasok_id !== $this->pemasokId()) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');
        }
    }

    public function purchaseOrderIndex(Request $request)
    {
        $status = $request->query('status');

        $purchaseOrder = PurchaseOrder::with(['details', 'penerimaan'])
            ->where('pemasok_id', $this->pemasokId())
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('pemasok-portal.purchase-order.index', compact('purchaseOrder', 'status'));
    }

    public function purchaseOrderShow(PurchaseOrder $purchaseOrder)
    {
        if ((int) $purchaseOrder->pemasok_id !== $this->pemasokId()) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');
        }

        $purchaseOrder->load(['details.barang', 'penerimaan', 'pembuat', 'pemasok']);

        return view('pemasok-portal.purchase-order.show', compact('purchaseOrder'));
    }

    public function penerimaanIndex(Request $request)
    {
        $status = $request->query('status');

        $penerimaan = Penerimaan::with(['details', 'purchaseOrder'])
            ->where('pemasok_id', $this->pemasokId())
            ->when($status, fn ($query) => $query->where('status_verifikasi', $status))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('pemasok-portal.penerimaan.index', compact('penerimaan', 'status'));
    }

    public function penerimaanCreate(Request $request)
    {
        $pemasok = Pemasok::findOrFail($this->pemasokId());
        $barang = Barang::aktif()->orderBy('nama')->get();
        $poTerpilih = null;

        if ($request->filled('po')) {
            $poTerpilih = PurchaseOrder::with(['details.barang', 'pemasok'])
                ->where('pemasok_id', $this->pemasokId())
                ->findOrFail($request->integer('po'));
        }

        return view('pemasok-portal.penerimaan.create', compact('pemasok', 'barang', 'poTerpilih'));
    }

    public function penerimaanStore(Request $request)
    {
        $pemasokId = $this->pemasokId();

        $data = $request->validate([
            'po_id' => [
                'nullable',
                Rule::exists('purchase_order', 'id')->where('pemasok_id', $pemasokId),
            ],
            'no_faktur' => ['required', 'string', 'max:50', Rule::unique('penerimaan', 'no_faktur')],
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

        $penerimaan = DB::transaction(function () use ($data, $jatuhTempo, $pemasokId) {
            $penerimaan = Penerimaan::create([
                'po_id' => $data['po_id'] ?? null,
                'no_faktur' => $data['no_faktur'],
                'pemasok_id' => $pemasokId,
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
                'CATAT_PENERIMAAN_PEMASOK',
                null,
                json_encode([
                    'no_faktur' => $data['no_faktur'],
                    'pemasok_id' => $pemasokId,
                    'total_baik' => collect($data['items'])->sum('jumlah_baik'),
                    'total_rusak' => collect($data['items'])->sum('jumlah_rusak'),
                ]),
                'Pemasok mencatat pengiriman. Stok jual belum bertambah sampai diverifikasi Pemilik.'
            );

            return $penerimaan;
        });

        return redirect()->route('portal-pemasok.penerimaan.show', $penerimaan)
            ->with('status', 'Faktur pengiriman dikirim ke Admin Gudang dan menunggu verifikasi Pemilik.');
    }

    public function penerimaanShow(Penerimaan $penerimaan)
    {
        $this->pastikanMilikPemasok($penerimaan);
        $penerimaan->load(['details.barang', 'purchaseOrder', 'pembuat', 'verifikator', 'returPemasok.barang']);

        return view('pemasok-portal.penerimaan.show', compact('penerimaan'));
    }

    public function returIndex()
    {
        $retur = ReturPemasok::with(['barang', 'penerimaan'])
            ->whereHas('penerimaan', fn ($query) => $query->where('pemasok_id', $this->pemasokId()))
            ->latest('id')
            ->paginate(12);

        return view('pemasok-portal.retur.index', compact('retur'));
    }

    public function returStatus(Request $request, ReturPemasok $returPemasok)
    {
        $returPemasok->loadMissing('penerimaan');

        if ((int) $returPemasok->penerimaan?->pemasok_id !== $this->pemasokId()) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');
        }

        $data = $request->validate([
            'status' => ['required', 'in:diklaim,selesai'],
        ], [
            'status.required' => 'Status penanganan klaim wajib dipilih.',
        ]);

        if ($returPemasok->status === 'selesai') {
            return back()->withErrors(['status' => 'Klaim ini sudah selesai dan tidak dapat diubah.']);
        }

        if ($data['status'] === 'selesai' && $returPemasok->status !== 'diklaim') {
            return back()->withErrors(['status' => 'Tandai klaim sebagai "Sedang Diproses" sebelum menyelesaikan.']);
        }

        $lama = $returPemasok->status;
        $returPemasok->update(['status' => $data['status']]);

        JejakPerubahan::catat(
            'retur_pemasok',
            'STATUS_RETUR_PEMASOK',
            'status='.$lama,
            'status='.$data['status'],
            'Pemasok memperbarui status penanganan klaim barang rusak.'
        );

        return back()->with('status', 'Status penanganan klaim berhasil diperbarui.');
    }
}
