@extends('layouts.app')

@section('title', 'Detail Transaksi')
@section('subtitle', $transaksi->no_transaksi)

@section('content')
    @php($pemilik = auth()->user()->isPemilik())
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-mono text-xl font-bold text-slate-900">{{ $transaksi->no_transaksi }}</h2>
                            @if($transaksi->status === 'diduga_duplikat')
                                <span class="badge-red">Diduga Duplikat</span>
                            @else
                                <span class="badge-green">Lunas</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-slate-500">{{ $transaksi->waktu->format('d/m/Y H:i') }} · Kasir {{ $transaksi->shift?->kasir?->nama }}</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('transaksi.struk', $transaksi) }}" class="btn-secondary btn-sm"><x-icon name="printer" class="h-3.5 w-3.5" /> Cetak Ulang Struk</a>
                        <a href="{{ route('transaksi.index') }}" class="btn-ghost btn-sm">Kembali</a>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr><th class="th">Barang</th><th class="th">Harga</th><th class="th">Qty</th><th class="th text-right">Subtotal</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($transaksi->details as $detail)
                                <tr>
                                    <td class="td">
                                        <p class="font-semibold text-slate-800">{{ $detail->barang?->nama }}</p>
                                        <p class="font-mono text-xs text-slate-500">{{ $detail->kode_barang }}</p>
                                    </td>
                                    <td class="td">Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                                    <td class="td">{{ $detail->jumlah }}</td>
                                    <td class="td text-right font-semibold">Rp {{ number_format($detail->subtotal(), 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-100 p-5 sm:p-6">
                    <div class="ml-auto max-w-sm space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-semibold">Rp {{ number_format($transaksi->subtotal, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between text-emerald-600"><span>Diskon otomatis 5%</span><span class="font-semibold">− Rp {{ number_format($transaksi->diskonOtomatis(), 0, ',', '.') }}</span></div>
                        @if($transaksi->diskonManual() > 0)
                            <div class="flex justify-between text-emerald-600"><span>Diskon manual (Pemilik)</span><span class="font-semibold">− Rp {{ number_format($transaksi->diskonManual(), 0, ',', '.') }}</span></div>
                        @endif
                        <div class="flex justify-between border-t border-slate-200 pt-2 text-base"><span class="font-bold">Total</span><span class="font-bold">Rp {{ number_format($transaksi->total, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">{{ $transaksi->labelMetode() }}</span><span class="font-semibold">Rp {{ number_format($transaksi->nominal_bayar, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Kembalian</span><span class="font-semibold">Rp {{ number_format($transaksi->kembalian, 0, ',', '.') }}</span></div>
                        @if($transaksi->referensi_bayar)
                            <div class="flex justify-between gap-3"><span class="text-slate-500">Referensi</span><span class="text-right font-mono text-xs font-semibold">{{ $transaksi->referensi_bayar }}</span></div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-base font-bold text-slate-900">Retur Terkait</h3>
                </div>
                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr><th class="th">No. Retur</th><th class="th">Barang</th><th class="th">Qty</th><th class="th">Tindakan</th><th class="th">Layak Jual</th><th class="th">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($transaksi->retur as $retur)
                                <tr>
                                    <td class="td font-mono text-xs"><a href="{{ route('retur.show', $retur) }}" class="font-semibold text-brand-700 hover:underline">{{ $retur->no_retur }}</a></td>
                                    <td class="td">{{ $retur->barang?->nama }}</td>
                                    <td class="td">{{ $retur->jumlah }}</td>
                                    <td class="td">{{ $retur->tindakan === 'uang_kembali' ? 'Uang Kembali' : 'Tukar Barang' }}</td>
                                    <td class="td">{{ $retur->layak_jual ? 'Ya' : 'Tidak (rusak)' }}</td>
                                    <td class="td">
                                        <span class="{{ $retur->status === 'menunggu' ? 'badge-amber' : ($retur->status === 'disetujui' ? 'badge-green' : 'badge-red') }}">{{ $retur->labelStatus() }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="td py-8 text-center text-slate-500">Tidak ada retur untuk transaksi ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card card-body">
                <div class="flex items-center gap-2 text-slate-900">
                    <x-icon name="shield" class="h-5 w-5 text-brand-600" />
                    <h3 class="text-sm font-bold">Transaksi Terkunci</h3>
                </div>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">Transaksi yang sudah lunas tidak dapat diubah atau dihapus. Tombol edit dan hapus dinonaktifkan permanen. Koreksi hanya diizinkan melalui mekanisme retur.</p>
                <div class="mt-3 flex gap-2">
                    <button type="button" disabled class="btn-secondary btn-sm flex-1 opacity-50"><x-icon name="edit" class="h-3.5 w-3.5" /> Edit</button>
                    <button type="button" disabled class="btn-secondary btn-sm flex-1 opacity-50"><x-icon name="trash" class="h-3.5 w-3.5" /> Hapus</button>
                </div>
            </div>

            @if($pemilik && $transaksi->status === 'lunas')
                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Tandai Diduga Duplikat</h3>
                    <p class="mt-1 text-xs text-slate-500">Gunakan bila rincian, total, kasir, dan waktu transaksi berdekatan mencurigakan. Penandaan memerlukan alasan dan masuk jejak perubahan.</p>
                    <form method="POST" action="{{ route('transaksi.duplikat', $transaksi) }}" class="mt-3 space-y-2">
                        @csrf
                        <textarea name="alasan" rows="3" required class="input" placeholder="Contoh: rincian dan total sama dengan TRX-... selisih 1 menit.">{{ old('alasan') }}</textarea>
                        <button type="submit" class="btn-danger w-full"><x-icon name="alert" class="h-4 w-4" /> Tandai Duplikat</button>
                    </form>
                </div>
            @endif

            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Informasi Shift</h3>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Kasir</dt><dd class="font-semibold">{{ $transaksi->shift?->kasir?->nama }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Shift</dt><dd class="font-semibold">{{ $transaksi->shift?->labelShift() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Kunci idempoten</dt><dd class="max-w-[150px] truncate font-mono text-xs font-semibold" title="{{ $transaksi->kunci_idempoten }}">{{ $transaksi->kunci_idempoten ?: '—' }}</dd></div>
                </dl>
                <a href="{{ route('shift.show', $transaksi->shift_id) }}" class="btn-secondary btn-sm mt-4 w-full">Lihat Shift</a>
            </div>
        </div>
    </div>
@endsection
