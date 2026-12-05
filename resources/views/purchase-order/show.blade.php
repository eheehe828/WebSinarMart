@extends('layouts.app')

@section('title', 'Detail Purchase Order')
@section('subtitle', $purchaseOrder->no_po)

@section('content')
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-mono text-xl font-bold text-slate-900">{{ $purchaseOrder->no_po }}</h2>
                        @if($purchaseOrder->status === 'menunggu_penerimaan')
                            <span class="badge-amber">Menunggu Penerimaan</span>
                        @elseif($purchaseOrder->status === 'selesai')
                            <span class="badge-green">Selesai</span>
                        @else
                            <span class="badge-slate">Dibatalkan</span>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-slate-500">Diterbitkan {{ $purchaseOrder->tanggal->format('d/m/Y') }} oleh {{ $purchaseOrder->pembuat?->nama }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('penerimaan.create', ['po' => $purchaseOrder->id]) }}" class="btn-primary btn-sm"><x-icon name="warehouse" class="h-3.5 w-3.5" /> Catat Penerimaan</a>
                    <a href="{{ route('purchase-order.index') }}" class="btn-ghost btn-sm">Kembali</a>
                </div>
            </div>

            <div class="grid gap-4 border-b border-slate-100 p-5 sm:grid-cols-3 sm:p-6">
                <div>
                    <p class="text-xs text-slate-500">Pemasok</p>
                    <p class="mt-1 font-semibold text-slate-900">{{ $purchaseOrder->pemasok?->nama }}</p>
                    <p class="text-xs text-slate-500">{{ $purchaseOrder->pemasok?->kontak }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Jumlah Item</p>
                    <p class="mt-1 font-semibold text-slate-900">{{ $purchaseOrder->details->count() }} jenis barang</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Total Estimasi</p>
                    <p class="mt-1 font-bold text-slate-900">Rp {{ number_format($purchaseOrder->details->sum(fn ($d) => $d->subtotal()), 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="table-wrap">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="th">Barang</th>
                            <th class="th">Qty</th>
                            <th class="th">Harga Beli</th>
                            <th class="th text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($purchaseOrder->details as $detail)
                            <tr>
                                <td class="td">
                                    <p class="font-semibold text-slate-800">{{ $detail->barang?->nama }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $detail->kode_barang }}</p>
                                </td>
                                <td class="td">{{ $detail->jumlah }} {{ $detail->barang?->satuan }}</td>
                                <td class="td">Rp {{ number_format($detail->harga_beli, 0, ',', '.') }}</td>
                                <td class="td text-right font-semibold">Rp {{ number_format($detail->subtotal(), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50">
                        <tr>
                            <td colspan="3" class="td text-right font-bold">Total</td>
                            <td class="td text-right font-bold text-slate-900">Rp {{ number_format($purchaseOrder->details->sum(fn ($d) => $d->subtotal()), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Status Pengadaan</h3>
                <ol class="mt-4 space-y-3">
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><x-icon name="check" class="h-3.5 w-3.5" /></span>
                        <div><p class="text-xs font-semibold text-slate-800">PO diterbitkan</p><p class="text-[11px] text-slate-500">{{ $purchaseOrder->tanggal->format('d/m/Y') }}</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $purchaseOrder->penerimaan->isNotEmpty() ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">
                            <x-icon name="warehouse" class="h-3.5 w-3.5" />
                        </span>
                        <div><p class="text-xs font-semibold text-slate-800">Penerimaan dicatat</p><p class="text-[11px] text-slate-500">{{ $purchaseOrder->penerimaan->isNotEmpty() ? $purchaseOrder->penerimaan->count().' dokumen' : 'Belum ada' }}</p></div>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $purchaseOrder->status === 'selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">
                            <x-icon name="shield" class="h-3.5 w-3.5" />
                        </span>
                        <div><p class="text-xs font-semibold text-slate-800">Verifikasi Pemilik</p><p class="text-[11px] text-slate-500">{{ $purchaseOrder->status === 'selesai' ? 'Selesai' : 'Menunggu' }}</p></div>
                    </li>
                </ol>
            </div>

            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Penerimaan Terkait</h3>
                <div class="mt-3 space-y-2">
                    @forelse($purchaseOrder->penerimaan as $terima)
                        <a href="{{ route('penerimaan.show', $terima) }}" class="block rounded-xl border border-slate-200 px-3 py-2 transition hover:border-brand-300 hover:bg-brand-50/40">
                            <p class="text-xs font-semibold text-slate-800">{{ $terima->no_faktur }}</p>
                            <p class="text-[11px] text-slate-500">{{ $terima->tanggal->format('d/m/Y') }} · {{ $terima->labelVerifikasi() }}</p>
                        </a>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada penerimaan untuk PO ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
