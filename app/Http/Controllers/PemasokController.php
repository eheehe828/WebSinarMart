<?php

namespace App\Http\Controllers;

use App\Models\Pemasok;

class PemasokController extends Controller
{
    public function index()
    {
        $pemasok = Pemasok::withCount(['purchaseOrder', 'penerimaan'])
            ->orderBy('nama')
            ->paginate(12);

        return view('pemasok.index', compact('pemasok'));
    }
}
