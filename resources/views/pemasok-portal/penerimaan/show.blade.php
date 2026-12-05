@extends('layouts.app')

@section('title', 'Detail Faktur Pengiriman')
@section('subtitle', $penerimaan->no_faktur)

@section('content')
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card">
                <div class="flex flex-col gap-4 border-b border-stone-100 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-mono text-xl font-bold text-forest-950">{{ $penerimaan->no_faktur }}</h2>
                            @if($penerimaan->status_verifikasi === 'menunggu')
                                <span class="badge-amber">Menunggu Verifikasi</span>
                            @elseif($penerimaan->status_verifikasi === 'disetujui')
                                <span class="badge-green">Disetujui</span>
                            @else
                                <span class="badge-red">Ditolak</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-stone-500">{{ $penerimaan->pemasok?->nama }} · {{ $penerimaan->tanggal->format('d/m/Y') }}</p>
                    </div>
                    <a href="{{ route('portal-pemasok.penerimaan.index') }}" class="btn-ghost btn-sm">Kembali</a>
                </div>

                <div class="grid gap-4 border-b border-stone-100 p-5 sm:grid-cols-4 sm:p-6">
                    <div>
                        <p class="text-xs text-stone-500">Total Faktur</p>
                        <p class="mt-1 text-lg font-bold text-forest-950">{{ $penerimaan->totalFaktur() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-stone-500">Kondisi Baik</p>
                        <p class="mt-1 text-lg font-bold text-emerald-600">{{ $penerimaan->totalBaik() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-stone-500">Kondisi Rusak</p>
                        <p class="mt-1 text-lg font-bold text-rose-600">{{ $penerimaan->totalRusak() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-stone-500">Pembayaran</p>
                        <p class="mt-1"><span class="{{ $penerimaan->sudahLunas() ? 'badge-green' : 'badge-amber' }}">{{ $penerimaan->labelPembayaran() }}</span></p>
                        @if($penerimaan->status_bayar === 'utang' && $penerimaan->jatuh_tempo)<p class="mt-1 text-[11px] text-stone-500">Jatuh tempo {{ $penerimaan->jatuh_tempo->format('d/m/Y') }}</p>@endif
                        @if($penerimaan->dilunasi_pada)<p class="mt-1 text-[11px] text-stone-500">Dilunasi {{ $penerimaan->dilunasi_pada->format('d/m/Y') }}</p>@endif
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-stone-100">
                        <thead class="bg-stone-50/80">
                            <tr>
                                <th class="th">Barang</th>
                                <th class="th">Faktur</th>
                                <th class="th">Baik</th>
                                <th class="th">Rusak</th>
                                <th class="th">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach($penerimaan->details as $detail)
                                <tr>
                                    <td class="td">
                                        <p class="font-semibold text-forest-950">{{ $detail->barang?->nama }}</p>
                                        <p class="font-mono text-xs text-stone-500">{{ $detail->kode_barang }}</p>
                                    </td>
                                    <td class="td">{{ $detail->jumlah_faktur }}</td>
                                    <td class="td"><span class="badge-green">{{ $detail->jumlah_baik }}</span></td>
                                    <td class="td"><span class="{{ $detail->jumlah_rusak > 0 ? 'badge-red' : 'badge-slate' }}">{{ $detail->jumlah_rusak }}</span></td>
                                    <td class="td text-xs text-stone-600">{{ $detail->catatan ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-stone-100 p-5 sm:p-6">
                    <div class="alert-{{ $penerimaan->status_verifikasi === 'menunggu' ? 'warning' : ($penerimaan->status_verifikasi === 'disetujui' ? 'success' : 'error') }}">
                        <x-icon name="{{ $penerimaan->status_verifikasi === 'menunggu' ? 'clock' : ($penerimaan->status_verifikasi === 'disetujui' ? 'check' : 'x') }}" class="mt-0.5 h-5 w-5 shrink-0" />
                        <div>
                            @if($penerimaan->status_verifikasi === 'menunggu')
                                <p class="font-semibold">Faktur sudah diterima Admin Gudang.</p>
                                <p class="mt-0.5 text-xs">Menunggu keputusan Pemilik. Hanya jumlah baik yang akan menambah stok toko setelah disetujui.</p>
                            @elseif($penerimaan->status_verifikasi === 'disetujui')
                                <p class="font-semibold">Faktur disetujui oleh {{ $penerimaan->verifikator?->nama }}.</p>
                                <p class="mt-0.5 text-xs">{{ $penerimaan->totalBaik() }} unit baik menambah stok. {{ $penerimaan->totalRusak() }} unit rusak masuk klaim pemasok.</p>
                            @else
                                <p class="font-semibold">Faktur ditolak oleh {{ $penerimaan->verifikator?->nama }}.</p>
                                <p class="mt-0.5 text-xs">Tidak ada stok yang ditambahkan. Hubungi Admin Gudang untuk klarifikasi.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if($penerimaan->returPemasok->isNotEmpty())
                <div class="card">
                    <div class="border-b border-stone-100 px-5 py-4">
                        <h3 class="section-title">Klaim Barang Rusak</h3>
                        <p class="text-xs text-stone-500">Barang rusak yang tidak menambah stok jual.</p>
                    </div>
                    <div class="table-wrap">
                        <table class="min-w-full divide-y divide-stone-100">
                            <thead class="bg-stone-50/80">
                                <tr><th class="th">Barang</th><th class="th">Jumlah</th><th class="th">Alasan</th><th class="th">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach($penerimaan->returPemasok as $retur)
                                    <tr>
                                        <td class="td">{{ $retur->barang?->nama }}</td>
                                        <td class="td font-semibold">{{ $retur->jumlah }}</td>
                                        <td class="td text-xs">{{ $retur->alasan }}</td>
                                        <td class="td"><span class="{{ $retur->status === 'selesai' ? 'badge-green' : ($retur->status === 'diklaim' ? 'badge-blue' : 'badge-amber') }}">{{ ucfirst($retur->status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="card card-body">
                <h3 class="section-title">Informasi Dokumen</h3>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-stone-500">Dikirim oleh</dt><dd class="font-semibold">{{ $penerimaan->pembuat?->nama }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-stone-500">PO terkait</dt><dd class="font-mono text-xs font-semibold">{{ $penerimaan->purchaseOrder?->no_po ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-stone-500">Status bayar</dt><dd class="font-semibold">{{ $penerimaan->labelPembayaran() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-stone-500">Jatuh tempo</dt><dd class="font-semibold">{{ $penerimaan->jatuh_tempo?->format('d/m/Y') ?? '—' }}</dd></div>
                    @if($penerimaan->dilunasi_pada)
                        <div class="flex justify-between gap-3"><dt class="text-stone-500">Dilunasi</dt><dd class="font-semibold">{{ $penerimaan->dilunasi_pada->format('d/m/Y') }}</dd></div>
                    @endif
                </dl>
            </div>

            <div class="card card-body">
                <h3 class="section-title">Dampak ke Stok Toko</h3>
                <p class="mt-2 text-xs leading-relaxed text-stone-500">
                    @if($penerimaan->status_verifikasi === 'disetujui')
                        Sebanyak <span class="font-bold text-emerald-600">{{ $penerimaan->totalBaik() }}</span> unit telah ditambahkan ke stok jual.
                        <span class="font-semibold text-rose-600">{{ $penerimaan->totalRusak() }}</span> unit tidak menambah stok.
                    @elseif($penerimaan->status_verifikasi === 'menunggu')
                        Belum ada stok yang ditambahkan. Stok toko diperbarui setelah Pemilik menyetujui faktur.
                    @else
                        Tidak ada stok yang ditambahkan karena faktur ditolak.
                    @endif
                </p>
            </div>

            <div class="card card-body bg-forest-950 border-forest-950 text-white">
                <p class="eyebrow text-brand-300">Butuh bantuan?</p>
                <p class="mt-2 text-xs leading-relaxed text-forest-100/65">Hubungi Admin Gudang Sinar Mart jika ada perbedaan jumlah atau kondisi barang pada faktur ini.</p>
            </div>
        </div>
    </div>
@endsection
