@extends('layouts.app')

@section('title', 'Master Barang')
@section('subtitle', 'Data barang, barcode, harga, dan status keaktifan')

@section('content')
    <div class="card">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <form method="GET" action="{{ route('barang.index') }}" class="flex flex-1 flex-col gap-2 sm:flex-row">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-icon name="search" class="h-5 w-5" />
                    </span>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari barcode, nama, atau kategori..." class="input pl-10">
                </div>
                <select name="filter" class="input sm:w-44">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($filter === 'aktif')>Aktif</option>
                    <option value="menipis" @selected($filter === 'menipis')>Stok Menipis</option>
                    <option value="nonaktif" @selected($filter === 'nonaktif')>Nonaktif</option>
                </select>
                <button type="submit" class="btn-secondary">Terapkan</button>
            </form>
            <a href="{{ route('barang.create') }}" class="btn-primary shrink-0">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Barang
            </a>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">Barcode / Barang</th>
                        <th class="th">Kategori</th>
                        <th class="th">Harga Beli</th>
                        <th class="th">Harga Jual</th>
                        <th class="th">Stok</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($barang as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="td">
                                <p class="font-semibold text-slate-900">{{ $item->nama }}</p>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $item->kode }} · {{ $item->satuan }}</p>
                            </td>
                            <td class="td"><span class="badge-slate">{{ $item->kategori }}</span></td>
                            <td class="td">Rp {{ number_format($item->harga_beli, 0, ',', '.') }}</td>
                            <td class="td font-semibold text-slate-900">Rp {{ number_format($item->harga_jual, 0, ',', '.') }}</td>
                            <td class="td">
                                <span class="{{ $item->isStokMenipis() ? 'badge-red' : 'badge-green' }}">{{ $item->stok }} {{ $item->satuan }}</span>
                                <p class="mt-1 text-[11px] text-slate-400">Min. {{ $item->stok_minimum }}</p>
                            </td>
                            <td class="td">
                                @if($item->aktif)
                                    <span class="badge-green">Aktif</span>
                                @else
                                    <span class="badge-slate">Nonaktif</span>
                                @endif
                            </td>
                            <td class="td text-right">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('barang.show', $item) }}" class="btn-secondary btn-sm"><x-icon name="eye" class="h-3.5 w-3.5" /> Detail</a>
                                    <a href="{{ route('barang.edit', $item) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-3.5 w-3.5" /> Ubah</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="td py-12 text-center">
                                <p class="font-semibold text-slate-700">Barang tidak ditemukan</p>
                                <p class="mt-1 text-xs text-slate-500">Coba ubah kata kunci atau tambahkan barang baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($barang->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-5">
                {{ $barang->links() }}
            </div>
        @endif
    </div>
@endsection
