@extends('layouts.app')

@section('title', 'Tambah Barang')
@section('subtitle', 'Pendaftaran barang baru oleh Admin Gudang')

@section('content')
    <div class="grid gap-5 lg:grid-cols-3">
        <form method="POST" action="{{ route('barang.store') }}" class="card lg:col-span-2">
            @csrf
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-slate-900">Informasi Barang</h2>
                <p class="text-xs text-slate-500">Barcode harus unik dan tidak boleh sama dengan barang lain.</p>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <div>
                    <label class="label" for="kode">Kode Barcode <span class="text-rose-500">*</span></label>
                    <input id="kode" name="kode" type="text" value="{{ old('kode') }}" required class="input font-mono" placeholder="contoh: 8991001" autofocus>
                    @error('kode')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="nama">Nama Barang <span class="text-rose-500">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required class="input" placeholder="contoh: Biskuit Roma">
                </div>
                <div>
                    <label class="label" for="kategori">Kategori <span class="text-rose-500">*</span></label>
                    <input id="kategori" name="kategori" type="text" value="{{ old('kategori') }}" required class="input" placeholder="Sembako / Minuman / Snack" list="kategori-list">
                    <datalist id="kategori-list">
                        <option value="Sembako"><option value="Minuman"><option value="Makanan Ringan"><option value="Perlengkapan Mandi"><option value="Kebutuhan Rumah Tangga">
                    </datalist>
                </div>
                <div>
                    <label class="label" for="satuan">Satuan <span class="text-rose-500">*</span></label>
                    <input id="satuan" name="satuan" type="text" value="{{ old('satuan', 'Pcs') }}" required class="input" placeholder="Pcs / Botol / Kantong">
                </div>
                <div>
                    <label class="label" for="harga_beli">Harga Beli (Rp) <span class="text-rose-500">*</span></label>
                    <input id="harga_beli" name="harga_beli" type="number" min="0" step="1" value="{{ old('harga_beli') }}" required class="input" placeholder="6000">
                </div>
                <div>
                    <label class="label" for="stok">Stok Awal <span class="text-rose-500">*</span></label>
                    <input id="stok" name="stok" type="number" min="0" step="1" value="{{ old('stok', 0) }}" required class="input">
                </div>
                <div class="sm:col-span-2">
                    <div class="alert-info">
                        <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                        <div>
                            <p class="font-semibold">Harga jual &amp; stok minimum ditetapkan oleh Pemilik.</p>
                            <p class="mt-0.5 text-xs">Saat dibuat, harga jual disamakan dengan harga beli sebagai nilai awal. Pemilik dapat mengubahnya melalui halaman detail barang.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <a href="{{ route('barang.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Barang</button>
            </div>
        </form>

        <div class="space-y-5">
            <div class="card card-body">
                <h3 class="text-sm font-bold text-slate-900">Alur P1 · Data Barang</h3>
                <ol class="mt-3 space-y-3 text-xs text-slate-600">
                    <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-bold text-brand-700">1</span> Admin Gudang mendaftarkan barcode, nama, kategori, satuan, harga beli, dan stok awal.</li>
                    <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-bold text-brand-700">2</span> Sistem menolak barcode duplikat.</li>
                    <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-bold text-brand-700">3</span> Pemilik menetapkan harga jual dan stok minimum.</li>
                    <li class="flex gap-2"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-bold text-brand-700">4</span> Barang nonaktif tidak tampil di kasir, riwayat tetap utuh.</li>
                </ol>
            </div>
            <div class="card card-body bg-slate-900 border-slate-900 text-white">
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-300">Contoh data uji</p>
                <p class="mt-2 font-mono text-sm">Barcode: 8991001</p>
                <p class="font-mono text-sm">Nama: Biskuit Roma</p>
                <p class="font-mono text-sm">Satuan: Pcs</p>
                <p class="font-mono text-sm">Harga Beli: Rp6.000</p>
                <p class="font-mono text-sm">Stok Awal: 50</p>
            </div>
        </div>
    </div>
@endsection
