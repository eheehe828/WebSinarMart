@extends('layouts.app')

@section('title', 'Shift Kasir')
@section('subtitle', 'Buka, pantau, dan tutup shift beserta rekonsiliasi kas')

@section('content')
    @if(auth()->user()->isKasir() && ! $shiftAktif)
        <div class="card card-body flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-600"><x-icon name="clock" class="h-6 w-6" /></div>
                <div>
                    <p class="font-bold text-slate-900">Belum ada shift aktif</p>
                    <p class="mt-0.5 text-sm text-slate-500">Buka shift dan masukkan modal awal laci sebelum melayani transaksi.</p>
                </div>
            </div>
            <a href="{{ route('shift.buka') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Buka Shift</a>
        </div>
    @endif

    @if($shiftAktif)
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand-600 to-emerald-700 p-6 text-white shadow-lg">
            <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/10"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold"><span class="h-2 w-2 animate-pulse rounded-full bg-emerald-300"></span> Shift Aktif</p>
                    <h2 class="mt-2 text-xl font-bold">{{ $shiftAktif->labelShift() }} · dibuka {{ $shiftAktif->waktu_buka->format('H:i') }}</h2>
                    <p class="text-sm text-brand-100">Modal awal Rp {{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('pos.index') }}" class="btn bg-white text-brand-700 hover:bg-brand-50"><x-icon name="cart" class="h-4 w-4" /> Buka POS</a>
                    <a href="{{ route('shift.show', $shiftAktif) }}" class="btn border border-white/30 bg-white/10 text-white hover:bg-white/20">Tutup Shift</a>
                </div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-bold text-slate-900">Riwayat Shift</h2>
            <p class="text-xs text-slate-500">{{ auth()->user()->isPemilik() ? 'Seluruh kasir' : 'Shift milik Anda' }}</p>
        </div>
        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">Kasir / Shift</th>
                        <th class="th">Buka</th>
                        <th class="th">Tutup</th>
                        <th class="th">Penjualan</th>
                        <th class="th">Uang Fisik</th>
                        <th class="th">Selisih</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shift as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="td">
                                <p class="font-semibold text-slate-900">{{ $item->kasir?->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $item->labelShift() }}</p>
                            </td>
                            <td class="td">{{ $item->waktu_buka->format('d/m/Y H:i') }}</td>
                            <td class="td">{{ $item->waktu_tutup?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="td font-semibold">Rp {{ number_format($ringkasan[$item->id]['total_penjualan'] ?? 0, 0, ',', '.') }}</td>
                            <td class="td">{{ $item->uang_fisik !== null ? 'Rp '.number_format($item->uang_fisik, 0, ',', '.') : '—' }}</td>
                            <td class="td">
                                @if($item->selisih !== null)
                                    <span class="{{ (float) $item->selisih < 0 ? 'badge-red' : ((float) $item->selisih > 0 ? 'badge-amber' : 'badge-green') }}">
                                        Rp {{ number_format($item->selisih, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="badge-slate">Belum tutup</span>
                                @endif
                            </td>
                            <td class="td">
                                @if($item->terkunci)
                                    <span class="badge-green"><x-icon name="check" class="h-3 w-3" /> Terkunci</span>
                                @else
                                    <span class="badge-amber">Aktif</span>
                                @endif
                            </td>
                            <td class="td text-right"><a href="{{ route('shift.show', $item) }}" class="btn-secondary btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="td py-12 text-center text-slate-500">Belum ada riwayat shift.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($shift->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-5">{{ $shift->links() }}</div>
        @endif
    </div>
@endsection
