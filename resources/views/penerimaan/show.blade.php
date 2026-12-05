@extends('layouts.app')

@section('title', 'Detail Penerimaan')
@section('subtitle', $penerimaan->no_faktur)

@section('content')
    @php($pemilik = auth()->user()->isPemilik())
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card">
                <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-mono text-xl font-bold text-slate-900">{{ $penerimaan->no_faktur }}</h2>
                            @if($penerimaan->status_verifikasi === 'menunggu')
                                <span class="badge-amber">Menunggu Verifikasi</span>
                            @elseif($penerimaan->status_verifikasi === 'disetujui')
                                <span class="badge-green">Disetujui</span>
                            @else
                                <span class="badge-red">Ditolak</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-slate-500">{{ $penerimaan->pemasok?->nama }} · {{ $penerimaan->tanggal->format('d/m/Y') }}</p>
                    </div>
                    <a href="{{ route('penerimaan.index') }}" class="btn-ghost btn-sm">Kembali</a>
                </div>

                <div class="grid gap-4 border-b border-slate-100 p-5 sm:grid-cols-4 sm:p-6">
                    <div>
                        <p class="text-xs text-slate-500">Total Faktur</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ $penerimaan->totalFaktur() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Kondisi Baik</p>
                        <p class="mt-1 text-lg font-bold text-emerald-600">{{ $penerimaan->totalBaik() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Kondisi Rusak</p>
                        <p class="mt-1 text-lg font-bold text-rose-600">{{ $penerimaan->totalRusak() }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Pembayaran</p>
                        <p class="mt-1"><span class="{{ $penerimaan->sudahLunas() ? 'badge-green' : 'badge-amber' }}">{{ $penerimaan->labelPembayaran() }}</span></p>
                        @if($penerimaan->status_bayar === 'utang' && $penerimaan->jatuh_tempo)<p class="mt-1 text-[11px] text-slate-500">Jatuh tempo {{ $penerimaan->jatuh_tempo->format('d/m/Y') }}</p>@endif
                        @if($penerimaan->dilunasi_pada)<p class="mt-1 text-[11px] text-slate-500">Dilunasi {{ $penerimaan->dilunasi_pada->format('d/m/Y') }}</p>@endif
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="th">Barang</th>
                                <th class="th">Faktur</th>
                                <th class="th">Baik</th>
                                <th class="th">Rusak</th>
                                <th class="th">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($penerimaan->details as $detail)
                                <tr>
                                    <td class="td">
                                        <p class="font-semibold text-slate-800">{{ $detail->barang?->nama }}</p>
                                        <p class="font-mono text-xs text-slate-500">{{ $detail->kode_barang }}</p>
                                    </td>
                                    <td class="td">{{ $detail->jumlah_faktur }}</td>
                                    <td class="td"><span class="badge-green">{{ $detail->jumlah_baik }}</span></td>
                                    <td class="td"><span class="{{ $detail->jumlah_rusak > 0 ? 'badge-red' : 'badge-slate' }}">{{ $detail->jumlah_rusak }}</span></td>
                                    <td class="td text-xs text-slate-600">{{ $detail->catatan ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-100 p-5 sm:p-6">
                    <div class="alert-{{ $penerimaan->status_verifikasi === 'menunggu' ? 'warning' : ($penerimaan->status_verifikasi === 'disetujui' ? 'success' : 'error') }}">
                        <x-icon name="{{ $penerimaan->status_verifikasi === 'menunggu' ? 'clock' : ($penerimaan->status_verifikasi === 'disetujui' ? 'check' : 'x') }}" class="mt-0.5 h-5 w-5 shrink-0" />
                        <div>
                            @if($penerimaan->status_verifikasi === 'menunggu')
                                <p class="font-semibold">Stok jual belum diperbarui.</p>
                                <p class="mt-0.5 text-xs">Penerimaan menunggu keputusan Pemilik. Hanya jumlah baik yang akan menambah stok setelah disetujui.</p>
                            @elseif($penerimaan->status_verifikasi === 'disetujui')
                                <p class="font-semibold">Penerimaan disetujui oleh {{ $penerimaan->verifikator?->nama }}.</p>
                                <p class="mt-0.5 text-xs">Stok bertambah sebesar {{ $penerimaan->totalBaik() }} unit (jumlah baik saja). {{ $penerimaan->totalRusak() }} unit rusak masuk retur pemasok.</p>
                            @else
                                <p class="font-semibold">Penerimaan ditolak oleh {{ $penerimaan->verifikator?->nama }}.</p>
                                <p class="mt-0.5 text-xs">Tidak ada stok yang ditambahkan.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if($penerimaan->returPemasok->isNotEmpty())
                <div class="card">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-base font-bold text-slate-900">Retur Pemasok</h3>
                        <p class="text-xs text-slate-500">Barang rusak yang tidak menambah stok jual.</p>
                    </div>
                    <div class="table-wrap">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-slate-50">
                                <tr><th class="th">Barang</th><th class="th">Jumlah</th><th class="th">Alasan</th><th class="th">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($penerimaan->returPemasok as $retur)
                                    <tr>
                                        <td class="td">{{ $retur->barang?->nama }}</td>
                                        <td class="td font-semibold">{{ $retur->jumlah }}</td>
                                        <td class="td text-xs">{{ $retur->alasan }}</td>
                                        <td class="td"><span class="badge-amber">{{ ucfirst($retur->status) }}</span></td>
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
                <h3 class="text-sm font-bold text-slate-900">Informasi Dokumen</h3>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Dibuat oleh</dt><dd class="font-semibold">{{ $penerimaan->pembuat?->nama }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">PO terkait</dt><dd class="font-semibold">{{ $penerimaan->purchaseOrder?->no_po ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Status bayar</dt><dd class="font-semibold">{{ $penerimaan->labelPembayaran() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Jatuh tempo</dt><dd class="font-semibold">{{ $penerimaan->jatuh_tempo?->format('d/m/Y') ?? '—' }}</dd></div>
                    @if($penerimaan->dilunasi_pada)
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Dilunasi pada</dt><dd class="font-semibold">{{ $penerimaan->dilunasi_pada->format('d/m/Y') }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Dilunasi oleh</dt><dd class="font-semibold">{{ $penerimaan->pelunas?->nama ?? '—' }}</dd></div>
                    @endif
                    @if($penerimaan->catatan_bayar)
                        <div><dt class="text-slate-500">Catatan bayar</dt><dd class="mt-1 text-xs text-slate-700">{{ $penerimaan->catatan_bayar }}</dd></div>
                    @endif
                </dl>
            </div>

            @if($pemilik && $penerimaan->status_verifikasi === 'disetujui' && $penerimaan->status_bayar === 'utang' && $penerimaan->dilunasi_pada === null)
                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Pelunasan Utang Dagang</h3>
                    <p class="mt-1 text-xs text-slate-500">Catat pembayaran faktur ke pemasok. Status berubah menjadi lunas dan tidak dapat dikembalikan ke utang.</p>
                    <form method="POST" action="{{ route('penerimaan.lunasi', $penerimaan) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="label" for="catatan_bayar">Catatan Pembayaran</label>
                            <input id="catatan_bayar" name="catatan_bayar" type="text" class="input" placeholder="contoh: transfer BCA 05/12/2026" value="{{ old('catatan_bayar') }}">
                        </div>
                        <button type="submit" class="btn-primary w-full"><x-icon name="money" class="h-4 w-4" /> Tandai Lunas</button>
                    </form>
                </div>
            @endif

            @if($pemilik && $penerimaan->status_verifikasi === 'menunggu')
                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Verifikasi Pemilik</h3>
                    <p class="mt-1 text-xs text-slate-500">Setujui untuk menambah stok sebesar jumlah baik dan mencatat barang rusak sebagai retur pemasok.</p>
                    <form method="POST" action="{{ route('penerimaan.verifikasi', $penerimaan) }}" class="mt-4">
                        @csrf
                        <input type="hidden" name="keputusan" value="disetujui">
                        <button type="submit" class="btn-primary w-full"><x-icon name="check" class="h-4 w-4" /> Setujui Penerimaan</button>
                    </form>
                    <form method="POST" action="{{ route('penerimaan.verifikasi', $penerimaan) }}" class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                        @csrf
                        <input type="hidden" name="keputusan" value="ditolak">
                        <input type="text" name="alasan" placeholder="Alasan penolakan (wajib)" class="input">
                        <button type="submit" class="btn-danger w-full"><x-icon name="x" class="h-4 w-4" /> Tolak Penerimaan</button>
                    </form>
                </div>
            @endif

            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Dampak Stok</h3>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    @if($penerimaan->status_verifikasi === 'disetujui')
                        Sebanyak <span class="font-bold text-emerald-600">{{ $penerimaan->totalBaik() }}</span> unit telah ditambahkan ke stok jual.
                        <span class="font-semibold text-rose-600">{{ $penerimaan->totalRusak() }}</span> unit tidak menambah stok.
                    @elseif($penerimaan->status_verifikasi === 'menunggu')
                        Belum ada stok yang ditambahkan. Daftar kebutuhan pengadaan masih memakai jumlah sebelum pengiriman.
                    @else
                        Tidak ada stok yang ditambahkan karena penerimaan ditolak.
                    @endif
                </p>
            </div>
        </div>
    </div>
@endsection
