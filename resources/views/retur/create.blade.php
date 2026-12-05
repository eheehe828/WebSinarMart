@extends('layouts.app')

@section('title', 'Ajukan Retur')
@section('subtitle', 'Cari transaksi berdasarkan nomor struk, maksimal 2 hari setelah pembelian')

@section('content')
    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <div class="card">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 class="text-base font-bold text-slate-900">1. Cari Transaksi</h2>
                    <p class="text-xs text-slate-500">Nomor transaksi wajib diisi dan harus sesuai struk asli.</p>
                </div>
                <form method="GET" action="{{ route('retur.create') }}" class="flex flex-col gap-2 p-5 sm:flex-row sm:p-6">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-icon name="receipt" class="h-5 w-5" /></span>
                        <input type="text" name="no_transaksi" value="{{ $nomor }}" required autofocus
                               placeholder="contoh: TRX-20261205-0001" class="input pl-10 font-mono">
                    </div>
                    <button type="submit" class="btn-secondary"><x-icon name="search" class="h-4 w-4" /> Cari Transaksi</button>
                </form>
            </div>

            @if($errorRetur)
                <div class="alert-error">
                    <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                    <p>{{ $errorRetur }}</p>
                </div>
            @endif

            @if($transaksi)
                <form method="POST" action="{{ route('retur.store') }}" class="card">
                    @csrf
                    <input type="hidden" name="no_transaksi" value="{{ $transaksi->no_transaksi }}">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <h2 class="text-base font-bold text-slate-900">2. Isi Data Retur</h2>
                        <p class="text-xs text-slate-500">
                            {{ $transaksi->no_transaksi }} · {{ $transaksi->waktu->format('d/m/Y H:i') }} ·
                            Kasir {{ $transaksi->shift?->kasir?->nama }}
                        </p>
                    </div>
                    <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                        <div>
                            <label class="label" for="kode_barang">Barang <span class="text-rose-500">*</span></label>
                            <select id="kode_barang" name="kode_barang" required class="input">
                                <option value="">— Pilih barang —</option>
                                @foreach($transaksi->details as $detail)
                                    <option value="{{ $detail->kode_barang }}" @selected(old('kode_barang') === $detail->kode_barang)>
                                        {{ $detail->barang?->nama }} — sisa {{ $sisa[$detail->kode_barang] ?? 0 }} dari {{ $detail->jumlah }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="jumlah">Jumlah Retur <span class="text-rose-500">*</span></label>
                            <input id="jumlah" name="jumlah" type="number" min="1" value="{{ old('jumlah', 1) }}" required class="input">
                        </div>
                        <div>
                            <label class="label" for="tindakan">Tindakan <span class="text-rose-500">*</span></label>
                            <select id="tindakan" name="tindakan" required class="input">
                                <option value="uang_kembali" @selected(old('tindakan') === 'uang_kembali')>Uang Kembali</option>
                                <option value="tukar_barang" @selected(old('tindakan') === 'tukar_barang')>Tukar Barang</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Kondisi Barang</label>
                            <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                                <input type="checkbox" name="layak_jual" value="1" @checked(old('layak_jual')) class="rounded border-slate-300 text-brand-600">
                                Layak dijual kembali (kembalikan ke stok)
                            </label>
                        </div>
                        <div id="grupPengganti" class="{{ old('tindakan') === 'tukar_barang' ? '' : 'hidden' }} grid gap-4 sm:col-span-2 sm:grid-cols-2">
                            <div>
                                <label class="label" for="kode_pengganti">Barang Pengganti <span class="text-rose-500">*</span></label>
                                <select id="kode_pengganti" name="kode_pengganti" class="input">
                                    <option value="">— Pilih barang pengganti —</option>
                                    @foreach($barangPengganti as $barangItem)
                                        <option value="{{ $barangItem->kode }}" @selected(old('kode_pengganti') === $barangItem->kode)>
                                            {{ $barangItem->nama }} — stok {{ $barangItem->stok }} {{ $barangItem->satuan }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-[11px] text-slate-500">Stok pengganti diperiksa dan dikurangi saat retur disetujui.</p>
                            </div>
                            <div>
                                <label class="label" for="jumlah_pengganti">Jumlah Pengganti <span class="text-rose-500">*</span></label>
                                <input id="jumlah_pengganti" name="jumlah_pengganti" type="number" min="1" value="{{ old('jumlah_pengganti', 1) }}" class="input">
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="alasan">Alasan Retur <span class="text-rose-500">*</span></label>
                            <textarea id="alasan" name="alasan" rows="3" required class="input" placeholder="contoh: kemasan rusak / salah ukuran">{{ old('alasan') }}</textarea>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <a href="{{ route('retur.index') }}" class="btn-secondary">Batal</a>
                        <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Ajukan Retur</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="space-y-5">
            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Aturan Retur</h3>
                <ul class="mt-3 space-y-2.5 text-xs text-slate-600">
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" /> Maksimal 2 hari kalender setelah pembelian.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" /> Wajib menyertakan nomor transaksi/struk.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" /> Jumlah retur tidak boleh melebihi qty yang dibeli.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" /> Retur harus disetujui Pemilik.</li>
                    <li class="flex gap-2"><x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" /> Barang tidak layak jual tidak menambah stok dan dicatat sebagai kerugian.</li>
                </ul>
            </div>

            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Kenapa transaksi tidak bisa diubah?</h3>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    Transaksi yang sudah lunas bersifat permanen untuk menjaga integritas laporan. Koreksi stok dan nilai
                    hanya dapat dilakukan melalui retur yang disetujui Pemilik.
                </p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const tindakan = document.getElementById('tindakan');
            const grup = document.getElementById('grupPengganti');
            const kode = document.getElementById('kode_pengganti');
            const jumlah = document.getElementById('jumlah_pengganti');

            if (!tindakan || !grup) return;

            const atur = () => {
                const tukar = tindakan.value === 'tukar_barang';
                grup.classList.toggle('hidden', !tukar);
                kode.required = tukar;
                jumlah.required = tukar;
            };

            tindakan.addEventListener('change', atur);
            atur();
        })();
    </script>
@endpush
