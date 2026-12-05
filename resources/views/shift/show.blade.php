@extends('layouts.app')

@section('title', 'Detail Shift Kasir')
@section('subtitle', ($shift->kasir?->nama ?? '').' · '.$shift->labelShift())

@section('content')
    @php
        $pemilik = auth()->user()->isPemilik();
        $aktif = $shift->isAktif();
        $selisih = $ringkasan['selisih'];
    @endphp

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold text-slate-900">{{ $shift->kasir?->nama }}</h2>
                            <span class="{{ $shift->terkunci ? 'badge-green' : 'badge-amber' }}">{{ $shift->terkunci ? 'Terkunci' : 'Aktif' }}</span>
                            <span class="badge-slate">{{ $shift->labelShift() }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-500">
                            Buka {{ $shift->waktu_buka->format('d/m/Y H:i') }}
                            @if($shift->waktu_tutup) · Tutup {{ $shift->waktu_tutup->format('d/m/Y H:i') }} @endif
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="window.print()" class="btn-secondary btn-sm no-print"><x-icon name="printer" class="h-3.5 w-3.5" /> Cetak</button>
                        <a href="{{ route('shift.index') }}" class="btn-ghost btn-sm no-print">Kembali</a>
                    </div>
                </div>

                <div class="print-area grid grid-cols-2 gap-4 p-5 sm:grid-cols-4 sm:p-6">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-slate-500">Modal Awal</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">Rp {{ number_format($shift->modal_awal, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-slate-500">Penjualan Tunai</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">Rp {{ number_format($ringkasan['penjualan_tunai'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-slate-500">QRIS + Transfer</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">Rp {{ number_format($ringkasan['penjualan_qris'] + $ringkasan['penjualan_transfer'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-slate-500">Pengeluaran Kas</p>
                        <p class="mt-1 text-lg font-bold text-rose-600">Rp {{ number_format($ringkasan['pengeluaran'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-slate-500">Retur Tunai</p>
                        <p class="mt-1 text-lg font-bold text-rose-600">Rp {{ number_format($ringkasan['retur_tunai'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs text-slate-500">Koreksi Kas</p>
                        <p class="mt-1 text-lg font-bold {{ $ringkasan['total_koreksi'] < 0 ? 'text-rose-600' : 'text-slate-900' }}">Rp {{ number_format($ringkasan['total_koreksi'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl bg-brand-50 p-4">
                        <p class="text-xs text-brand-700">Uang Seharusnya</p>
                        <p class="mt-1 text-lg font-bold text-brand-800">Rp {{ number_format($ringkasan['uang_seharusnya'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-900 p-4 text-white">
                        <p class="text-xs text-slate-400">Uang Fisik</p>
                        <p class="mt-1 text-lg font-bold">{{ $shift->uang_fisik !== null ? 'Rp '.number_format($shift->uang_fisik, 0, ',', '.') : '—' }}</p>
                    </div>
                </div>

                @if($selisih !== null)
                    <div class="px-5 pb-5 sm:px-6">
                        <div class="alert-{{ abs($selisih) < 0.001 ? 'success' : ($selisih < 0 ? 'error' : 'warning') }}">
                            <x-icon name="money" class="mt-0.5 h-5 w-5 shrink-0" />
                            <div>
                                <p class="font-semibold">Selisih kas: Rp {{ number_format($selisih, 0, ',', '.') }}</p>
                                <p class="mt-0.5 text-xs">
                                    @if(abs($selisih) < 0.001)
                                        Uang fisik sesuai dengan perhitungan sistem.
                                    @elseif($selisih < 0)
                                        Uang fisik kurang dari uang seharusnya.
                                    @else
                                        Uang fisik lebih dari uang seharusnya.
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                @if($shift->catatan_klarifikasi)
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Klarifikasi</p>
                            <span class="badge-amber">Belum Terverifikasi</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-700">{{ $shift->catatan_klarifikasi }}</p>
                        <p class="mt-1 text-[11px] text-slate-500">Catatan ini tidak dihitung sebagai kas keluar sah sampai Pemilik mencatat pengeluaran atau koreksi resmi.</p>
                    </div>
                @endif

                <div class="border-t border-slate-100 p-5 sm:p-6">
                    <h3 class="text-sm font-bold text-slate-900">Rekap Metode Pembayaran</h3>
                    <div class="mt-3 grid gap-3 sm:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-xs text-slate-500">Tunai</p>
                            <p class="mt-1 font-bold text-slate-900">Rp {{ number_format($ringkasan['penjualan_tunai'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-xs text-slate-500">QRIS</p>
                            <p class="mt-1 font-bold text-slate-900">Rp {{ number_format($ringkasan['penjualan_qris'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-xs text-slate-500">Transfer</p>
                            <p class="mt-1 font-bold text-slate-900">Rp {{ number_format($ringkasan['penjualan_transfer'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 p-3">
                            <p class="text-xs text-slate-500">Transaksi</p>
                            <p class="mt-1 font-bold text-slate-900">{{ $ringkasan['jumlah_transaksi'] }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-base font-bold text-slate-900">Daftar Transaksi Shift</h3>
                    <p class="text-xs text-slate-500">{{ $ringkasan['jumlah_transaksi'] }} transaksi tercatat</p>
                </div>
                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr><th class="th">No. Transaksi</th><th class="th">Waktu</th><th class="th">Metode</th><th class="th">Total</th><th class="th">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($ringkasan['transaksi'] as $trx)
                                <tr>
                                    <td class="td font-mono text-xs font-semibold"><a href="{{ route('transaksi.show', $trx) }}" class="hover:text-brand-700">{{ $trx->no_transaksi }}</a></td>
                                    <td class="td">{{ $trx->waktu->format('H:i') }}</td>
                                    <td class="td">{{ $trx->labelMetode() }}</td>
                                    <td class="td font-semibold">Rp {{ number_format($trx->total, 0, ',', '.') }}</td>
                                    <td class="td"><span class="{{ $trx->status === 'diduga_duplikat' ? 'badge-red' : 'badge-green' }}">{{ $trx->status === 'diduga_duplikat' ? 'Duplikat' : 'Lunas' }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="td py-8 text-center text-slate-500">Belum ada transaksi pada shift ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-base font-bold text-slate-900">Pengeluaran Kas Laci</h3>
                    <p class="text-xs text-slate-500">Setiap pengeluaran wajib disetujui Pemilik.</p>
                </div>
                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr><th class="th">Waktu</th><th class="th">Keterangan</th><th class="th">Disetujui</th><th class="th text-right">Jumlah</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($shift->pengeluaran as $keluar)
                                <tr>
                                    <td class="td">{{ $keluar->waktu->format('d/m/Y H:i') }}</td>
                                    <td class="td">{{ $keluar->keterangan }}</td>
                                    <td class="td">{{ $keluar->penyetuju?->nama }}</td>
                                    <td class="td text-right font-semibold text-rose-600">− Rp {{ number_format($keluar->jumlah, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="td py-8 text-center text-slate-500">Tidak ada pengeluaran kas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-base font-bold text-slate-900">Koreksi Selisih Kas</h3>
                    <p class="text-xs text-slate-500">Catatan tinjauan Pemilik setelah shift dikunci. Rekap asli tidak diubah.</p>
                </div>
                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-slate-50">
                            <tr><th class="th">Waktu</th><th class="th">Nilai</th><th class="th">Alasan</th><th class="th">Oleh</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($shift->koreksi as $koreksi)
                                <tr>
                                    <td class="td">{{ $koreksi->waktu->format('d/m/Y H:i') }}</td>
                                    <td class="td font-semibold {{ $koreksi->nilai_koreksi < 0 ? 'text-rose-600' : 'text-emerald-600' }}">Rp {{ number_format($koreksi->nilai_koreksi, 0, ',', '.') }}</td>
                                    <td class="td text-xs">
                                        {{ $koreksi->alasan }}
                                        @if($koreksi->catatan)<span class="block text-slate-400">{{ $koreksi->catatan }}</span>@endif
                                    </td>
                                    <td class="td">{{ $koreksi->pengguna?->nama }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="td py-8 text-center text-slate-500">Belum ada koreksi selisih.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-5 no-print">
            @if($aktif && ($pemilik || $shift->kasir_id === auth()->id()))
                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Tutup Shift (Closing)</h3>
                    <p class="mt-1 text-xs text-slate-500">Masukkan uang fisik di laci. Selisih dihitung otomatis terhadap uang seharusnya.</p>
                    <form method="POST" action="{{ route('shift.tutup', $shift) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="label" for="uang_fisik">Uang Fisik di Laci (Rp)</label>
                            <input id="uang_fisik" name="uang_fisik" type="number" min="0" step="1" value="{{ old('uang_fisik', $ringkasan['uang_seharusnya']) }}" required class="input">
                            <p class="mt-1 text-xs text-slate-500">Uang seharusnya: <b>Rp {{ number_format($ringkasan['uang_seharusnya'], 0, ',', '.') }}</b></p>
                        </div>
                        <div>
                            <label class="label" for="catatan_klarifikasi">Catatan Klarifikasi</label>
                            <textarea id="catatan_klarifikasi" name="catatan_klarifikasi" rows="3" class="input" placeholder="Wajib diisi jika ada selisih. Contoh: ambil Rp5.000 dengan izin Pemilik.">{{ old('catatan_klarifikasi') }}</textarea>
                        </div>
                        <button type="submit" class="btn-danger w-full" onclick="return confirm('Tutup shift sekarang? Rekap akan dikunci dan tidak dapat diubah.')">
                            <x-icon name="check" class="h-4 w-4" /> Tutup &amp; Kunci Shift
                        </button>
                    </form>
                </div>
            @endif

            @if($pemilik && $aktif)
                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Catat Pengeluaran Kas</h3>
                    <p class="mt-1 text-xs text-slate-500">Khusus Pemilik. Pengeluaran mengurangi uang seharusnya di laci.</p>
                    <form method="POST" action="{{ route('shift.pengeluaran', $shift) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="label" for="jumlah">Jumlah (Rp)</label>
                            <input id="jumlah" name="jumlah" type="number" min="1" step="1" value="{{ old('jumlah') }}" required class="input" placeholder="5000">
                        </div>
                        <div>
                            <label class="label" for="keterangan">Keterangan</label>
                            <input id="keterangan" name="keterangan" type="text" value="{{ old('keterangan') }}" required class="input" placeholder="contoh: ambil kas untuk kebersihan">
                        </div>
                        <button type="submit" class="btn-primary w-full">Simpan Pengeluaran</button>
                    </form>
                </div>
            @endif

            @if($pemilik && $shift->terkunci)
                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Koreksi Selisih Kas</h3>
                    <p class="mt-1 text-xs text-slate-500">Tinjau selisih setelah closing. Catatan koreksi disimpan terpisah dan rekap tetap terkunci.</p>
                    @if($selisih !== null && abs($selisih) > 0.001)
                        <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">Selisih tercatat: <b>Rp {{ number_format($selisih, 0, ',', '.') }}</b></p>
                    @endif
                    <form method="POST" action="{{ route('shift.koreksi', $shift) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="label" for="nilai_koreksi">Nilai Koreksi (Rp)</label>
                            <input id="nilai_koreksi" name="nilai_koreksi" type="number" step="1" value="{{ old('nilai_koreksi') }}" required class="input" placeholder="contoh: -5000 atau 5000">
                        </div>
                        <div>
                            <label class="label" for="alasan">Alasan Koreksi</label>
                            <textarea id="alasan" name="alasan" rows="2" required class="input" placeholder="contoh: selisih karena uang receh tidak terhitung">{{ old('alasan') }}</textarea>
                        </div>
                        <div>
                            <label class="label" for="catatan">Catatan Tambahan</label>
                            <input id="catatan" name="catatan" type="text" value="{{ old('catatan') }}" class="input" placeholder="opsional">
                        </div>
                        <button type="submit" class="btn-primary w-full">Simpan Koreksi</button>
                    </form>
                </div>
            @endif

            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Status Rekap</h3>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    @if($shift->terkunci)
                        Shift sudah ditutup dan dikunci. Rekap tersimpan permanen dan tidak dapat diubah.
                    @else
                        Shift masih aktif. Rekap akan dikunci setelah kasir menutup shift.
                    @endif
                </p>
            </div>
        </div>
    </div>
@endsection
