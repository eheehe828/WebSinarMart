<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-950 px-5 py-10">
    <div class="w-full max-w-lg rounded-3xl bg-white p-8 text-center shadow-2xl sm:p-10">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
            <x-icon name="shield" class="h-8 w-8" />
        </div>
        <p class="mt-5 text-sm font-bold uppercase tracking-[0.2em] text-rose-600">403 · Forbidden</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Akses Ditolak</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-600">
            Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini
        </p>
        <div class="mt-6 flex flex-col justify-center gap-2 sm:flex-row">
            <a href="{{ url()->previous() }}" class="btn-secondary" onclick="event.preventDefault(); history.back();">
                <x-icon name="history" class="h-4 w-4" /> Kembali
            </a>
            <a href="{{ route('dashboard') }}" class="btn-primary">
                <x-icon name="dashboard" class="h-4 w-4" /> Ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>
