
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `sinar_mart` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `sinar_mart`;
DROP TABLE IF EXISTS `barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `barang` (
  `kode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `satuan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  `harga_jual` decimal(12,2) NOT NULL,
  `stok` int NOT NULL DEFAULT '0',
  `stok_minimum` int NOT NULL DEFAULT '0',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`kode`),
  CONSTRAINT `barang_chk_1` CHECK ((`harga_beli` >= 0)),
  CONSTRAINT `barang_chk_3` CHECK ((`stok` >= 0)),
  CONSTRAINT `barang_chk_4` CHECK ((`stok_minimum` >= 0)),
  CONSTRAINT `barang_chk_5` CHECK ((`aktif` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `barang` WRITE;
/*!40000 ALTER TABLE `barang` DISABLE KEYS */;
INSERT INTO `barang` VALUES ('B001','Beras 5 kg','Sembako','kantong',62000.00,68000.00,31,10,1),('B002','Minyak 1 L','Sembako','botol',16000.00,18000.00,54,15,1),('B003','Teh Botol','Minuman','botol',3800.00,5000.00,64,24,1),('B004','Air Mineral 600 ml','Minuman','botol',2000.00,3000.00,32,24,1),('B005','Gula 1 kg','Sembako','kantong',14000.00,16000.00,8,12,1);
/*!40000 ALTER TABLE `barang` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `tg_barang_au` AFTER UPDATE ON `barang` FOR EACH ROW BEGIN
    IF NOT (
        OLD.harga_beli <=> NEW.harga_beli
        AND OLD.harga_jual <=> NEW.harga_jual
    ) THEN
        INSERT INTO jejak_perubahan (
            pengguna_id,
            `tabel`,
            aksi,
            nilai_lama,
            nilai_baru,
            alasan
        )
        VALUES (
            @pengguna_id,
            'barang',
            'UBAH_HARGA',
            CONCAT('beli=', OLD.harga_beli, ';jual=', OLD.harga_jual),
            CONCAT('beli=', NEW.harga_beli, ';jual=', NEW.harga_jual),
            @alasan_ubah
        );
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `detail_penerimaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_penerimaan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `penerimaan_id` int unsigned NOT NULL,
  `kode_barang` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_faktur` int NOT NULL,
  `jumlah_baik` int NOT NULL,
  `jumlah_rusak` int NOT NULL,
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_dp_penerimaan` (`penerimaan_id`),
  KEY `fk_dp_barang` (`kode_barang`),
  CONSTRAINT `fk_dp_barang` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  CONSTRAINT `fk_dp_penerimaan` FOREIGN KEY (`penerimaan_id`) REFERENCES `penerimaan` (`id`),
  CONSTRAINT `detail_penerimaan_chk_1` CHECK ((`jumlah_faktur` > 0)),
  CONSTRAINT `detail_penerimaan_chk_2` CHECK ((`jumlah_baik` >= 0)),
  CONSTRAINT `detail_penerimaan_chk_3` CHECK ((`jumlah_rusak` >= 0)),
  CONSTRAINT `detail_penerimaan_chk_4` CHECK (((`jumlah_baik` + `jumlah_rusak`) = `jumlah_faktur`))
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `detail_penerimaan` WRITE;
/*!40000 ALTER TABLE `detail_penerimaan` DISABLE KEYS */;
INSERT INTO `detail_penerimaan` VALUES (1,1,'B004',24,22,2,'2 botol penyok');
/*!40000 ALTER TABLE `detail_penerimaan` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `detail_transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_transaksi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaksi_id` bigint unsigned NOT NULL,
  `kode_barang` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` int NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_dt_transaksi` (`transaksi_id`),
  KEY `fk_dt_barang` (`kode_barang`),
  CONSTRAINT `fk_dt_barang` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  CONSTRAINT `fk_dt_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`),
  CONSTRAINT `detail_transaksi_chk_1` CHECK ((`jumlah` > 0)),
  CONSTRAINT `detail_transaksi_chk_2` CHECK ((`harga_satuan` >= 0)),
  CONSTRAINT `detail_transaksi_chk_3` CHECK ((`harga_beli` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `detail_transaksi` WRITE;
/*!40000 ALTER TABLE `detail_transaksi` DISABLE KEYS */;
INSERT INTO `detail_transaksi` VALUES (1,1,'B001',1,68000.00,62000.00),(2,1,'B002',2,18000.00,16000.00),(3,1,'B003',3,5000.00,3800.00),(4,2,'B001',1,68000.00,62000.00),(5,2,'B002',2,18000.00,16000.00),(6,2,'B003',3,5000.00,3800.00),(7,3,'B001',2,68000.00,62000.00),(8,4,'B003',4,5000.00,3800.00),(9,5,'B001',1,68000.00,62000.00),(10,5,'B002',2,18000.00,16000.00),(11,5,'B003',3,5000.00,3800.00),(12,6,'B003',20,5000.00,3800.00),(13,7,'B003',1,5000.00,3800.00),(61,55,'B001',5,68000.00,62000.00),(62,55,'B002',2,18000.00,16000.00),(63,56,'B003',1,5000.00,3800.00),(64,57,'B003',1,5000.00,3800.00),(65,58,'B003',1,5000.00,3800.00),(66,59,'B003',1,5000.00,3800.00);
/*!40000 ALTER TABLE `detail_transaksi` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `tg_detail_transaksi_bi` BEFORE INSERT ON `detail_transaksi` FOR EACH ROW BEGIN
    DECLARE v_stok INT DEFAULT 0;

    SELECT stok
    INTO v_stok
    FROM barang
    WHERE kode = NEW.kode_barang;

    IF v_stok < NEW.jumlah THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stok barang tidak mencukupi';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `tg_detail_transaksi_ai` AFTER INSERT ON `detail_transaksi` FOR EACH ROW BEGIN
    UPDATE barang
    SET stok = stok - NEW.jumlah
    WHERE kode = NEW.kode_barang;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jejak_perubahan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jejak_perubahan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pengguna_id` int unsigned DEFAULT NULL,
  `tabel` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aksi` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai_lama` text COLLATE utf8mb4_unicode_ci,
  `nilai_baru` text COLLATE utf8mb4_unicode_ci,
  `alasan` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `fk_jejak_pengguna` (`pengguna_id`),
  CONSTRAINT `fk_jejak_pengguna` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=325 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jejak_perubahan` WRITE;
/*!40000 ALTER TABLE `jejak_perubahan` DISABLE KEYS */;
INSERT INTO `jejak_perubahan` VALUES (1,'2026-12-02 15:18:06',1,'transaksi','TANDAI_DUPLIKAT','status=lunas','status=diduga_duplikat','Transaksi diduga duplikat berdasarkan Q4: shift, total, dan detail barang sama serta selisih waktu 1 menit'),(2,'2026-12-02 16:13:36',1,'barang','VERIFIKASI_PENERIMAAN','stok=10','stok=32','Penerimaan ID 1 disetujui'),(3,'2026-12-04 02:12:53',2,'shift','BUKA_SHIFT',NULL,'{\"shift_id\":4,\"shift_ke\":1,\"modal_awal\":\"200000.00\"}','Kasir membuka shift baru.'),(4,'2026-12-04 02:12:53',3,'penerimaan','CATAT_PENERIMAAN',NULL,'{\"no_faktur\":\"FKT-UJI-48220F95\",\"total_baik\":22,\"total_rusak\":2,\"status_bayar\":\"tunai\"}','Penerimaan dicatat. Stok jual BELUM ditambah sampai diverifikasi Pemilik.'),(6,'2026-12-04 02:12:53',1,'penerimaan','SETUJUI_PENERIMAAN','status=menunggu','status=disetujui','Pemilik menyetujui penerimaan. Stok bertambah hanya sebesar jumlah baik; jumlah rusak masuk retur pemasok.'),(7,'2026-12-04 09:12:53',NULL,'barang','UBAH_HARGA','beli=10000.00;jual=12000.00','beli=10000.00;jual=8000.00',NULL),(8,'2026-12-04 02:12:53',1,'barang','TETAPKAN_HARGA','{\"harga_jual\":\"12000.00\",\"stok_minimum\":5}','{\"harga_jual\":\"8000.00\",\"stok_minimum\":5}','Program cuci gudang'),(129,'2026-12-04 09:32:56',2,'shift','TUTUP_SHIFT','terkunci=0','terkunci=1; selisih=0','Shift ditutup tanpa selisih.');
/*!40000 ALTER TABLE `jejak_perubahan` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `koreksi_selisih`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `koreksi_selisih` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `shift_id` int unsigned NOT NULL,
  `pengguna_id` int unsigned NOT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nilai_koreksi` decimal(12,2) NOT NULL DEFAULT '0.00',
  `alasan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `koreksi_selisih_shift_id_foreign` (`shift_id`),
  KEY `koreksi_selisih_pengguna_id_foreign` (`pengguna_id`),
  CONSTRAINT `koreksi_selisih_pengguna_id_foreign` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `koreksi_selisih_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `shift` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `koreksi_selisih` WRITE;
/*!40000 ALTER TABLE `koreksi_selisih` DISABLE KEYS */;
/*!40000 ALTER TABLE `koreksi_selisih` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_04_000000_align_sinar_mart_schema',1),(5,'2026_12_04_000001_ensure_sinar_mart_triggers',2),(6,'2026_12_07_000000_add_pemasok_role_to_pengguna',3),(7,'2026_12_08_000000_add_completion_fields',4);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pemasok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pemasok` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kontak` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pemasok` WRITE;
/*!40000 ALTER TABLE `pemasok` DISABLE KEYS */;
INSERT INTO `pemasok` VALUES (1,'CV Tirta Makmur','0812-0000-0001'),(2,'PT Sumber Sembako','0812-0000-0002'),(3,'UD Minuman Segar','0812-0000-0003'),(4,'CV Snack Nusantara','0812-0000-0004'),(5,'PT Bersih Sentosa','0812-0000-0005'),(6,'UD Rumah Tangga Jaya','0812-0000-0006'),(7,'CV Gula Manis','0812-0000-0007'),(8,'PT Minyak Sehat','0812-0000-0008'),(9,'UD Beras Makmur','0812-0000-0009'),(10,'CV Teh Segar','0812-0000-0010'),(11,'PT Air Mineral Utama','0812-0000-0011'),(12,'UD Perlengkapan Mandi','0812-0000-0012');
/*!40000 ALTER TABLE `pemasok` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `penerimaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `penerimaan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `po_id` int unsigned DEFAULT NULL,
  `no_faktur` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pemasok_id` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `status_verifikasi` enum('menunggu','disetujui','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `status_bayar` enum('tunai','utang') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jatuh_tempo` date DEFAULT NULL,
  `dilunasi_pada` date DEFAULT NULL,
  `dilunasi_oleh` int unsigned DEFAULT NULL,
  `catatan_bayar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_oleh` int unsigned NOT NULL,
  `diverifikasi_oleh` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_faktur` (`no_faktur`),
  KEY `fk_penerimaan_pemasok` (`pemasok_id`),
  KEY `fk_penerimaan_pembuat` (`dibuat_oleh`),
  KEY `fk_penerimaan_verifikator` (`diverifikasi_oleh`),
  KEY `fk_penerimaan_po` (`po_id`),
  CONSTRAINT `fk_penerimaan_pemasok` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`),
  CONSTRAINT `fk_penerimaan_pembuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_penerimaan_verifikator` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `penerimaan` WRITE;
/*!40000 ALTER TABLE `penerimaan` DISABLE KEYS */;
INSERT INTO `penerimaan` VALUES (1,NULL,'FKT-20261205-001',1,'2026-12-05','disetujui','utang','2026-12-19',NULL,NULL,NULL,3,1);
/*!40000 ALTER TABLE `penerimaan` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pengeluaran_kas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengeluaran_kas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `shift_id` int unsigned NOT NULL,
  `jumlah` decimal(12,2) NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `disetujui_oleh` int unsigned NOT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_pk_shift` (`shift_id`),
  KEY `fk_pk_user` (`disetujui_oleh`),
  CONSTRAINT `fk_pk_shift` FOREIGN KEY (`shift_id`) REFERENCES `shift` (`id`),
  CONSTRAINT `fk_pk_user` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pengeluaran_kas` WRITE;
/*!40000 ALTER TABLE `pengeluaran_kas` DISABLE KEYS */;
/*!40000 ALTER TABLE `pengeluaran_kas` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pengguna`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengguna` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peran` enum('pemilik','kasir','admin_gudang','pemasok') COLLATE utf8mb4_unicode_ci NOT NULL,
  `pemasok_id` int unsigned DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `pengguna_pemasok_id_index` (`pemasok_id`),
  CONSTRAINT `pengguna_chk_1` CHECK ((`aktif` in (0,1)))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pengguna` WRITE;
/*!40000 ALTER TABLE `pengguna` DISABLE KEYS */;
INSERT INTO `pengguna` VALUES (1,'Pemilik','pemilik','$2y$12$YLRhzL.ZE/TMnUSzJeSJ9uBMJOX3z6qrDXttQ.yOz5kgbcL.de.ya','pemilik',NULL,1),(2,'Rina','rina','$2y$12$IRn7wnqV1sk/zRtvff5HcO6PC0usWBh0LqIiLkfKPVANQIKZY55jK','kasir',NULL,1),(3,'Admin Gudang','admin_gudang','$2y$12$NDJvhbPYwVk47uKq6e9v5OqlHwPmX4RaqDAVC7pGDiChiNJiuP0lK','admin_gudang',NULL,1),(7,'Pemasok Tirta Makmur','pemasok','$2y$12$uWBTEXdgKk8C8qe7JbvbTeRy/wPtaxjkUj1IRDNs2uXO5hjxT.mje','pemasok',1,1);
/*!40000 ALTER TABLE `pengguna` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `purchase_order`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_order` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `no_po` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pemasok_id` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('menunggu_penerimaan','selesai','dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu_penerimaan',
  `dibuat_oleh` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_po` (`no_po`),
  KEY `fk_po_pemasok` (`pemasok_id`),
  KEY `fk_po_user` (`dibuat_oleh`),
  CONSTRAINT `fk_po_pemasok` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`),
  CONSTRAINT `fk_po_user` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `purchase_order` WRITE;
/*!40000 ALTER TABLE `purchase_order` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_order` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `purchase_order_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_order_detail` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `po_id` int unsigned NOT NULL,
  `kode_barang` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` int NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_pod_po` (`po_id`),
  KEY `fk_pod_barang` (`kode_barang`),
  CONSTRAINT `fk_pod_barang` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  CONSTRAINT `fk_pod_po` FOREIGN KEY (`po_id`) REFERENCES `purchase_order` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `purchase_order_detail` WRITE;
/*!40000 ALTER TABLE `purchase_order_detail` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_order_detail` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `retur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `retur` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `no_retur` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaksi_id` bigint unsigned NOT NULL,
  `kode_barang` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_pengganti` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jumlah_pengganti` int DEFAULT NULL,
  `jumlah` int NOT NULL,
  `alasan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tindakan` enum('uang_kembali','tukar_barang') COLLATE utf8mb4_unicode_ci NOT NULL,
  `layak_jual` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('menunggu','disetujui','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `disetujui_oleh` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_retur` (`no_retur`),
  KEY `fk_retur_transaksi` (`transaksi_id`),
  KEY `fk_retur_barang` (`kode_barang`),
  KEY `fk_retur_penyetuju` (`disetujui_oleh`),
  CONSTRAINT `fk_retur_barang` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  CONSTRAINT `fk_retur_penyetuju` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_retur_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`),
  CONSTRAINT `retur_chk_1` CHECK ((`jumlah` > 0)),
  CONSTRAINT `retur_chk_2` CHECK ((`layak_jual` in (0,1)))
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `retur` WRITE;
/*!40000 ALTER TABLE `retur` DISABLE KEYS */;
INSERT INTO `retur` VALUES (1,'RTR-20261206-0001',1,'B003',NULL,NULL,1,'Botol bocor','uang_kembali',0,'menunggu',NULL);
/*!40000 ALTER TABLE `retur` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `retur_pemasok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `retur_pemasok` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `penerimaan_id` int unsigned NOT NULL,
  `kode_barang` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` int NOT NULL,
  `alasan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('menunggu','diklaim','selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  PRIMARY KEY (`id`),
  KEY `fk_rp_penerimaan` (`penerimaan_id`),
  KEY `fk_rp_barang` (`kode_barang`),
  CONSTRAINT `fk_rp_barang` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  CONSTRAINT `fk_rp_penerimaan` FOREIGN KEY (`penerimaan_id`) REFERENCES `penerimaan` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `retur_pemasok` WRITE;
/*!40000 ALTER TABLE `retur_pemasok` DISABLE KEYS */;
/*!40000 ALTER TABLE `retur_pemasok` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('YeydXDFVQhqWFebLWPzX0hOCPmrqtUN9eyQT7FtO',2,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJLSG5MWEpEYjRjRlBGSFVyMW9jTkNZWVhSVnU4ODU5ZnYyWUtjOENHIiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2Rhc2hib2FyZCIsInJvdXRlIjoiZGFzaGJvYXJkIn0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoyLCJwYXNzd29yZF9oYXNoX3dlYiI6ImNjODA5MzhmY2M3ZWFjYTY1MDc0NWM3M2Q5MWZhYTg2M2NjNTJkNTRkNGFiMjUzYzY0NmQwNzU2ODlmZjlmYTEifQ==',1796468585);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `shift`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shift` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kasir_id` int unsigned NOT NULL,
  `shift_ke` tinyint unsigned DEFAULT NULL,
  `waktu_buka` datetime NOT NULL,
  `waktu_tutup` datetime DEFAULT NULL,
  `modal_awal` decimal(12,2) NOT NULL,
  `uang_fisik` decimal(12,2) DEFAULT NULL,
  `selisih` decimal(12,2) DEFAULT NULL,
  `terkunci` tinyint(1) NOT NULL DEFAULT '0',
  `catatan_klarifikasi` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `fk_shift_kasir` (`kasir_id`),
  CONSTRAINT `fk_shift_kasir` FOREIGN KEY (`kasir_id`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `shift_chk_1` CHECK ((`modal_awal` >= 0)),
  CONSTRAINT `shift_chk_2` CHECK (((`uang_fisik` is null) or (`uang_fisik` >= 0))),
  CONSTRAINT `shift_chk_3` CHECK ((`terkunci` in (0,1)))
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `shift` WRITE;
/*!40000 ALTER TABLE `shift` DISABLE KEYS */;
INSERT INTO `shift` VALUES (1,2,NULL,'2026-12-05 07:00:00','2026-12-05 14:00:00',200000.00,308050.00,-5000.00,1,'Catatan laci: \"ambil Rp5.000\" tanpa waktu, tujuan, dan persetujuan pemilik'),(2,2,NULL,'2026-12-06 07:00:00','2026-12-03 15:35:01',150000.00,368050.00,0.00,1,NULL),(3,2,NULL,'2026-12-03 15:36:43','2026-12-04 09:32:56',200000.00,200000.00,0.00,1,NULL),(38,2,NULL,'2026-12-04 14:52:37','2026-12-04 15:07:42',200000.00,200000.00,0.00,1,NULL),(39,2,NULL,'2026-12-04 15:12:04','2026-12-04 15:14:54',200000.00,700000.00,142800.00,1,NULL),(40,2,NULL,'2026-12-04 15:15:32','2026-12-04 15:18:50',200000.00,200000.00,0.00,1,NULL),(41,2,NULL,'2026-12-04 15:19:40','2026-12-04 15:22:14',200000.00,210000.00,0.00,1,NULL);
/*!40000 ALTER TABLE `shift` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaksi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kunci_idempoten` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shift_id` int unsigned NOT NULL,
  `waktu` datetime NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `diskon` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL,
  `metode_bayar` enum('tunai','qris','transfer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal_bayar` decimal(12,2) NOT NULL,
  `kembalian` decimal(12,2) NOT NULL DEFAULT '0.00',
  `referensi_bayar` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('lunas','diduga_duplikat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'lunas',
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_transaksi` (`no_transaksi`),
  UNIQUE KEY `kunci_idempoten` (`kunci_idempoten`),
  KEY `fk_transaksi_shift` (`shift_id`),
  CONSTRAINT `fk_transaksi_shift` FOREIGN KEY (`shift_id`) REFERENCES `shift` (`id`),
  CONSTRAINT `transaksi_chk_1` CHECK ((`subtotal` >= 0)),
  CONSTRAINT `transaksi_chk_2` CHECK (((`diskon` >= 0) and (`diskon` <= `subtotal`))),
  CONSTRAINT `transaksi_chk_3` CHECK ((`total` = (`subtotal` - `diskon`))),
  CONSTRAINT `transaksi_chk_4` CHECK ((`nominal_bayar` >= `total`)),
  CONSTRAINT `transaksi_chk_5` CHECK ((`kembalian` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=84 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `transaksi` WRITE;
/*!40000 ALTER TABLE `transaksi` DISABLE KEYS */;
INSERT INTO `transaksi` VALUES (1,'TRX-20261205-0007','KUNCI-RINA-0007',1,'2026-12-05 09:41:00',119000.00,5950.00,113050.00,'tunai',120000.00,6950.00,NULL,'lunas'),(2,'TRX-20261205-0008',NULL,1,'2026-12-05 09:42:00',119000.00,5950.00,113050.00,'tunai',120000.00,6950.00,NULL,'diduga_duplikat'),(3,'TRX-20261206-0001','KUNCI-UJI-001',2,'2026-12-06 08:15:00',136000.00,6800.00,129200.00,'tunai',130000.00,800.00,NULL,'lunas'),(4,'TRX-20261206-0002','KUNCI-UJI-004',2,'2026-12-06 09:10:00',20000.00,0.00,20000.00,'tunai',25000.00,5000.00,NULL,'lunas'),(5,'TRX-20261203-0001','4b487ccd-bf00-4ac9-bd79-312c8d207822',2,'2026-12-03 15:16:24',119000.00,5950.00,113050.00,'tunai',120000.00,6950.00,NULL,'lunas'),(6,'TRX-20261203-0019','37120e60-bba5-4b61-af33-ef6c773b10c9',2,'2026-12-03 15:24:27',100000.00,0.00,100000.00,'tunai',100000.00,0.00,NULL,'lunas'),(7,'TRX-20261203-0020','44fa184b-43a5-4a7f-b8b8-e55691ded36e',2,'2026-12-03 15:24:42',5000.00,0.00,5000.00,'tunai',5000.00,0.00,NULL,'lunas'),(55,'TRX-20261204-0001','44b8e4b0-901e-42f3-a730-1e038032e25c',39,'2026-12-04 15:12:04',376000.00,18800.00,357200.00,'tunai',400000.00,42800.00,'','lunas'),(56,'TRX-20261204-0003','6f395254-288c-4152-a02a-ac84b3fc17fe',40,'2026-12-04 15:15:32',5000.00,0.00,5000.00,'tunai',5000.00,0.00,'','lunas'),(57,'TRX-20261204-0004','a6d92bfc-397d-46df-9a96-72734fc33e13',40,'2026-12-04 15:16:12',5000.00,0.00,5000.00,'tunai',5000.00,0.00,'','lunas'),(58,'TRX-20261204-0005','931fbaa3-183a-4093-8fe4-7d7506be4a82',41,'2026-12-04 15:19:40',5000.00,0.00,5000.00,'tunai',5000.00,0.00,'','lunas'),(59,'TRX-20261204-0006','631d77c6-af0b-4dd3-9f6f-f7c84bb01273',41,'2026-12-04 15:21:01',5000.00,0.00,5000.00,'tunai',5000.00,0.00,'','lunas');
/*!40000 ALTER TABLE `transaksi` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `tg_transaksi_bu` BEFORE UPDATE ON `transaksi` FOR EACH ROW BEGIN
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
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `tg_transaksi_bd` BEFORE DELETE ON `transaksi` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi tidak boleh dihapus' */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 DROP FUNCTION IF EXISTS `fn_hitung_diskon` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_diskon`(
    p_subtotal DECIMAL(12,2)
) RETURNS decimal(12,2)
    DETERMINISTIC
BEGIN
    DECLARE v_diskon DECIMAL(12,2);

    IF p_subtotal > 100000 THEN
        SET v_diskon = p_subtotal * 0.05;
    ELSE
        SET v_diskon = 0;
    END IF;

    RETURN v_diskon;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_simpan_transaksi` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_simpan_transaksi`(
    IN p_kunci VARCHAR(100),
    IN p_shift_id INT,
    IN p_kode_barang VARCHAR(20),
    IN p_jumlah INT,
    IN p_nominal_bayar DECIMAL(12,2),
    IN p_waktu DATETIME
)
main: BEGIN
    DECLARE v_jumlah_kunci INT DEFAULT 0;
    DECLARE v_jumlah_shift INT DEFAULT 0;
    DECLARE v_jumlah_barang INT DEFAULT 0;

    DECLARE v_harga_jual DECIMAL(12,2);
    DECLARE v_harga_beli DECIMAL(12,2);
    DECLARE v_stok INT;

    DECLARE v_subtotal DECIMAL(12,2);
    DECLARE v_diskon DECIMAL(12,2);
    DECLARE v_total DECIMAL(12,2);
    DECLARE v_kembalian DECIMAL(12,2);

    DECLARE v_nomor INT;
    DECLARE v_no_transaksi VARCHAR(30);
    DECLARE v_transaksi_id BIGINT UNSIGNED;
    DECLARE v_transaksi_lama BIGINT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Cek apakah kunci idempotensi sudah pernah digunakan
    SELECT COUNT(*)
    INTO v_jumlah_kunci
    FROM transaksi
    WHERE kunci_idempoten = p_kunci;

    IF v_jumlah_kunci > 0 THEN
        SELECT id
        INTO v_transaksi_lama
        FROM transaksi
        WHERE kunci_idempoten = p_kunci
        LIMIT 1;

        COMMIT;

        SELECT *
        FROM transaksi
        WHERE id = v_transaksi_lama;

        LEAVE main;
    END IF;

    -- Validasi input
    IF p_kunci IS NULL OR p_kunci = '' OR p_jumlah <= 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Kunci transaksi atau jumlah barang tidak valid';
    END IF;

    -- Pastikan shift masih terbuka
    SELECT COUNT(*)
    INTO v_jumlah_shift
    FROM shift
    WHERE id = p_shift_id
      AND waktu_tutup IS NULL
      AND terkunci = 0;

    IF v_jumlah_shift = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Shift tidak ditemukan atau sudah ditutup';
    END IF;

    -- Kunci baris shift agar nomor transaksi lebih aman saat dibuat
    SELECT id
    INTO v_transaksi_lama
    FROM shift
    WHERE id = p_shift_id
    FOR UPDATE;

    -- Pastikan barang tersedia
    SELECT COUNT(*)
    INTO v_jumlah_barang
    FROM barang
    WHERE kode = p_kode_barang
      AND aktif = 1;

    IF v_jumlah_barang = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Barang tidak ditemukan atau tidak aktif';
    END IF;

    SELECT harga_jual, harga_beli, stok
    INTO v_harga_jual, v_harga_beli, v_stok
    FROM barang
    WHERE kode = p_kode_barang
    FOR UPDATE;

    IF v_stok < p_jumlah THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stok barang tidak mencukupi';
    END IF;

    -- Hitung subtotal, diskon, total, dan kembalian
    SET v_subtotal = v_harga_jual * p_jumlah;
    SET v_diskon = fn_hitung_diskon(v_subtotal);
    SET v_total = v_subtotal - v_diskon;

    IF p_nominal_bayar < v_total THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Uang pembayaran tidak mencukupi';
    END IF;

    SET v_kembalian = p_nominal_bayar - v_total;

    -- Buat nomor transaksi berurutan berdasarkan tanggal
    SELECT COALESCE(
        MAX(CAST(SUBSTRING_INDEX(no_transaksi, '-', -1) AS UNSIGNED)),
        0
    ) + 1
    INTO v_nomor
    FROM transaksi
    WHERE no_transaksi LIKE CONCAT(
        'TRX-', DATE_FORMAT(p_waktu, '%Y%m%d'), '-%'
    );

    SET v_no_transaksi = CONCAT(
        'TRX-',
        DATE_FORMAT(p_waktu, '%Y%m%d'),
        '-',
        LPAD(v_nomor, 4, '0')
    );

    -- Simpan transaksi
    INSERT INTO transaksi (
        no_transaksi,
        kunci_idempoten,
        shift_id,
        waktu,
        subtotal,
        diskon,
        total,
        metode_bayar,
        nominal_bayar,
        kembalian,
        status
    )
    VALUES (
        v_no_transaksi,
        p_kunci,
        p_shift_id,
        p_waktu,
        v_subtotal,
        v_diskon,
        v_total,
        'tunai',
        p_nominal_bayar,
        v_kembalian,
        'lunas'
    );

    SET v_transaksi_id = LAST_INSERT_ID();

    -- Simpan detail; T1 mengecek stok dan T2 mengurangi stok
    INSERT INTO detail_transaksi (
        transaksi_id,
        kode_barang,
        jumlah,
        harga_satuan,
        harga_beli
    )
    VALUES (
        v_transaksi_id,
        p_kode_barang,
        p_jumlah,
        v_harga_jual,
        v_harga_beli
    );

    COMMIT;

    -- Tampilkan transaksi yang berhasil dibuat
    SELECT *
    FROM transaksi
    WHERE id = v_transaksi_id;

END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_tutup_shift` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tutup_shift`(
    IN p_shift_id INT,
    IN p_uang_fisik DECIMAL(12,2),
    IN p_waktu_tutup DATETIME
)
BEGIN
    DECLARE v_modal DECIMAL(12,2);
    DECLARE v_tunai DECIMAL(12,2);
    DECLARE v_seharusnya DECIMAL(12,2);
    DECLARE v_selisih DECIMAL(12,2);
    DECLARE v_buka INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET v_buka = (
        SELECT COUNT(*)
        FROM shift
        WHERE id = p_shift_id
          AND waktu_tutup IS NULL
          AND terkunci = 0
    );

    IF v_buka = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Shift tidak ditemukan atau sudah ditutup';
    END IF;

    START TRANSACTION;

    SET v_modal = (
        SELECT modal_awal
        FROM shift
        WHERE id = p_shift_id
    );

    SET v_tunai = (
        SELECT COALESCE(SUM(total), 0)
        FROM transaksi
        WHERE shift_id = p_shift_id
          AND metode_bayar = 'tunai'
          AND status = 'lunas'
    );

    SET v_seharusnya = v_modal + v_tunai;
    SET v_selisih = p_uang_fisik - v_seharusnya;

    UPDATE shift
    SET waktu_tutup = p_waktu_tutup,
        uang_fisik = p_uang_fisik,
        selisih = v_selisih,
        terkunci = 1
    WHERE id = p_shift_id;

    COMMIT;

    SELECT
        p_shift_id AS shift_id,
        v_modal AS modal_awal,
        v_tunai AS penjualan_tunai,
        v_seharusnya AS uang_seharusnya,
        p_uang_fisik AS uang_fisik,
        v_selisih AS selisih;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_verifikasi_penerimaan` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_verifikasi_penerimaan`(
    IN p_penerimaan_id INT,
    IN p_pengguna_id INT,
    IN p_setuju BOOLEAN
)
main: BEGIN
    DECLARE v_role VARCHAR(30);
    DECLARE v_status VARCHAR(30);
    DECLARE v_jumlah INT DEFAULT 0;

    DECLARE v_done INT DEFAULT 0;
    DECLARE v_kode_barang VARCHAR(20);
    DECLARE v_jumlah_baik INT;
    DECLARE v_stok_lama INT;

    DECLARE cur_detail CURSOR FOR
        SELECT kode_barang, jumlah_baik
        FROM detail_penerimaan
        WHERE penerimaan_id = p_penerimaan_id;

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_done = 1;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Pastikan pengguna adalah pemilik
    SELECT COUNT(*)
    INTO v_jumlah
    FROM pengguna
    WHERE id = p_pengguna_id
      AND peran = 'pemilik'
      AND aktif = 1;

    IF v_jumlah = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Hanya pemilik yang boleh memverifikasi penerimaan';
    END IF;

    -- Pastikan data penerimaan tersedia
    SELECT COUNT(*)
    INTO v_jumlah
    FROM penerimaan
    WHERE id = p_penerimaan_id;

    IF v_jumlah = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Data penerimaan tidak ditemukan';
    END IF;

    -- Kunci dan periksa status penerimaan
    SELECT status_verifikasi
    INTO v_status
    FROM penerimaan
    WHERE id = p_penerimaan_id
    FOR UPDATE;

    IF v_status <> 'menunggu' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Penerimaan sudah pernah diverifikasi';
    END IF;

    IF p_setuju = 1 THEN

        -- Tambahkan stok berdasarkan jumlah barang yang baik
        OPEN cur_detail;

        baca_detail: LOOP
            FETCH cur_detail
            INTO v_kode_barang, v_jumlah_baik;

            IF v_done = 1 THEN
                LEAVE baca_detail;
            END IF;

            SELECT stok
            INTO v_stok_lama
            FROM barang
            WHERE kode = v_kode_barang
            FOR UPDATE;

            UPDATE barang
            SET stok = stok + v_jumlah_baik
            WHERE kode = v_kode_barang;

            INSERT INTO jejak_perubahan (
                pengguna_id,
                `tabel`,
                aksi,
                nilai_lama,
                nilai_baru,
                alasan
            )
            VALUES (
                p_pengguna_id,
                'barang',
                'VERIFIKASI_PENERIMAAN',
                CONCAT('stok=', v_stok_lama),
                CONCAT('stok=', v_stok_lama + v_jumlah_baik),
                CONCAT('Penerimaan ID ', p_penerimaan_id, ' disetujui')
            );
        END LOOP;

        CLOSE cur_detail;

        UPDATE penerimaan
        SET status_verifikasi = 'disetujui',
            diverifikasi_oleh = p_pengguna_id
        WHERE id = p_penerimaan_id;

    ELSE

        -- Jika ditolak, stok tidak ditambahkan
        UPDATE penerimaan
        SET status_verifikasi = 'ditolak',
            diverifikasi_oleh = p_pengguna_id
        WHERE id = p_penerimaan_id;

    END IF;

    COMMIT;

    SELECT
        id,
        status_verifikasi,
        diverifikasi_oleh
    FROM penerimaan
    WHERE id = p_penerimaan_id;

END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

