@extends('layouts.app')

@section('title', 'Penerimaan Barang')
@section('subtitle', 'Pencatatan barang masuk dan verifikasi kondisi fisik')

@section('content')
    <div class="card">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('penerimaan.index') }}" class="{{ ! $status ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Semua</a>
                <a href="{{ route('penerimaan.index', ['status' => 'menunggu']) }}" class="{{ $status === 'menunggu' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Menunggu Verifikasi</a>
                <a href="{{ route('penerimaan.index', ['status' => 'disetujui']) }}" class="{{ $status === 'disetujui' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Disetujui</a>
                <a href="{{ route('penerimaan.index', ['status' => 'ditolak']) }}" class="{{ $status === 'ditolak' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">Ditolak</a>
            </div>
            <div class="flex flex-wrap gap-2">
                @if(auth()->user()->isPemilik())
                    <a href="{{ route('penerimaan.pembayaran') }}" class="btn-secondary"><x-icon name="money" class="h-4 w-4" /> Pembayaran Pemasok</a>
                @endif
                <a href="{{ route('penerimaan.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Catat Penerimaan</a>
            </div>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">No. Faktur</th>
                        <th class="th">Pemasok</th>
                        <th class="th">Tanggal</th>
                        <th class="th">Faktur / Baik / Rusak</th>
                        <th class="th">Pembayaran</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($penerimaan as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="td">
                                <p class="font-mono text-xs font-bold text-slate-900">{{ $item->no_faktur }}</p>
                                @if($item->purchaseOrder)
                                    <p class="text-[11px] text-slate-500">PO {{ $item->purchaseOrder->no_po }}</p>
                                @endif
                            </td>
                            <td class="td">{{ $item->pemasok?->nama }}</td>
                            <td class="td">{{ $item->tanggal->format('d/m/Y') }}</td>
                            <td class="td">
                                <span class="font-semibold">{{ $item->totalFaktur() }}</span> /
                                <span class="text-emerald-600">{{ $item->totalBaik() }}</span> /
                                <span class="text-rose-600">{{ $item->totalRusak() }}</span>
                            </td>
                            <td class="td">
                                <span class="{{ $item->sudahLunas() ? 'badge-green' : 'badge-amber' }}">{{ $item->labelPembayaran() }}</span>
                                @if($item->status_bayar === 'utang' && ! $item->sudahLunas() && $item->jatuh_tempo)
                                    <p class="mt-1 text-[11px] text-slate-500">Jatuh tempo {{ $item->jatuh_tempo->format('d/m/Y') }}</p>
                                @endif
                            </td>
                            <td class="td">
                                @if($item->status_verifikasi === 'menunggu')
                                    <span class="badge-amber">Menunggu Verifikasi</span>
                                @elseif($item->status_verifikasi === 'disetujui')
                                    <span class="badge-green">Disetujui</span>
                                @else
                                    <span class="badge-red">Ditolak</span>
                                @endif
                            </td>
                            <td class="td text-right"><a href="{{ route('penerimaan.show', $item) }}" class="btn-secondary btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="td py-12 text-center text-slate-500">Belum ada dokumen penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($penerimaan->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-5">{{ $penerimaan->links() }}</div>
        @endif
    </div>

    <div class="card">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-base font-bold text-slate-900">Retur ke Pemasok</h2>
            <p class="text-xs text-slate-500">Barang rusak dari penerimaan yang menunggu klaim ke pemasok.</p>
        </div>
        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">Faktur</th>
                        <th class="th">Pemasok</th>
                        <th class="th">Barang</th>
                        <th class="th">Jumlah</th>
                        <th class="th">Alasan</th>
                        <th class="th">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($returPemasok as $retur)
                        <tr>
                            <td class="td font-mono text-xs">{{ $retur->penerimaan?->no_faktur }}</td>
                            <td class="td">{{ $retur->penerimaan?->pemasok?->nama }}</td>
                            <td class="td">{{ $retur->barang?->nama }}</td>
                            <td class="td font-semibold">{{ $retur->jumlah }}</td>
                            <td class="td text-xs">{{ $retur->alasan }}</td>
                            <td class="td"><span class="{{ $retur->status === 'selesai' ? 'badge-green' : 'badge-amber' }}">{{ ucfirst($retur->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="td py-8 text-center text-slate-500">Tidak ada retur pemasok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
