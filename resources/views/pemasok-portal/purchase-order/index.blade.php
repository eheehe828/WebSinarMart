@extends('layouts.app')

@section('title', 'Pesanan Masuk')
@section('subtitle', 'Purchase Order dari Admin Gudang Sinar Mart')

@section('content')
    <div class="card">
        <div class="flex flex-col gap-3 border-b border-stone-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('portal-pemasok.purchase-order.index') }}" class="{{ ! $status ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Semua</a>
                <a href="{{ route('portal-pemasok.purchase-order.index', ['status' => 'menunggu_penerimaan']) }}" class="{{ $status === 'menunggu_penerimaan' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Perlu Dikirim</a>
                <a href="{{ route('portal-pemasok.purchase-order.index', ['status' => 'selesai']) }}" class="{{ $status === 'selesai' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Selesai</a>
            </div>
            <a href="{{ route('portal-pemasok.penerimaan.create') }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> Buat Faktur
            </a>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-stone-100">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th class="th">No. PO</th>
                        <th class="th">Tanggal</th>
                        <th class="th">Jumlah Item</th>
                        <th class="th">Nilai Estimasi</th>
                        <th class="th">Penerimaan</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($purchaseOrder as $po)
                        <tr class="transition hover:bg-brand-50/30">
                            <td class="td font-mono text-xs font-bold text-forest-950">{{ $po->no_po }}</td>
                            <td class="td">{{ $po->tanggal->format('d/m/Y') }}</td>
                            <td class="td">{{ $po->details->count() }} jenis</td>
                            <td class="td font-semibold">Rp {{ number_format($po->details->sum(fn ($d) => $d->jumlah * $d->harga_beli), 0, ',', '.') }}</td>
                            <td class="td">{{ $po->penerimaan->count() }} faktur</td>
                            <td class="td">
                                @if($po->status === 'menunggu_penerimaan')
                                    <span class="badge-amber">Perlu Dikirim</span>
                                @elseif($po->status === 'selesai')
                                    <span class="badge-green">Selesai</span>
                                @else
                                    <span class="badge-slate">Dibatalkan</span>
                                @endif
                            </td>
                            <td class="td text-right">
                                <a href="{{ route('portal-pemasok.purchase-order.show', $po) }}" class="btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="td py-12 text-center text-stone-500">Belum ada pesanan untuk pemasok ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($purchaseOrder->hasPages())
            <div class="border-t border-stone-100 px-4 py-4 sm:px-5">{{ $purchaseOrder->links() }}</div>
        @endif
    </div>
@endsection
