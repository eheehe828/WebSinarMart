<?php

namespace App\Http\Controllers;

use App\Models\JejakPerubahan;
use App\Models\PengeluaranKas;
use App\Models\Shift;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index(ShiftService $shiftService)
    {
        $pengguna = auth()->user();

        $shift = Shift::with('kasir')
            ->when($pengguna->isKasir(), fn ($query) => $query->where('kasir_id', $pengguna->id))
            ->latest('waktu_buka')
            ->paginate(10);

        $ringkasan = $shift->getCollection()->mapWithKeys(
            fn (Shift $item) => [$item->id => $shiftService->ringkasan($item)]
        );

        $shiftAktif = $pengguna->isKasir() ? $pengguna->shiftAktif() : null;

        return view('shift.index', compact('shift', 'ringkasan', 'shiftAktif'));
    }

    public function buka()
    {
        if (auth()->user()->shiftAktif()) {
            return redirect()->route('shift.show', auth()->user()->shiftAktif())
                ->with('status', 'Anda masih memiliki shift aktif. Tutup shift terlebih dahulu.');
        }

        return view('shift.buka');
    }

    public function bukaStore(Request $request)
    {
        $data = $request->validate([
            'shift_ke' => ['required', 'integer', 'in:1,2'],
            'modal_awal' => ['required', 'numeric', 'min:0'],
        ], [
            'shift_ke.required' => 'Pilih shift 1 atau shift 2.',
            'modal_awal.required' => 'Modal awal laci wajib diisi.',
        ]);

        if (auth()->user()->shiftAktif()) {
            return back()->withErrors([
                'shift_ke' => 'Anda masih memiliki shift aktif. Satu kasir hanya boleh memiliki satu shift terbuka.',
            ])->withInput();
        }

        $shift = Shift::create([
            'kasir_id' => auth()->id(),
            'shift_ke' => (int) $data['shift_ke'],
            'waktu_buka' => now(),
            'modal_awal' => $data['modal_awal'],
            'terkunci' => false,
        ]);

        JejakPerubahan::catat(
            'shift',
            'BUKA_SHIFT',
            null,
            json_encode(['shift_id' => $shift->id, 'shift_ke' => $shift->shift_ke, 'modal_awal' => $shift->modal_awal]),
            'Kasir membuka shift baru.'
        );

        return redirect()->route('shift.show', $shift)
            ->with('status', 'Shift berhasil dibuka. Modal awal laci tercatat.');
    }

    public function show(Shift $shift, ShiftService $shiftService)
    {
        $this->pastikanAkses($shift);

        $shift->load(['kasir', 'pengeluaran.penyetuju', 'koreksi.pengguna']);
        $ringkasan = $shiftService->ringkasan($shift);

        return view('shift.show', compact('shift', 'ringkasan'));
    }

    public function tutup(Request $request, Shift $shift, ShiftService $shiftService)
    {
        $this->pastikanAkses($shift);

        if (! $shift->isAktif()) {
            return back()->withErrors(['uang_fisik' => 'Shift ini sudah ditutup dan terkunci.']);
        }

        $data = $request->validate([
            'uang_fisik' => ['required', 'numeric', 'min:0'],
            'catatan_klarifikasi' => ['nullable', 'string', 'max:1000'],
        ], [
            'uang_fisik.required' => 'Uang fisik di laci wajib diisi.',
        ]);

        $ringkasan = $shiftService->ringkasan($shift);
        $selisih = round((float) $data['uang_fisik'] - $ringkasan['uang_seharusnya'], 2);

        if (abs($selisih) > 0.001 && empty($data['catatan_klarifikasi'])) {
            return back()->withErrors([
                'catatan_klarifikasi' => 'Catatan klarifikasi wajib diisi karena terdapat selisih kas.',
            ])->withInput();
        }

        $shift->update([
            'waktu_tutup' => now(),
            'uang_fisik' => $data['uang_fisik'],
            'selisih' => $selisih,
            'terkunci' => true,
            'catatan_klarifikasi' => $data['catatan_klarifikasi'] ?? null,
        ]);

        JejakPerubahan::catat(
            'shift',
            'TUTUP_SHIFT',
            'terkunci=0',
            'terkunci=1; selisih='.$selisih,
            $data['catatan_klarifikasi'] ?? 'Shift ditutup tanpa selisih.'
        );

        return redirect()->route('shift.show', $shift)
            ->with('status', 'Shift ditutup dan dikunci. Rekap tidak dapat diubah.');
    }

    public function pengeluaranStore(Request $request, Shift $shift)
    {
        if (! $shift->isAktif()) {
            return back()->withErrors(['jumlah' => 'Pengeluaran hanya dapat dicatat pada shift aktif.']);
        }

        $data = $request->validate([
            'jumlah' => ['required', 'numeric', 'min:1'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'jumlah.required' => 'Jumlah pengeluaran wajib diisi.',
            'keterangan.required' => 'Keterangan pengeluaran wajib diisi.',
        ]);

        PengeluaranKas::create([
            'shift_id' => $shift->id,
            'jumlah' => $data['jumlah'],
            'keterangan' => $data['keterangan'],
            'disetujui_oleh' => auth()->id(),
            'waktu' => now(),
        ]);

        JejakPerubahan::catat(
            'pengeluaran_kas',
            'PENGELUARAN_KAS',
            null,
            'jumlah='.$data['jumlah'],
            'Pengeluaran kas laci disetujui Pemilik: '.$data['keterangan']
        );

        return back()->with('status', 'Pengeluaran kas laci dicatat dan disetujui Pemilik.');
    }

    /**
     * Pemilik meninjau selisih kas dan menyimpan koreksi sebagai catatan
     * terpisah. Rekap shift tetap terkunci (Activity Diagram H - D8.4).
     */
    public function koreksiStore(Request $request, Shift $shift)
    {
        if (! $shift->terkunci || $shift->waktu_tutup === null) {
            return back()->withErrors([
                'nilai_koreksi' => 'Koreksi selisih hanya dapat dibuat setelah shift ditutup dan dikunci.',
            ]);
        }

        $data = $request->validate([
            'nilai_koreksi' => ['required', 'numeric'],
            'alasan' => ['required', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'nilai_koreksi.required' => 'Nilai koreksi wajib diisi.',
            'alasan.required' => 'Alasan koreksi wajib diisi.',
        ]);

        \App\Models\KoreksiSelisih::create([
            'shift_id' => $shift->id,
            'pengguna_id' => auth()->id(),
            'waktu' => now(),
            'nilai_koreksi' => $data['nilai_koreksi'],
            'alasan' => $data['alasan'],
            'catatan' => $data['catatan'] ?? null,
        ]);

        JejakPerubahan::catat(
            'koreksi_selisih',
            'KOREKSI_SELISIH_KAS',
            'selisih='.$shift->selisih,
            'nilai_koreksi='.$data['nilai_koreksi'],
            $data['alasan'].($data['catatan'] ? ' | '.$data['catatan'] : '')
        );

        return back()->with('status', 'Koreksi selisih kas tersimpan. Rekap shift tetap terkunci.');
    }

    private function pastikanAkses(Shift $shift): void
    {
        $pengguna = auth()->user();

        if (! $pengguna->isPemilik() && (int) $shift->kasir_id !== (int) $pengguna->id) {
            abort(403, 'Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');
        }
    }
}
