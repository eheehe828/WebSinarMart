@extends('layouts.app')

@section('title', 'Purchase Order')
@section('subtitle', 'Dokumen pesanan pembelian barang ke pemasok')

@section('content')
    <div class="card">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('purchase-order.index') }}" class="{{ ! $status ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Semua</a>
                <a href="{{ route('purchase-order.index', ['status' => 'menunggu_penerimaan']) }}" class="{{ $status === 'menunggu_penerimaan' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Menunggu Penerimaan</a>
                <a href="{{ route('purchase-order.index', ['status' => 'selesai']) }}" class="{{ $status === 'selesai' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Selesai</a>
            </div>
            <a href="{{ route('purchase-order.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Buat PO</a>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">No. PO</th>
                        <th class="th">Pemasok</th>
                        <th class="th">Tanggal</th>
                        <th class="th">Jumlah Item</th>
                        <th class="th">Dibuat Oleh</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($purchaseOrder as $po)
                        <tr class="hover:bg-slate-50/70">
                            <td class="td font-mono text-xs font-bold text-slate-900">{{ $po->no_po }}</td>
                            <td class="td">{{ $po->pemasok?->nama }}</td>
                            <td class="td">{{ $po->tanggal->format('d/m/Y') }}</td>
                            <td class="td">{{ $po->details->count() }} item</td>
                            <td class="td">{{ $po->pembuat?->nama }}</td>
                            <td class="td">
                                @if($po->status === 'menunggu_penerimaan')
                                    <span class="badge-amber">Menunggu Penerimaan</span>
                                @elseif($po->status === 'selesai')
                                    <span class="badge-green">Selesai</span>
                                @else
                                    <span class="badge-slate">Dibatalkan</span>
                                @endif
                                @if($po->penerimaan->where('status_verifikasi', 'menunggu')->isNotEmpty())
                                    <span class="badge-amber mt-1 block w-fit">Dalam Penerimaan</span>
                                @endif
                            </td>
                            <td class="td text-right">
                                <a href="{{ route('purchase-order.show', $po) }}" class="btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="td py-12 text-center text-slate-500">Belum ada Purchase Order.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($purchaseOrder->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-5">{{ $purchaseOrder->links() }}</div>
        @endif
    </div>
@endsection
