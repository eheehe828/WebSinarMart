<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use Illuminate\Http\Request;

class JejakController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $tabel = $request->query('tabel');

        $jejak = JejakPerubahan::with('pengguna')
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('aksi', 'like', "%{$q}%")
                    ->orWhere('alasan', 'like', "%{$q}%");
            }))
            ->when($tabel, fn ($query) => $query->where('tabel', $tabel))
            ->latest('waktu')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $daftarTabel = JejakPerubahan::query()->distinct()->orderBy('tabel')->pluck('tabel');

        return view('jejak.index', compact('jejak', 'q', 'tabel', 'daftarTabel'));
    }
}
