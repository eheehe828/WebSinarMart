@extends('layouts.app')

@section('title', 'Detail Barang')
@section('subtitle', $barang->nama.' · '.$barang->kode)

@section('content')
    @php($pemilik = auth()->user()->isPemilik())
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card">
                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                    <div class="flex items-start gap-4">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                            <x-icon name="box" class="h-7 w-7" />
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-bold text-slate-900">{{ $barang->nama }}</h2>
                                @if($barang->aktif)
                                    <span class="badge-green">Aktif</span>
                                @else
                                    <span class="badge-slate">Nonaktif</span>
                                @endif
                                @if($barang->isStokMenipis())
                                    <span class="badge-red">Stok Menipis</span>
                                @endif
                            </div>
                            <p class="mt-1 font-mono text-sm text-slate-500">{{ $barang->kode }} · {{ $barang->kategori }} · {{ $barang->satuan }}</p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('barang.edit', $barang) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-3.5 w-3.5" /> Ubah</a>
                        <a href="{{ route('barang.index') }}" class="btn-ghost btn-sm">Kembali</a>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4 border-t border-slate-100 p-5 sm:grid-cols-4 sm:p-6">
                    <div>
                        <p class="text-xs text-slate-500">Harga Beli</p>
                        <p class="mt-1 font-bold text-slate-900">Rp {{ number_format($barang->harga_beli, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Harga Jual</p>
                        <p class="mt-1 font-bold text-slate-900">Rp {{ number_format($barang->harga_jual, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Margin per Unit</p>
                        <p class="mt-1 font-bold {{ (float) $barang->harga_jual >= (float) $barang->harga_beli ? 'text-emerald-600' : 'text-rose-600' }}">
                            Rp {{ number_format((float) $barang->harga_jual - (float) $barang->harga_beli, 0, ',', '.') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Stok Tercatat</p>
                        <p class="mt-1 font-bold {{ $barang->isStokMenipis() ? 'text-rose-600' : 'text-slate-900' }}">{{ $barang->stok }} {{ $barang->satuan }}</p>
                        <p class="text-[11px] text-slate-400">Min. {{ $barang->stok_minimum }}</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-base font-bold text-slate-900">Riwayat Penjualan Barang</h3>
                    <p class="text-xs text-slate-500">Harga pada riwayat tidak berubah meskipun harga jual diperbarui.</p>
                </div>
                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="th">Transaksi</th>
                                <th class="th">Waktu</th>
                                <th class="th">Qty</th>
                                <th class="th">Harga Satuan</th>
                                <th class="th">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($riwayat as $detail)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="td font-mono text-xs font-semibold">{{ $detail->transaksi?->no_transaksi }}</td>
                                    <td class="td">{{ $detail->transaksi?->waktu?->format('d/m/Y H:i') }}</td>
                                    <td class="td">{{ $detail->jumlah }}</td>
                                    <td class="td">Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                                    <td class="td font-semibold">Rp {{ number_format($detail->subtotal(), 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="td py-8 text-center text-slate-500">Belum ada penjualan untuk barang ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Statistik Penjualan</h3>
                <div class="mt-4 space-y-3">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-slate-500">Total Qty Terjual</p>
                        <p class="mt-1 text-xl font-bold text-slate-900">{{ $totalTerjual }} {{ $barang->satuan }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-slate-500">Total Omzet</p>
                        <p class="mt-1 text-xl font-bold text-slate-900">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>

            @if($pemilik)
                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Penetapan Harga &amp; Stok Minimum</h3>
                    <p class="mt-1 text-xs text-slate-500">Khusus Pemilik. Harga jual di bawah harga beli memerlukan otorisasi dan alasan.</p>
                    <form method="POST" action="{{ route('barang.harga', $barang) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="label" for="harga_jual_quick">Harga Jual</label>
                            <input id="harga_jual_quick" name="harga_jual" type="number" min="0" step="1" value="{{ old('harga_jual', (float) $barang->harga_jual) }}" required class="input" oninput="cekOtorisasi()">
                        </div>
                        <div>
                            <label class="label" for="stok_minimum_quick">Stok Minimum</label>
                            <input id="stok_minimum_quick" name="stok_minimum" type="number" min="0" step="1" value="{{ old('stok_minimum', $barang->stok_minimum) }}" required class="input">
                        </div>
                        <div id="otorisasiQuick" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3">
                            <label class="flex items-start gap-2 text-xs font-semibold text-amber-800">
                                <input type="checkbox" name="otorisasi_harga" value="1" class="mt-0.5 rounded border-amber-300 text-amber-600">
                                Otorisasi khusus harga jual &lt; harga beli
                            </label>
                            <input type="text" name="alasan_harga" placeholder="Alasan otorisasi" class="input mt-2 text-xs">
                        </div>
                        <button type="submit" class="btn-primary w-full"><x-icon name="check" class="h-4 w-4" /> Simpan Harga</button>
                    </form>
                </div>

                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Status Keaktifan</h3>
                    <p class="mt-1 text-xs text-slate-500">Soft delete: barang nonaktif tidak tampil di kasir.</p>
                    <form method="POST" action="{{ route('barang.status', $barang) }}" class="mt-4 space-y-2">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="aktif" value="{{ $barang->aktif ? 0 : 1 }}">
                        <input type="text" name="alasan" placeholder="Alasan (opsional)" class="input">
                        <button type="submit" class="{{ $barang->aktif ? 'btn-danger' : 'btn-primary' }} w-full">
                            {{ $barang->aktif ? 'Nonaktifkan Barang' : 'Aktifkan Kembali' }}
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function cekOtorisasi() {
        const jual = Number(document.getElementById('harga_jual_quick').value);
        const beli = {{ (float) $barang->harga_beli }};
        document.getElementById('otorisasiQuick').classList.toggle('hidden', !(jual < beli));
    }
    cekOtorisasi();
</script>
@endpush
