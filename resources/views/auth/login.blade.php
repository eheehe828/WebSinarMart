<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · {{ config('app.name', 'Sinar Mart') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative flex min-h-screen items-center justify-center overflow-x-hidden px-5 py-10">
    {{-- Dekorasi sinar pagi --}}
    <div class="pointer-events-none absolute -top-48 left-1/2 h-[38rem] w-[38rem] -translate-x-1/2 rounded-full border border-brand-300/30"></div>
    <div class="pointer-events-none absolute -top-32 left-1/2 h-[28rem] w-[28rem] -translate-x-1/2 rounded-full border border-brand-300/25"></div>
    <div class="pointer-events-none absolute -top-20 left-1/2 h-[16rem] w-[16rem] -translate-x-1/2 rounded-full bg-brand-300/25 blur-2xl"></div>
    <div class="pointer-events-none absolute -bottom-28 -right-20 h-72 w-72 rounded-full bg-forest-500/10 blur-3xl"></div>

    <div class="relative w-full max-w-sm">
        <div class="mb-5 flex items-center justify-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-forest-950 text-brand-300 shadow-lg shadow-forest-950/20">
                <x-logo class="h-8 w-8" />
            </div>
            <div>
                <p class="text-xl font-bold leading-tight tracking-tight text-forest-950">Sinar<span class="text-brand-600">Mart</span></p>
                <p class="text-[9px] font-bold uppercase tracking-[0.24em] text-stone-500">Toko Keluarga · Sejak 2012</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-3xl border border-stone-200/90 bg-white shadow-[0_30px_70px_-40px_rgb(20_53_43_/_0.5)]">
            <div class="relative overflow-hidden bg-forest-950 px-7 py-6 text-white">
                <div class="sun-grid pointer-events-none absolute inset-0 opacity-40"></div>
                <div class="pointer-events-none absolute -right-10 -top-14 h-36 w-36 rounded-full bg-brand-400/15 blur-2xl"></div>
                <div class="relative">
                    <p class="eyebrow text-brand-300">Portal Internal</p>
                    <h1 class="mt-2 text-xl font-bold tracking-tight">Selamat datang kembali</h1>
                    <p class="mt-1 text-xs leading-relaxed text-forest-100/65">Satu pintu untuk kasir, stok, laporan, dan kemitraan pemasok.</p>
                </div>
            </div>

            <div class="p-7">
                @if(session('status'))
                    <div class="alert-success mb-5">
                        <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert-error mb-5">
                        <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                        <ul class="space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="username" class="label">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                               class="input" placeholder="Masukkan username" autocomplete="username">
                    </div>
                    <div>
                        <label for="password" class="label">Password</label>
                        <input id="password" name="password" type="password" required
                               class="input" placeholder="Masukkan password" autocomplete="current-password">
                    </div>
                    <button type="submit" class="btn-primary w-full py-3">
                        Masuk ke Sinar Mart
                        <x-icon name="logout" class="h-4 w-4 rotate-180" />
                    </button>
                </form>

                <p class="mt-5 flex items-center justify-center gap-1.5 text-[11px] font-medium text-stone-400">
                    <x-icon name="shield" class="h-3.5 w-3.5 text-brand-600" /> Akses disesuaikan dengan peran akun
                </p>
            </div>
        </div>

        <p class="mt-5 text-center text-[11px] text-stone-500">
            &copy; {{ date('Y') }} Toko Sinar Mart · Jl. Mawar No. 12
        </p>
    </div>
</body>
</html>
