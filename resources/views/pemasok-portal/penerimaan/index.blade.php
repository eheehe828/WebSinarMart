@extends('layouts.app')

@section('title', 'Pengiriman & Faktur')
@section('subtitle', 'Faktur yang dikirim ke Sinar Mart dan status verifikasinya')

@section('content')
    <div class="card">
        <div class="flex flex-col gap-3 border-b border-stone-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('portal-pemasok.penerimaan.index') }}" class="{{ ! $status ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Semua</a>
                <a href="{{ route('portal-pemasok.penerimaan.index', ['status' => 'menunggu']) }}" class="{{ $status === 'menunggu' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Menunggu Verifikasi</a>
                <a href="{{ route('portal-pemasok.penerimaan.index', ['status' => 'disetujui']) }}" class="{{ $status === 'disetujui' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Disetujui</a>
                <a href="{{ route('portal-pemasok.penerimaan.index', ['status' => 'ditolak']) }}" class="{{ $status === 'ditolak' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Ditolak</a>
            </div>
            <a href="{{ route('portal-pemasok.penerimaan.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Faktur Baru
            </a>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-stone-100">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th class="th">No. Faktur</th>
                        <th class="th">Tanggal</th>
                        <th class="th">PO</th>
                        <th class="th">Faktur / Baik / Rusak</th>
                        <th class="th">Pembayaran</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($penerimaan as $item)
                        <tr class="transition hover:bg-brand-50/30">
                            <td class="td font-mono text-xs font-bold text-forest-950">{{ $item->no_faktur }}</td>
                            <td class="td">{{ $item->tanggal->format('d/m/Y') }}</td>
                            <td class="td font-mono text-xs">{{ $item->purchaseOrder?->no_po ?? '—' }}</td>
                            <td class="td">
                                <span class="font-semibold">{{ $item->details->sum('jumlah_faktur') }}</span> /
                                <span class="font-semibold text-emerald-700">{{ $item->details->sum('jumlah_baik') }}</span> /
                                <span class="font-semibold text-rose-600">{{ $item->details->sum('jumlah_rusak') }}</span>
                            </td>
                            <td class="td">
                                <span class="{{ $item->sudahLunas() ? 'badge-green' : 'badge-amber' }}">{{ $item->labelPembayaran() }}</span>
                                @if($item->status_bayar === 'utang' && $item->jatuh_tempo)
                                    <p class="mt-1 text-[11px] text-stone-500">JT {{ $item->jatuh_tempo->format('d/m/Y') }}</p>
                                @endif
                            </td>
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
                        <tr><td colspan="7" class="td py-12 text-center text-stone-500">Belum ada faktur pengiriman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($penerimaan->hasPages())
            <div class="border-t border-stone-100 px-4 py-4 sm:px-5">{{ $penerimaan->links() }}</div>
        @endif
    </div>
@endsection
