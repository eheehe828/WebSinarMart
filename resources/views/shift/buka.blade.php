@extends('layouts.app')

@section('title', 'Buka Shift Kasir')
@section('subtitle', 'Pilih shift dan masukkan modal awal laci')

@section('content')
    <div class="grid gap-5 lg:grid-cols-3">
        <form method="POST" action="{{ route('shift.buka.store') }}" class="card lg:col-span-2">
            @csrf
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-slate-900">Form Buka Shift</h2>
                <p class="text-xs text-slate-500">Satu kasir hanya boleh memiliki satu shift terbuka pada satu waktu.</p>
            </div>
            <div class="space-y-5 p-5 sm:p-6">
                <div>
                    <label class="label">Pilih Shift <span class="text-rose-500">*</span></label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="shift_ke" value="1" class="peer sr-only" @checked(old('shift_ke', '1') === '1')>
                            <div class="rounded-2xl border-2 border-slate-200 p-4 transition hover:border-brand-300 peer-checked:border-brand-500 peer-checked:bg-brand-50">
                                <div class="flex items-center justify-between">
                                    <p class="font-bold text-slate-900">Shift 1</p>
                                    <x-icon name="clock" class="h-5 w-5 text-brand-600" />
                                </div>
                                <p class="mt-1 text-xs text-slate-500">07.00 – 14.00 WIB</p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="shift_ke" value="2" class="peer sr-only" @checked(old('shift_ke') === '2')>
                            <div class="rounded-2xl border-2 border-slate-200 p-4 transition hover:border-brand-300 peer-checked:border-brand-500 peer-checked:bg-brand-50">
                                <div class="flex items-center justify-between">
                                    <p class="font-bold text-slate-900">Shift 2</p>
                                    <x-icon name="clock" class="h-5 w-5 text-brand-600" />
                                </div>
                                <p class="mt-1 text-xs text-slate-500">14.00 – 21.00 WIB</p>
                            </div>
                        </label>
                    </div>
                    @error('shift_ke')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="label" for="modal_awal">Modal Awal Laci (Rp) <span class="text-rose-500">*</span></label>
                    <input id="modal_awal" name="modal_awal" type="number" min="0" step="1" value="{{ old('modal_awal', 200000) }}" required class="input">
                    <p class="mt-1 text-xs text-slate-500">Contoh data uji: Rp200.000.</p>
                    @error('modal_awal')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="alert-info">
                    <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                    <p>Setelah shift dibuka, Anda dapat memproses transaksi di menu Kasir (POS). Tutup shift di akhir jam kerja untuk merekonsiliasi uang laci.</p>
                </div>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <a href="{{ route('shift.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Buka Shift</button>
            </div>
        </form>

        <div class="card card-body">
            <h3 class="text-sm font-bold text-slate-900">Jam Operasional</h3>
            <div class="mt-4 space-y-3">
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-semibold text-slate-500">Shift 1</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">07.00 – 14.00</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-semibold text-slate-500">Shift 2</p>
                    <p class="mt-1 text-lg font-bold text-slate-900">14.00 – 21.00</p>
                </div>
            </div>
            <p class="mt-4 text-xs leading-relaxed text-slate-500">Toko buka setiap hari pukul 07.00 – 21.00 WIB.</p>
        </div>
    </div>
@endsection
