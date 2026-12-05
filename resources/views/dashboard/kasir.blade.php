@extends('layouts.app')

@section('title', 'Dashboard Kasir')
@section('subtitle', 'Kelola shift dan transaksi penjualan Anda')

@section('content')
    @if($shiftAktif)
        <div class="relative overflow-hidden rounded-3xl bg-forest-950 p-6 text-white shadow-[0_24px_60px_-36px_rgb(20_53_43_/_0.8)] sm:p-8">
            <div class="sun-grid pointer-events-none absolute inset-0 opacity-30"></div>
            <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full border border-brand-300/20"></div>
            <div class="absolute -bottom-24 right-16 h-56 w-56 rounded-full bg-brand-400/10 blur-2xl"></div>
            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-brand-200">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-brand-400"></span> Shift Aktif
                    </p>
                    <h2 class="mt-3 text-2xl font-bold tracking-tight">{{ $shiftAktif->labelShift() }} · {{ $shiftAktif->kasir?->nama ?? auth()->user()->nama }}</h2>
                    <p class="mt-1 text-sm text-forest-100/65">Dibuka {{ $shiftAktif->waktu_buka->format('d/m/Y H:i') }} · Modal awal Rp {{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('pos.index') }}" class="btn bg-brand-400 text-forest-950 hover:bg-brand-300">
                        <x-icon name="cart" class="h-4 w-4" /> Mulai Transaksi
                    </a>
                    <a href="{{ route('shift.show', $shiftAktif) }}" class="btn border border-white/20 bg-white/5 text-white hover:bg-white/10">
                        <x-icon name="clock" class="h-4 w-4" /> Tutup Shift
                    </a>
                </div>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card card-body">
                <p class="text-sm font-medium text-slate-500">Penjualan Shift Ini</p>
                <p class="stat-value mt-2">Rp {{ number_format($ringkasan['total_penjualan'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $ringkasan['jumlah_transaksi'] }} transaksi</p>
            </div>
            <div class="card card-body">
                <p class="text-sm font-medium text-slate-500">Tunai</p>
                <p class="stat-value mt-2">Rp {{ number_format($ringkasan['penjualan_tunai'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-400">Masuk laci kas</p>
            </div>
            <div class="card card-body">
                <p class="text-sm font-medium text-slate-500">Non-Tunai</p>
                <p class="stat-value mt-2">Rp {{ number_format($ringkasan['penjualan_qris'] + $ringkasan['penjualan_transfer'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-400">QRIS + transfer</p>
            </div>
            <div class="card card-body">
                <p class="text-sm font-medium text-slate-500">Uang Seharusnya</p>
                <p class="stat-value mt-2">Rp {{ number_format($ringkasan['uang_seharusnya'], 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-slate-400">Modal + tunai − pengeluaran</p>
            </div>
        </div>
    @else
        <div class="card card-body flex flex-col items-center justify-center py-12 text-center">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                <x-icon name="clock" class="h-8 w-8" />
            </div>
            <h2 class="mt-4 text-xl font-bold text-slate-900">Shift belum dibuka</h2>
            <p class="mt-2 max-w-md text-sm text-slate-500">Buka shift dan masukkan modal awal laci sebelum memulai transaksi penjualan.</p>
            <a href="{{ route('shift.buka') }}" class="btn-primary mt-5"><x-icon name="plus" class="h-4 w-4" /> Buka Shift Sekarang</a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Transaksi Hari Ini (Anda)</p>
            <p class="stat-value mt-2">{{ $jumlahTransaksiHariIni }}</p>
            <p class="mt-1 text-xs text-slate-400">Total Rp {{ number_format($penjualanHariIni, 0, ',', '.') }}</p>
        </div>
        <div class="card card-body flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Retur Pelanggan</p>
                <p class="mt-1 text-xs text-slate-400">Ajukan retur maksimal 2 hari setelah pembelian.</p>
            </div>
            <a href="{{ route('retur.create') }}" class="btn-secondary btn-sm">Buat Retur</a>
        </div>
    </div>

    <div class="card">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Transaksi Terakhir</h2>
                <p class="text-xs text-slate-500">Transaksi yang tercatat pada shift Anda</p>
            </div>
            <a href="{{ route('transaksi.index') }}" class="btn-secondary btn-sm">Riwayat</a>
        </div>
        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">No. Transaksi</th>
                        <th class="th">Waktu</th>
                        <th class="th">Metode</th>
                        <th class="th">Total</th>
                        <th class="th">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transaksiTerakhir as $trx)
                        <tr class="hover:bg-slate-50/70">
                            <td class="td font-mono text-xs font-semibold text-slate-800">{{ $trx->no_transaksi }}</td>
                            <td class="td">{{ $trx->waktu->format('d/m/Y H:i') }}</td>
                            <td class="td">{{ $trx->labelMetode() }}</td>
                            <td class="td font-semibold">Rp {{ number_format($trx->total, 0, ',', '.') }}</td>
                            <td class="td">
                                <a href="{{ route('transaksi.show', $trx) }}">
                                    <span class="{{ $trx->status === 'diduga_duplikat' ? 'badge-red' : 'badge-green' }}">{{ $trx->status === 'diduga_duplikat' ? 'Diduga Duplikat' : 'Lunas' }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="td py-8 text-center text-slate-500">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
