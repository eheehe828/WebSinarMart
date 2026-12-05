@extends('layouts.app')

@section('title', 'Detail Retur')
@section('subtitle', $retur->no_retur)

@section('content')
    @php($pemilik = auth()->user()->isPemilik())
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-mono text-xl font-bold text-slate-900">{{ $retur->no_retur }}</h2>
                            <span class="{{ $retur->status === 'menunggu' ? 'badge-amber' : ($retur->status === 'disetujui' ? 'badge-green' : 'badge-red') }}">{{ $retur->labelStatus() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-500">
                            Transaksi {{ $retur->transaksi?->no_transaksi }} ·
                            {{ $retur->transaksi?->waktu?->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <a href="{{ route('retur.index') }}" class="btn-ghost btn-sm">Kembali</a>
                </div>

                <div class="grid gap-4 border-b border-slate-100 p-5 sm:grid-cols-2 sm:p-6">
                    <div>
                        <p class="text-xs text-slate-500">Barang</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $retur->barang?->nama }}</p>
                        <p class="font-mono text-xs text-slate-500">{{ $retur->kode_barang }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Jumlah Retur</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $retur->jumlah }} {{ $retur->barang?->satuan }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Tindakan</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $retur->tindakan === 'uang_kembali' ? 'Uang Kembali' : 'Tukar Barang' }}</p>
                    </div>
                    @if($retur->tindakan === 'tukar_barang')
                        <div>
                            <p class="text-xs text-slate-500">Barang Pengganti</p>
                            <p class="mt-1 font-semibold text-slate-900">{{ $retur->barangPengganti?->nama ?? $retur->kode_pengganti ?? '—' }}</p>
                            <p class="font-mono text-xs text-slate-500">{{ $retur->kode_pengganti }} · {{ $retur->jumlah_pengganti ?? $retur->jumlah }} unit</p>
                        </div>
                    @endif
                    <div>
                        <p class="text-xs text-slate-500">Layak Jual Kembali</p>
                        <p class="mt-1">
                            @if($retur->layak_jual)
                                <span class="badge-green">Ya — menambah stok</span>
                            @else
                                <span class="badge-red">Tidak — dicatat kerugian</span>
                            @endif
                        </p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs text-slate-500">Alasan</p>
                        <p class="mt-1 text-sm text-slate-700">{{ $retur->alasan }}</p>
                    </div>
                </div>

                @if($retur->status === 'disetujui')
                    <div class="p-5 sm:p-6">
                        <div class="alert-success">
                            <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
                            <div>
                                <p class="font-semibold">Retur disetujui oleh {{ $retur->penyetuju?->nama }}.</p>
                                <p class="mt-0.5 text-xs">
                                    @if($retur->tindakan === 'tukar_barang')
                                        Barang pengganti {{ $retur->barangPengganti?->nama ?? $retur->kode_pengganti }} sebanyak {{ $retur->jumlah_pengganti ?? $retur->jumlah }} unit telah diserahkan dan stoknya dikurangi.
                                    @elseif($retur->layak_jual)
                                        {{ $retur->jumlah }} unit dikembalikan ke stok jual.
                                    @else
                                        Barang tidak menambah stok. Nilai kerugian Rp {{ number_format($retur->nilaiKerugian(), 0, ',', '.') }} tercatat pada laporan.
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @elseif($retur->status === 'ditolak')
                    <div class="p-5 sm:p-6">
                        <div class="alert-error">
                            <x-icon name="x" class="mt-0.5 h-5 w-5 shrink-0" />
                            <div>
                                <p class="font-semibold">Retur ditolak oleh {{ $retur->penyetuju?->nama }}.</p>
                                <p class="mt-0.5 text-xs">Tidak ada perubahan stok maupun nilai kerugian.</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-base font-bold text-slate-900">Rincian Transaksi Asal</h3>
                </div>
                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr><th class="th">Barang</th><th class="th">Qty Beli</th><th class="th">Harga</th><th class="th text-right">Subtotal</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($retur->transaksi?->details ?? [] as $detail)
                                <tr class="{{ $detail->kode_barang === $retur->kode_barang ? 'bg-brand-50/40' : '' }}">
                                    <td class="td">{{ $detail->barang?->nama }}</td>
                                    <td class="td">{{ $detail->jumlah }}</td>
                                    <td class="td">Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                                    <td class="td text-right font-semibold">Rp {{ number_format($detail->subtotal(), 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            @if($pemilik && $retur->status === 'menunggu')
                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Persetujuan Pemilik</h3>
                    <p class="mt-1 text-xs text-slate-500">Setujui atau tolak pengajuan retur ini. Keputusan tercatat di jejak perubahan.</p>
                    <form method="POST" action="{{ route('retur.setujui', $retur) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="btn-primary w-full"><x-icon name="check" class="h-4 w-4" /> Setujui Retur</button>
                    </form>
                    <form method="POST" action="{{ route('retur.tolak', $retur) }}" class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                        @csrf
                        <input type="text" name="alasan_penolakan" placeholder="Alasan penolakan (wajib)" required class="input">
                        <button type="submit" class="btn-danger w-full"><x-icon name="x" class="h-4 w-4" /> Tolak Retur</button>
                    </form>
                </div>
            @endif

            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Dampak Persediaan</h3>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    @if($retur->status === 'disetujui' && $retur->tindakan === 'tukar_barang')
                        Barang pengganti diserahkan dari stok sehingga stoknya berkurang. Jika barang retur layak jual, stoknya kembali bertambah.
                    @elseif($retur->status === 'disetujui' && $retur->layak_jual)
                        Barang layak jual menambah stok sehingga bisa dijual kembali.
                    @elseif($retur->status === 'disetujui')
                        Barang rusak <b>tidak</b> menambah stok jual dan nilainya dicatat sebagai kerugian pada laporan Pemilik.
                    @elseif($retur->status === 'menunggu')
                        Stok belum berubah. Perubahan hanya terjadi setelah Pemilik menyetujui.
                    @else
                        Tidak ada perubahan persediaan.
                    @endif
                </p>
            </div>

            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Transaksi Terkait</h3>
                <a href="{{ route('transaksi.show', $retur->transaksi_id) }}" class="btn-secondary btn-sm mt-3 w-full">
                    <x-icon name="receipt" class="h-3.5 w-3.5" /> Lihat Transaksi
                </a>
            </div>
        </div>
    </div>
@endsection
