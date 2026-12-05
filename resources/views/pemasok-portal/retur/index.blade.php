@extends('layouts.app')

@section('title', 'Klaim Barang Rusak')
@section('subtitle', 'Tindak lanjut barang rusak dari faktur pengiriman')

@section('content')
    <div class="mb-5 grid gap-3 sm:grid-cols-3">
        <div class="card card-body">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Menunggu</p>
            <p class="mt-1 text-2xl font-bold text-brand-700">{{ $retur->where('status', 'menunggu')->count() }}</p>
            <p class="text-xs text-stone-500">Belum ditangani</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Diproses</p>
            <p class="mt-1 text-2xl font-bold text-sky-700">{{ $retur->where('status', 'diklaim')->count() }}</p>
            <p class="text-xs text-stone-500">Sedang dikonfirmasi</p>
        </div>
        <div class="card card-body">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Selesai</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $retur->where('status', 'selesai')->count() }}</p>
            <p class="text-xs text-stone-500">Sudah ditangani</p>
        </div>
    </div>

    <div class="card">
        <div class="border-b border-stone-100 px-5 py-4">
            <h2 class="section-title">Daftar Klaim</h2>
            <p class="text-xs text-stone-500">Klaim berasal dari barang rusak yang dicatat saat penerimaan.</p>
        </div>
        <div class="table-wrap">
            <table class="min-w-full divide-y divide-stone-100">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th class="th">Faktur</th>
                        <th class="th">Tanggal</th>
                        <th class="th">Barang</th>
                        <th class="th">Jumlah</th>
                        <th class="th">Alasan</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($retur as $item)
                        <tr class="transition hover:bg-brand-50/30">
                            <td class="td">
                                <a href="{{ route('portal-pemasok.penerimaan.show', $item->penerimaan) }}" class="font-mono text-xs font-bold text-forest-950 hover:text-brand-700">
                                    {{ $item->penerimaan?->no_faktur }}
                                </a>
                            </td>
                            <td class="td">{{ $item->penerimaan?->tanggal?->format('d/m/Y') }}</td>
                            <td class="td">
                                <p class="font-semibold text-forest-950">{{ $item->barang?->nama }}</p>
                                <p class="font-mono text-xs text-stone-500">{{ $item->kode_barang }}</p>
                            </td>
                            <td class="td font-semibold">{{ $item->jumlah }} unit</td>
                            <td class="td max-w-xs text-xs text-stone-600">{{ $item->alasan }}</td>
                            <td class="td">
                                <span class="{{ $item->status === 'selesai' ? 'badge-green' : ($item->status === 'diklaim' ? 'badge-blue' : 'badge-amber') }}">
                                    {{ $item->status === 'menunggu' ? 'Menunggu' : ($item->status === 'diklaim' ? 'Diproses' : 'Selesai') }}
                                </span>
                            </td>
                            <td class="td text-right">
                                @if($item->status === 'menunggu')
                                    <form method="POST" action="{{ route('portal-pemasok.retur.status', $item) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="diklaim">
                                        <button type="submit" class="btn-secondary btn-sm">Proses Klaim</button>
                                    </form>
                                @elseif($item->status === 'diklaim')
                                    <form method="POST" action="{{ route('portal-pemasok.retur.status', $item) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="selesai">
                                        <button type="submit" class="btn-primary btn-sm">Tandai Selesai</button>
                                    </form>
                                @else
                                    <span class="text-xs font-medium text-stone-400">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="td py-12 text-center text-stone-500">Tidak ada klaim barang rusak.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($retur->hasPages())
            <div class="border-t border-stone-100 px-4 py-4 sm:px-5">{{ $retur->links() }}</div>
        @endif
    </div>
@endsection
