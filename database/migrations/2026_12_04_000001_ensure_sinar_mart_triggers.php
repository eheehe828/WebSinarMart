<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Trigger pengaman di level database:
     * - stok berkurang otomatis saat detail transaksi dibuat,
     * - stok tidak boleh minus,
     * - transaksi lunas tidak boleh diubah/dihapus,
     * - perubahan harga tercatat di jejak perubahan.
     *
     * Migrasi ini hanya membuat trigger yang belum ada sehingga aman untuk
     * database sinar_mart yang sudah memiliki trigger dari skema awal.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $triggers = [
            'tg_detail_transaksi_bi' => <<<'SQL'
                CREATE TRIGGER tg_detail_transaksi_bi BEFORE INSERT ON detail_transaksi
                FOR EACH ROW
                BEGIN
                    DECLARE v_stok INT DEFAULT 0;

                    SELECT stok INTO v_stok FROM barang WHERE kode = NEW.kode_barang;

                    IF v_stok < NEW.jumlah THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok barang tidak mencukupi';
                    END IF;
                END
            SQL,
            'tg_detail_transaksi_ai' => <<<'SQL'
                CREATE TRIGGER tg_detail_transaksi_ai AFTER INSERT ON detail_transaksi
                FOR EACH ROW
                BEGIN
                    UPDATE barang SET stok = stok - NEW.jumlah WHERE kode = NEW.kode_barang;
                END
            SQL,
            'tg_transaksi_bu' => <<<'SQL'
                CREATE TRIGGER tg_transaksi_bu BEFORE UPDATE ON transaksi
                FOR EACH ROW
                BEGIN
                    IF NOT (
                        OLD.status = 'lunas'
                        AND NEW.status = 'diduga_duplikat'
                        AND NEW.no_transaksi <=> OLD.no_transaksi
                        AND NEW.kunci_idempoten <=> OLD.kunci_idempoten
                        AND NEW.shift_id <=> OLD.shift_id
                        AND NEW.waktu <=> OLD.waktu
                        AND NEW.subtotal <=> OLD.subtotal
                        AND NEW.diskon <=> OLD.diskon
                        AND NEW.total <=> OLD.total
                        AND NEW.metode_bayar <=> OLD.metode_bayar
                        AND NEW.nominal_bayar <=> OLD.nominal_bayar
                        AND NEW.kembalian <=> OLD.kembalian
                    ) THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Transaksi lunas tidak boleh diubah; koreksi melalui retur';
                    END IF;
                END
            SQL,
            'tg_transaksi_bd' => <<<'SQL'
                CREATE TRIGGER tg_transaksi_bd BEFORE DELETE ON transaksi
                FOR EACH ROW
                BEGIN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi tidak boleh dihapus';
                END
            SQL,
            'tg_barang_au' => <<<'SQL'
                CREATE TRIGGER tg_barang_au AFTER UPDATE ON barang
                FOR EACH ROW
                BEGIN
                    IF NOT (
                        OLD.harga_beli <=> NEW.harga_beli
                        AND OLD.harga_jual <=> NEW.harga_jual
                    ) THEN
                        INSERT INTO jejak_perubahan (
                            pengguna_id, `tabel`, aksi, nilai_lama, nilai_baru, alasan
                        ) VALUES (
                            @pengguna_id,
                            'barang',
                            'UBAH_HARGA',
                            CONCAT('beli=', OLD.harga_beli, ';jual=', OLD.harga_jual),
                            CONCAT('beli=', NEW.harga_beli, ';jual=', NEW.harga_jual),
                            @alasan_ubah
                        );
                    END IF;
                END
            SQL,
        ];

        foreach ($triggers as $nama => $sql) {
            $ada = DB::selectOne(
                'SELECT COUNT(*) AS jumlah FROM information_schema.TRIGGERS
                 WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = ?',
                [$nama]
            );

            if ((int) ($ada->jumlah ?? 0) === 0) {
                DB::unprepared($sql);
            }
        }
    }

    public function down(): void
    {
        // Trigger sengaja dipertahankan karena merupakan bagian dari skema asli.
    }
};
