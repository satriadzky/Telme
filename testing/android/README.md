# Panduan Pengujian Android (`android-app/`)

## Unit Test (JVM)
Unit test terletak di `android-app/app/src/test/java/com/telme/FormatUtilsTest.java`.
Untuk menjalankan melalui Android Studio atau Gradle (setelah sinkronisasi dependensi):
```bash
cd android-app
./gradlew testDebugUnitTest
```

## Pengujian Manual End-to-End di Emulator Android Studio
1. Pastikan MySQL/MariaDB dan backend PHP berjalan di port `8000`.
2. Jalankan aplikasi di Emulator (`API_BASE_URL` = `http://10.0.2.2:8000/`).
3. Uji alur lengkap 3 role menggunakan akun demo (`TelMe123!`):
   - `demo_user` (Pengguna): Login → Eksplorasi restoran (verifikasi Toko C > 2 km tidak tampil) → Tambah menu ke keranjang → Checkout (Tunai) → Lihat riwayat & notifikasi.
   - `demo_penjual` (Penjual): Login → Dashboard → Manajemen Pesanan → Ubah status `diproses` → `siap_diantar` → Manajemen Menu (Tambah/Edit/Hapus).
   - `demo_kurir` (Kurir): Login → Pesanan Tersedia → Terima Pesanan → Buka Navigasi Peta → Mulai Pengantaran (`diantar`) → Selesaikan Pengantaran (`selesai`).
   - `demo_user` (Pengguna): Buka Detail Pesanan Selesai → Beri Rating & Ulasan → Edit Profil → Logout (uji batal & konfirmasi).
