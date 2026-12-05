<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name', 'Sinar Mart') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen">
@php
    $pengguna = auth()->user();
    $navAktif = fn (string $pola) => request()->routeIs($pola) ? 'nav-link nav-link-active' : 'nav-link';
    $peran = $pengguna->peran;
@endphp

<div class="min-h-screen lg:flex">
    {{-- Overlay mobile --}}
    <div id="sidebarOverlay" class="fixed inset-0 z-40 hidden bg-forest-950/60 backdrop-blur-sm lg:hidden" onclick="toggleSidebar(false)"></div>

    {{-- Sidebar --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col overflow-hidden bg-forest-950 transition-transform duration-300 lg:static lg:translate-x-0">
        <div class="pointer-events-none absolute -right-20 top-20 h-56 w-56 rounded-full border border-brand-300/10"></div>
        <div class="pointer-events-none absolute -right-10 top-28 h-40 w-40 rounded-full border border-brand-300/10"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 h-64 w-64 rounded-full bg-brand-500/10 blur-3xl"></div>

        <div class="relative flex h-24 items-center gap-3 border-b border-white/10 px-6">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-300 via-brand-400 to-brand-600 text-forest-950 shadow-lg shadow-brand-500/20">
                <x-logo class="h-8 w-8" />
            </div>
            <div class="min-w-0">
                <p class="text-lg font-bold leading-tight tracking-tight text-white">Sinar<span class="text-brand-300">Mart</span></p>
                <p class="text-[9px] font-bold uppercase tracking-[0.22em] text-forest-200/60">Toko Keluarga · Sejak 2012</p>
            </div>
        </div>

        <nav class="relative flex-1 space-y-6 overflow-y-auto px-4 py-6">
            <div>
                <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-forest-200/40">Ringkasan</p>
                <a href="{{ route('dashboard') }}" class="{{ $navAktif('dashboard') }}">
                    <x-icon name="dashboard" class="h-5 w-5 shrink-0" /> Dashboard
                </a>
            </div>

            @if($peran === 'pemilik' || $peran === 'admin_gudang')
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-forest-200/40">Data Master</p>
                    <div class="space-y-1">
                        <a href="{{ route('barang.index') }}" class="{{ $navAktif('barang.*') }}">
                            <x-icon name="box" class="h-5 w-5 shrink-0" /> Master Barang
                        </a>
                        <a href="{{ route('stok.index') }}" class="{{ $navAktif('stok.*') }}">
                            <x-icon name="alert" class="h-5 w-5 shrink-0" /> Stok &amp; Restock
                        </a>
                        <a href="{{ route('pemasok.index') }}" class="{{ $navAktif('pemasok.*') }}">
                            <x-icon name="truck" class="h-5 w-5 shrink-0" /> Pemasok
                        </a>
                    </div>
                </div>

                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-forest-200/40">Pengadaan</p>
                    <div class="space-y-1">
                        <a href="{{ route('purchase-order.index') }}" class="{{ $navAktif('purchase-order.*') }}">
                            <x-icon name="receipt" class="h-5 w-5 shrink-0" /> Purchase Order
                        </a>
                        <a href="{{ route('penerimaan.index') }}" class="{{ $navAktif('penerimaan.*') }}">
                            <x-icon name="warehouse" class="h-5 w-5 shrink-0" /> Penerimaan Barang
                        </a>
                    </div>
                </div>
            @endif

            @if($peran === 'pemilik' || $peran === 'kasir')
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-forest-200/40">Operasional Kasir</p>
                    <div class="space-y-1">
                        <a href="{{ route('shift.index') }}" class="{{ $navAktif('shift.*') }}">
                            <x-icon name="clock" class="h-5 w-5 shrink-0" /> Shift Kasir
                        </a>
                        <a href="{{ route('pos.index') }}" class="{{ $navAktif('pos.*') }}">
                            <x-icon name="cart" class="h-5 w-5 shrink-0" /> Kasir (POS)
                        </a>
                        <a href="{{ route('transaksi.index') }}" class="{{ $navAktif('transaksi.*') }}">
                            <x-icon name="history" class="h-5 w-5 shrink-0" /> Riwayat Transaksi
                        </a>
                        <a href="{{ route('retur.index') }}" class="{{ $navAktif('retur.*') }}">
                            <x-icon name="refresh" class="h-5 w-5 shrink-0" /> Retur Barang
                        </a>
                    </div>
                </div>
            @endif

            @if($peran === 'pemasok')
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-forest-200/40">Kemitraan Pemasok</p>
                    <div class="space-y-1">
                        <a href="{{ route('portal-pemasok.purchase-order.index') }}" class="{{ $navAktif('portal-pemasok.purchase-order.*') }}">
                            <x-icon name="receipt" class="h-5 w-5 shrink-0" /> Pesanan Masuk
                        </a>
                        <a href="{{ route('portal-pemasok.penerimaan.index') }}" class="{{ $navAktif('portal-pemasok.penerimaan.*') }}">
                            <x-icon name="truck" class="h-5 w-5 shrink-0" /> Pengiriman &amp; Faktur
                        </a>
                        <a href="{{ route('portal-pemasok.retur.index') }}" class="{{ $navAktif('portal-pemasok.retur.*') }}">
                            <x-icon name="refresh" class="h-5 w-5 shrink-0" /> Klaim Barang Rusak
                        </a>
                    </div>
                </div>
            @endif

            @if($peran === 'pemilik')
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-forest-200/40">Analitik &amp; Audit</p>
                    <div class="space-y-1">
                        <a href="{{ route('penerimaan.pembayaran') }}" class="{{ $navAktif('penerimaan.pembayaran') }}">
                            <x-icon name="money" class="h-5 w-5 shrink-0" /> Pembayaran Pemasok
                        </a>
                        <a href="{{ route('laporan.index') }}" class="{{ $navAktif('laporan.*') }}">
                            <x-icon name="chart" class="h-5 w-5 shrink-0" /> Laporan
                        </a>
                        <a href="{{ route('jejak.index') }}" class="{{ $navAktif('jejak.*') }}">
                            <x-icon name="shield" class="h-5 w-5 shrink-0" /> Jejak Perubahan
                        </a>
                    </div>
                </div>
            @endif
        </nav>

        <div class="relative border-t border-white/10 p-4">
            <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 p-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-400 text-sm font-bold text-forest-950">
                    {{ strtoupper(substr($pengguna->nama, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ $pengguna->nama }}</p>
                    <p class="text-[11px] font-medium text-brand-300">{{ $pengguna->labelPeran() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg p-2 text-forest-200/60 transition hover:bg-white/10 hover:text-white" title="Keluar">
                        <x-icon name="logout" class="h-4 w-4" />
                    </button>
                </form>
            </div>
            <p class="mt-3 text-center text-[10px] font-medium uppercase tracking-[0.16em] text-forest-200/35">Sinar Mart · POS &amp; Inventori</p>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 border-b border-stone-200/80 bg-[#f6f3ea]/90 backdrop-blur">
            <div class="h-1 w-full bg-gradient-to-r from-brand-500 via-brand-300 to-forest-500"></div>
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:h-20 lg:px-8">
                <button type="button" onclick="toggleSidebar(true)" class="rounded-xl p-2 text-stone-600 hover:bg-stone-200/70 lg:hidden">
                    <x-icon name="menu" class="h-6 w-6" />
                </button>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="hidden h-1.5 w-1.5 rounded-full bg-brand-500 sm:block"></span>
                        <h1 class="truncate text-lg font-bold tracking-tight text-forest-950 sm:text-xl">@yield('title', 'Dashboard')</h1>
                    </div>
                    <p class="hidden text-xs text-stone-500 sm:block">@yield('subtitle', 'Sistem manajemen inventaris dan transaksi Toko Sinar Mart')</p>
                </div>
                <div class="hidden items-center gap-2 rounded-xl border border-stone-200 bg-white/70 px-3 py-2 text-xs font-medium text-stone-500 md:flex">
                    <x-icon name="calendar" class="h-4 w-4 text-brand-600" />
                    {{ now()->translatedFormat('l, d F Y') }}
                </div>
                <div class="flex items-center gap-2 rounded-xl border border-stone-200 bg-white/80 px-2.5 py-1.5 shadow-sm">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-forest-900 text-xs font-bold text-brand-300">
                        {{ strtoupper(substr($pengguna->nama, 0, 1)) }}
                    </div>
                    <div class="hidden pr-1 sm:block">
                        <p class="text-xs font-semibold leading-4 text-forest-950">{{ $pengguna->nama }}</p>
                        <p class="text-[10px] font-medium leading-4 text-stone-500">{{ $pengguna->labelPeran() }}</p>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="mx-auto max-w-7xl space-y-5">
                @if(session('status'))
                    <div class="alert-success">
                        <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                @if(session('sukses_bayar'))
                    <div class="alert-success">
                        <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ session('sukses_bayar') }}</p>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert-error">
                        <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                        <div>
                            <p class="font-semibold">Periksa kembali data berikut:</p>
                            <ul class="mt-1 list-inside list-disc space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="border-t border-stone-200/80 px-4 py-4 text-xs text-stone-400 sm:px-6 lg:px-8">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 sm:flex-row">
                <p class="flex items-center gap-2 font-medium">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-forest-900 text-brand-300"><x-logo class="h-3.5 w-3.5" /></span>
                    Toko Sinar Mart · Kasir &amp; Inventori
                </p>
                <p>Laravel {{ app()->version() }} · Pemrograman Web 2</p>
            </div>
        </footer>
    </div>
</div>

<script>
    function toggleSidebar(show) {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (!sidebar) return;
        if (show) {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
        }
    }
</script>
@stack('scripts')
</body>
</html>
