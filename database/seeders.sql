-- =====================================================================
-- TelMe (Tel-U Makan Enak) - Data Awal Restoran, Menu, dan Akun Demo
-- Password untuk seluruh akun demo: TelMe123!
-- (hash bcrypt dibuat dengan password_hash() PHP)
--
-- Catatan Lokasi (Radius 2 km dari Telkom University: -6.9730000, 107.6305000):
--   1. Warteg Bahari Sukabirus            (~0.50 km) - dalam radius
--   2. Ayam Geprek Mas Budi Tel-U         (~0.85 km) - dalam radius
--   3. RM Padang Buahbatu                 (~3.50 km) - di luar radius 2 km
--   4. Warung Mie & Bakso Mang Udin       (~1.15 km) - dalam radius
--   5. Ayam Geprek & Nasi Goreng Sukapura (~1.35 km) - dalam radius
-- =====================================================================
USE telme;

SET @hash = '$2y$10$u31a5VHcpAHIripicbjf5.BGpKM0beaSkMBVH0Z8f9SgeWPlCf3Vi';

INSERT INTO pengguna (user_id, username, email, password_hash, nama, alamat, no_telepon, role) VALUES
 (1, 'demo_user',      'demo_user@telme.test',      @hash, 'Raka Pratama',       'Asrama Putra Gedung 4 Telkom University', '81200000001', 'pengguna'),
 (2, 'demo_user2',     'demo_user2@telme.test',     @hash, 'Nadia Putri',        'Gedung Kuliah Umum (GKU) Tel-U',          '81200000002', 'pengguna'),
 (3, 'demo_penjual',   'demo_penjual@telme.test',   @hash, 'Ibu Sari',           'Jl. Sukabirus No. 14, Dayeuhkolot',       '81200000003', 'penjual'),
 (4, 'demo_penjual2',  'demo_penjual2@telme.test',  @hash, 'Mas Budi',           'Jl. Telekomunikasi No. 28, Sukapura',     '81200000004', 'penjual'),
 (5, 'demo_penjual3',  'demo_penjual3@telme.test',  @hash, 'Pak Hendra',         'Jl. Terusan Buahbatu No. 120, Bandung',   '81200000005', 'penjual'),
 (6, 'demo_kurir',     'demo_kurir@telme.test',     @hash, 'Dimas Saputra',      'Pos Kurir Gerbang Utama Tel-U',           '81200000006', 'kurir'),
 (7, 'demo_kurir2',    'demo_kurir2@telme.test',    @hash, 'Arief Hidayat',      'Pos Kurir Sukabirus',                     '81200000007', 'kurir'),
 (8, 'demo_admin',     'demo_admin@telme.test',     @hash, 'Admin TelMe',        'Kampus Telkom University',                NULL,          'admin'),
 (9, 'demo_penjual4',  'demo_penjual4@telme.test',  @hash, 'Mang Udin',          'Jl. PGA No. 10, Dayeuhkolot',             '81200000009', 'penjual'),
 (10,'demo_penjual5',  'demo_penjual5@telme.test',  @hash, 'Teh Rina',           'Jl. Sukapura No. 5, Bojongsoang',         '81200000010', 'penjual');

INSERT INTO penjual (penjual_id, user_id, nama_toko, alamat_toko, kontak, foto_toko, latitude, longitude, status_toko) VALUES
 (1, 3,  'Warteg Bahari Sukabirus',            'Jl. Sukabirus No. 14, Dayeuhkolot',     '81200000003', '/uploads/stores/store_warteg.jpg', -6.9685080, 107.6305000, 'buka'),
 (2, 4,  'Ayam Geprek Mas Budi Tel-U',         'Jl. Telekomunikasi No. 28, Sukapura',   '81200000004', '/uploads/stores/store_geprek.jpg', -6.9730000, 107.6382000, 'buka'),
 (3, 5,  'RM Padang Buahbatu',                 'Jl. Terusan Buahbatu No. 120, Bandung', '81200000005', '/uploads/stores/store_warteg.jpg', -7.0044400, 107.6305000, 'buka'),
 (4, 9,  'Warung Mie & Bakso Mang Udin',       'Jl. PGA No. 10, Dayeuhkolot',           '81200000009', '/uploads/stores/store_warteg.jpg', -6.9655000, 107.6378000, 'buka'),
 (5, 10, 'Ayam Geprek & Nasi Goreng Sukapura', 'Jl. Sukapura No. 5, Bojongsoang',       '81200000010', '/uploads/stores/store_geprek.jpg', -6.9825000, 107.6225000, 'buka');

INSERT INTO kurir (kurir_id, user_id, status_kurir) VALUES
 (1, 6, 'tersedia'),
 (2, 7, 'tersedia');

INSERT INTO menu (menu_id, penjual_id, nama_menu, deskripsi, harga, kategori, stok, foto_menu, aktif) VALUES
 -- Warteg Bahari Sukabirus (penjual_id = 1)
 (1, 1, 'Nasi Goreng Spesial',       'Nasi goreng bumbu rempah dengan telur mata sapi, kerupuk, dan lalapan segar.',          15000.00, 'makanan_berat',  50, '/uploads/menus/nasi_goreng.jpg',   1),
 (2, 1, 'Mie Ayam Bakso',            'Mie kuning kenyal dengan topping ayam kecap gurih, sawi hijau, dan bakso sapi.',         14000.00, 'makanan_berat',  35, '/uploads/menus/mie_ayam.jpg',      1),
 (3, 1, 'Es Teh Manis',              'Teh melati seduhan segar dengan es batu dan irisan lemon.',                               4000.00, 'minuman',       100, '/uploads/menus/es_teh.jpg',        1),
 (4, 1, 'Paket Nasi Rames Komplit',  'Nasi putih hangat dengan lauk lengkap (sementara nonaktif).',                            13000.00, 'makanan_berat',  10, '/uploads/menus/nasi_goreng.jpg',   0),

 -- Ayam Geprek Mas Budi Tel-U (penjual_id = 2)
 (5, 2, 'Ayam Geprek Sambal Bawang', 'Ayam goreng crispy digeprek sambal bawang pedas level 1-5 lengkap dengan nasi & timun.', 17000.00, 'makanan_berat',  40, '/uploads/menus/ayam_geprek.jpg',   1),
 (6, 2, 'Pisang Goreng Keju Cokelat','Pisang kepok goreng renyah dengan taburan keju parut melimpah dan saus cokelat.',        12000.00, 'makanan_ringan', 25, '/uploads/menus/pisang_goreng.jpg', 1),
 (7, 2, 'Es Teh Lemon Segar',        'Es teh manis dengan perasan jeruk lemon segar.',                                          6000.00, 'minuman',        60, '/uploads/menus/es_teh.jpg',        1),

 -- RM Padang Buahbatu (penjual_id = 3, di luar radius 2 km)
 (8, 3, 'Nasi Rendang Sapi',         'Nasi hangat dengan rendang daging sapi empuk dan kuah gulai khas Padang.',               24000.00, 'makanan_berat',  20, '/uploads/menus/nasi_goreng.jpg',   1),

 -- Warung Mie & Bakso Mang Udin (penjual_id = 4)
 (9,  4, 'Mie Ayam Bakso Spesial',   'Mie ayam porsi jumbo dengan bakso sapi kenyal, sawi segar, dan kuah kaldu gurih.',       16000.00, 'makanan_berat',  40, '/uploads/menus/mie_ayam.jpg',      1),
 (10, 4, 'Pisang Goreng Keju',       'Camilan pisang goreng hangat topping keju cheddar dan cokelat.',                         11000.00, 'makanan_ringan', 25, '/uploads/menus/pisang_goreng.jpg', 1),
 (11, 4, 'Es Teh Manis Jumbo',       'Es teh manis porsi besar menyegarkan.',                                                   5000.00, 'minuman',        80, '/uploads/menus/es_teh.jpg',        1),

 -- Ayam Geprek & Nasi Goreng Sukapura (penjual_id = 5)
 (12, 5, 'Ayam Geprek Sambal Merah', 'Ayam geprek renyah dengan sambal merah segar, nasi putih hangat, dan lalapan.',          18000.00, 'makanan_berat',  35, '/uploads/menus/ayam_geprek.jpg',   1),
 (13, 5, 'Nasi Goreng Kampung',      'Nasi goreng kampung gurih dengan telur ceplok, kerupuk, dan acar timun.',                16000.00, 'makanan_berat',  30, '/uploads/menus/nasi_goreng.jpg',   1),
 (14, 5, 'Es Teh Lemon',             'Es teh segar dengan potongan lemon asli.',                                                5000.00, 'minuman',        70, '/uploads/menus/es_teh.jpg',        1);

INSERT INTO keranjang (user_id) VALUES (1), (2);
