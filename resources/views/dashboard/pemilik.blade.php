@extends('layouts.app')

@section('title', 'Dashboard Pemilik')
@section('subtitle', 'Ringkasan penjualan, laba, stok, dan pengawasan operasional toko')

@section('content')
    <div class="relative overflow-hidden rounded-3xl bg-forest-950 p-6 text-white shadow-[0_24px_60px_-36px_rgb(20_53_43_/_0.8)] sm:p-7">
        <div class="sun-grid pointer-events-none absolute inset-0 opacity-30"></div>
        <div class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full border border-brand-300/20"></div>
        <div class="pointer-events-none absolute -bottom-20 right-24 h-40 w-40 rounded-full bg-brand-400/15 blur-2xl"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="eyebrow text-brand-300">Ruang Pemilik</p>
                <h2 class="mt-2 text-2xl font-bold tracking-tight">Selamat datang, {{ auth()->user()->nama }}</h2>
                <p class="mt-1 max-w-xl text-sm text-forest-100/65">Pantau denyut toko hari ini: penjualan, laba, antrean verifikasi, dan stok yang perlu perhatian.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('laporan.index') }}" class="btn bg-brand-400 text-forest-950 hover:bg-brand-300 focus:ring-brand-300/30">
                    <x-icon name="chart" class="h-4 w-4" /> Buka Laporan
                </a>
                <a href="{{ route('penerimaan.index', ['status' => 'menunggu']) }}" class="btn border border-white/15 bg-white/5 text-white hover:bg-white/10 focus:ring-white/10">
                    <x-icon name="shield" class="h-4 w-4" /> Verifikasi
                </a>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Penjualan Hari Ini</p>
                    <p class="stat-value mt-2">Rp {{ number_format($penjualanHariIni, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $jumlahTransaksi }} transaksi lunas</p>
                </div>
                <div class="rounded-2xl bg-brand-50 p-3 text-brand-600">
                    <x-icon name="money" class="h-6 w-6" />
                </div>
            </div>
        </div>

        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Laba Kotor Hari Ini</p>
                    <p class="stat-value mt-2">Rp {{ number_format($labaKotor, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-slate-400">Harga jual − harga beli per item</p>
                </div>
                <div class="rounded-2xl bg-sky-50 p-3 text-sky-600">
                    <x-icon name="chart" class="h-6 w-6" />
                </div>
            </div>
        </div>

        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Stok Menipis</p>
                    <p class="stat-value mt-2">{{ $stokMenipis->count() }} <span class="text-sm font-medium text-slate-400">barang</span></p>
                    <p class="mt-1 text-xs text-slate-400">Stok ≤ batas minimum</p>
                </div>
                <div class="rounded-2xl bg-amber-50 p-3 text-amber-600">
                    <x-icon name="alert" class="h-6 w-6" />
                </div>
            </div>
        </div>

        <div class="card card-body">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">Perlu Tindakan</p>
                    <p class="stat-value mt-2">{{ $penerimaanMenunggu->count() + $returMenunggu->count() + $duplikat->count() }}</p>
                    <p class="mt-1 text-xs text-slate-400">Verifikasi, retur, &amp; duplikat</p>
                </div>
                <div class="rounded-2xl bg-rose-50 p-3 text-rose-600">
                    <x-icon name="shield" class="h-6 w-6" />
                </div>
            </div>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tren Penjualan 7 Hari</h2>
                    <p class="text-xs text-slate-500">Total transaksi lunas per hari</p>
                </div>
                <a href="{{ route('laporan.index') }}" class="btn-secondary btn-sm">Lihat Laporan</a>
            </div>
            <div class="p-5 sm:p-6">
                @php $maksGrafik = max(1, $grafik->max('total')); @endphp
                <div class="flex h-56 items-end gap-2 sm:gap-4">
                    @foreach($grafik as $titik)
                        <div class="flex min-w-0 flex-1 flex-col items-center gap-2">
                            <p class="text-[10px] font-semibold text-slate-500 sm:text-xs">Rp {{ number_format($titik['total'] / 1000, 0, ',', '.') }}k</p>
                            <div class="flex w-full items-end justify-center" style="height: 150px">
                                <div class="w-full max-w-12 rounded-t-xl bg-gradient-to-t from-brand-600 to-brand-400 transition-all"
                                     style="height: {{ max(4, ($titik['total'] / $maksGrafik) * 150) }}px"></div>
                            </div>
                            <p class="truncate text-[10px] font-medium text-slate-500 sm:text-xs">{{ $titik['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">Produk Terlaris</h2>
                <p class="text-xs text-slate-500">30 hari terakhir berdasarkan qty</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($terlaris as $item)
                    <div class="flex items-center gap-3 px-5 py-3.5">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-xs font-bold text-brand-700">
                            {{ $loop->iteration }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $item->nama }}</p>
                            <p class="text-xs text-slate-500">{{ $item->qty }} terjual · Rp {{ number_format($item->omzet, 0, ',', '.') }}</p>
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada penjualan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-2 xl:grid-cols-4">
        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Penerimaan Menunggu</h2>
                <span class="badge-amber">{{ $penerimaanMenunggu->count() }}</span>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($penerimaanMenunggu as $item)
                    <a href="{{ route('penerimaan.show', $item) }}" class="block px-5 py-3 hover:bg-slate-50">
                        <p class="text-sm font-semibold text-slate-800">{{ $item->no_faktur }}</p>
                        <p class="text-xs text-slate-500">{{ $item->pemasok?->nama }} · {{ $item->tanggal->format('d/m/Y') }}</p>
                    </a>
                @empty
                    <p class="px-5 py-6 text-center text-xs text-slate-500">Tidak ada antrean.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Retur Pelanggan</h2>
                <span class="badge-amber">{{ $returMenunggu->count() }}</span>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($returMenunggu as $item)
                    <a href="{{ route('retur.show', $item) }}" class="block px-5 py-3 hover:bg-slate-50">
                        <p class="text-sm font-semibold text-slate-800">{{ $item->no_retur }}</p>
                        <p class="text-xs text-slate-500">{{ $item->barang?->nama }} · {{ $item->transaksi?->no_transaksi }}</p>
                    </a>
                @empty
                    <p class="px-5 py-6 text-center text-xs text-slate-500">Tidak ada antrean.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Diduga Duplikat</h2>
                <span class="badge-red">{{ $duplikat->count() }}</span>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($duplikat as $item)
                    <a href="{{ route('transaksi.show', $item) }}" class="block px-5 py-3 hover:bg-slate-50">
                        <p class="text-sm font-semibold text-slate-800">{{ $item->no_transaksi }}</p>
                        <p class="text-xs text-slate-500">{{ $item->waktu->format('d/m/Y H:i') }} · Rp {{ number_format($item->total, 0, ',', '.') }}</p>
                    </a>
                @empty
                    <p class="px-5 py-6 text-center text-xs text-slate-500">Tidak ada indikasi duplikat.</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Shift Terbuka</h2>
                <p class="text-xs text-slate-500">{{ $shiftTerbuka->count() }} kasir aktif</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($shiftTerbuka as $item)
                    <a href="{{ route('shift.show', $item) }}" class="block px-5 py-3 hover:bg-slate-50">
                        <p class="text-sm font-semibold text-slate-800">{{ $item->kasir?->nama }}</p>
                        <p class="text-xs text-slate-500">{{ $item->labelShift() }} · buka {{ $item->waktu_buka->format('H:i') }}</p>
                    </a>
                @empty
                    <p class="px-5 py-6 text-center text-xs text-slate-500">Tidak ada shift terbuka.</p>
                @endforelse
            </div>
        </div>
    </div>

    @if($shiftTerakhir && $ringkasanShiftTerakhir)
        <div class="card">
            <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Rekap Tutup Shift Terakhir</h2>
                    <p class="text-xs text-slate-500">{{ $shiftTerakhir->kasir?->nama }} · {{ $shiftTerakhir->waktu_tutup?->format('d/m/Y H:i') }}</p>
                </div>
                <a href="{{ route('shift.show', $shiftTerakhir) }}" class="btn-secondary btn-sm">Detail Shift</a>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-5 sm:p-6">
                <div>
                    <p class="text-xs text-slate-500">Modal Awal</p>
                    <p class="mt-1 font-bold text-slate-800">Rp {{ number_format($shiftTerakhir->modal_awal, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Uang Seharusnya</p>
                    <p class="mt-1 font-bold text-slate-800">Rp {{ number_format($ringkasanShiftTerakhir['uang_seharusnya'], 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Uang Fisik</p>
                    <p class="mt-1 font-bold text-slate-800">Rp {{ number_format($ringkasanShiftTerakhir['uang_fisik'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Selisih</p>
                    <p class="mt-1 font-bold {{ ($ringkasanShiftTerakhir['selisih'] ?? 0) < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                        Rp {{ number_format($ringkasanShiftTerakhir['selisih'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Status</p>
                    <p class="mt-1"><span class="badge-green"><x-icon name="check" class="h-3 w-3" /> Terkunci</span></p>
                </div>
            </div>
        </div>
    @endif
@endsection
