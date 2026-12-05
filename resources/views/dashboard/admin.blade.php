@extends('layouts.app')

@section('title', 'Dashboard Admin Gudang')
@section('subtitle', 'Pantau stok, restock alert, dan proses pengadaan barang')

@section('content')
    <div class="relative overflow-hidden rounded-3xl bg-forest-950 p-6 text-white shadow-[0_24px_60px_-36px_rgb(20_53_43_/_0.8)] sm:p-7">
        <div class="sun-grid pointer-events-none absolute inset-0 opacity-30"></div>
        <div class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full border border-brand-300/20"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="eyebrow text-brand-300">Ruang Admin Gudang</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight">Gudang Sinar Mart</h2>
                <p class="mt-1 max-w-xl text-sm text-forest-100/65">{{ $totalAktif }} barang aktif · {{ $stokMenipis->count() }} stok menipis · {{ $poAktif->count() }} PO berjalan.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('barang.create') }}" class="btn bg-brand-400 text-forest-950 hover:bg-brand-300 focus:ring-brand-300/30">
                    <x-icon name="plus" class="h-4 w-4" /> Barang Baru
                </a>
                <a href="{{ route('penerimaan.create') }}" class="btn border border-white/15 bg-white/5 text-white hover:bg-white/10 focus:ring-white/10">
                    <x-icon name="warehouse" class="h-4 w-4" /> Barang Masuk
                </a>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Total Barang</p>
                    <p class="stat-value mt-2">{{ $totalBarang }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $totalAktif }} barang aktif</p>
                </div>
                <div class="rounded-2xl bg-sky-50 p-3 text-sky-600"><x-icon name="box" class="h-6 w-6" /></div>
            </div>
        </div>
        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Stok Menipis</p>
                    <p class="stat-value mt-2 text-amber-600">{{ $stokMenipis->count() }}</p>
                    <p class="mt-1 text-xs text-slate-400">Perlu segera dipesan</p>
                </div>
                <div class="rounded-2xl bg-amber-50 p-3 text-amber-600"><x-icon name="alert" class="h-6 w-6" /></div>
            </div>
        </div>
        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">PO Berjalan</p>
                    <p class="stat-value mt-2">{{ $poAktif->count() }}</p>
                    <p class="mt-1 text-xs text-slate-400">Menunggu penerimaan</p>
                </div>
                <div class="rounded-2xl bg-brand-50 p-3 text-brand-600"><x-icon name="receipt" class="h-6 w-6" /></div>
            </div>
        </div>
        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Penerimaan Menunggu</p>
                    <p class="stat-value mt-2">{{ $penerimaanMenunggu->count() }}</p>
                    <p class="mt-1 text-xs text-slate-400">Menunggu verifikasi Pemilik</p>
                </div>
                <div class="rounded-2xl bg-rose-50 p-3 text-rose-600"><x-icon name="warehouse" class="h-6 w-6" /></div>
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Restock Alert</h2>
                    <p class="text-xs text-slate-500">Stok ≤ batas minimum yang ditetapkan Pemilik</p>
                </div>
                <a href="{{ route('stok.index') }}" class="btn-secondary btn-sm">Lihat Semua</a>
            </div>
            <div class="table-wrap">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="th">Barang</th>
                            <th class="th">Stok</th>
                            <th class="th">Min.</th>
                            <th class="th"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stokMenipis as $barang)
                            <tr class="hover:bg-slate-50/70">
                                <td class="td">
                                    <p class="font-semibold text-slate-800">{{ $barang->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $barang->kode }} · {{ $barang->satuan }}</p>
                                </td>
                                <td class="td"><span class="badge-red">{{ $barang->stok }}</span></td>
                                <td class="td">{{ $barang->stok_minimum }}</td>
                                <td class="td text-right">
                                    <a href="{{ route('purchase-order.create', ['barang' => $barang->kode]) }}" class="btn-secondary btn-sm">Pesan</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="td py-8 text-center text-slate-500">Semua stok aman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">PO Menunggu Penerimaan</h2>
                        <p class="text-xs text-slate-500">Dokumen pengadaan aktif</p>
                    </div>
                    <a href="{{ route('purchase-order.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Buat PO</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($poAktif as $po)
                        <a href="{{ route('purchase-order.show', $po) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $po->no_po }}</p>
                                <p class="text-xs text-slate-500">{{ $po->pemasok?->nama }} · {{ $po->tanggal->format('d/m/Y') }}</p>
                            </div>
                            <span class="badge-amber">{{ $po->details->count() }} item</span>
                        </a>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-slate-500">Belum ada PO aktif.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Penerimaan Terbaru</h2>
                        <p class="text-xs text-slate-500">Stok bertambah hanya setelah disetujui Pemilik</p>
                    </div>
                    <a href="{{ route('penerimaan.index') }}" class="btn-secondary btn-sm">Semua</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($penerimaanMenunggu as $item)
                        <a href="{{ route('penerimaan.show', $item) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $item->no_faktur }}</p>
                                <p class="text-xs text-slate-500">{{ $item->pemasok?->nama }} · {{ $item->tanggal->format('d/m/Y') }}</p>
                            </div>
                            <span class="badge-amber">{{ $item->labelVerifikasi() }}</span>
                        </a>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-slate-500">Tidak ada antrean verifikasi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <a href="{{ route('barang.create') }}" class="card card-body group transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="mb-3 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="plus" class="h-5 w-5" /></div>
            <p class="font-bold text-slate-900">Daftarkan Barang Baru</p>
            <p class="mt-1 text-xs text-slate-500">Tambahkan barcode, harga beli, dan stok awal.</p>
        </a>
        <a href="{{ route('purchase-order.create') }}" class="card card-body group transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="mb-3 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600"><x-icon name="receipt" class="h-5 w-5" /></div>
            <p class="font-bold text-slate-900">Terbitkan PO</p>
            <p class="mt-1 text-xs text-slate-500">Pesan barang ke salah satu dari 12 pemasok.</p>
        </a>
        <a href="{{ route('penerimaan.create') }}" class="card card-body group transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="mb-3 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><x-icon name="warehouse" class="h-5 w-5" /></div>
            <p class="font-bold text-slate-900">Catat Barang Masuk</p>
            <p class="mt-1 text-xs text-slate-500">Input jumlah baik dan rusak sesuai faktur.</p>
        </a>
    </div>
@endsection
