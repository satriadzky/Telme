-- =====================================================================
-- TelMe (Tel-U Makan Enak) - Skema Database MySQL / MariaDB
-- Sumber: SKPL, DPPL, Laporan Week 6, telme_rekomendasi.puml
-- Engine InnoDB (FK + transaksi), charset utf8mb4.
-- Jalankan: mysql -u root -p < database/schema.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS telme
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE telme;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS riwayat_status_pesanan;
DROP TABLE IF EXISTS notifikasi;
DROP TABLE IF EXISTS ulasan;
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS detail_pesanan;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS detail_keranjang;
DROP TABLE IF EXISTS keranjang;
DROP TABLE IF EXISTS menu;
DROP TABLE IF EXISTS kurir;
DROP TABLE IF EXISTS penjual;
DROP TABLE IF EXISTS sesi_token;
DROP TABLE IF EXISTS pengguna;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Pengguna (diagram: User). Satu akun = satu role.
-- ---------------------------------------------------------------------
CREATE TABLE pengguna (
  user_id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username       VARCHAR(30)  NOT NULL,
  email          VARCHAR(120) NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  nama           VARCHAR(100) NOT NULL,
  alamat         VARCHAR(255) NULL,
  no_telepon     VARCHAR(20)  NULL,
  foto_profil    VARCHAR(255) NULL,
  role           ENUM('pengguna','penjual','kurir','admin') NOT NULL DEFAULT 'pengguna',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_pengguna_username (username),
  UNIQUE KEY uq_pengguna_email (email),
  KEY idx_pengguna_role (role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Token sesi (bearer). Hanya hash SHA-256 yang disimpan.
-- ---------------------------------------------------------------------
CREATE TABLE sesi_token (
  token_id     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      BIGINT UNSIGNED NOT NULL,
  token_hash   CHAR(64) NOT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at   DATETIME NOT NULL,
  revoked_at   DATETIME NULL,
  PRIMARY KEY (token_id),
  UNIQUE KEY uq_sesi_token_hash (token_hash),
  KEY idx_sesi_user (user_id),
  CONSTRAINT fk_sesi_user FOREIGN KEY (user_id) REFERENCES pengguna(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Penjual (UMKM / toko). Pengguna 1 -- 0..1 Penjual.
-- latitude/longitude dibutuhkan FR-10 (radius 2 km).
-- ---------------------------------------------------------------------
CREATE TABLE penjual (
  penjual_id   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      BIGINT UNSIGNED NOT NULL,
  nama_toko    VARCHAR(100) NOT NULL,
  alamat_toko  VARCHAR(255) NOT NULL,
  kontak       VARCHAR(20)  NOT NULL,
  foto_toko    VARCHAR(255) NULL,
  latitude     DECIMAL(10,7) NOT NULL,
  longitude    DECIMAL(10,7) NOT NULL,
  status_toko  ENUM('buka','tutup','nonaktif') NOT NULL DEFAULT 'buka',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (penjual_id),
  UNIQUE KEY uq_penjual_user (user_id),
  KEY idx_penjual_status (status_toko),
  KEY idx_penjual_nama (nama_toko),
  CONSTRAINT fk_penjual_user FOREIGN KEY (user_id) REFERENCES pengguna(user_id) ON DELETE CASCADE,
  CONSTRAINT chk_penjual_lat CHECK (latitude BETWEEN -90 AND 90),
  CONSTRAINT chk_penjual_lng CHECK (longitude BETWEEN -180 AND 180)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Kurir. Pengguna 1 -- 0..1 Kurir. Nama diambil dari pengguna (D-20).
-- ---------------------------------------------------------------------
CREATE TABLE kurir (
  kurir_id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NOT NULL,
  status_kurir  ENUM('tersedia','sibuk','nonaktif') NOT NULL DEFAULT 'tersedia',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (kurir_id),
  UNIQUE KEY uq_kurir_user (user_id),
  KEY idx_kurir_status (status_kurir),
  CONSTRAINT fk_kurir_user FOREIGN KEY (user_id) REFERENCES pengguna(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Menu. Penjual 1 -- 0..* Menu. Soft delete (deleted_at) supaya
-- detail_pesanan historis tetap valid.
-- ---------------------------------------------------------------------
CREATE TABLE menu (
  menu_id     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  penjual_id  BIGINT UNSIGNED NOT NULL,
  nama_menu   VARCHAR(100) NOT NULL,
  deskripsi   TEXT NULL,
  harga       DECIMAL(12,2) NOT NULL,
  kategori    ENUM('makanan_berat','makanan_ringan','minuman','dessert','lainnya') NOT NULL DEFAULT 'makanan_berat',
  stok        INT UNSIGNED NOT NULL DEFAULT 0,
  foto_menu   VARCHAR(255) NULL,
  aktif       TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at  DATETIME NULL,
  PRIMARY KEY (menu_id),
  KEY idx_menu_penjual (penjual_id, deleted_at, aktif),
  KEY idx_menu_kategori (kategori),
  KEY idx_menu_nama (nama_menu),
  CONSTRAINT fk_menu_penjual FOREIGN KEY (penjual_id) REFERENCES penjual(penjual_id) ON DELETE CASCADE,
  CONSTRAINT chk_menu_harga CHECK (harga >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Keranjang (satu per pengguna) + DetailKeranjang (kelas asosiasi).
-- Total tidak disimpan; dihitung dari detail (D-05).
-- ---------------------------------------------------------------------
CREATE TABLE keranjang (
  keranjang_id  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       BIGINT UNSIGNED NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (keranjang_id),
  UNIQUE KEY uq_keranjang_user (user_id),
  CONSTRAINT fk_keranjang_user FOREIGN KEY (user_id) REFERENCES pengguna(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE detail_keranjang (
  keranjang_id  BIGINT UNSIGNED NOT NULL,
  menu_id       BIGINT UNSIGNED NOT NULL,
  jumlah        SMALLINT UNSIGNED NOT NULL,
  catatan       VARCHAR(200) NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (keranjang_id, menu_id),
  KEY idx_dk_menu (menu_id),
  CONSTRAINT fk_dk_keranjang FOREIGN KEY (keranjang_id) REFERENCES keranjang(keranjang_id) ON DELETE CASCADE,
  CONSTRAINT fk_dk_menu FOREIGN KEY (menu_id) REFERENCES menu(menu_id) ON DELETE CASCADE,
  CONSTRAINT chk_dk_jumlah CHECK (jumlah BETWEEN 1 AND 99)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Pesanan + DetailPesanan (snapshot nama & harga saat checkout).
-- ---------------------------------------------------------------------
CREATE TABLE pesanan (
  pesanan_id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id             BIGINT UNSIGNED NOT NULL,
  penjual_id          BIGINT UNSIGNED NOT NULL,
  kurir_id            BIGINT UNSIGNED NULL,
  tanggal_pesanan     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_pesanan      ENUM('menunggu_konfirmasi','diproses','siap_diantar','diantar','selesai','dibatalkan')
                      NOT NULL DEFAULT 'menunggu_konfirmasi',
  total_harga         DECIMAL(12,2) NOT NULL,
  alamat_pengantaran  VARCHAR(255) NOT NULL,
  catatan             VARCHAR(255) NULL,
  updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (pesanan_id),
  KEY idx_pesanan_user (user_id, tanggal_pesanan),
  KEY idx_pesanan_penjual (penjual_id, status_pesanan),
  KEY idx_pesanan_kurir (kurir_id, status_pesanan),
  KEY idx_pesanan_status (status_pesanan),
  CONSTRAINT fk_pesanan_user FOREIGN KEY (user_id) REFERENCES pengguna(user_id) ON DELETE RESTRICT,
  CONSTRAINT fk_pesanan_penjual FOREIGN KEY (penjual_id) REFERENCES penjual(penjual_id) ON DELETE RESTRICT,
  CONSTRAINT fk_pesanan_kurir FOREIGN KEY (kurir_id) REFERENCES kurir(kurir_id) ON DELETE SET NULL,
  CONSTRAINT chk_pesanan_total CHECK (total_harga >= 0)
) ENGINE=InnoDB;

CREATE TABLE detail_pesanan (
  detail_pesanan_id     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id            BIGINT UNSIGNED NOT NULL,
  menu_id               BIGINT UNSIGNED NOT NULL,
  nama_menu_saat_pesan  VARCHAR(100) NOT NULL,
  harga_satuan          DECIMAL(12,2) NOT NULL,
  jumlah                SMALLINT UNSIGNED NOT NULL,
  subtotal              DECIMAL(12,2) NOT NULL,
  catatan               VARCHAR(200) NULL,
  PRIMARY KEY (detail_pesanan_id),
  UNIQUE KEY uq_dp_pesanan_menu (pesanan_id, menu_id),
  KEY idx_dp_menu (menu_id),
  CONSTRAINT fk_dp_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(pesanan_id) ON DELETE CASCADE,
  CONSTRAINT fk_dp_menu FOREIGN KEY (menu_id) REFERENCES menu(menu_id) ON DELETE RESTRICT,
  CONSTRAINT chk_dp_jumlah CHECK (jumlah >= 1),
  CONSTRAINT chk_dp_subtotal CHECK (subtotal = harga_satuan * jumlah)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Pembayaran. Pesanan 1 -- 0..1 Pembayaran.
-- is_mock = 1 menandai transaksi dari MockPaymentGateway (bukan uang nyata).
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
  pembayaran_id      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id         BIGINT UNSIGNED NOT NULL,
  metode_pembayaran  ENUM('tunai','qris') NOT NULL,
  jumlah_bayar       DECIMAL(12,2) NOT NULL,
  tanggal_bayar      DATETIME NULL,
  status_pembayaran  ENUM('menunggu','lunas','gagal','dibatalkan') NOT NULL DEFAULT 'menunggu',
  referensi_gateway  VARCHAR(100) NULL,
  is_mock            TINYINT(1) NOT NULL DEFAULT 0,
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (pembayaran_id),
  UNIQUE KEY uq_pembayaran_pesanan (pesanan_id),
  KEY idx_pembayaran_status (status_pembayaran),
  CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(pesanan_id) ON DELETE CASCADE,
  CONSTRAINT chk_pembayaran_jumlah CHECK (jumlah_bayar >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Ulasan (DPPL: RatingUlasan). Maksimal 1 ulasan per pesanan.
-- ---------------------------------------------------------------------
CREATE TABLE ulasan (
  ulasan_id       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id      BIGINT UNSIGNED NOT NULL,
  user_id         BIGINT UNSIGNED NOT NULL,
  nilai_rating    TINYINT UNSIGNED NOT NULL,
  komentar        VARCHAR(500) NULL,
  tanggal_ulasan  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ulasan_id),
  UNIQUE KEY uq_ulasan_pesanan (pesanan_id),
  KEY idx_ulasan_user (user_id),
  CONSTRAINT fk_ulasan_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(pesanan_id) ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_user FOREIGN KEY (user_id) REFERENCES pengguna(user_id) ON DELETE CASCADE,
  CONSTRAINT chk_ulasan_rating CHECK (nilai_rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Notifikasi internal. Pengguna 1 -- 0..*; Pesanan 0..1 -- 0..*.
-- ---------------------------------------------------------------------
CREATE TABLE notifikasi (
  notifikasi_id  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        BIGINT UNSIGNED NOT NULL,
  pesanan_id     BIGINT UNSIGNED NULL,
  judul          VARCHAR(100) NOT NULL,
  pesan          VARCHAR(255) NOT NULL,
  waktu          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_baca    TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (notifikasi_id),
  KEY idx_notif_user (user_id, status_baca, waktu),
  KEY idx_notif_pesanan (pesanan_id),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES pengguna(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_notif_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(pesanan_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Audit transisi status pesanan (pendukung state machine).
-- ---------------------------------------------------------------------
CREATE TABLE riwayat_status_pesanan (
  riwayat_id   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id   BIGINT UNSIGNED NOT NULL,
  status_lama  VARCHAR(30) NULL,
  status_baru  VARCHAR(30) NOT NULL,
  diubah_oleh  BIGINT UNSIGNED NULL,
  waktu        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (riwayat_id),
  KEY idx_riwayat_pesanan (pesanan_id, waktu),
  CONSTRAINT fk_riwayat_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(pesanan_id) ON DELETE CASCADE,
  CONSTRAINT fk_riwayat_user FOREIGN KEY (diubah_oleh) REFERENCES pengguna(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;
