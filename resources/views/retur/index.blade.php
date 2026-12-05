@extends('layouts.app')

@section('title', 'Retur Barang')
@section('subtitle', 'Pengajuan retur pelanggan maksimal 2 hari setelah pembelian')

@section('content')
    <div class="card">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('retur.index') }}" class="{{ ! $status ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Semua</a>
                <a href="{{ route('retur.index', ['status' => 'menunggu']) }}" class="{{ $status === 'menunggu' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Menunggu</a>
                <a href="{{ route('retur.index', ['status' => 'disetujui']) }}" class="{{ $status === 'disetujui' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Disetujui</a>
                <a href="{{ route('retur.index', ['status' => 'ditolak']) }}" class="{{ $status === 'ditolak' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Ditolak</a>
            </div>
            <a href="{{ route('retur.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Ajukan Retur</a>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">No. Retur</th>
                        <th class="th">Transaksi</th>
                        <th class="th">Barang</th>
                        <th class="th">Qty</th>
                        <th class="th">Tindakan</th>
                        <th class="th">Layak Jual</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($retur as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="td font-mono text-xs font-bold text-slate-900">{{ $item->no_retur }}</td>
                            <td class="td">
                                <p class="font-mono text-xs font-semibold">{{ $item->transaksi?->no_transaksi }}</p>
                                <p class="text-[11px] text-slate-500">{{ $item->transaksi?->waktu?->format('d/m/Y H:i') }}</p>
                            </td>
                            <td class="td">{{ $item->barang?->nama }}</td>
                            <td class="td font-semibold">{{ $item->jumlah }}</td>
                            <td class="td">{{ $item->tindakan === 'uang_kembali' ? 'Uang Kembali' : 'Tukar Barang' }}</td>
                            <td class="td">
                                @if($item->layak_jual)
                                    <span class="badge-green">Ya</span>
                                @else
                                    <span class="badge-red">Tidak (rusak)</span>
                                @endif
                            </td>
                            <td class="td">
                                <span class="{{ $item->status === 'menunggu' ? 'badge-amber' : ($item->status === 'disetujui' ? 'badge-green' : 'badge-red') }}">{{ $item->labelStatus() }}</span>
                            </td>
                            <td class="td text-right"><a href="{{ route('retur.show', $item) }}" class="btn-secondary btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="td py-12 text-center text-slate-500">Belum ada pengajuan retur.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($retur->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-5">{{ $retur->links() }}</div>
        @endif
    </div>
@endsection
