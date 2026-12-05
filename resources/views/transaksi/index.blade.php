@extends('layouts.app')

@section('title', 'Riwayat Transaksi')
@section('subtitle', 'Daftar transaksi penjualan yang tersimpan permanen')

@section('content')
    <div class="card">
        <div class="border-b border-slate-100 p-4 sm:p-5">
            <form method="GET" action="{{ route('transaksi.index') }}" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
                <div class="relative lg:col-span-2">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-icon name="search" class="h-5 w-5" /></span>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nomor transaksi..." class="input pl-10">
                </div>
                <input type="date" name="dari" value="{{ request('dari') }}" class="input">
                <input type="date" name="sampai" value="{{ request('sampai') }}" class="input">
                <select name="metode" class="input">
                    <option value="">Semua Metode</option>
                    <option value="tunai" @selected(request('metode') === 'tunai')>Tunai</option>
                    <option value="qris" @selected(request('metode') === 'qris')>QRIS</option>
                    <option value="transfer" @selected(request('metode') === 'transfer')>Transfer</option>
                </select>
                <div class="flex gap-2">
                    <select name="status" class="input">
                        <option value="">Semua Status</option>
                        <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                        <option value="diduga_duplikat" @selected(request('status') === 'diduga_duplikat')>Diduga Duplikat</option>
                    </select>
                    <button type="submit" class="btn-secondary shrink-0">Filter</button>
                </div>
            </form>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">No. Transaksi</th>
                        <th class="th">Waktu</th>
                        <th class="th">Kasir</th>
                        <th class="th">Metode</th>
                        <th class="th">Item</th>
                        <th class="th">Total</th>
                        <th class="th">Status</th>
                        <th class="th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transaksi as $trx)
                        <tr class="hover:bg-slate-50/70">
                            <td class="td font-mono text-xs font-bold text-slate-900">{{ $trx->no_transaksi }}</td>
                            <td class="td">{{ $trx->waktu->format('d/m/Y H:i') }}</td>
                            <td class="td">{{ $trx->shift?->kasir?->nama }}</td>
                            <td class="td">{{ $trx->labelMetode() }}</td>
                            <td class="td">{{ $trx->details->sum('jumlah') }} pcs</td>
                            <td class="td font-semibold">Rp {{ number_format($trx->total, 0, ',', '.') }}</td>
                            <td class="td">
                                @if($trx->status === 'diduga_duplikat')
                                    <span class="badge-red">Diduga Duplikat</span>
                                @else
                                    <span class="badge-green">Lunas</span>
                                @endif
                            </td>
                            <td class="td text-right">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('transaksi.show', $trx) }}" class="btn-secondary btn-sm">Detail</a>
                                    <a href="{{ route('transaksi.struk', $trx) }}" class="btn-ghost btn-sm">Cetak Ulang</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="td py-12 text-center text-slate-500">Tidak ada transaksi pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transaksi->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-5">{{ $transaksi->links() }}</div>
        @endif
    </div>
@endsection
