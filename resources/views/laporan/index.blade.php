@extends('layouts.app')

@section('title', 'Laporan Keuangan')
@section('subtitle', 'Omzet, laba kotor, kerugian retur, dan performa barang — khusus Pemilik')

@section('content')
    <div class="card">
        <div class="flex flex-wrap gap-2 border-b border-slate-100 p-4 sm:p-5">
            <span class="mr-1 self-center text-xs font-semibold uppercase tracking-wider text-slate-500">Periode cepat:</span>
            <a href="{{ route('laporan.index', ['dari' => now()->toDateString(), 'sampai' => now()->toDateString()]) }}" class="btn-secondary btn-sm">Harian</a>
            <a href="{{ route('laporan.index', ['dari' => now()->subDays(6)->toDateString(), 'sampai' => now()->toDateString()]) }}" class="btn-secondary btn-sm">Mingguan</a>
            <a href="{{ route('laporan.index', ['dari' => now()->startOfMonth()->toDateString(), 'sampai' => now()->toDateString()]) }}" class="btn-secondary btn-sm">Bulanan</a>
            <button type="button" onclick="window.print()" class="btn-secondary btn-sm no-print"><x-icon name="printer" class="h-3.5 w-3.5" /> Cetak</button>
        </div>
        <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-col gap-2 p-4 sm:flex-row sm:items-end sm:p-5">
            <div class="flex-1">
                <label class="label" for="dari">Dari Tanggal</label>
                <input id="dari" name="dari" type="date" value="{{ $dari }}" class="input">
            </div>
            <div class="flex-1">
                <label class="label" for="sampai">Sampai Tanggal</label>
                <input id="sampai" name="sampai" type="date" value="{{ $sampai }}" class="input">
            </div>
            <button type="submit" class="btn-primary">Terapkan</button>
            <a href="{{ route('laporan.export', ['dari' => $dari, 'sampai' => $sampai]) }}" class="btn-secondary">
                <x-icon name="download" class="h-4 w-4" /> Export CSV
            </a>
        </form>
        <div class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500 sm:px-5">
            Periode: <b>{{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }}</b> – <b>{{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}</b>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Total Omzet</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">Rp {{ number_format($omzet, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $jumlahTransaksi }} transaksi lunas</p>
        </div>
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Laba Kotor</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">Rp {{ number_format($labaKotor, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Harga jual − harga beli</p>
        </div>
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Kerugian Retur</p>
            <p class="mt-2 text-2xl font-bold text-rose-600">Rp {{ number_format($kerugianRetur, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Barang rusak tidak layak jual</p>
        </div>
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Rata-rata / Transaksi</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">Rp {{ number_format($rataRata, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Nilai belanja rata-rata</p>
        </div>
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Total Diskon</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">Rp {{ number_format($diskon, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Otomatis + manual</p>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">Grafik Omzet Harian</h2>
                <p class="text-xs text-slate-500">Total transaksi lunas per hari pada periode terpilih</p>
            </div>
            <div class="p-5">
                @php $maks = max(1, $grafikHarian->max('total')); @endphp
                @if($grafikHarian->isEmpty())
                    <p class="py-12 text-center text-sm text-slate-500">Belum ada transaksi pada periode ini.</p>
                @else
                    <div class="flex h-56 items-end gap-1.5 overflow-x-auto">
                        @foreach($grafikHarian as $titik)
                            <div class="flex min-w-[46px] flex-1 flex-col items-center gap-2" title="Rp {{ number_format($titik->total, 0, ',', '.') }}">
                                <p class="text-[10px] font-semibold text-slate-500">Rp {{ number_format($titik->total / 1000, 0, ',', '.') }}k</p>
                                <div class="flex w-full items-end justify-center" style="height: 150px">
                                    <div class="w-full max-w-10 rounded-t-lg bg-gradient-to-t from-brand-600 to-brand-400" style="height: {{ max(4, ($titik->total / $maks) * 150) }}px"></div>
                                </div>
                                <p class="text-[10px] text-slate-500">{{ \Carbon\Carbon::parse($titik->tanggal)->format('d/m') }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">Komposisi Metode Bayar</h2>
                <p class="text-xs text-slate-500">Distribusi nilai pembayaran</p>
            </div>
            <div class="space-y-4 p-5">
                @foreach($komposisi as $metode => $baris)
                    @php
                        $persen = $omzet > 0 ? ($baris['total'] / $omzet) * 100 : 0;
                        $warna = $metode === 'tunai' ? 'bg-emerald-500' : ($metode === 'qris' ? 'bg-sky-500' : 'bg-violet-500');
                    @endphp
                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-sm">
                            <span class="font-semibold capitalize text-slate-700">{{ $metode }}</span>
                            <span class="text-slate-500">Rp {{ number_format($baris['total'], 0, ',', '.') }}</span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $warna }}" style="width: {{ max(2, $persen) }}%"></div>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $baris['jumlah'] }} transaksi · {{ number_format($persen, 1, ',', '.') }}%</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">Laba Kotor per Barang</h2>
                <p class="text-xs text-slate-500">Diurutkan dari laba tertinggi</p>
            </div>
            <div class="table-wrap">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="th">Barang</th>
                            <th class="th">Qty</th>
                            <th class="th">Omzet</th>
                            <th class="th">Laba Kotor</th>
                            <th class="th">Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($labaPerBarang as $baris)
                            <tr class="hover:bg-slate-50/70">
                                <td class="td">
                                    <p class="font-semibold text-slate-800">{{ $baris->nama }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $baris->kode }}</p>
                                </td>
                                <td class="td">{{ $baris->qty }} {{ $baris->satuan }}</td>
                                <td class="td">Rp {{ number_format($baris->omzet, 0, ',', '.') }}</td>
                                <td class="td font-semibold text-emerald-600">Rp {{ number_format($baris->laba, 0, ',', '.') }}</td>
                                <td class="td">
                                    <span class="badge-slate">{{ $baris->omzet > 0 ? number_format(($baris->laba / $baris->omzet) * 100, 1, ',', '.') : '0' }}%</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="td py-10 text-center text-slate-500">Belum ada penjualan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-base font-bold text-slate-900">Produk Terlaris</h2>
                    <p class="text-xs text-slate-500">Berdasarkan kuantitas terjual</p>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($terlaris as $item)
                        <div class="flex items-center gap-3 px-5 py-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-xs font-bold text-brand-700">{{ $loop->iteration }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $item->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $item->qty }} terjual</p>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-slate-500">Belum ada data.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Stok Menipis</h2>
                        <p class="text-xs text-slate-500">Perlu restock</p>
                    </div>
                    <span class="badge-red">{{ $stokMenipis->count() }}</span>
                </div>
                <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                    @forelse($stokMenipis as $barang)
                        <div class="flex items-center justify-between gap-3 px-5 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $barang->nama }}</p>
                                <p class="text-xs text-slate-500">Min. {{ $barang->stok_minimum }}</p>
                            </div>
                            <span class="badge-red">{{ $barang->stok }}</span>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-slate-500">Semua stok aman.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-bold text-slate-900">Transaksi Terakhir</h2>
            <p class="text-xs text-slate-500">10 transaksi lunas terakhir pada periode</p>
        </div>
        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr><th class="th">No. Transaksi</th><th class="th">Waktu</th><th class="th">Kasir</th><th class="th">Metode</th><th class="th text-right">Total</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transaksiTerakhir as $trx)
                        <tr>
                            <td class="td font-mono text-xs"><a href="{{ route('transaksi.show', $trx) }}" class="font-semibold text-brand-700 hover:underline">{{ $trx->no_transaksi }}</a></td>
                            <td class="td">{{ $trx->waktu->format('d/m/Y H:i') }}</td>
                            <td class="td">{{ $trx->shift?->kasir?->nama }}</td>
                            <td class="td">{{ $trx->labelMetode() }}</td>
                            <td class="td text-right font-semibold">Rp {{ number_format($trx->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="td py-8 text-center text-slate-500">Tidak ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
