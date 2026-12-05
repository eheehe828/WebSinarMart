@extends('layouts.app')

@section('title', 'Dashboard Pemasok')
@section('subtitle', 'Pesanan, pengiriman, dan klaim barang untuk mitra Sinar Mart')

@section('content')
    <div class="relative overflow-hidden rounded-3xl bg-forest-950 p-6 text-white shadow-[0_24px_60px_-36px_rgb(20_53_43_/_0.8)] sm:p-8">
        <div class="sun-grid pointer-events-none absolute inset-0 opacity-30"></div>
        <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full border border-brand-300/20"></div>
        <div class="pointer-events-none absolute -bottom-24 right-10 h-48 w-48 rounded-full bg-brand-400/15 blur-3xl"></div>

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="eyebrow text-brand-300">Portal Kemitraan</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ $pemasok?->nama ?? 'Mitra Pemasok' }}</h2>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-forest-100/70">
                    Pantau pesanan dari Admin Gudang, kirim faktur pengiriman, dan tangani klaim barang rusak.
                    Stok toko tetap menunggu persetujuan Pemilik sebelum bertambah.
                </p>
                <div class="mt-5 flex flex-wrap gap-2">
                    <a href="{{ route('portal-pemasok.penerimaan.create') }}" class="btn bg-brand-400 text-forest-950 hover:bg-brand-300 focus:ring-brand-300/30">
                        <x-icon name="plus" class="h-4 w-4" /> Buat Faktur Pengiriman
                    </a>
                    <a href="{{ route('portal-pemasok.purchase-order.index') }}" class="btn border border-white/15 bg-white/5 text-white hover:bg-white/10 focus:ring-white/10">
                        <x-icon name="receipt" class="h-4 w-4" /> Lihat Pesanan
                    </a>
                </div>
            </div>

            <div class="relative flex h-24 w-24 shrink-0 items-center justify-center rounded-3xl border border-white/10 bg-white/5 text-brand-300 backdrop-blur-sm">
                <x-logo class="h-14 w-14" />
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-stone-500">Total Pesanan</p>
                    <p class="stat-value mt-2">{{ $totalPo }}</p>
                    <p class="mt-1 text-xs text-stone-400">Sepanjang kemitraan</p>
                </div>
                <div class="rounded-2xl bg-brand-50 p-3 text-brand-700"><x-icon name="receipt" class="h-6 w-6" /></div>
            </div>
        </div>
        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-stone-500">Perlu Dikirim</p>
                    <p class="stat-value mt-2 text-brand-700">{{ $poMenunggu }}</p>
                    <p class="mt-1 text-xs text-stone-400">PO menunggu penerimaan</p>
                </div>
                <div class="rounded-2xl bg-brand-50 p-3 text-brand-700"><x-icon name="truck" class="h-6 w-6" /></div>
            </div>
        </div>
        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-stone-500">Menunggu Verifikasi</p>
                    <p class="stat-value mt-2">{{ $penerimaanMenunggu }}</p>
                    <p class="mt-1 text-xs text-stone-400">Faktur yang sudah dikirim</p>
                </div>
                <div class="rounded-2xl bg-sky-50 p-3 text-sky-700"><x-icon name="warehouse" class="h-6 w-6" /></div>
            </div>
        </div>
        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-stone-500">Klaim Terbuka</p>
                    <p class="stat-value mt-2 {{ $klaimTerbuka > 0 ? 'text-rose-600' : '' }}">{{ $klaimTerbuka }}</p>
                    <p class="mt-1 text-xs text-stone-400">Barang rusak dari penerimaan</p>
                </div>
                <div class="rounded-2xl bg-rose-50 p-3 text-rose-600"><x-icon name="refresh" class="h-6 w-6" /></div>
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
                <div>
                    <h2 class="section-title">Pesanan Terbaru</h2>
                    <p class="text-xs text-stone-500">Purchase Order yang ditujukan ke perusahaan Anda</p>
                </div>
                <a href="{{ route('portal-pemasok.purchase-order.index') }}" class="btn-secondary btn-sm">Semua</a>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse($poTerbaru as $po)
                    <a href="{{ route('portal-pemasok.purchase-order.show', $po) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-brand-50/40">
                        <div class="min-w-0">
                            <p class="font-mono text-xs font-bold text-forest-950">{{ $po->no_po }}</p>
                            <p class="mt-0.5 text-xs text-stone-500">{{ $po->tanggal->format('d/m/Y') }} · {{ $po->details->count() }} jenis barang</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($po->status === 'menunggu_penerimaan')
                                <span class="badge-amber">Perlu Dikirim</span>
                            @elseif($po->status === 'selesai')
                                <span class="badge-green">Selesai</span>
                            @else
                                <span class="badge-slate">Dibatalkan</span>
                            @endif
                            <x-icon name="chevron-right" class="h-4 w-4 text-stone-300" />
                        </div>
                    </a>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-stone-500">Belum ada pesanan masuk.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="border-b border-stone-100 px-5 py-4">
                <h2 class="section-title">Klaim Terbaru</h2>
                <p class="text-xs text-stone-500">Barang rusak dari faktur pengiriman</p>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse($klaim as $item)
                    <div class="px-5 py-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-forest-950">{{ $item->barang?->nama }}</p>
                            <span class="{{ $item->status === 'selesai' ? 'badge-green' : ($item->status === 'diklaim' ? 'badge-blue' : 'badge-amber') }}">
                                {{ ucfirst($item->status) }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-stone-500">{{ $item->jumlah }} unit · {{ $item->penerimaan?->no_faktur }}</p>
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-stone-500">Tidak ada klaim barang rusak.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card">
        <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
            <div>
                <h2 class="section-title">Pengiriman Terakhir</h2>
                <p class="text-xs text-stone-500">Faktur yang Anda kirimkan ke Sinar Mart</p>
            </div>
            <a href="{{ route('portal-pemasok.penerimaan.index') }}" class="btn-secondary btn-sm">Semua</a>
        </div>
        <div class="table-wrap">
            <table class="min-w-full divide-y divide-stone-100">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th class="th">No. Faktur</th>
                        <th class="th">Tanggal</th>
                        <th class="th">Jumlah</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($penerimaan as $item)
                        <tr class="transition hover:bg-brand-50/30">
                            <td class="td font-mono text-xs font-bold text-forest-950">{{ $item->no_faktur }}</td>
                            <td class="td">{{ $item->tanggal->format('d/m/Y') }}</td>
                            <td class="td">{{ $item->details->sum('jumlah_faktur') }} unit</td>
                            <td class="td">
                                <span class="{{ $item->status_verifikasi === 'disetujui' ? 'badge-green' : ($item->status_verifikasi === 'ditolak' ? 'badge-red' : 'badge-amber') }}">
                                    {{ $item->labelVerifikasi() }}
                                </span>
                            </td>
                            <td class="td text-right">
                                <a href="{{ route('portal-pemasok.penerimaan.show', $item) }}" class="btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="td py-10 text-center text-stone-500">Belum ada pengiriman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
