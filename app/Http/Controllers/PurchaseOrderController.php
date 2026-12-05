<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\PurchaseOrder;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $purchaseOrder = PurchaseOrder::with(['pemasok', 'details', 'pembuat', 'penerimaan'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('purchase-order.index', compact('purchaseOrder', 'status'));
    }

    public function create(Request $request)
    {
        $pemasok = Pemasok::orderBy('nama')->get();
        $barang = Barang::aktif()->orderBy('nama')->get();
        $stokMenipis = Barang::stokMenipis()->orderBy('nama')->get();
        $terpilih = $request->query('barang');

        return view('purchase-order.create', compact('pemasok', 'barang', 'stokMenipis', 'terpilih'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'tanggal' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode' => ['required', 'exists:barang,kode'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli' => ['required', 'numeric', 'min:0'],
        ], [
            'pemasok_id.required' => 'Pemasok wajib dipilih.',
            'items.required' => 'Minimal satu barang harus dipesan.',
            'items.*.jumlah.min' => 'Jumlah pesanan minimal 1.',
        ]);

        $items = collect($data['items'])
            ->filter(fn ($item) => ! empty($item['kode']) && (int) $item['jumlah'] > 0)
            ->values();

        if ($items->isEmpty()) {
            return back()->withErrors(['items' => 'Minimal satu barang harus dipesan.'])->withInput();
        }

        $po = DB::transaction(function () use ($data, $items) {
            $nomor = NumberGenerator::harian('purchase_order', 'no_po', 'PO', \Carbon\Carbon::parse($data['tanggal']));

            $po = PurchaseOrder::create([
                'no_po' => $nomor,
                'pemasok_id' => $data['pemasok_id'],
                'tanggal' => $data['tanggal'],
                'status' => 'menunggu_penerimaan',
                'dibuat_oleh' => auth()->id(),
            ]);

            foreach ($items as $item) {
                $po->details()->create([
                    'kode_barang' => $item['kode'],
                    'jumlah' => (int) $item['jumlah'],
                    'harga_beli' => (float) $item['harga_beli'],
                ]);
            }

            JejakPerubahan::catat(
                'purchase_order',
                'BUAT_PO',
                null,
                "no_po={$nomor}; pemasok_id={$data['pemasok_id']}; item=".$items->count(),
                'Dokumen Purchase Order diterbitkan dan masuk log pengadaan.'
            );

            return $po;
        });

        return redirect()->route('purchase-order.show', $po)
            ->with('status', "PO {$po->no_po} berhasil diterbitkan dengan status Menunggu Penerimaan.");
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['pemasok', 'details.barang', 'pembuat', 'penerimaan']);

        return view('purchase-order.show', compact('purchaseOrder'));
    }
}
