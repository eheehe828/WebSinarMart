@extends('layouts.app')

@section('title', 'Pembayaran Pemasok')
@section('subtitle', 'Status tunai, utang dagang, dan pelunasan faktur pengadaan')

@section('content')
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Jumlah Faktur Utang</p>
            <p class="stat-value mt-2 text-amber-600">{{ $ringkasan['jumlah_utang'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Belum dilunasi</p>
        </div>
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Total Utang Dagang</p>
            <p class="stat-value mt-2 text-rose-600">Rp {{ number_format($ringkasan['total_utang'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Nilai faktur yang masih terbuka</p>
        </div>
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Total Sudah Lunas</p>
            <p class="stat-value mt-2 text-emerald-600">Rp {{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Tunai + utang yang dilunasi</p>
        </div>
    </div>

    <div class="card">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('penerimaan.pembayaran') }}" class="{{ ! $status ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Semua</a>
                <a href="{{ route('penerimaan.pembayaran', ['status' => 'utang']) }}" class="{{ $status === 'utang' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Utang Dagang</a>
                <a href="{{ route('penerimaan.pembayaran', ['status' => 'lunas']) }}" class="{{ $status === 'lunas' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Lunas</a>
            </div>
            <a href="{{ route('penerimaan.index') }}" class="btn-secondary btn-sm">Daftar Penerimaan</a>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">Faktur</th>
                        <th class="th">Pemasok</th>
                        <th class="th">Tanggal</th>
                        <th class="th">Nilai</th>
                        <th class="th">Status</th>
                        <th class="th">Jatuh Tempo</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($penerimaan as $faktur)
                        <tr class="hover:bg-slate-50/70">
                            <td class="td">
                                <p class="font-mono text-xs font-bold text-slate-900">{{ $faktur->no_faktur }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">{{ $faktur->labelVerifikasi() }}</p>
                            </td>
                            <td class="td">{{ $faktur->pemasok?->nama }}</td>
                            <td class="td">{{ $faktur->tanggal->format('d/m/Y') }}</td>
                            <td class="td font-semibold">Rp {{ number_format($faktur->totalNilai(), 0, ',', '.') }}</td>
                            <td class="td">
                                <span class="{{ $faktur->sudahLunas() ? 'badge-green' : 'badge-amber' }}">{{ $faktur->labelPembayaran() }}</span>
                                @if($faktur->dilunasi_pada)
                                    <p class="mt-1 text-[11px] text-slate-500">Dilunasi {{ $faktur->dilunasi_pada->format('d/m/Y') }}</p>
                                @endif
                            </td>
                            <td class="td">
                                @if($faktur->jatuh_tempo)
                                    <span class="{{ ! $faktur->sudahLunas() && $faktur->jatuh_tempo->isPast() ? 'text-rose-600 font-semibold' : '' }}">
                                        {{ $faktur->jatuh_tempo->format('d/m/Y') }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="td text-right">
                                <a href="{{ route('penerimaan.show', $faktur) }}" class="btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="td py-12 text-center text-slate-500">Belum ada faktur pembayaran pemasok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($penerimaan->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-5">{{ $penerimaan->links() }}</div>
        @endif
    </div>
@endsection
