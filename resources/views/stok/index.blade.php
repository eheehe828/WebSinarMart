@extends('layouts.app')

@section('title', 'Stok & Restock Alert')
@section('subtitle', 'Monitoring barang dengan stok di bawah atau sama dengan batas minimum')

@section('content')
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Barang Stok Menipis</p>
            <p class="stat-value mt-2 text-rose-600">{{ $jumlahMenipis }}</p>
            <p class="mt-1 text-xs text-slate-400">Stok ≤ batas minimum</p>
        </div>
        <div class="card card-body">
            <p class="text-sm font-medium text-slate-500">Filter Aktif</p>
            <p class="stat-value mt-2">{{ $hanyaMenipis ? 'Restock Alert' : 'Semua Barang' }}</p>
            <p class="mt-1 text-xs text-slate-400">Gunakan tombol filter di bawah</p>
        </div>
        <div class="card card-body flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Tindakan Cepat</p>
                <p class="mt-1 text-xs text-slate-400">Terbitkan PO untuk barang yang perlu dipesan.</p>
            </div>
            <a href="{{ route('purchase-order.create') }}" class="btn-primary btn-sm">Buat PO</a>
        </div>
    </div>

    <div class="card">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <form method="GET" action="{{ route('stok.index') }}" class="flex flex-1 flex-col gap-2 sm:flex-row">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-icon name="search" class="h-5 w-5" /></span>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau barcode..." class="input pl-10">
                </div>
                <select name="menipis" class="input sm:w-44">
                    <option value="1" @selected($hanyaMenipis)>Hanya Menipis</option>
                    <option value="0" @selected(! $hanyaMenipis)>Semua Barang</option>
                </select>
                <button class="btn-secondary" type="submit">Terapkan</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">Barang</th>
                        <th class="th">Stok Saat Ini</th>
                        <th class="th">Batas Minimum</th>
                        <th class="th">Kekurangan</th>
                        <th class="th">Indikator</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($barang as $item)
                        @php
                            $kekurangan = max(0, $item->stok_minimum - $item->stok);
                            $persen = $item->stok_minimum > 0 ? min(100, ($item->stok / $item->stok_minimum) * 100) : 100;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="td">
                                <p class="font-semibold text-slate-900">{{ $item->nama }}</p>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $item->kode }} · {{ $item->satuan }}</p>
                                @if(($dalamPenerimaan[$item->kode] ?? 0) > 0)
                                    <span class="badge-amber mt-1 inline-flex">Dalam Penerimaan +{{ $dalamPenerimaan[$item->kode] }}</span>
                                @endif
                            </td>
                            <td class="td"><span class="text-lg font-bold {{ $item->isStokMenipis() ? 'text-rose-600' : 'text-slate-900' }}">{{ $item->stok }}</span></td>
                            <td class="td">{{ $item->stok_minimum }}</td>
                            <td class="td">
                                @if($kekurangan > 0)
                                    <span class="badge-red">{{ $kekurangan }} {{ $item->satuan }}</span>
                                @else
                                    <span class="badge-green">Cukup</span>
                                @endif
                            </td>
                            <td class="td">
                                <div class="h-2 w-28 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full {{ $persen <= 50 ? 'bg-rose-500' : ($persen <= 100 ? 'bg-amber-400' : 'bg-emerald-500') }}" style="width: {{ max(6, $persen) }}%"></div>
                                </div>
                            </td>
                            <td class="td text-right">
                                <a href="{{ route('purchase-order.create', ['barang' => $item->kode]) }}" class="btn-secondary btn-sm">Pesan Sekarang</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="td py-12 text-center"><p class="font-semibold text-slate-700">Tidak ada data stok menipis.</p><p class="mt-1 text-xs text-slate-500">Semua stok berada di atas batas minimum.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($barang->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-5">{{ $barang->links() }}</div>
        @endif
    </div>
@endsection
