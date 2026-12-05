@extends('layouts.app')

@section('title', 'Buat Purchase Order')
@section('subtitle', 'Pilih pemasok dan barang yang perlu dipesan')

@section('content')
    @php
        $barisAwal = old('items', [[
            'kode' => $terpilih ?: '',
            'jumlah' => 1,
            'harga_beli' => $terpilih ? (float) ($barang->firstWhere('kode', $terpilih)?->harga_beli ?? 0) : '',
        ]]);
        $dataBarang = $barang->mapWithKeys(fn ($item) => [$item->kode => [
            'nama' => $item->nama,
            'satuan' => $item->satuan,
            'harga_beli' => (float) $item->harga_beli,
            'stok' => (int) $item->stok,
        ]]);
    @endphp

    <form method="POST" action="{{ route('purchase-order.store') }}" class="grid gap-5 lg:grid-cols-3">
        @csrf
        <div class="card lg:col-span-2">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-slate-900">Dokumen Purchase Order</h2>
                <p class="text-xs text-slate-500">Nomor PO dibuat otomatis dengan format PO-YYYYMMDD-XXXX.</p>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <div>
                    <label class="label" for="pemasok_id">Pemasok <span class="text-rose-500">*</span></label>
                    <select id="pemasok_id" name="pemasok_id" required class="input">
                        <option value="">— Pilih pemasok —</option>
                        @foreach($pemasok as $item)
                            <option value="{{ $item->id }}" @selected((string) old('pemasok_id') === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="tanggal">Tanggal PO <span class="text-rose-500">*</span></label>
                    <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', now()->toDateString()) }}" required class="input">
                </div>
            </div>

            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Rincian Barang</h3>
                        <p class="text-xs text-slate-500">Isi kuantitas dan harga beli per barang.</p>
                    </div>
                    <button type="button" onclick="tambahBaris()" class="btn-secondary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" /> Tambah Baris</button>
                </div>
            </div>

            <div class="table-wrap">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="th">Barang</th>
                            <th class="th w-28">Qty</th>
                            <th class="th w-40">Harga Beli</th>
                            <th class="th w-32">Subtotal</th>
                            <th class="th w-12"></th>
                        </tr>
                    </thead>
                    <tbody id="barisBarang" class="divide-y divide-slate-100">
                        @foreach($barisAwal as $i => $baris)
                            <tr>
                                <td class="td">
                                    <select name="items[{{ $i }}][kode]" class="input pilih-barang" onchange="isiHarga(this)">
                                        <option value="">— Pilih barang —</option>
                                        @foreach($barang as $item)
                                            <option value="{{ $item->kode }}" data-harga="{{ (float) $item->harga_beli }}" @selected(($baris['kode'] ?? '') === $item->kode)>
                                                {{ $item->kode }} — {{ $item->nama }} (stok {{ $item->stok }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="td"><input type="number" name="items[{{ $i }}][jumlah]" min="1" step="1" value="{{ $baris['jumlah'] ?? 1 }}" class="input input-qty" oninput="hitungTotal()"></td>
                                <td class="td"><input type="number" name="items[{{ $i }}][harga_beli]" min="0" step="1" value="{{ $baris['harga_beli'] ?? '' }}" class="input input-harga" oninput="hitungTotal()"></td>
                                <td class="td subtotal font-semibold text-slate-800">Rp 0</td>
                                <td class="td text-center"><button type="button" onclick="hapusBaris(this)" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"><x-icon name="trash" class="h-4 w-4" /></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50">
                        <tr>
                            <td colspan="3" class="td text-right font-bold text-slate-700">Total Estimasi</td>
                            <td class="td font-bold text-slate-900" id="totalPo">Rp 0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <a href="{{ route('purchase-order.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Terbitkan PO</button>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Saran Restock</h3>
                <p class="mt-1 text-xs text-slate-500">Klik barang untuk menambahkannya ke PO.</p>
                <div class="mt-3 space-y-2">
                    @forelse($stokMenipis as $item)
                        <button type="button" onclick="tambahBaris('{{ $item->kode }}')" class="flex w-full items-center justify-between gap-2 rounded-xl border border-slate-200 px-3 py-2 text-left transition hover:border-brand-300 hover:bg-brand-50/50">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800">{{ $item->nama }}</p>
                                <p class="text-[11px] text-slate-500">Stok {{ $item->stok }} / min {{ $item->stok_minimum }}</p>
                            </div>
                            <x-icon name="plus" class="h-4 w-4 shrink-0 text-brand-600" />
                        </button>
                    @empty
                        <p class="text-xs text-slate-500">Tidak ada barang di bawah stok minimum.</p>
                    @endforelse
                </div>
            </div>

            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Informasi</h3>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">PO yang diterbitkan berstatus <span class="font-semibold text-amber-600">Menunggu Penerimaan</span> dan tercatat pada log pengadaan. Stok baru bertambah setelah barang diterima dan diverifikasi Pemilik.</p>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    const dataBarang = @json($dataBarang);
    let indeksBaris = {{ count($barisAwal) }};

    function opsiBarang(terpilih) {
        return '<option value="">— Pilih barang —</option>' + Object.entries(dataBarang).map(([kode, item]) =>
            `<option value="${kode}" data-harga="${item.harga_beli}" ${kode === terpilih ? 'selected' : ''}>${kode} — ${item.nama} (stok ${item.stok})</option>`
        ).join('');
    }

    function tambahBaris(kode = '') {
        const i = indeksBaris++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="td"><select name="items[${i}][kode]" class="input pilih-barang" onchange="isiHarga(this)">${opsiBarang(kode)}</select></td>
            <td class="td"><input type="number" name="items[${i}][jumlah]" min="1" step="1" value="1" class="input input-qty" oninput="hitungTotal()"></td>
            <td class="td"><input type="number" name="items[${i}][harga_beli]" min="0" step="1" value="${kode && dataBarang[kode] ? dataBarang[kode].harga_beli : ''}" class="input input-harga" oninput="hitungTotal()"></td>
            <td class="td subtotal font-semibold text-slate-800">Rp 0</td>
            <td class="td text-center"><button type="button" onclick="hapusBaris(this)" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/></svg></button></td>`;
        document.getElementById('barisBarang').appendChild(tr);
        hitungTotal();
    }

    function isiHarga(select) {
        const tr = select.closest('tr');
        const data = dataBarang[select.value];
        if (data) tr.querySelector('.input-harga').value = data.harga_beli;
        hitungTotal();
    }

    function hapusBaris(button) {
        const rows = document.querySelectorAll('#barisBarang tr');
        if (rows.length <= 1) { button.closest('tr').querySelectorAll('input,select').forEach(el => { if (el.tagName === 'INPUT') el.value = el.classList.contains('input-qty') ? 1 : ''; }); hitungTotal(); return; }
        button.closest('tr').remove();
        hitungTotal();
    }

    function rupiah(n) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(n || 0));
    }

    function hitungTotal() {
        let total = 0;
        document.querySelectorAll('#barisBarang tr').forEach(tr => {
            const qty = Number(tr.querySelector('.input-qty')?.value || 0);
            const harga = Number(tr.querySelector('.input-harga')?.value || 0);
            const sub = qty * harga;
            total += sub;
            const sel = tr.querySelector('.subtotal');
            if (sel) sel.textContent = rupiah(sub);
        });
        document.getElementById('totalPo').textContent = rupiah(total);
    }

    document.addEventListener('DOMContentLoaded', hitungTotal);
</script>
@endpush
