# Daftar Test Case & Hasil QA — TelMe (Tel-U Makan Enak)

## 1. Pengujian Integrasi Backend PHP + MySQL/MariaDB

Dijalankan secara nyata melalui `php testing/api/run_api_tests.php` terhadap `database/schema.sql`, `database/seeders.sql`, dan server PHP REST API (`backend/public/index.php`).

| ID | Fitur | Test Scenario | Test Data | Expected Result | Status |
|---|---|---|---|---|---|
| TC-00 | Sistem | Health check API | `GET /api/health` | HTTP 200, `success=true` | PASS |
| TC-01 | Login (Negative) | Login dengan username & password kosong | `username=""`, `password=""`, `role="pengguna"` | HTTP 422, pesan validasi input | PASS |
| TC-02 | Login (Negative) | Login dengan password salah | `username="demo_user"`, `password="SalahPass!"`, `role="pengguna"` | HTTP 401, login ditolak | PASS |
| TC-03 | Login (Authorization) | Login dengan role tidak sesuai | `username="demo_user"`, `password="TelMe123!"`, `role="penjual"` | HTTP 401, login ditolak | PASS |
| TC-04 | Login (Positive) | Login valid akun pelanggan | `username="demo_user"`, `password="TelMe123!"`, `role="pengguna"` | HTTP 200, bearer token diterima | PASS |
| TC-05 | Login (Positive) | Login valid akun penjual | `username="demo_penjual"`, `password="TelMe123!"`, `role="penjual"` | HTTP 200, bearer token diterima | PASS |
| TC-06 | Login (Positive) | Login valid akun kurir | `username="demo_kurir"`, `password="TelMe123!"`, `role="kurir"` | HTTP 200, bearer token diterima | PASS |
| TC-07 | Registrasi (Boundary) | Password kurang dari 8 karakter | `password="pendek"` | HTTP 422, pesan password terlalu pendek | PASS |
| TC-08 | Registrasi (Positive) | Registrasi pengguna baru valid | username unik, email unik, `password="TelMe123!"`, `role="pengguna"` | HTTP 201, akun & token terbuat | PASS |
| TC-09 | Registrasi (Negative) | Username duplikat | username yang baru saja didaftarkan | HTTP 409, pesan username sudah ada | PASS |
| TC-10 | Authorization | Pelanggan mengakses endpoint penjual | `GET /api/merchant/dashboard` (token pelanggan) | HTTP 403 Forbidden | PASS |
| TC-11 | Authorization | Kurir mengakses keranjang pelanggan | `GET /api/cart` (token kurir) | HTTP 403 Forbidden | PASS |
| TC-12 | Ownership | Penjual A mengubah menu milik Penjual B | `PUT /api/menus/5` (token `demo_penjual`) | HTTP 403 Forbidden | PASS |
| TC-13 | Profil (Validation) | Ubah profil dengan nama terlalu pendek | `nama="A"` | HTTP 422, pesan nama terlalu pendek | PASS |
| TC-14 | Profil (Positive) | Ubah nama dan alamat profil valid | `nama="Mahasiswa TelU"`, `alamat="Gedung TULT"` | HTTP 200, data tersimpan di DB | PASS |
| TC-15 | Radius 2 km (FR-10) | Eksplorasi restoran memfilter radius ≤ 2 km | `GET /api/restaurants` (Toko 1: 0.5km, Toko 2: 1.2km, Toko 3: 3.5km) | HTTP 200, hanya Toko 1 & 2 tampil, Toko 3 dikecualikan | PASS |
| TC-16 | Radius 2 km (Boundary) | Penjual menyimpan lokasi toko > 2 km | `latitude=-7.05`, `longitude=107.6305` | HTTP 422, ditolak karena di luar radius 2 km | PASS |
| TC-17 | Manajemen Menu | Penjual menambah menu baru | `nama_menu="Sate Ayam Uji"`, `harga=18000`, `stok=15` | HTTP 201, menu tersimpan | PASS |
| TC-18 | Manajemen Menu | Penjual memperbarui stok menu | `PATCH /api/menus/{id}/stock`, `stok=25` | HTTP 200, stok menjadi 25 | PASS |
| TC-19 | Manajemen Menu | Penjual menghapus menu (soft delete) | `DELETE /api/menus/{id}` | HTTP 200, `deleted_at` terisi & `aktif=0` | PASS |
| TC-20 | Keranjang | Tambah item & hitung subtotal/total server-side | `menu_id=1` (Rp 15.000), `jumlah=2` | HTTP 201, `total_harga=30000` | PASS |
| TC-21 | Keranjang (Negative) | Tambah item dari restoran berbeda | `menu_id=5` (Toko 2) saat keranjang berisi Toko 1 | HTTP 409 Conflict | PASS |
| TC-22 | Checkout & Pesanan | Checkout keranjang dalam transaksi DB | `metode_pembayaran="tunai"`, alamat valid | HTTP 201, pesanan + detail_pesanan + pembayaran terbentuk, stok berkurang, keranjang kosong | PASS |
| TC-23 | State Machine | Transisi status ilegal oleh penjual | `menunggu_konfirmasi` → `selesai` | HTTP 422, transisi ditolak | PASS |
| TC-24 | Ulasan (Negative) | Memberi ulasan sebelum pesanan selesai | `POST /api/reviews` saat status `menunggu_konfirmasi` | HTTP 422, ditolak | PASS |
| TC-25 | Manajemen Pesanan | Penjual memproses & menandai siap diantar | `menunggu_konfirmasi` → `diproses` → `siap_diantar` | HTTP 200, status & riwayat tersimpan | PASS |
| TC-26 | Kurir & Pembayaran COD | Kurir terima, antar, selesaikan pesanan | `accept` → `diantar` → `selesai` | HTTP 200, status pesanan `selesai` & pembayaran tunai otomatis `lunas` | PASS |
| TC-27 | Ulasan (Positive) | Pelanggan memberi rating 5 & komentar | `nilai_rating=5`, `komentar="Enak dan cepat!"` | HTTP 201, ulasan tersimpan | PASS |
| TC-28 | Ulasan (Negative) | Ulasan ganda pada pesanan yang sama | `POST /api/reviews` kedua kali | HTTP 409 Conflict | PASS |
| TC-29 | Notifikasi (FR-05) | Notifikasi status pesanan tersimpan | `GET /api/notifications` | HTTP 200, ≥ 3 notifikasi tercatat | PASS |
| TC-30 | Notifikasi | Menandai semua notifikasi sudah dibaca | `PUT /api/notifications/read-all` | HTTP 200, `status_baca=1` | PASS |
| TC-31 | Logout (FR-11) | Logout mencabut token aktif | `POST /api/logout` lalu `GET /api/profile` dengan token sama | Logout HTTP 200, akses berikutnya HTTP 401 | PASS |

**Ringkasan Otomatis Backend + DB:** `32 / 32 PASS (0 FAIL)`.

---

## 2. Pengujian Aplikasi Android (Emulator / Perangkat)

> **Catatan Kejujuran QA:** Pengujian UI Android di bawah ini **belum dijalankan** pada emulator/perangkat karena build Gradle memerlukan unduhan dependensi Maven/Google dan emulator aktif. Silakan jalankan melalui Android Studio sesuai panduan di `testing/android/README.md` lalu perbarui kolom Status.

| ID | Fitur | Test Scenario | Test Data | Expected Result | Status |
|---|---|---|---|---|---|
| TC-A01 | Android UI — Auth | Splash → Login → Routing sesuai role (Customer/Merchant/Courier) | Akun demo (`TelMe123!`) | Masuk ke dashboard sesuai role masing-masing | NOT RUN |
| TC-A02 | Android UI — Logout | Tekan Logout lalu pilih "Batal", kemudian ulangi dan pilih "Ya" | Akun login aktif | Batal: muncul pesan "Batal keluar akun"; Ya: kembali ke Login | NOT RUN |
| TC-A03 | Android UI — Order E2E | Eksplorasi → Detail Menu → Keranjang → Checkout → Payment → Riwayat → Ulasan | `demo_user`, `demo_penjual`, `demo_kurir` | Seluruh alur terhubung ke backend & data persisten di MySQL | NOT RUN |
| TC-A04 | Android UI — Network Error | Mematikan backend PHP saat aplikasi mengirim request | Server offline | Aplikasi menampilkan pesan error koneksi, tidak force close | NOT RUN |
| TC-A05 | Android Unit Test | Menjalankan `FormatUtilsTest` via `./gradlew testDebugUnitTest` | `FormatUtilsTest.java` | Seluruh unit test hijau | NOT RUN |
