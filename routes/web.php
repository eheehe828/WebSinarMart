<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JejakController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PemasokController;
use App\Http\Controllers\PemasokPortalController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ------------------------------------------------------------------
    // Modul data master & pengadaan: Pemilik + Admin Gudang
    // ------------------------------------------------------------------
    Route::middleware('role:pemilik,admin_gudang')->group(function () {
        Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
        Route::get('/barang/create', [BarangController::class, 'create'])->name('barang.create');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::get('/barang/{barang}/edit', [BarangController::class, 'edit'])->name('barang.edit');
        Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
        Route::get('/barang/{barang}', [BarangController::class, 'show'])->name('barang.show');

        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::get('/pemasok', [PemasokController::class, 'index'])->name('pemasok.index');

        Route::get('/purchase-order', [PurchaseOrderController::class, 'index'])->name('purchase-order.index');
        Route::get('/purchase-order/create', [PurchaseOrderController::class, 'create'])->name('purchase-order.create');
        Route::post('/purchase-order', [PurchaseOrderController::class, 'store'])->name('purchase-order.store');
        Route::get('/purchase-order/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-order.show');

        Route::get('/penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');
        Route::get('/penerimaan/create', [PenerimaanController::class, 'create'])->name('penerimaan.create');
        Route::post('/penerimaan', [PenerimaanController::class, 'store'])->name('penerimaan.store');
        Route::get('/penerimaan/{penerimaan}', [PenerimaanController::class, 'show'])->name('penerimaan.show');
    });

    // ------------------------------------------------------------------
    // Otorisasi eksklusif Pemilik
    // ------------------------------------------------------------------
    Route::middleware('role:pemilik')->group(function () {
        Route::patch('/barang/{barang}/status', [BarangController::class, 'updateStatus'])->name('barang.status');
        Route::put('/barang/{barang}/harga', [BarangController::class, 'updateHarga'])->name('barang.harga');
        Route::post('/penerimaan/{penerimaan}/verifikasi', [PenerimaanController::class, 'verifikasi'])->name('penerimaan.verifikasi');
        Route::post('/penerimaan/{penerimaan}/lunasi', [PenerimaanController::class, 'lunasi'])->name('penerimaan.lunasi');
        Route::get('/pembayaran-pemasok', [PenerimaanController::class, 'pembayaranIndex'])->name('penerimaan.pembayaran');
        Route::post('/transaksi/{transaksi}/tandai-duplikat', [TransaksiController::class, 'tandaiDuplikat'])->name('transaksi.duplikat');
        Route::post('/shift/{shift}/pengeluaran', [ShiftController::class, 'pengeluaranStore'])->name('shift.pengeluaran');
        Route::post('/shift/{shift}/koreksi', [ShiftController::class, 'koreksiStore'])->name('shift.koreksi');
        Route::post('/retur/{retur}/setujui', [ReturController::class, 'setujui'])->name('retur.setujui');
        Route::post('/retur/{retur}/tolak', [ReturController::class, 'tolak'])->name('retur.tolak');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
        Route::get('/jejak', [JejakController::class, 'index'])->name('jejak.index');
    });

    // ------------------------------------------------------------------
    // Transaksi kasir, shift, POS, dan retur pelanggan
    // ------------------------------------------------------------------
    Route::middleware('role:kasir,pemilik')->group(function () {
        Route::get('/shift', [ShiftController::class, 'index'])->name('shift.index');
        Route::get('/shift/buka', [ShiftController::class, 'buka'])->name('shift.buka');
        Route::post('/shift/buka', [ShiftController::class, 'bukaStore'])->name('shift.buka.store');
        Route::get('/shift/{shift}', [ShiftController::class, 'show'])->name('shift.show');
        Route::post('/shift/{shift}/tutup', [ShiftController::class, 'tutup'])->name('shift.tutup');

        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/cari', [PosController::class, 'cari'])->name('pos.cari');
        Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
        Route::get('/transaksi/{transaksi}/struk', [TransaksiController::class, 'struk'])->name('transaksi.struk');

        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::get('/retur/create', [ReturController::class, 'create'])->name('retur.create');
        Route::post('/retur', [ReturController::class, 'store'])->name('retur.store');
        Route::get('/retur/{retur}', [ReturController::class, 'show'])->name('retur.show');

        Route::post('/sync/transaksi', [SyncController::class, 'transaksi'])->name('sync.transaksi');
    });

    // ------------------------------------------------------------------
    // Portal pemasok: PO, faktur pengiriman, dan klaim barang rusak
    // ------------------------------------------------------------------
    Route::middleware('role:pemasok')->prefix('portal-pemasok')->name('portal-pemasok.')->group(function () {
        Route::get('/purchase-order', [PemasokPortalController::class, 'purchaseOrderIndex'])->name('purchase-order.index');
        Route::get('/purchase-order/{purchaseOrder}', [PemasokPortalController::class, 'purchaseOrderShow'])->name('purchase-order.show');

        Route::get('/penerimaan', [PemasokPortalController::class, 'penerimaanIndex'])->name('penerimaan.index');
        Route::get('/penerimaan/create', [PemasokPortalController::class, 'penerimaanCreate'])->name('penerimaan.create');
        Route::post('/penerimaan', [PemasokPortalController::class, 'penerimaanStore'])->name('penerimaan.store');
        Route::get('/penerimaan/{penerimaan}', [PemasokPortalController::class, 'penerimaanShow'])->name('penerimaan.show');

        Route::get('/retur', [PemasokPortalController::class, 'returIndex'])->name('retur.index');
        Route::post('/retur/{returPemasok}/status', [PemasokPortalController::class, 'returStatus'])->name('retur.status');
    });
});
