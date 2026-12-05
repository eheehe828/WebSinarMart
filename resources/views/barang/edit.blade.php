@extends('layouts.app')

@section('title', 'Ubah Barang')
@section('subtitle', $barang->nama.' · '.$barang->kode)

@section('content')
    @php($pemilik = auth()->user()->isPemilik())
    <div class="grid gap-5 lg:grid-cols-3">
        <form method="POST" action="{{ route('barang.update', $barang) }}" class="card lg:col-span-2">
            @csrf
            @method('PUT')
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-slate-900">Ubah Data Barang</h2>
                <p class="text-xs text-slate-500">Perubahan harga hanya berlaku untuk transaksi berikutnya. Riwayat transaksi lama tidak berubah.</p>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <div>
                    <label class="label">Kode Barcode</label>
                    <input type="text" value="{{ $barang->kode }}" disabled class="input font-mono">
                </div>
                <div>
                    <label class="label">Status Saat Ini</label>
                    <div class="flex h-[42px] items-center">
                        <span class="{{ $barang->aktif ? 'badge-green' : 'badge-slate' }}">{{ $barang->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                </div>
                <div>
                    <label class="label" for="nama">Nama Barang <span class="text-rose-500">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $barang->nama) }}" required class="input">
                </div>
                <div>
                    <label class="label" for="kategori">Kategori <span class="text-rose-500">*</span></label>
                    <input id="kategori" name="kategori" type="text" value="{{ old('kategori', $barang->kategori) }}" required class="input">
                </div>
                <div>
                    <label class="label" for="satuan">Satuan <span class="text-rose-500">*</span></label>
                    <input id="satuan" name="satuan" type="text" value="{{ old('satuan', $barang->satuan) }}" required class="input">
                </div>
                <div>
                    <label class="label" for="stok">Stok Tercatat <span class="text-rose-500">*</span></label>
                    <input id="stok" name="stok" type="number" min="0" step="1" value="{{ old('stok', $barang->stok) }}" required class="input">
                    <p class="mt-1 text-[11px] text-slate-400">Gunakan penerimaan barang untuk penambahan stok normal.</p>
                </div>
                <div>
                    <label class="label" for="harga_beli">Harga Beli (Rp) <span class="text-rose-500">*</span></label>
                    <input id="harga_beli" name="harga_beli" type="number" min="0" step="1" value="{{ old('harga_beli', (float) $barang->harga_beli) }}" required class="input">
                </div>

                @if($pemilik)
                    <div>
                        <label class="label" for="harga_jual">Harga Jual (Rp) <span class="text-rose-500">*</span></label>
                        <input id="harga_jual" name="harga_jual" type="number" min="0" step="1" value="{{ old('harga_jual', (float) $barang->harga_jual) }}" required class="input">
                    </div>
                    <div>
                        <label class="label" for="stok_minimum">Batas Stok Minimum <span class="text-rose-500">*</span></label>
                        <input id="stok_minimum" name="stok_minimum" type="number" min="0" step="1" value="{{ old('stok_minimum', $barang->stok_minimum) }}" required class="input">
                    </div>
                    <div id="otorisasiBox" class="hidden sm:col-span-2">
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <label class="flex items-start gap-2 text-sm font-semibold text-amber-800">
                                <input type="checkbox" name="otorisasi_harga" value="1" @checked(old('otorisasi_harga')) class="mt-0.5 rounded border-amber-300 text-amber-600">
                                Otorisasi khusus Pemilik: izinkan harga jual di bawah harga beli
                            </label>
                            <input type="text" name="alasan_harga" value="{{ old('alasan_harga') }}" placeholder="Alasan otorisasi (wajib jika harga jual < harga beli)" class="input mt-3">
                        </div>
                    </div>
                @else
                    <div class="sm:col-span-2">
                        <div class="alert-warning">
                            <x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0" />
                            <p>Harga jual dan batas stok minimum hanya dapat diubah oleh Pemilik.</p>
                        </div>
                    </div>
                @endif
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <a href="{{ route('barang.show', $barang) }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Perubahan</button>
            </div>
        </form>

        <div class="space-y-5">
            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Ringkasan</h3>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Harga beli</dt><dd class="font-semibold">Rp {{ number_format($barang->harga_beli, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Harga jual</dt><dd class="font-semibold">Rp {{ number_format($barang->harga_jual, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Margin</dt><dd class="font-semibold text-emerald-600">Rp {{ number_format((float) $barang->harga_jual - (float) $barang->harga_beli, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Stok</dt><dd class="font-semibold">{{ $barang->stok }} {{ $barang->satuan }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Stok minimum</dt><dd class="font-semibold">{{ $barang->stok_minimum }}</dd></div>
                </dl>
            </div>

            @if($pemilik)
                <div class="card card-body">
                    <h3 class="text-sm font-bold text-slate-900">Status Barang</h3>
                    <p class="mt-1 text-xs text-slate-500">Nonaktifkan barang yang tidak dijual lagi. Data dan riwayat penjualan tetap tersimpan.</p>
                    <form method="POST" action="{{ route('barang.status', $barang) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="aktif" value="{{ $barang->aktif ? 0 : 1 }}">
                        <input type="text" name="alasan" placeholder="Alasan perubahan status (opsional)" class="input">
                        <button type="submit" class="{{ $barang->aktif ? 'btn-danger' : 'btn-primary' }} w-full">
                            <x-icon name="{{ $barang->aktif ? 'x' : 'check' }}" class="h-4 w-4" />
                            {{ $barang->aktif ? 'Nonaktifkan Barang' : 'Aktifkan Kembali' }}
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const hargaJual = document.getElementById('harga_jual');
        const hargaBeli = document.getElementById('harga_beli');
        const box = document.getElementById('otorisasiBox');
        if (!hargaJual || !hargaBeli || !box) return;
        function cek() {
            const perlu = Number(hargaJual.value) < Number(hargaBeli.value);
            box.classList.toggle('hidden', !perlu);
        }
        hargaJual.addEventListener('input', cek);
        hargaBeli.addEventListener('input', cek);
        cek();
    })();
</script>
@endpush
