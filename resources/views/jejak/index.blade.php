@extends('layouts.app')

@section('title', 'Jejak Perubahan')
@section('subtitle', 'Audit log perubahan data penting — khusus Pemilik')

@section('content')
    <div class="card">
        <div class="border-b border-slate-100 p-4 sm:p-5">
            <form method="GET" action="{{ route('jejak.index') }}" class="flex flex-col gap-2 sm:flex-row">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-icon name="search" class="h-5 w-5" /></span>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari aksi atau alasan..." class="input pl-10">
                </div>
                <select name="tabel" class="input sm:w-52">
                    <option value="">Semua Tabel</option>
                    @foreach($daftarTabel as $nama)
                        <option value="{{ $nama }}" @selected($tabel === $nama)>{{ $nama }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-secondary">Filter</button>
            </form>
        </div>

        <div class="table-wrap">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="th">Waktu</th>
                        <th class="th">Pengguna</th>
                        <th class="th">Tabel</th>
                        <th class="th">Aksi</th>
                        <th class="th">Nilai Lama</th>
                        <th class="th">Nilai Baru</th>
                        <th class="th">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($jejak as $log)
                        <tr class="hover:bg-slate-50/70">
                            <td class="td whitespace-nowrap">{{ $log->waktu?->format('d/m/Y H:i') }}</td>
                            <td class="td whitespace-nowrap">
                                <p class="font-semibold text-slate-800">{{ $log->pengguna?->nama ?? 'Sistem' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $log->pengguna?->labelPeran() }}</p>
                            </td>
                            <td class="td"><span class="badge-slate">{{ $log->tabel }}</span></td>
                            <td class="td"><span class="badge-amber font-mono text-[11px]">{{ $log->aksi }}</span></td>
                            <td class="td max-w-[180px] break-words font-mono text-[11px] text-slate-500">{{ $log->nilai_lama ?: '—' }}</td>
                            <td class="td max-w-[180px] break-words font-mono text-[11px] text-slate-700">{{ $log->nilai_baru ?: '—' }}</td>
                            <td class="td max-w-[260px] text-xs text-slate-600">{{ $log->alasan ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="td py-12 text-center text-slate-500">Belum ada jejak perubahan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($jejak->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-5">{{ $jejak->links() }}</div>
        @endif
    </div>
@endsection
