<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------
        // Pelunasan pembayaran pengadaan (utang dagang -> lunas).
        // Dipakai halaman "Pembayaran Pemasok" milik Pemilik dan portal
        // pemasok agar status utang/lunas beserta jatuh tempo terlihat.
        // ------------------------------------------------------------------
        if (Schema::hasTable('penerimaan')) {
            Schema::table('penerimaan', function (Blueprint $table) {
                if (! Schema::hasColumn('penerimaan', 'dilunasi_pada')) {
                    $table->date('dilunasi_pada')->nullable()->after('jatuh_tempo');
                }
                if (! Schema::hasColumn('penerimaan', 'dilunasi_oleh')) {
                    $table->unsignedInteger('dilunasi_oleh')->nullable()->after('dilunasi_pada');
                }
                if (! Schema::hasColumn('penerimaan', 'catatan_bayar')) {
                    $table->string('catatan_bayar', 255)->nullable()->after('dilunasi_oleh');
                }
            });
        }

        // ------------------------------------------------------------------
        // Tukar barang pada retur pelanggan: barang pengganti yang diserahkan
        // ke pembeli. Stok pengganti diperiksa dan dikurangi saat disetujui.
        // ------------------------------------------------------------------
        if (Schema::hasTable('retur')) {
            Schema::table('retur', function (Blueprint $table) {
                if (! Schema::hasColumn('retur', 'kode_pengganti')) {
                    $table->string('kode_pengganti', 20)->nullable()->after('kode_barang');
                }
                if (! Schema::hasColumn('retur', 'jumlah_pengganti')) {
                    $table->integer('jumlah_pengganti')->nullable()->after('kode_pengganti');
                }
            });
        }

        // ------------------------------------------------------------------
        // Koreksi selisih kas oleh Pemilik. Rekap shift tetap terkunci;
        // koreksi disimpan sebagai catatan terpisah berisi waktu, alasan,
        // nilai koreksi, dan penyetuju (Activity Diagram H - D8.4).
        // ------------------------------------------------------------------
        if (! Schema::hasTable('koreksi_selisih')) {
            Schema::create('koreksi_selisih', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('shift_id');
                $table->unsignedInteger('pengguna_id');
                $table->dateTime('waktu')->useCurrent();
                $table->decimal('nilai_koreksi', 12, 2)->default(0);
                $table->text('alasan');
                $table->string('catatan', 255)->nullable();
                $table->foreign('shift_id')->references('id')->on('shift');
                $table->foreign('pengguna_id')->references('id')->on('pengguna');
            });
        }
    }

    public function down(): void
    {
        // Kolom dan tabel tambahan sengaja dipertahankan agar data tidak hilang.
    }
};
