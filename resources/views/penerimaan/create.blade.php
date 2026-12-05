@extends('layouts.app')

@section('title', 'Catat Penerimaan Barang')
@section('subtitle', 'Cocokkan faktur dengan kondisi fisik barang')

@section('content')
    @php
        $barisAwal = old('items');
        if (! $barisAwal) {
            $barisAwal = $poTerpilih
                ? $poTerpilih->details->map(fn ($d) => [
                    'kode' => $d->kode_barang,
                    'jumlah_faktur' => (int) $d->jumlah,
                    'jumlah_baik' => (int) $d->jumlah,
                    'jumlah_rusak' => 0,
                    'catatan' => '',
                ])->all()
                : [['kode' => '', 'jumlah_faktur' => '', 'jumlah_baik' => '', 'jumlah_rusak' => 0, 'catatan' => '']];
        }
        $dataBarang = $barang->mapWithKeys(fn ($item) => [$item->kode => $item->nama.' ('.$item->satuan.')']);
    @endphp

    <form method="POST" action="{{ route('penerimaan.store') }}" class="grid gap-5 lg:grid-cols-3">
        @csrf
        @if($poTerpilih)
            <input type="hidden" name="po_id" value="{{ $poTerpilih->id }}">
        @endif

        <div class="card lg:col-span-2">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-slate-900">Dokumen Penerimaan</h2>
                <p class="text-xs text-slate-500">Stok jual belum bertambah sampai Pemilik memverifikasi.</p>
                @if($poTerpilih)
                    <p class="mt-2 inline-flex items-center gap-2 rounded-lg bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">
                        <x-icon name="receipt" class="h-3.5 w-3.5" /> Berdasarkan {{ $poTerpilih->no_po }}
                    </p>
                @endif
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <div>
                    <label class="label" for="no_faktur">Nomor Faktur <span class="text-rose-500">*</span></label>
                    <input id="no_faktur" name="no_faktur" type="text" value="{{ old('no_faktur') }}" required class="input font-mono" placeholder="FKT-20261205-001">
                </div>
                <div>
                    <label class="label" for="pemasok_id">Pemasok <span class="text-rose-500">*</span></label>
                    <select id="pemasok_id" name="pemasok_id" required class="input">
                        <option value="">— Pilih pemasok —</option>
                        @foreach($pemasok as $item)
                            <option value="{{ $item->id }}" @selected((string) old('pemasok_id', $poTerpilih?->pemasok_id) === (string) $item->id)>{{ $item->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="tanggal">Tanggal Penerimaan <span class="text-rose-500">*</span></label>
                    <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', now()->toDateString()) }}" required class="input">
                </div>
                <div>
                    <label class="label" for="status_bayar">Pembayaran Pengadaan <span class="text-rose-500">*</span></label>
                    <select id="status_bayar" name="status_bayar" required class="input" onchange="toggleJatuhTempo()">
                        <option value="tunai" @selected(old('status_bayar') === 'tunai')>Tunai</option>
                        <option value="utang" @selected(old('status_bayar') === 'utang')>Utang Dagang (30 hari)</option>
                    </select>
                </div>
                <div id="jatuhTempoBox" class="hidden sm:col-span-2">
                    <label class="label" for="jatuh_tempo">Tanggal Jatuh Tempo</label>
                    <input id="jatuh_tempo" name="jatuh_tempo" type="date" value="{{ old('jatuh_tempo') }}" class="input sm:max-w-xs">
                    <p class="mt-1 text-[11px] text-slate-400">Kosongkan untuk otomatis 30 hari setelah tanggal penerimaan.</p>
                </div>
            </div>

            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Rincian Faktur</h3>
                        <p class="text-xs text-slate-500">Jumlah baik + jumlah rusak harus sama dengan jumlah faktur.</p>
                    </div>
                    <button type="button" onclick="tambahBaris()" class="btn-secondary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" /> Tambah Baris</button>
                </div>
            </div>

            <div class="table-wrap">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="th">Barang</th>
                            <th class="th w-24">Faktur</th>
                            <th class="th w-24">Baik</th>
                            <th class="th w-24">Rusak</th>
                            <th class="th">Catatan Kondisi</th>
                            <th class="th w-12"></th>
                        </tr>
                    </thead>
                    <tbody id="barisBarang" class="divide-y divide-slate-100">
                        @foreach($barisAwal as $i => $baris)
                            <tr>
                                <td class="td">
                                    <select name="items[{{ $i }}][kode]" class="input" required>
                                        <option value="">— Pilih barang —</option>
                                        @foreach($barang as $item)
                                            <option value="{{ $item->kode }}" @selected(($baris['kode'] ?? '') === $item->kode)>{{ $item->kode }} — {{ $item->nama }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="td"><input type="number" name="items[{{ $i }}][jumlah_faktur]" min="1" step="1" value="{{ $baris['jumlah_faktur'] ?? '' }}" class="input input-faktur" required oninput="cekJumlah(this)"></td>
                                <td class="td"><input type="number" name="items[{{ $i }}][jumlah_baik]" min="0" step="1" value="{{ $baris['jumlah_baik'] ?? '' }}" class="input input-baik" required oninput="cekJumlah(this)"></td>
                                <td class="td"><input type="number" name="items[{{ $i }}][jumlah_rusak]" min="0" step="1" value="{{ $baris['jumlah_rusak'] ?? 0 }}" class="input input-rusak" required oninput="cekJumlah(this)"></td>
                                <td class="td"><input type="text" name="items[{{ $i }}][catatan]" value="{{ $baris['catatan'] ?? '' }}" class="input" placeholder="contoh: 2 botol penyok"></td>
                                <td class="td text-center"><button type="button" onclick="hapusBaris(this)" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"><x-icon name="trash" class="h-4 w-4" /></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <a href="{{ route('penerimaan.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Penerimaan</button>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Alur Verifikasi</h3>
                <ol class="mt-3 space-y-3 text-xs text-slate-600">
                    <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-bold text-brand-700">1</span> Admin mencatat jumlah faktur, baik, dan rusak.</li>
                    <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-bold text-brand-700">2</span> Status <b>Menunggu Verifikasi</b>, stok belum bertambah.</li>
                    <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-bold text-brand-700">3</span> Pemilik menyetujui: stok += jumlah baik saja.</li>
                    <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-bold text-brand-700">4</span> Jumlah rusak masuk daftar retur pemasok.</li>
                </ol>
            </div>

            <div class="card card-body bg-slate-900 border-slate-900 text-white">
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-300">Contoh kasus</p>
                <p class="mt-2 text-sm">Faktur: 24 botol air mineral.</p>
                <p class="text-sm">Fisik: <span class="font-bold text-emerald-300">22 baik</span>, <span class="font-bold text-rose-300">2 penyok</span>.</p>
                <p class="mt-2 text-xs text-slate-400">Isi jumlah faktur 24, baik 22, rusak 2, catatan “2 botol penyok”.</p>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    const dataBarang = @json($dataBarang);
    let indeksBaris = {{ count($barisAwal) }};

    function opsiBarang() {
        return '<option value="">— Pilih barang —</option>' + Object.entries(dataBarang).map(([kode, nama]) =>
            `<option value="${kode}">${kode} — ${nama}</option>`
        ).join('');
    }

    function tambahBaris() {
        const i = indeksBaris++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="td"><select name="items[${i}][kode]" class="input" required>${opsiBarang()}</select></td>
            <td class="td"><input type="number" name="items[${i}][jumlah_faktur]" min="1" step="1" value="" class="input input-faktur" required oninput="cekJumlah(this)"></td>
            <td class="td"><input type="number" name="items[${i}][jumlah_baik]" min="0" step="1" value="" class="input input-baik" required oninput="cekJumlah(this)"></td>
            <td class="td"><input type="number" name="items[${i}][jumlah_rusak]" min="0" step="1" value="0" class="input input-rusak" required oninput="cekJumlah(this)"></td>
            <td class="td"><input type="text" name="items[${i}][catatan]" class="input" placeholder="Catatan kondisi"></td>
            <td class="td text-center"><button type="button" onclick="hapusBaris(this)" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/></svg></button></td>`;
        document.getElementById('barisBarang').appendChild(tr);
    }

    function hapusBaris(button) {
        if (document.querySelectorAll('#barisBarang tr').length <= 1) return;
        button.closest('tr').remove();
    }

    function cekJumlah(input) {
        const tr = input.closest('tr');
        const faktur = Number(tr.querySelector('.input-faktur').value || 0);
        const baik = Number(tr.querySelector('.input-baik').value || 0);
        const rusak = Number(tr.querySelector('.input-rusak').value || 0);
        [tr.querySelector('.input-faktur'), tr.querySelector('.input-baik'), tr.querySelector('.input-rusak')].forEach(el => el.classList.remove('border-rose-400', 'ring-2', 'ring-rose-100'));
        if (faktur > 0 && baik + rusak !== faktur) {
            [tr.querySelector('.input-faktur'), tr.querySelector('.input-baik'), tr.querySelector('.input-rusak')].forEach(el => el.classList.add('border-rose-400', 'ring-2', 'ring-rose-100'));
        }
    }

    function toggleJatuhTempo() {
        document.getElementById('jatuhTempoBox').classList.toggle('hidden', document.getElementById('status_bayar').value !== 'utang');
    }
    document.addEventListener('DOMContentLoaded', toggleJatuhTempo);
</script>
@endpush
