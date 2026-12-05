@extends('layouts.app')

@section('title', 'Pemasok')
@section('subtitle', '12 pemasok tetap Toko Sinar Mart')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($pemasok as $item)
            <div class="card card-body">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                            <x-icon name="truck" class="h-5 w-5" />
                        </div>
                        <div>
                            <p class="font-bold text-slate-900">{{ $item->nama }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $item->kontak ?: 'Kontak belum diisi' }}</p>
                        </div>
                    </div>
                    <span class="badge-slate">#{{ $item->id }}</span>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 text-center">
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <p class="text-lg font-bold text-slate-900">{{ $item->purchase_order_count }}</p>
                        <p class="text-[11px] text-slate-500">Purchase Order</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <p class="text-lg font-bold text-slate-900">{{ $item->penerimaan_count }}</p>
                        <p class="text-[11px] text-slate-500">Penerimaan</p>
                    </div>
                </div>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('purchase-order.create') }}" class="btn-secondary btn-sm flex-1">Buat PO</a>
                    <a href="{{ route('penerimaan.create') }}" class="btn-ghost btn-sm flex-1">Terima Barang</a>
                </div>
            </div>
        @empty
            <div class="card card-body sm:col-span-2 xl:col-span-3 text-center text-slate-500">Belum ada data pemasok.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $pemasok->links() }}</div>
@endsection
