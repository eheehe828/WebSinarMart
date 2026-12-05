# Sinar Mart — Aplikasi Kasir & Inventori

Aplikasi web untuk Toko Sinar Mart yang mencakup penjualan (POS), pengelolaan stok, pengadaan barang, retur pelanggan, tutup shift, laporan keuangan, jejak perubahan, dan sinkronisasi transaksi offline. Dibangun dengan **Laravel 13**, **MySQL**, **Blade**, dan **Tailwind CSS 4**.

> Tugas Praktik — Pemrograman Web 2. Database utama: **`sinar_mart`** pada MySQL/MariaDB Laragon.

---

## 1. Akun Uji

Semua akun menggunakan password: **`uji12345`**

| Username | Password | Peran | Nama |
|---|---|---|---|
| `pemilik` | `uji12345` | Pemilik | Pemilik |
| `rina` | `uji12345` | Kasir | Rina |
| `admin_gudang` | `uji12345` | Admin Gudang | Admin Gudang |
| `pemasok` | `uji12345` | Pemasok | Pemasok Tirta Makmur |

Alias username dari lembar uji juga diterima tanpa menduplikasi akun: `owner` → `pemilik`, `gudang1` → `admin_gudang`, `kasir1` → `rina`, `pemasok1` → `pemasok`. Password tetap `uji12345`.

---

## 2. Instalasi

### Prasyarat
- PHP **8.3+** dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`
- Composer
- MySQL / MariaDB (Laragon)
- Node.js **20+** dan npm

### Langkah

```bash
# 1. Dependensi PHP & frontend
composer install
npm install

# 2. Konfigurasi environment
copy .env.example .env
php artisan key:generate

# 3. Sesuaikan koneksi database di .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=sinar_mart
# DB_USERNAME=root
# DB_PASSWORD=

# 4. Siapkan skema & akun uji
php artisan migrate --force
php artisan db:seed --force

# 5. Build aset frontend
npm run build

# 6. Jalankan aplikasi
php artisan serve
```

Buka **http://localhost:8000**.

### Opsi restore dari dump SQL

Dump lengkap (struktur + data + trigger) tersedia di `database/sinar_mart.sql`.

```bash
mysql -uroot -h127.0.0.1 < database/sinar_mart.sql
```

> Dump dibuat dengan `--databases sinar_mart`, sehingga akan membuat/menggunakan database `sinar_mart`. Jalankan hanya jika ingin mengembalikan kondisi database ke kondisi saat pengumpulan.

---

## 3. Matriks Hak Akses

| Modul / Fitur | Pemilik | Admin Gudang | Kasir | Pemasok |
|---|:---:|:---:|:---:|:---:|
| Dashboard | ✅ ringkasan bisnis | ✅ stok & pengadaan | ✅ shift & transaksi | ✅ pesanan & pengiriman |
| Master Barang — lihat/tambah/ubah data dasar | ✅ | ✅ | ❌ | ❌ |
| Menetapkan harga jual & stok minimum | ✅ | ❌ | ❌ | ❌ |
| Otorisasi harga jual < harga beli | ✅ | ❌ | ❌ | ❌ |
| Aktif/nonaktif barang | ✅ | ❌ | ❌ | ❌ |
| Stok & Restock Alert | ✅ | ✅ | ❌ | ❌ |
| Pemasok | ✅ | ✅ | ❌ | ❌ |
| Purchase Order | ✅ | ✅ | ❌ | ✅ hanya miliknya |
| Penerimaan Barang | ✅ | ✅ catat | ❌ | ✅ kirim faktur |
| Verifikasi penerimaan | ✅ | ❌ | ❌ | ❌ |
| Buka/tutup shift | ✅ | ❌ | ✅ | ❌ |
| POS / transaksi penjualan | ✅ | ❌ | ✅ | ❌ |
| Riwayat transaksi & struk | ✅ semua | ❌ | ✅ milik sendiri | ❌ |
| Diskon manual | ✅ | ❌ | ❌ terkunci | ❌ |
| Retur pelanggan — ajukan | ✅ | ❌ | ✅ | ❌ |
| Persetujuan retur | ✅ | ❌ | ❌ | ❌ |
| Klaim barang rusak (retur pemasok) | ✅ | ✅ | ❌ | ✅ hanya miliknya |
| Tandai transaksi duplikat | ✅ | ❌ | ❌ | ❌ |
| Pengeluaran kas laci | ✅ | ❌ | ❌ | ❌ |
| Pembayaran pemasok & pelunasan utang | ✅ | ❌ | ❌ | ✅ lihat status |
| Koreksi selisih kas | ✅ | ❌ | ❌ | ❌ |
| Laporan keuangan & export | ✅ | ❌ | ❌ | ❌ |
| Jejak perubahan (audit log) | ✅ | ❌ | ❌ | ❌ |

Jika pengguna membuka modul yang bukan haknya, aplikasi menampilkan halaman **403** dengan pesan persis:

> **Akses Ditolak: Anda tidak memiliki wewenang untuk membuka modul ini**

---

## 4. Alur Bisnis yang Diimplementasikan

### P1 — Master Barang
- Admin Gudang menambahkan barang: barcode, nama, kategori, satuan, harga beli, stok awal.
- Barcode harus unik. Duplikat ditolak dengan pesan persis: **`Kode barcode sudah digunakan`**.
- Harga jual awal disamakan dengan harga beli; Pemilik menetapkan harga jual dan batas stok minimum.
- Barang nonaktif tidak muncul di kasir, tetapi riwayat transaksi tetap utuh.
- Harga jual di bawah harga beli hanya dapat disimpan oleh Pemilik dengan **otorisasi + alasan**, dan tercatat di jejak perubahan.

### P2 — Pengadaan Barang
- Restock alert menampilkan barang dengan `stok <= stok_minimum`.
- Purchase Order diterbitkan ke salah satu pemasok dengan nomor `PO-YYYYMMDD-XXXX`.
- Penerimaan dicatat berdasarkan faktur: jumlah faktur, jumlah baik, jumlah rusak, status tunai/utang, dan jatuh tempo.
- Validasi: **jumlah baik + jumlah rusak harus sama dengan jumlah faktur**.
- Penerimaan berstatus *Menunggu Verifikasi* dan **belum menambah stok**.
- Daftar stok dan PO menandai barang/PO yang masih **“Dalam Penerimaan”** agar tidak dipesan dua kali.
- Setelah Pemilik menyetujui, stok bertambah **hanya sebesar jumlah baik**. Jumlah rusak otomatis menjadi data **Retur Pemasok** dan tidak menambah stok jual.
- Pembayaran pengadaan dicatat **tunai** atau **utang dagang + jatuh tempo**.
- Halaman **Pembayaran Pemasok** (khusus Pemilik) menampilkan status utang/lunas, nilai faktur, dan jatuh tempo. Pemilik dapat menandai utang menjadi **lunas**; perubahan tercatat di jejak perubahan (LKPD B62–B63).

### P2a — Portal Pemasok
- Akun `pemasok` terhubung ke satu data pemasok (`pengguna.pemasok_id`), sehingga hanya melihat PO, faktur, dan klaim miliknya sendiri.
- Pemasok melihat **Pesanan Masuk** dari Admin Gudang dan dapat langsung membuat **Faktur Pengiriman** berdasarkan PO tersebut.
- Faktur yang dikirim pemasok berstatus **Menunggu Verifikasi** dan belum menambah stok toko; Admin Gudang/Pemilik tetap menjadi pemeriksa.
- Pemasok dapat memperbarui status **Klaim Barang Rusak**: `Menunggu` → `Diproses` → `Selesai`.
- Semua akses lintas pemasok ditolak dengan pesan 403 yang sama seperti modul lain.

### P3 — Shift Kasir
- Kasir memilih **Shift 1 (07.00–14.00)** atau **Shift 2 (14.00–21.00)** dan mengisi modal awal laci.
- Satu kasir hanya boleh memiliki satu shift terbuka.
- Tutup shift menghitung:
  - Uang seharusnya = modal awal + penjualan tunai − retur tunai − pengeluaran kas disetujui + koreksi kas
  - Selisih = uang fisik − uang seharusnya
- Jika ada selisih, **catatan klarifikasi wajib diisi** dan ditandai **Belum Terverifikasi**; catatan seperti “ambil Rp5.000” tidak otomatis dihitung sebagai kas keluar sah.
- Shift yang sudah ditutup berstatus terkunci dan rekapnya tidak dapat diubah.
- Pemilik dapat membuat **koreksi selisih kas** sebagai catatan terpisah berisi waktu, nilai, alasan, dan penyetuju (UC18). Rekap asli tetap terkunci.
- Pengeluaran kas laci hanya dapat dicatat/disetujui oleh Pemilik.

### P4 — POS & Pembayaran
- Pencarian barang berdasarkan **barcode atau nama**; mendukung scanner (Enter otomatis menambah barang).
- Keranjang dapat diubah qty/hapus dengan validasi stok.
- Jika qty melebihi stok, muncul pesan persis: **`Jumlah melebihi stok yang tersedia`**.
- Diskon otomatis **5%** apabila subtotal **> Rp100.000**.
- Diskon manual hanya tersedia untuk Pemilik; input diskon manual kasir tidak ditampilkan dan tidak diproses server.
- Metode pembayaran: **Tunai, QRIS, Transfer**.
- Pembayaran non-tunai **wajib nomor referensi/bukti bayar**.
- Nominal tunai harus ≥ total; kembalian dihitung otomatis.
- Nomor transaksi berformat **`TRX-YYYYMMDD-XXXX`**, berurutan per hari dan unik.
- Setiap transaksi menyimpan harga satuan dan harga beli saat transaksi, sehingga perubahan harga di kemudian hari tidak mengubah riwayat/laba.

### P5 — Retur Pelanggan
- Retur wajib menyertakan **nomor transaksi/struk**.
- Batas waktu retur **maksimal 2 hari** setelah pembelian.
- Jumlah retur tidak boleh melebihi qty yang dibeli (dikurangi retur lain yang tidak ditolak).
- Retur harus disetujui Pemilik.
- Barang **layak jual** → kembali menambah stok.
- Barang **tidak layak jual/rusak** → **tidak menambah stok**, nilainya dicatat sebagai **kerugian** dan masuk laporan.
- **Tukar barang** mewajibkan barang dan jumlah pengganti; stok pengganti diperiksa lalu dikurangi saat retur disetujui. Jika item yang sama ditukar dan barang retur layak jual, perubahan stok bersih nol.
- Transaksi asal tetap permanen; koreksi hanya melalui retur.

### P6 — Laporan, Audit, dan Keamanan
- Laporan (khusus Pemilik): omzet, laba kotor, kerugian retur, rata-rata transaksi, diskon, komposisi metode bayar, laba per barang, produk terlaris, stok menipis, grafik harian.
- Export CSV sesuai periode.
- Jejak perubahan mencatat aksi penting: tambah/ubah barang, otorisasi harga, buka/tutup shift, pengeluaran kas, koreksi selisih, penerimaan, verifikasi, pelunasan utang, retur, dan penandaan duplikat.
- Transaksi lunas tidak dapat diubah/dihapus. Aturan ini dijaga di level aplikasi **dan trigger database**.
- Deteksi duplikat otomatis: transaksi dengan shift, rincian item, total, dan waktu berdekatan (≤ 2 menit) ditandai **`diduga_duplikat`** (kedua transaksi) dan tetap tersimpan, bukan dihapus.
- Idempotensi transaksi menggunakan `kunci_idempoten` unik. Pengiriman ulang tidak membuat transaksi/stok ganda.

---

## 5. Sinkronisasi Transaksi Offline

Endpoint: `POST /sync/transaksi` (middleware `auth`, peran kasir/pemilik), menerima JSON.

Contoh:

```bash
curl -X POST http://localhost:8000/sync/transaksi \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Cookie: <session-cookie>" \
  -H "X-CSRF-TOKEN: <csrf-token>" \
  -d '{
    "kunci_idempoten": "OFFLINE-20261205-001",
    "shift_id": 4,
    "waktu": "2026-12-05T10:15:00",
    "metode_bayar": "tunai",
    "nominal_bayar": 50000,
    "items": [
      { "kode": "B003", "jumlah": 2 }
    ]
  }'
```

Respons:
- `201` dan `"created": true` jika transaksi baru disimpan.
- `200` dan `"created": false` jika kunci idempoten sudah pernah diproses (tidak ada duplikasi data/stok).

Aturan stok, diskon, shift, dan validasi pembayaran sama dengan checkout POS.

Pada halaman POS, jika `navigator.onLine` bernilai `false`, transaksi disimpan ke **antrean lokal** (`localStorage`) beserta `kunci_idempoten` dan `shift_id`. Panel **Antrean Offline** menampilkan transaksi tertunda; tombol **Kirim Ulang** (atau event `online`) mengirim semuanya ke `/sync/transaksi`. Kunci yang sama dipakai saat kirim ulang sehingga server tidak menggandakan transaksi maupun stok.

---

## 6. Struktur Database

Database: **`sinar_mart`** (MySQL). Tabel utama:

| Tabel | Keterangan |
|---|---|
| `pengguna` | Akun & peran (`pemilik`, `kasir`, `admin_gudang`, `pemasok`); `pemasok_id` menautkan akun pemasok ke data pemasok |
| `barang` | Master barang, harga beli/jual, stok, stok minimum, status aktif |
| `pemasok` | Data pemasok |
| `purchase_order`, `purchase_order_detail` | Dokumen PO dan rinciannya |
| `penerimaan`, `detail_penerimaan` | Faktur penerimaan, kondisi baik/rusak |
| `retur_pemasok` | Barang rusak dari penerimaan yang diklaim ke pemasok |
| `shift` | Shift kasir, modal awal, uang fisik, selisih, status terkunci |
| `pengeluaran_kas` | Pengeluaran laci yang disetujui Pemilik |
| `koreksi_selisih` | Catatan koreksi/tinjauan selisih kas oleh Pemilik setelah shift dikunci |
| `transaksi`, `detail_transaksi` | Transaksi penjualan permanen dan snapshot harga |
| `retur` | Retur pelanggan, tindakan, barang pengganti, layak jual, status persetujuan |
| `jejak_perubahan` | Audit log perubahan data |

### Relasi Utama (ERD Ringkas)

```mermaid
erDiagram
    PENGGUNA ||--o{ SHIFT : "membuka"
    PENGGUNA ||--o{ PENERIMAAN : "mencatat"
    PENGGUNA ||--o{ PURCHASE_ORDER : "membuat"
    PENGGUNA ||--o{ JEJAK_PERUBAHAN : "melakukan"

    PEMASOK ||--o{ PURCHASE_ORDER : "menerima PO"
    PEMASOK ||--o{ PENERIMAAN : "mengirim"
    PEMASOK ||--o{ PENGGUNA : "memiliki akun portal"

    PURCHASE_ORDER ||--o{ PURCHASE_ORDER_DETAIL : "berisi"
    PURCHASE_ORDER ||--o{ PENERIMAAN : "diterima via"
    BARANG ||--o{ PURCHASE_ORDER_DETAIL : "dipesan"
    BARANG ||--o{ DETAIL_PENERIMAAN : "diterima"
    BARANG ||--o{ DETAIL_TRANSAKSI : "terjual"
    BARANG ||--o{ RETUR : "diretur"

    PENERIMAAN ||--o{ DETAIL_PENERIMAAN : "berisi"
    PENERIMAAN ||--o{ RETUR_PEMASOK : "menghasilkan"

    SHIFT ||--o{ TRANSAKSI : "memuat"
    SHIFT ||--o{ PENGELUARAN_KAS : "memiliki"
    SHIFT ||--o{ KOREKSI_SELISIH : "dikoreksi"
    TRANSAKSI ||--o{ DETAIL_TRANSAKSI : "berisi"
    TRANSAKSI ||--o{ RETUR : "diretur"
```

### Trigger Database

Skema asli `sinar_mart` memiliki trigger pengaman yang dipertahankan dan dipastikan ada oleh migrasi `2026_12_04_000001_ensure_sinar_mart_triggers.php`:

| Trigger | Fungsi |
|---|---|
| `tg_detail_transaksi_bi` | Menolak detail transaksi jika stok tidak mencukupi |
| `tg_detail_transaksi_ai` | Mengurangi stok barang secara atomik saat detail transaksi dibuat |
| `tg_transaksi_bu` | Menolak perubahan transaksi lunas (kecuali penandaan duplikat) |
| `tg_transaksi_bd` | Menolak penghapusan transaksi |
| `tg_barang_au` | Mencatat perubahan harga ke `jejak_perubahan` |

> Catatan: karena pengurangan stok dilakukan oleh trigger, aplikasi **tidak** mengurangi stok dua kali.

---

## 7. Daftar Pengujian Manual

| No | Skenario | Langkah | Hasil yang Diharapkan |
|---|---|---|---|
| 1 | Login tiap peran | Login `pemilik`, `rina`, `admin_gudang`, `pemasok` dengan password `uji12345` | Berhasil masuk dan dashboard sesuai peran |
| 2 | Tolak akses modul | Login `rina`, buka `/laporan`; login `admin_gudang`, buka `/pos` | Halaman 403 dengan pesan persis “Akses Ditolak: …” |
| 3 | Barcode unik | Tambah barang dengan barcode yang sudah ada | Pesan **`Kode barcode sudah digunakan`** |
| 4 | Restock alert | Buat barang dengan stok ≤ stok minimum, buka menu Stok | Barang muncul di daftar stok menipis |
| 5 | Otorisasi harga | Pemilik set harga jual < harga beli tanpa centang otorisasi | Ditolak; dengan otorisasi + alasan berhasil dan tercatat di jejak |
| 6 | PO & penerimaan | Buat PO, catat penerimaan 24 unit (22 baik, 2 rusak) | Status menunggu; stok belum berubah |
| 7 | Verifikasi penerimaan | Pemilik menyetujui penerimaan nomor 6 | Stok bertambah 22; 2 unit masuk retur pemasok |
| 8 | Buka shift | Kasir membuka Shift 1 dengan modal Rp200.000 | Shift aktif, POS dapat dibuka |
| 9 | Diskon otomatis | Checkout subtotal Rp110.000 | Diskon 5% = Rp5.500; total Rp104.500 |
| 10 | Diskon manual kasir | Login kasir, buka POS | Input diskon manual tidak tersedia; server mengabaikan `diskon_manual` |
| 11 | Stok tidak cukup | Checkout qty melebihi stok | Pesan **`Jumlah melebihi stok yang tersedia`** |
| 12 | Pembayaran non-tunai | Checkout QRIS tanpa nomor referensi | Ditolak, referensi wajib diisi |
| 13 | Kembalian | Checkout tunai Rp20.000 untuk total Rp18.000 | Kembalian Rp2.000; struk menampilkan rincian |
| 14 | Idempotensi offline | Matikan jaringan di POS lalu checkout; nyalakan jaringan dan klik Kirim Ulang (atau kirim `POST /sync/transaksi` dua kali) | Transaksi masuk antrean lokal; hanya satu transaksi tersimpan; kiriman kedua `created: false` dan stok tidak berkurang dua kali |
| 15 | Transaksi permanen | Buka detail transaksi lunas | Tombol edit/hapus nonaktif; tidak ada route ubah/hapus |
| 16 | Retur > 2 hari | Cari transaksi berumur 3 hari pada form retur | Ditolak dengan pesan batas 2 hari |
| 17 | Retur barang rusak | Ajukan retur, Pemilik setujui, `layak_jual = tidak` | Stok tidak bertambah; kerugian tercatat di laporan |
| 18 | Retur layak jual | Ajukan retur `layak_jual = ya`, setujui | Stok bertambah sesuai qty retur |
| 19 | Tutup shift | Tutup shift dengan uang fisik sesuai perhitungan | Selisih Rp0, shift terkunci |
| 20 | Selisih kas | Tutup shift dengan uang fisik kurang dan catatan kosong | Ditolak, catatan klarifikasi wajib |
| 21 | Laporan owner | Buka laporan periode berjalan | Omzet, laba kotor, kerugian retur, grafik tampil |
| 22 | Export laporan | Klik Export CSV | File CSV terunduh sesuai periode |
| 23 | Jejak perubahan | Lakukan perubahan harga/retur, buka Jejak Perubahan | Aksi, pengguna, nilai lama/baru, alasan tercatat |
| 24 | Duplikat otomatis | Dua transaksi identik dalam ≤ 2 menit pada shift sama | Kedua transaksi berstatus `diduga_duplikat` dan muncul di dashboard Pemilik |
| 25 | Barang nonaktif | Nonaktifkan barang, cari di POS | Barang tidak muncul; riwayat lama tetap ada |
| 26 | Portal pemasok | Login `pemasok`, buka Pesanan Masuk | Hanya PO milik pemasok tersebut yang tampil |
| 27 | Faktur dari pemasok | Pemasok membuat faktur 24 unit (22 baik, 2 rusak) dari PO | Faktur tersimpan, status menunggu verifikasi, stok toko belum berubah |
| 28 | Klaim pemasok | Buka Klaim Barang Rusak, klik Proses lalu Tandai Selesai | Status berubah `menunggu` → `diklaim` → `selesai` dan tercatat di jejak |
| 29 | Pembayaran pemasok | Pemilik buka menu Pembayaran Pemasok | Daftar faktur menampilkan tunai/utang, nilai, dan jatuh tempo |
| 30 | Pelunasan utang | Pemilik buka detail faktur utang lalu klik Tandai Lunas | Status menjadi Lunas (Utang), tanggal pelunasan tersimpan, dan aksi `PELUNASAN_UTANG` muncul di jejak |
| 31 | Koreksi selisih | Setelah shift ditutup, Pemilik isi koreksi + alasan | Catatan koreksi tersimpan; rekap asli tetap terkunci; aksi masuk jejak |
| 32 | Retur tukar barang | Ajukan retur `tukar_barang` dengan barang pengganti, setujui | Stok pengganti berkurang; barang retur layak jual menambah stok; item sama menghasilkan perubahan bersih nol |
| 33 | Dalam penerimaan | Buat penerimaan menunggu verifikasi, buka Stok/PO | Barang dan PO bertanda “Dalam Penerimaan” |
| 34 | Alias login | Login `owner`, `gudang1`, `kasir1`, atau `pemasok1` dengan `uji12345` | Masuk ke akun peran yang sesuai tanpa akun duplikat |

---

## 8. Pengujian Otomatis

Tersedia feature test untuk aturan inti:

```bash
php artisan test
```

Cakupan:
- Render seluruh halaman utama untuk keempat peran.
- Login akun uji dan penolakan akses 403.
- Barcode duplikat, diskon 5%, batas stok, idempotensi, referensi non-tunai.
- Rekonsiliasi & penguncian shift.
- Penerimaan 24 = 22 baik + 2 rusak; hanya 22 yang menambah stok.
- Retur maksimal 2 hari, persetujuan Pemilik, kerugian barang rusak.
- Otorisasi harga jual di bawah harga beli.
- Portal pemasok: isolasi data antar pemasok, pengiriman faktur tanpa menambah stok, dan alur status klaim barang rusak.
- Pelunasan utang dagang oleh Pemilik, penolakan akses peran lain, dan halaman daftar pembayaran pemasok.
- Rekonsiliasi shift dengan retur tunai, koreksi selisih Pemilik, dan penguncian rekap.
- Retur tukar barang: validasi barang pengganti, pengurangan stok pengganti, dan stok bersih untuk item yang sama.

> Test aturan menggunakan database `sinar_mart` dengan transaksi yang di-rollback otomatis, sehingga data asli tidak berubah.

---

## 9. Catatan Teknis

- Autentikasi memakai model kustom `App\Models\Pengguna` (tabel `pengguna`, kolom `password_hash`) agar sesuai skema lama. Alias `owner`/`gudang1`/`kasir1`/`pemasok1` dipetakan ke akun asli saat login.
- Middleware peran kustom: `role:pemilik`, `role:pemilik,admin_gudang`, `role:kasir,pemilik`, dan `role:pemasok`.
- Portal pemasok berada di prefix `/portal-pemasok` dan selalu memfilter data berdasarkan `pengguna.pemasok_id`.
- Identitas visual memakai logo SVG `x-logo` (matahari di atas keranjang), palet marigold `brand-*`, hijau pasar `forest-*`, dan pola titik halus di latar.
- Nomor dokumen dibuat oleh `App\Services\NumberGenerator` dengan format `{PREFIX}-YYYYMMDD-XXXX`.
- Logika checkout terpusat di `App\Services\PenjualanService` dan dipakai oleh POS maupun endpoint sinkronisasi.
- Rekonsiliasi shift dihitung di `App\Services\ShiftService`.
- Cetak struk dan rekap shift menggunakan CSS `@media print` (ukuran struk 80 mm, tombol/navigasi disembunyikan saat cetak).
- Aset produksi dibangun dengan `npm run build` ke `public/build`.
- Dump database: `database/sinar_mart.sql`.
