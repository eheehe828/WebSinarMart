<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ------------------------------------------------------------------
        // Data referensi awal (hanya jika database masih kosong)
        // ------------------------------------------------------------------
        if (Pemasok::count() === 0) {
            foreach ([
                'CV Tirta Makmur', 'PT Sumber Sembako', 'UD Minuman Segar', 'CV Snack Nusantara',
                'PT Bersih Sentosa', 'UD Rumah Tangga Jaya', 'CV Gula Manis', 'PT Minyak Sehat',
                'UD Beras Makmur', 'CV Teh Segar', 'PT Air Mineral Utama', 'UD Perlengkapan Mandi',
            ] as $index => $nama) {
                Pemasok::create([
                    'nama' => $nama,
                    'kontak' => '0812-0000-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                ]);
            }
        }

        if (Barang::count() === 0) {
            foreach ([
                ['kode' => 'B001', 'nama' => 'Beras 5 kg', 'kategori' => 'Sembako', 'satuan' => 'kantong', 'harga_beli' => 62000, 'harga_jual' => 68000, 'stok' => 40, 'stok_minimum' => 10],
                ['kode' => 'B002', 'nama' => 'Minyak 1 L', 'kategori' => 'Sembako', 'satuan' => 'botol', 'harga_beli' => 16000, 'harga_jual' => 18000, 'stok' => 60, 'stok_minimum' => 15],
                ['kode' => 'B003', 'nama' => 'Teh Botol', 'kategori' => 'Minuman', 'satuan' => 'botol', 'harga_beli' => 3800, 'harga_jual' => 5000, 'stok' => 120, 'stok_minimum' => 24],
                ['kode' => 'B004', 'nama' => 'Air Mineral 600 ml', 'kategori' => 'Minuman', 'satuan' => 'botol', 'harga_beli' => 2000, 'harga_jual' => 3000, 'stok' => 10, 'stok_minimum' => 24],
                ['kode' => 'B005', 'nama' => 'Gula 1 kg', 'kategori' => 'Sembako', 'satuan' => 'kantong', 'harga_beli' => 14000, 'harga_jual' => 16000, 'stok' => 8, 'stok_minimum' => 12],
            ] as $barang) {
                Barang::create($barang + ['aktif' => true]);
            }
        }

        // ------------------------------------------------------------------
        // Akun bawaan database. Password seluruh akun: uji12345
        // Akun pemasok terhubung ke pemasok pertama (CV Tirta Makmur).
        // ------------------------------------------------------------------
        $pemasokId = Pemasok::orderBy('id')->value('id');

        $akun = [
            ['nama' => 'Pemilik', 'username' => 'pemilik', 'peran' => 'pemilik', 'pemasok_id' => null],
            ['nama' => 'Rina', 'username' => 'rina', 'peran' => 'kasir', 'pemasok_id' => null],
            ['nama' => 'Admin Gudang', 'username' => 'admin_gudang', 'peran' => 'admin_gudang', 'pemasok_id' => null],
            ['nama' => 'Pemasok Tirta Makmur', 'username' => 'pemasok', 'peran' => 'pemasok', 'pemasok_id' => $pemasokId],
        ];

        foreach ($akun as $item) {
            Pengguna::updateOrCreate(
                ['username' => $item['username']],
                [
                    'nama' => $item['nama'],
                    'peran' => $item['peran'],
                    'pemasok_id' => $item['pemasok_id'],
                    'aktif' => true,
                    'password_hash' => Hash::make('uji12345'),
                ]
            );
        }
    }
}
