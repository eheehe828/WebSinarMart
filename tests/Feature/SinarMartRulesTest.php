<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\PurchaseOrder;
use App\Models\ReturPemasok;
use App\Models\Shift;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SinarMartRulesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.database' => 'sinar_mart',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => '',
        ]);

        // Mulai transaksi setelah koneksi MySQL dipilih agar seluruh data uji
        // benar-benar di-rollback dan tidak mengotori database aplikasi.
        DB::connection('mysql')->beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::connection('mysql')->rollBack();

        parent::tearDown();
    }

    private function pengguna(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    /** @param array<string, mixed> $ubah */
    private function buatBarang(array $ubah = []): Barang
    {
        return Barang::create(array_merge([
            'kode' => 'TST-'.strtoupper(bin2hex(random_bytes(4))),
            'nama' => 'Barang Uji '.random_int(1, 9999),
            'kategori' => 'Pengujian',
            'satuan' => 'Pcs',
            'harga_beli' => 6000,
            'harga_jual' => 10000,
            'stok' => 50,
            'stok_minimum' => 5,
            'aktif' => true,
        ], $ubah));
    }

    private function bukaShift(Pengguna $kasir, float $modal = 200000): Shift
    {
        // Tutup shift aktif yang mungkin tersisa dari data asli di dalam
        // transaksi uji, agar helper selalu menguji pembukaan shift baru.
        Shift::where('kasir_id', $kasir->id)
            ->whereNull('waktu_tutup')
            ->update(['waktu_tutup' => now(), 'terkunci' => true]);

        $this->actingAs($kasir)->post(route('shift.buka.store'), [
            'shift_ke' => 1,
            'modal_awal' => $modal,
        ])->assertRedirect();

        return Shift::where('kasir_id', $kasir->id)->whereNull('waktu_tutup')->latest('id')->firstOrFail();
    }

    public function test_barcode_duplikat_ditolak_dengan_pesan_persis(): void
    {
        $gudang = $this->pengguna('admin_gudang');
        $barang = $this->buatBarang();

        $respons = $this->actingAs($gudang)->post(route('barang.store'), [
            'kode' => $barang->kode,
            'nama' => 'Duplikat',
            'kategori' => 'Pengujian',
            'satuan' => 'Pcs',
            'harga_beli' => 5000,
            'stok' => 1,
        ]);

        $respons->assertSessionHasErrors('kode');
        $this->assertSame('Kode barcode sudah digunakan', session('errors')->first('kode'));
    }

    public function test_diskon_otomatis_stok_idempotensi_dan_batas_stok(): void
    {
        $kasir = $this->pengguna('rina');
        $barang = $this->buatBarang(['harga_jual' => 10000, 'stok' => 50]);
        $shift = $this->bukaShift($kasir);

        $kunci = 'UJI-'.bin2hex(random_bytes(6));

        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 11]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 200000,
            'kunci_idempoten' => $kunci,
        ])->assertRedirect();

        $transaksi = Transaksi::where('kunci_idempoten', $kunci)->firstOrFail();
        $this->assertMatchesRegularExpression('/^TRX-\d{8}-\d{4}$/', $transaksi->no_transaksi);
        $this->assertSame('110000.00', $transaksi->subtotal);
        $this->assertSame('5500.00', $transaksi->diskon);
        $this->assertSame('104500.00', $transaksi->total);
        $this->assertSame('95500.00', $transaksi->kembalian);
        $this->assertSame(39, $barang->fresh()->stok);

        // Kirim ulang kunci yang sama: tidak boleh membuat transaksi baru.
        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 11]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 200000,
            'kunci_idempoten' => $kunci,
        ])->assertRedirect();

        $this->assertSame(1, Transaksi::where('kunci_idempoten', $kunci)->count());
        $this->assertSame(39, $barang->fresh()->stok);

        // Melebihi stok harus memakai pesan persis dari soal.
        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 999]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 999999,
            'kunci_idempoten' => 'UJI-LEBIH-'.bin2hex(random_bytes(4)),
        ])->assertSessionHasErrors('jumlah');

        $this->assertSame('Jumlah melebihi stok yang tersedia', session('errors')->first('jumlah'));

        // Pembayaran non-tunai wajib nomor referensi.
        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 1]],
            'metode_bayar' => 'qris',
            'nominal_bayar' => 10000,
            'kunci_idempoten' => 'UJI-QRIS-'.bin2hex(random_bytes(4)),
        ])->assertSessionHasErrors('referensi_bayar');

        // Diskon manual dari kasir harus diabaikan server.
        $kunciManual = 'UJI-MANUAL-'.bin2hex(random_bytes(4));
        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 1]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 10000,
            'diskon_manual' => 5000,
            'kunci_idempoten' => $kunciManual,
        ])->assertRedirect();

        $transaksiManual = Transaksi::where('kunci_idempoten', $kunciManual)->firstOrFail();
        $this->assertSame('0.00', $transaksiManual->diskon);
        $this->assertSame('10000.00', $transaksiManual->total);

        // Bersihkan error session agar tidak mengganggu assertion berikutnya.
        $this->flushSession();
        $this->assertTrue($shift->fresh()->isAktif());
    }

    public function test_sinkronisasi_offline_idempoten_tidak_menggandakan_transaksi(): void
    {
        $kasir = $this->pengguna('rina');
        $barang = $this->buatBarang(['stok' => 20]);
        $this->bukaShift($kasir);

        $kunci = 'SYNC-'.bin2hex(random_bytes(4));
        $payload = [
            'kunci_idempoten' => $kunci,
            'items' => [['kode' => $barang->kode, 'jumlah' => 1]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 10000,
        ];

        $this->actingAs($kasir)->postJson(route('sync.transaksi'), $payload)
            ->assertStatus(201)
            ->assertJsonPath('created', true);

        // Kirim ulang dengan ID yang sama: server membalas data lama, stok tetap.
        $this->actingAs($kasir)->postJson(route('sync.transaksi'), $payload)
            ->assertOk()
            ->assertJsonPath('created', false);

        $this->assertSame(1, Transaksi::where('kunci_idempoten', $kunci)->count());
        $this->assertSame(19, $barang->fresh()->stok);
    }

    public function test_transaksi_ganda_berdekatan_ditandai_diduga_duplikat(): void
    {
        $kasir = $this->pengguna('rina');
        $barang = $this->buatBarang(['harga_jual' => 10000, 'stok' => 20]);
        $this->bukaShift($kasir);

        $kunci = 'UJI-DUP-'.bin2hex(random_bytes(4));

        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 2]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 20000,
            'kunci_idempoten' => $kunci,
        ])->assertRedirect();

        $pertama = Transaksi::where('kunci_idempoten', $kunci)->firstOrFail();
        $this->assertSame('lunas', $pertama->status);

        // Kiriman kedua dengan rincian dan total sama tanpa kunci idempoten
        // dalam rentang waktu berdekatan harus ditandai diduga duplikat.
        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 2]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 20000,
        ])->assertRedirect();

        $kedua = Transaksi::where('kunci_idempoten', null)
            ->where('id', '>', $pertama->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('diduga_duplikat', $kedua->status);
        $this->assertSame('diduga_duplikat', $pertama->fresh()->status);
        $this->assertTrue(DB::table('jejak_perubahan')->where('aksi', 'TANDAI_DUPLIKAT_OTOMATIS')->exists());
    }

    public function test_tutup_shift_menghitung_selisih_dan_mengunci(): void
    {
        $kasir = $this->pengguna('rina');
        $barang = $this->buatBarang(['harga_jual' => 10000, 'stok' => 20]);
        $shift = $this->bukaShift($kasir, 200000);

        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 2]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 20000,
            'kunci_idempoten' => 'UJI-SHIFT-'.bin2hex(random_bytes(4)),
        ])->assertRedirect();

        // Uang seharusnya = 200.000 + 20.000 = 220.000
        $this->actingAs($kasir)->post(route('shift.tutup', $shift), [
            'uang_fisik' => 220000,
        ])->assertRedirect();

        $segar = $shift->fresh();
        $this->assertTrue($segar->terkunci);
        $this->assertNotNull($segar->waktu_tutup);
        $this->assertSame('0.00', $segar->selisih);

        // Shift yang sudah terkunci tidak bisa ditutup lagi.
        $this->actingAs($kasir)->post(route('shift.tutup', $shift), [
            'uang_fisik' => 220000,
        ])->assertSessionHasErrors('uang_fisik');
    }

    public function test_penerimaan_hanya_menambah_stok_barang_baik(): void
    {
        $gudang = $this->pengguna('admin_gudang');
        $owner = $this->pengguna('pemilik');
        $barang = $this->buatBarang(['stok' => 10]);
        $pemasok = Pemasok::create([
            'nama' => 'Pemasok Uji '.random_int(1, 9999),
            'kontak' => '08123456789',
        ]);

        $this->actingAs($gudang)->post(route('penerimaan.store'), [
            'no_faktur' => 'FKT-UJI-'.strtoupper(bin2hex(random_bytes(4))),
            'pemasok_id' => $pemasok->id,
            'tanggal' => now()->toDateString(),
            'status_bayar' => 'tunai',
            'items' => [[
                'kode' => $barang->kode,
                'jumlah_faktur' => 24,
                'jumlah_baik' => 22,
                'jumlah_rusak' => 2,
                'catatan' => '2 kemasan penyok',
            ]],
        ])->assertRedirect();

        $this->assertSame(10, $barang->fresh()->stok);

        $penerimaan = DB::table('penerimaan')->where('pemasok_id', $pemasok->id)->first();
        $this->assertSame('menunggu', $penerimaan->status_verifikasi);

        // Daftar stok menandai barang yang masih dalam penerimaan.
        $this->actingAs($gudang)->get(route('stok.index', ['q' => $barang->kode, 'menipis' => '0']))
            ->assertOk()
            ->assertSee('Dalam Penerimaan');

        $this->actingAs($owner)->post(route('penerimaan.verifikasi', $penerimaan->id), [
            'keputusan' => 'disetujui',
        ])->assertRedirect();

        $this->assertSame(32, $barang->fresh()->stok);
        $this->assertSame(1, DB::table('retur_pemasok')->where('penerimaan_id', $penerimaan->id)->count());
        $this->assertSame(2, (int) DB::table('retur_pemasok')->where('penerimaan_id', $penerimaan->id)->sum('jumlah'));

        $this->actingAs($gudang)->get(route('stok.index', ['q' => $barang->kode, 'menipis' => '0']))
            ->assertOk()
            ->assertDontSee('Dalam Penerimaan');
    }

    public function test_retur_maksimal_dua_hari_dan_barang_rusak_tidak_menambah_stok(): void
    {
        $kasir = $this->pengguna('rina');
        $owner = $this->pengguna('pemilik');
        $barang = $this->buatBarang(['harga_jual' => 10000, 'stok' => 50]);
        $this->bukaShift($kasir);

        $kunci = 'UJI-RETUR-'.bin2hex(random_bytes(4));
        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 5]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 50000,
            'kunci_idempoten' => $kunci,
        ])->assertRedirect();

        $transaksi = Transaksi::where('kunci_idempoten', $kunci)->firstOrFail();
        $this->assertSame(45, $barang->fresh()->stok);

        // Retur barang rusak: tidak menambah stok.
        $this->actingAs($kasir)->post(route('retur.store'), [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => $barang->kode,
            'jumlah' => 2,
            'alasan' => 'Kemasan rusak',
            'tindakan' => 'uang_kembali',
            'layak_jual' => 0,
        ])->assertRedirect();

        $this->assertSame(45, $barang->fresh()->stok);
        $retur = DB::table('retur')->where('transaksi_id', $transaksi->id)->first();

        $this->actingAs($owner)->post(route('retur.setujui', $retur->id))->assertRedirect();
        $this->assertSame(45, $barang->fresh()->stok);
        $this->assertSame('disetujui', DB::table('retur')->where('id', $retur->id)->value('status'));
        $this->assertTrue(DB::table('jejak_perubahan')->where('aksi', 'KERUGIAN_RETUR')->exists());

        // Retur barang layak jual: menambah stok.
        $this->actingAs($kasir)->post(route('retur.store'), [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => $barang->kode,
            'kode_pengganti' => $barang->kode,
            'jumlah_pengganti' => 1,
            'jumlah' => 1,
            'alasan' => 'Salah pilih ukuran',
            'tindakan' => 'tukar_barang',
            'layak_jual' => 1,
        ])->assertRedirect();

        $returLayak = DB::table('retur')->where('transaksi_id', $transaksi->id)->where('layak_jual', 1)->first();
        $this->actingAs($owner)->post(route('retur.setujui', $returLayak->id))->assertRedirect();
        // Tukar barang dengan item yang sama dan layak jual: stok bersih tetap.
        $this->assertSame(45, $barang->fresh()->stok);

        // Transaksi lama (>2 hari) tidak boleh diretur.
        $lama = Transaksi::create([
            'no_transaksi' => 'TRX-UJI-LAMA-'.strtoupper(bin2hex(random_bytes(3))),
            'shift_id' => $transaksi->shift_id,
            'waktu' => now()->subDays(3),
            'subtotal' => 10000,
            'diskon' => 0,
            'total' => 10000,
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 10000,
            'kembalian' => 0,
            'status' => 'lunas',
        ]);
        $lama->details()->create([
            'kode_barang' => $barang->kode,
            'jumlah' => 1,
            'harga_satuan' => 10000,
            'harga_beli' => 6000,
        ]);

        $this->actingAs($kasir)->get(route('retur.create', ['no_transaksi' => $lama->no_transaksi]))
            ->assertOk()
            ->assertSee('sudah melewati batas maksimal 2 hari');
    }

    public function test_harga_jual_di_bawah_harga_beli_memerlukan_otorisasi_pemilik(): void
    {
        $owner = $this->pengguna('pemilik');
        $barang = $this->buatBarang(['harga_beli' => 10000, 'harga_jual' => 12000]);

        $this->actingAs($owner)->put(route('barang.harga', $barang), [
            'harga_jual' => 8000,
            'stok_minimum' => 5,
        ])->assertSessionHasErrors('harga_jual');

        $this->flushSession();

        $this->actingAs($owner)->put(route('barang.harga', $barang), [
            'harga_jual' => 8000,
            'stok_minimum' => 5,
            'otorisasi_harga' => 1,
            'alasan_harga' => 'Program cuci gudang',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('8000.00', $barang->fresh()->harga_jual);
        $this->assertTrue(DB::table('jejak_perubahan')->where('aksi', 'TETAPKAN_HARGA')->exists());
    }

    public function test_portal_pemasok_hanya_mengakses_data_miliknya_dan_kirim_faktur(): void
    {
        $akunPemasok = $this->pengguna('pemasok');
        $pemasokId = (int) $akunPemasok->pemasok_id;
        $pemasokLain = Pemasok::where('id', '!=', $pemasokId)->firstOrFail();
        $barang = $this->buatBarang(['stok' => 30]);

        $po = PurchaseOrder::create([
            'no_po' => 'PO-UJI-'.strtoupper(bin2hex(random_bytes(3))),
            'pemasok_id' => $pemasokId,
            'tanggal' => now()->toDateString(),
            'status' => 'menunggu_penerimaan',
            'dibuat_oleh' => $this->pengguna('admin_gudang')->id,
        ]);
        $po->details()->create([
            'kode_barang' => $barang->kode,
            'jumlah' => 5,
            'harga_beli' => 6000,
        ]);

        $poLain = PurchaseOrder::create([
            'no_po' => 'PO-LAIN-'.strtoupper(bin2hex(random_bytes(3))),
            'pemasok_id' => $pemasokLain->id,
            'tanggal' => now()->toDateString(),
            'status' => 'menunggu_penerimaan',
            'dibuat_oleh' => $this->pengguna('admin_gudang')->id,
        ]);

        $this->actingAs($akunPemasok)->get(route('portal-pemasok.purchase-order.show', $po))->assertOk();
        $this->actingAs($akunPemasok)->get(route('portal-pemasok.purchase-order.show', $poLain))
            ->assertStatus(403)
            ->assertSee('Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');

        $stokAwal = (int) $barang->fresh()->stok;

        $this->actingAs($akunPemasok)->post(route('portal-pemasok.penerimaan.store'), [
            'po_id' => $po->id,
            'no_faktur' => 'FKT-PEMASOK-'.strtoupper(bin2hex(random_bytes(4))),
            'tanggal' => now()->toDateString(),
            'status_bayar' => 'tunai',
            'items' => [[
                'kode' => $barang->kode,
                'jumlah_faktur' => 5,
                'jumlah_baik' => 4,
                'jumlah_rusak' => 1,
                'catatan' => '1 kemasan rusak',
            ]],
        ])->assertRedirect();

        $penerimaan = Penerimaan::where('pemasok_id', $pemasokId)->latest('id')->firstOrFail();
        $this->assertSame($pemasokId, (int) $penerimaan->pemasok_id);
        $this->assertSame($akunPemasok->id, (int) $penerimaan->dibuat_oleh);
        $this->assertSame('menunggu', $penerimaan->status_verifikasi);
        $this->assertSame($stokAwal, (int) $barang->fresh()->stok, 'Stok belum boleh bertambah sebelum verifikasi Pemilik.');

        $this->actingAs($akunPemasok)->get(route('portal-pemasok.penerimaan.show', $penerimaan))->assertOk();

        $penerimaanLain = Penerimaan::create([
            'no_faktur' => 'FKT-LAIN-'.strtoupper(bin2hex(random_bytes(4))),
            'pemasok_id' => $pemasokLain->id,
            'tanggal' => now()->toDateString(),
            'status_verifikasi' => 'menunggu',
            'status_bayar' => 'tunai',
            'dibuat_oleh' => $this->pengguna('admin_gudang')->id,
        ]);

        $this->actingAs($akunPemasok)->get(route('portal-pemasok.penerimaan.show', $penerimaanLain))
            ->assertStatus(403)
            ->assertSee('Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');
    }

    public function test_pemasok_dapat_memperbarui_status_klaim_barang_rusak(): void
    {
        $akunPemasok = $this->pengguna('pemasok');
        $pemasokId = (int) $akunPemasok->pemasok_id;
        $barang = $this->buatBarang();

        $penerimaan = Penerimaan::create([
            'no_faktur' => 'FKT-KLAIM-'.strtoupper(bin2hex(random_bytes(4))),
            'pemasok_id' => $pemasokId,
            'tanggal' => now()->toDateString(),
            'status_verifikasi' => 'disetujui',
            'status_bayar' => 'tunai',
            'dibuat_oleh' => $akunPemasok->id,
            'diverifikasi_oleh' => $this->pengguna('pemilik')->id,
        ]);

        $retur = ReturPemasok::create([
            'penerimaan_id' => $penerimaan->id,
            'kode_barang' => $barang->kode,
            'jumlah' => 2,
            'alasan' => 'Kemasan penyok',
            'status' => 'menunggu',
        ]);

        $this->actingAs($akunPemasok)->post(route('portal-pemasok.retur.status', $retur), ['status' => 'selesai'])
            ->assertSessionHasErrors('status');

        $this->flushSession();

        $this->actingAs($akunPemasok)->post(route('portal-pemasok.retur.status', $retur), ['status' => 'diklaim'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('diklaim', $retur->fresh()->status);

        $this->actingAs($akunPemasok)->post(route('portal-pemasok.retur.status', $retur), ['status' => 'selesai'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('selesai', $retur->fresh()->status);
    }

    public function test_pemilik_melunasi_utang_dagang_dan_tercatat_di_jejak(): void
    {
        $gudang = $this->pengguna('admin_gudang');
        $owner = $this->pengguna('pemilik');
        $kasir = $this->pengguna('rina');
        $barang = $this->buatBarang(['stok' => 5]);
        $pemasok = Pemasok::create([
            'nama' => 'Pemasok Utang '.random_int(1, 9999),
            'kontak' => '081200001111',
        ]);

        $this->actingAs($gudang)->post(route('penerimaan.store'), [
            'no_faktur' => 'FKT-UTANG-'.strtoupper(bin2hex(random_bytes(4))),
            'pemasok_id' => $pemasok->id,
            'tanggal' => now()->toDateString(),
            'status_bayar' => 'utang',
            'jatuh_tempo' => now()->addDays(30)->toDateString(),
            'items' => [[
                'kode' => $barang->kode,
                'jumlah_faktur' => 3,
                'jumlah_baik' => 3,
                'jumlah_rusak' => 0,
            ]],
        ])->assertRedirect();

        $penerimaan = Penerimaan::where('pemasok_id', $pemasok->id)->latest('id')->firstOrFail();
        $this->assertSame('utang', $penerimaan->status_bayar);
        $this->assertNull($penerimaan->dilunasi_pada);
        $this->assertSame('Utang Dagang', $penerimaan->labelPembayaran());
        $this->actingAs($owner)->get(route('penerimaan.show', $penerimaan))->assertOk();

        // Hanya Pemilik yang boleh mencatat pelunasan.
        $this->actingAs($kasir)->post(route('penerimaan.lunasi', $penerimaan))
            ->assertStatus(403)
            ->assertSee('Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');

        $this->actingAs($owner)->post(route('penerimaan.verifikasi', $penerimaan), [
            'keputusan' => 'disetujui',
        ])->assertRedirect();

        $this->actingAs($owner)->post(route('penerimaan.lunasi', $penerimaan), [
            'catatan_bayar' => 'Transfer BCA 05/12/2026',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $segar = $penerimaan->fresh();
        $this->assertNotNull($segar->dilunasi_pada);
        $this->assertSame($owner->id, (int) $segar->dilunasi_oleh);
        $this->assertSame('Transfer BCA 05/12/2026', $segar->catatan_bayar);
        $this->assertTrue($segar->sudahLunas());
        $this->assertSame('Lunas (Utang)', $segar->labelPembayaran());
        $this->assertTrue(DB::table('jejak_perubahan')->where('aksi', 'PELUNASAN_UTANG')->exists());

        // Halaman daftar pembayaran pemasok menampilkan status utang/lunas.
        $this->actingAs($owner)->get(route('penerimaan.pembayaran'))
            ->assertOk()
            ->assertSee($penerimaan->no_faktur);

        $this->actingAs($gudang)->get(route('penerimaan.pembayaran'))
            ->assertStatus(403)
            ->assertSee('Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini');

        // Pelunasan ganda harus ditolak.
        $this->actingAs($owner)->post(route('penerimaan.lunasi', $penerimaan))
            ->assertSessionHasErrors('status_bayar');
    }

    public function test_shift_menghitung_retur_tunai_dan_koreksi_pemilik(): void
    {
        $kasir = $this->pengguna('rina');
        $owner = $this->pengguna('pemilik');
        $barang = $this->buatBarang(['harga_jual' => 10000, 'stok' => 20]);
        $shift = $this->bukaShift($kasir, 200000);

        $kunci = 'UJI-RETUR-TUNAI-'.bin2hex(random_bytes(4));
        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 2]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 20000,
            'kunci_idempoten' => $kunci,
        ])->assertRedirect();

        $transaksi = Transaksi::where('kunci_idempoten', $kunci)->firstOrFail();

        $this->actingAs($kasir)->post(route('retur.store'), [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => $barang->kode,
            'jumlah' => 1,
            'alasan' => 'Bocor',
            'tindakan' => 'uang_kembali',
            'layak_jual' => 0,
        ])->assertRedirect();

        $retur = DB::table('retur')->where('transaksi_id', $transaksi->id)->latest('id')->first();
        $this->actingAs($owner)->post(route('retur.setujui', $retur->id))->assertRedirect();

        $ringkasan = app(\App\Services\ShiftService::class)->ringkasan($shift->fresh());
        $this->assertSame(10000.0, (float) $ringkasan['retur_tunai']);
        // 200.000 modal + 20.000 penjualan tunai - 10.000 retur tunai
        $this->assertSame(210000.0, (float) $ringkasan['uang_seharusnya']);

        // Tutup shift tanpa selisih.
        $this->actingAs($kasir)->post(route('shift.tutup', $shift), [
            'uang_fisik' => 210000,
        ])->assertRedirect();

        $this->assertSame('0.00', $shift->fresh()->selisih);

        // Koreksi hanya boleh oleh Pemilik dan setelah shift terkunci.
        $this->actingAs($kasir)->post(route('shift.koreksi', $shift), [
            'nilai_koreksi' => -5000,
            'alasan' => 'Uang receh tidak terhitung',
        ])->assertStatus(403);

        $this->actingAs($owner)->post(route('shift.koreksi', $shift), [
            'nilai_koreksi' => -5000,
            'alasan' => 'Uang receh tidak terhitung',
            'catatan' => 'Disetujui Pemilik',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('koreksi_selisih')->where('shift_id', $shift->id)->count());
        $this->assertTrue(DB::table('jejak_perubahan')->where('aksi', 'KOREKSI_SELISIH_KAS')->exists());

        $ringkasanBaru = app(\App\Services\ShiftService::class)->ringkasan($shift->fresh());
        $this->assertSame(-5000.0, (float) $ringkasanBaru['total_koreksi']);
        $this->assertSame(205000.0, (float) $ringkasanBaru['uang_seharusnya']);
        $this->actingAs($owner)->get(route('shift.show', $shift))
            ->assertOk()
            ->assertSee('Koreksi Selisih Kas');
        // Rekap asli tetap terkunci.
        $this->assertTrue($shift->fresh()->terkunci);
        $this->assertSame('0.00', $shift->fresh()->selisih);
    }

    public function test_tukar_barang_mengurangi_stok_barang_pengganti(): void
    {
        $kasir = $this->pengguna('rina');
        $owner = $this->pengguna('pemilik');
        $barang = $this->buatBarang(['harga_jual' => 10000, 'stok' => 20]);
        $pengganti = $this->buatBarang(['harga_jual' => 12000, 'stok' => 10]);
        $this->bukaShift($kasir);

        $kunci = 'UJI-TUKAR-'.bin2hex(random_bytes(4));
        $this->actingAs($kasir)->post(route('pos.checkout'), [
            'items' => [['kode' => $barang->kode, 'jumlah' => 2]],
            'metode_bayar' => 'tunai',
            'nominal_bayar' => 20000,
            'kunci_idempoten' => $kunci,
        ])->assertRedirect();

        $transaksi = Transaksi::where('kunci_idempoten', $kunci)->firstOrFail();
        $this->assertSame(18, $barang->fresh()->stok);

        // Tukar barang wajib menyebut barang pengganti.
        $this->actingAs($kasir)->post(route('retur.store'), [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => $barang->kode,
            'jumlah' => 1,
            'alasan' => 'Salah warna',
            'tindakan' => 'tukar_barang',
            'layak_jual' => 0,
        ])->assertSessionHasErrors('kode_pengganti');

        $this->flushSession();

        $this->actingAs($kasir)->post(route('retur.store'), [
            'no_transaksi' => $transaksi->no_transaksi,
            'kode_barang' => $barang->kode,
            'kode_pengganti' => $pengganti->kode,
            'jumlah_pengganti' => 1,
            'jumlah' => 1,
            'alasan' => 'Salah warna',
            'tindakan' => 'tukar_barang',
            'layak_jual' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $retur = DB::table('retur')->where('transaksi_id', $transaksi->id)->latest('id')->first();
        $this->actingAs($owner)->post(route('retur.setujui', $retur->id))->assertRedirect();

        $this->assertSame(9, $pengganti->fresh()->stok, 'Stok barang pengganti harus berkurang.');
        $this->assertSame(18, $barang->fresh()->stok, 'Barang retur tidak layak jual tidak menambah stok.');
        $this->assertTrue(DB::table('jejak_perubahan')->where('aksi', 'RETUR_TUKAR_BARANG')->exists());
        $this->actingAs($owner)->get(route('retur.show', $retur->id))
            ->assertOk()
            ->assertSee('Barang Pengganti');
    }
}
