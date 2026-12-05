<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------
        // Tabel dibuat hanya jika belum ada, sehingga migrasi aman dijalankan
        // pada database sinar_mart yang sudah berisi data.
        // ------------------------------------------------------------------
        if (! Schema::hasTable('pengguna')) {
            Schema::create('pengguna', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nama', 100);
                $table->string('username', 50)->unique();
                $table->string('password_hash', 255);
                $table->enum('peran', ['pemilik', 'kasir', 'admin_gudang']);
                $table->boolean('aktif')->default(true);
            });
        }

        if (! Schema::hasTable('pemasok')) {
            Schema::create('pemasok', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nama', 120);
                $table->string('kontak', 50)->nullable();
            });
        }

        if (! Schema::hasTable('barang')) {
            Schema::create('barang', function (Blueprint $table) {
                $table->string('kode', 20)->primary();
                $table->string('nama', 120);
                $table->string('kategori', 60);
                $table->string('satuan', 30);
                $table->decimal('harga_beli', 12, 2);
                $table->decimal('harga_jual', 12, 2);
                $table->integer('stok')->default(0);
                $table->integer('stok_minimum')->default(0);
                $table->boolean('aktif')->default(true);
            });
        }

        if (! Schema::hasTable('shift')) {
            Schema::create('shift', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('kasir_id');
                $table->unsignedTinyInteger('shift_ke')->nullable();
                $table->dateTime('waktu_buka');
                $table->dateTime('waktu_tutup')->nullable();
                $table->decimal('modal_awal', 12, 2);
                $table->decimal('uang_fisik', 12, 2)->nullable();
                $table->decimal('selisih', 12, 2)->nullable();
                $table->boolean('terkunci')->default(false);
                $table->text('catatan_klarifikasi')->nullable();
                $table->foreign('kasir_id')->references('id')->on('pengguna');
            });
        }

        if (! Schema::hasTable('purchase_order')) {
            Schema::create('purchase_order', function (Blueprint $table) {
                $table->increments('id');
                $table->string('no_po', 40)->unique();
                $table->unsignedInteger('pemasok_id');
                $table->date('tanggal');
                $table->enum('status', ['menunggu_penerimaan', 'selesai', 'dibatalkan'])->default('menunggu_penerimaan');
                $table->unsignedInteger('dibuat_oleh');
                $table->foreign('pemasok_id')->references('id')->on('pemasok');
                $table->foreign('dibuat_oleh')->references('id')->on('pengguna');
            });
        }

        if (! Schema::hasTable('purchase_order_detail')) {
            Schema::create('purchase_order_detail', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('po_id');
                $table->string('kode_barang', 20);
                $table->integer('jumlah');
                $table->decimal('harga_beli', 12, 2);
                $table->foreign('po_id')->references('id')->on('purchase_order');
                $table->foreign('kode_barang')->references('kode')->on('barang');
            });
        }

        if (! Schema::hasTable('penerimaan')) {
            Schema::create('penerimaan', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('po_id')->nullable();
                $table->string('no_faktur', 50)->unique();
                $table->unsignedInteger('pemasok_id');
                $table->date('tanggal');
                $table->enum('status_verifikasi', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
                $table->enum('status_bayar', ['tunai', 'utang']);
                $table->date('jatuh_tempo')->nullable();
                $table->unsignedInteger('dibuat_oleh');
                $table->unsignedInteger('diverifikasi_oleh')->nullable();
                $table->foreign('po_id')->references('id')->on('purchase_order');
                $table->foreign('pemasok_id')->references('id')->on('pemasok');
                $table->foreign('dibuat_oleh')->references('id')->on('pengguna');
                $table->foreign('diverifikasi_oleh')->references('id')->on('pengguna');
            });
        }

        if (! Schema::hasTable('detail_penerimaan')) {
            Schema::create('detail_penerimaan', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('penerimaan_id');
                $table->string('kode_barang', 20);
                $table->integer('jumlah_faktur');
                $table->integer('jumlah_baik');
                $table->integer('jumlah_rusak');
                $table->string('catatan', 255)->nullable();
                $table->foreign('penerimaan_id')->references('id')->on('penerimaan');
                $table->foreign('kode_barang')->references('kode')->on('barang');
            });
        }

        if (! Schema::hasTable('retur_pemasok')) {
            Schema::create('retur_pemasok', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('penerimaan_id');
                $table->string('kode_barang', 20);
                $table->integer('jumlah');
                $table->string('alasan', 255)->nullable();
                $table->enum('status', ['menunggu', 'diklaim', 'selesai'])->default('menunggu');
                $table->foreign('penerimaan_id')->references('id')->on('penerimaan');
                $table->foreign('kode_barang')->references('kode')->on('barang');
            });
        }

        if (! Schema::hasTable('transaksi')) {
            Schema::create('transaksi', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('no_transaksi', 30)->unique();
                $table->string('kunci_idempoten', 100)->nullable()->unique();
                $table->unsignedInteger('shift_id');
                $table->dateTime('waktu');
                $table->decimal('subtotal', 12, 2);
                $table->decimal('diskon', 12, 2)->default(0);
                $table->decimal('total', 12, 2);
                $table->enum('metode_bayar', ['tunai', 'qris', 'transfer']);
                $table->decimal('nominal_bayar', 12, 2);
                $table->decimal('kembalian', 12, 2)->default(0);
                $table->string('referensi_bayar', 100)->nullable();
                $table->enum('status', ['lunas', 'diduga_duplikat'])->default('lunas');
                $table->foreign('shift_id')->references('id')->on('shift');
            });
        }

        if (! Schema::hasTable('detail_transaksi')) {
            Schema::create('detail_transaksi', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('transaksi_id');
                $table->string('kode_barang', 20);
                $table->integer('jumlah');
                $table->decimal('harga_satuan', 12, 2);
                $table->decimal('harga_beli', 12, 2);
                $table->foreign('transaksi_id')->references('id')->on('transaksi');
                $table->foreign('kode_barang')->references('kode')->on('barang');
            });
        }

        if (! Schema::hasTable('retur')) {
            Schema::create('retur', function (Blueprint $table) {
                $table->increments('id');
                $table->string('no_retur', 50)->unique();
                $table->unsignedBigInteger('transaksi_id');
                $table->string('kode_barang', 20);
                $table->integer('jumlah');
                $table->string('alasan', 255);
                $table->enum('tindakan', ['uang_kembali', 'tukar_barang']);
                $table->boolean('layak_jual')->default(false);
                $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
                $table->unsignedInteger('disetujui_oleh')->nullable();
                $table->foreign('transaksi_id')->references('id')->on('transaksi');
                $table->foreign('kode_barang')->references('kode')->on('barang');
                $table->foreign('disetujui_oleh')->references('id')->on('pengguna');
            });
        }

        if (! Schema::hasTable('jejak_perubahan')) {
            Schema::create('jejak_perubahan', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->dateTime('waktu')->useCurrent();
                $table->unsignedInteger('pengguna_id')->nullable();
                $table->string('tabel', 60);
                $table->string('aksi', 60);
                $table->text('nilai_lama')->nullable();
                $table->text('nilai_baru')->nullable();
                $table->text('alasan')->nullable();
                $table->foreign('pengguna_id')->references('id')->on('pengguna');
            });
        }

        if (! Schema::hasTable('pengeluaran_kas')) {
            Schema::create('pengeluaran_kas', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('shift_id');
                $table->decimal('jumlah', 12, 2);
                $table->string('keterangan', 255);
                $table->unsignedInteger('disetujui_oleh');
                $table->dateTime('waktu')->useCurrent();
                $table->foreign('shift_id')->references('id')->on('shift');
                $table->foreign('disetujui_oleh')->references('id')->on('pengguna');
            });
        }

        // ------------------------------------------------------------------
        // Penyesuaian database yang sudah ada.
        // ------------------------------------------------------------------

        if (! Schema::hasColumn('shift', 'shift_ke')) {
            Schema::table('shift', function (Blueprint $table) {
                $table->unsignedTinyInteger('shift_ke')->nullable()->after('kasir_id');
            });
        }

        // Password Laravel memakai bcrypt (60 karakter, tetapi kolom asli char(64)).
        // Dilebarkan agar mendukung password_hash() bawaan Laravel.
        DB::statement('ALTER TABLE pengguna MODIFY password_hash VARCHAR(255) NOT NULL');

        // Aturan "harga jual tidak boleh di bawah harga beli kecuali disetujui
        // pemilik" ditegakkan di level aplikasi + jejak perubahan, sehingga
        // constraint lama yang memblokir otorisasi pemilik harus dilepas.
        $check = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.CHECK_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'barang_chk_2'"
        );

        if ($check) {
            DB::statement('ALTER TABLE barang DROP CHECK barang_chk_2');
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus tabel/data yang sudah ada.
    }
};
