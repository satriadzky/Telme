<?php

declare(strict_types=1);

/**
 * Automated End-to-End & Integration Test Runner for TelMe REST API.
 * Usage: php testing/api/run_api_tests.php [base_url]
 */

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8099', '/');
$passed = 0;
$failed = 0;
$results = [];

function httpRequest(string $method, string $url, ?array $body = null, ?string $token = null): array
{
    $headers = ['Accept: application/json'];
    $payload = null;
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $payload = json_encode($body);
    }
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $payload ?? '',
            'ignore_errors' => true,
            'timeout' => 10,
        ],
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    $statusLine = $http_response_header[0] ?? 'HTTP/1.1 000 Error';
    preg_match('/\s(\d{3})\s/', $statusLine, $m);
    $status = isset($m[1]) ? (int)$m[1] : 0;
    $json = is_string($raw) ? json_decode($raw, true) : null;

    return ['status' => $status, 'body' => is_array($json) ? $json : [], 'raw' => $raw];
}

function assertTest(string $id, string $name, bool $cond, string $detail = ''): void
{
    global $passed, $failed, $results;
    if ($cond) {
        $passed++;
        $results[] = "[PASS] {$id} - {$name}";
    } else {
        $failed++;
        $results[] = "[FAIL] {$id} - {$name}" . ($detail !== '' ? " ({$detail})" : '');
    }
}

// 1. Health Check
$r = httpRequest('GET', "{$baseUrl}/api/health");
assertTest('TC-00', 'Health check API', $r['status'] === 200 && ($r['body']['success'] ?? false) === true, "HTTP {$r['status']}");

// 2. Auth Tests (FR-01, FR-02, FR-11)
$r = httpRequest('POST', "{$baseUrl}/api/login", ['username' => '', 'password' => '', 'role' => 'pengguna']);
assertTest('TC-01', 'Login gagal jika username & password kosong', $r['status'] === 422, "HTTP {$r['status']}");

$r = httpRequest('POST', "{$baseUrl}/api/login", ['username' => 'demo_user', 'password' => 'SalahPass!', 'role' => 'pengguna']);
assertTest('TC-02', 'Login gagal jika password salah', $r['status'] === 401, "HTTP {$r['status']}");

$r = httpRequest('POST', "{$baseUrl}/api/login", ['username' => 'demo_user', 'password' => 'TelMe123!', 'role' => 'penjual']);
assertTest('TC-03', 'Login ditolak jika role tidak sesuai', $r['status'] === 401, "HTTP {$r['status']}");

$r = httpRequest('POST', "{$baseUrl}/api/login", ['username' => 'demo_user', 'password' => 'TelMe123!', 'role' => 'pengguna']);
$customerToken = $r['body']['data']['token'] ?? '';
assertTest('TC-04', 'Login valid akun pelanggan', $r['status'] === 200 && $customerToken !== '', "HTTP {$r['status']}");

$r = httpRequest('POST', "{$baseUrl}/api/login", ['username' => 'demo_penjual', 'password' => 'TelMe123!', 'role' => 'penjual']);
$merchantToken = $r['body']['data']['token'] ?? '';
assertTest('TC-05', 'Login valid akun penjual', $r['status'] === 200 && $merchantToken !== '', "HTTP {$r['status']}");

$r = httpRequest('POST', "{$baseUrl}/api/login", ['username' => 'demo_kurir', 'password' => 'TelMe123!', 'role' => 'kurir']);
$courierToken = $r['body']['data']['token'] ?? '';
assertTest('TC-06', 'Login valid akun kurir', $r['status'] === 200 && $courierToken !== '', "HTTP {$r['status']}");

// Register positive & negative
$uniq = 'uji_' . substr(bin2hex(random_bytes(3)), 0, 6);
$r = httpRequest('POST', "{$baseUrl}/api/register", [
    'username' => $uniq,
    'email' => "{$uniq}@telme.test",
    'password' => 'pendek',
    'confirm_password' => 'pendek',
    'role' => 'pengguna',
]);
assertTest('TC-07', 'Registrasi ditolak jika password < 8 karakter', $r['status'] === 422, "HTTP {$r['status']}");

$r = httpRequest('POST', "{$baseUrl}/api/register", [
    'username' => $uniq,
    'email' => "{$uniq}@telme.test",
    'password' => 'TelMe123!',
    'confirm_password' => 'TelMe123!',
    'nama' => 'Pengguna Uji',
    'role' => 'pengguna',
]);
$newUserToken = $r['body']['data']['token'] ?? '';
assertTest('TC-08', 'Registrasi akun baru berhasil', $r['status'] === 201 && $newUserToken !== '', "HTTP {$r['status']}");

$r = httpRequest('POST', "{$baseUrl}/api/register", [
    'username' => $uniq,
    'email' => "{$uniq}2@telme.test",
    'password' => 'TelMe123!',
    'confirm_password' => 'TelMe123!',
    'role' => 'pengguna',
]);
assertTest('TC-09', 'Registrasi ditolak jika username duplikat', $r['status'] === 409, "HTTP {$r['status']}");

// 3. Authorization Tests
$r = httpRequest('GET', "{$baseUrl}/api/merchant/dashboard", null, $customerToken);
assertTest('TC-10', 'Pelanggan tidak boleh mengakses dashboard penjual', $r['status'] === 403, "HTTP {$r['status']}");

$r = httpRequest('GET', "{$baseUrl}/api/cart", null, $courierToken);
assertTest('TC-11', 'Kurir tidak boleh mengakses keranjang pelanggan', $r['status'] === 403, "HTTP {$r['status']}");

$r = httpRequest('PUT', "{$baseUrl}/api/menus/5", [
    'nama_menu' => 'Hack Menu Toko Lain', 'harga' => 1000, 'kategori' => 'lainnya', 'stok' => 1
], $merchantToken);
assertTest('TC-12', 'Penjual A tidak boleh mengubah menu milik Penjual B', $r['status'] === 403, "HTTP {$r['status']}");

// 4. Profile (FR-03)
$r = httpRequest('PUT', "{$baseUrl}/api/profile", ['nama' => 'A'], $newUserToken);
assertTest('TC-13', 'Update profil ditolak jika nama terlalu pendek', $r['status'] === 422, "HTTP {$r['status']}");

$r = httpRequest('PUT', "{$baseUrl}/api/profile", ['nama' => 'Mahasiswa TelU', 'alamat' => 'Gedung TULT'], $newUserToken);
assertTest('TC-14', 'Update profil valid berhasil', $r['status'] === 200 && ($r['body']['data']['nama'] ?? '') === 'Mahasiswa TelU', "HTTP {$r['status']}");

// 5. Radius 2 km (FR-10)
$r = httpRequest('GET', "{$baseUrl}/api/restaurants", null, $customerToken);
$restIds = array_map(static fn (array $x) => (int)$x['penjual_id'], $r['body']['data']['restaurants'] ?? []);
assertTest('TC-15', 'Filter radius 2 km menyertakan Toko 1 & 2 dan mengecualikan Toko 3', $r['status'] === 200 && in_array(1, $restIds, true) && in_array(2, $restIds, true) && !in_array(3, $restIds, true), 'IDs=' . implode(',', $restIds));

$r = httpRequest('PUT', "{$baseUrl}/api/merchant/store", [
    'nama_toko' => 'Toko Jauh', 'alamat_toko' => 'Jl. Jauh 99', 'kontak' => '81299999999',
    'latitude' => -7.0500000, 'longitude' => 107.6305000, 'status_toko' => 'buka'
], $merchantToken);
assertTest('TC-16', 'Penjual ditolak menyimpan lokasi toko di luar radius 2 km', $r['status'] === 422, "HTTP {$r['status']}");

// 6. Merchant Menu CRUD (FR-06)
$r = httpRequest('POST', "{$baseUrl}/api/menus", [
    'nama_menu' => 'Sate Ayam Uji', 'deskripsi' => 'Menu uji otomatis', 'harga' => 18000, 'kategori' => 'makanan_berat', 'stok' => 15, 'aktif' => true
], $merchantToken);
$createdMenuId = (int)($r['body']['data']['menu_id'] ?? 0);
assertTest('TC-17', 'Penjual berhasil menambah menu baru', $r['status'] === 201 && $createdMenuId > 0, "HTTP {$r['status']}");

$r = httpRequest('PATCH', "{$baseUrl}/api/menus/{$createdMenuId}/stock", ['stok' => 25], $merchantToken);
assertTest('TC-18', 'Penjual berhasil memperbarui stok menu', $r['status'] === 200 && (int)($r['body']['data']['stok'] ?? 0) === 25, "HTTP {$r['status']}");

$r = httpRequest('DELETE', "{$baseUrl}/api/menus/{$createdMenuId}", null, $merchantToken);
assertTest('TC-19', 'Penjual berhasil menghapus menu', $r['status'] === 200, "HTTP {$r['status']}");

// 7. Cart & Cross-Store Guard (FR-04)
httpRequest('DELETE', "{$baseUrl}/api/cart", null, $customerToken);
$r = httpRequest('POST', "{$baseUrl}/api/cart/items", ['menu_id' => 1, 'jumlah' => 2, 'catatan' => 'Pedas'], $customerToken);
assertTest('TC-20', 'Tambah item ke keranjang & hitung total benar (2 x 15000 = 30000)', $r['status'] === 201 && abs((float)($r['body']['data']['total_harga'] ?? 0) - 30000.0) < 0.01, "HTTP {$r['status']}");

$r = httpRequest('POST', "{$baseUrl}/api/cart/items", ['menu_id' => 5, 'jumlah' => 1], $customerToken);
assertTest('TC-21', 'Tambah item dari restoran berbeda ditolak (HTTP 409)', $r['status'] === 409, "HTTP {$r['status']}");

// 8. End-to-End Order Flow: Checkout -> Merchant -> Courier -> Complete -> Review
$r = httpRequest('POST', "{$baseUrl}/api/orders", [
    'metode_pembayaran' => 'tunai',
    'alamat_pengantaran' => 'Asrama Putra Gedung 4 Telkom University',
    'catatan' => 'Antar ke lobi',
], $customerToken);
$orderId = (int)($r['body']['data']['pesanan_id'] ?? 0);
assertTest('TC-22', 'Checkout berhasil membuat pesanan & detail snapshot', $r['status'] === 201 && $orderId > 0 && abs((float)($r['body']['data']['total_harga'] ?? 0) - 30000.0) < 0.01, "HTTP {$r['status']}");

// Invalid transition: merchant cannot jump directly to selesai
$r = httpRequest('PUT', "{$baseUrl}/api/orders/{$orderId}/status", ['status' => 'selesai'], $merchantToken);
assertTest('TC-23', 'Transisi status tidak sah ditolak (menunggu_konfirmasi -> selesai)', $r['status'] === 422, "HTTP {$r['status']}");

// Review before completion rejected
$r = httpRequest('POST', "{$baseUrl}/api/reviews", ['pesanan_id' => $orderId, 'nilai_rating' => 5, 'komentar' => 'Cepat'], $customerToken);
assertTest('TC-24', 'Ulasan ditolak sebelum pesanan selesai', $r['status'] === 422, "HTTP {$r['status']}");

// Merchant accepts -> diproses -> siap_diantar
$r1 = httpRequest('PUT', "{$baseUrl}/api/orders/{$orderId}/status", ['status' => 'diproses'], $merchantToken);
$r2 = httpRequest('PUT', "{$baseUrl}/api/orders/{$orderId}/status", ['status' => 'siap_diantar'], $merchantToken);
assertTest('TC-25', 'Penjual memperbarui status pesanan diproses -> siap_diantar', $r1['status'] === 200 && $r2['status'] === 200, "r1={$r1['status']}, r2={$r2['status']}");

// Courier accepts -> diantar -> selesai (COD auto-lunas)
$rA = httpRequest('POST', "{$baseUrl}/api/courier/orders/{$orderId}/accept", null, $courierToken);
$rB = httpRequest('PUT', "{$baseUrl}/api/courier/orders/{$orderId}/status", ['status' => 'diantar'], $courierToken);
$rC = httpRequest('PUT', "{$baseUrl}/api/courier/orders/{$orderId}/status", ['status' => 'selesai'], $courierToken);
$paidStatus = $rC['body']['data']['status_pembayaran'] ?? '';
assertTest('TC-26', 'Kurir menerima, mengantar, menyelesaikan pesanan & COD otomatis lunas', $rA['status'] === 200 && $rB['status'] === 200 && $rC['status'] === 200 && $paidStatus === 'lunas', "A={$rA['status']} B={$rB['status']} C={$rC['status']} pay={$paidStatus}");

// Review after completion
$r = httpRequest('POST', "{$baseUrl}/api/reviews", ['pesanan_id' => $orderId, 'nilai_rating' => 5, 'komentar' => 'Enak dan cepat!'], $customerToken);
assertTest('TC-27', 'Pelanggan berhasil memberi rating & ulasan setelah selesai', $r['status'] === 201, "HTTP {$r['status']}");

$r = httpRequest('POST', "{$baseUrl}/api/reviews", ['pesanan_id' => $orderId, 'nilai_rating' => 4, 'komentar' => 'Duplikat'], $customerToken);
assertTest('TC-28', 'Ulasan ganda untuk pesanan sama ditolak (HTTP 409)', $r['status'] === 409, "HTTP {$r['status']}");

// 9. Notifications (FR-05)
$r = httpRequest('GET', "{$baseUrl}/api/notifications", null, $customerToken);
$notifs = $r['body']['data']['notifications'] ?? [];
assertTest('TC-29', 'Notifikasi perubahan status tersimpan untuk pelanggan', $r['status'] === 200 && count($notifs) >= 3, 'count=' . count($notifs));

$r = httpRequest('PUT', "{$baseUrl}/api/notifications/read-all", null, $customerToken);
assertTest('TC-30', 'Menandai semua notifikasi sudah dibaca berhasil', $r['status'] === 200, "HTTP {$r['status']}");

// 10. Logout & Token Revocation (FR-11)
$r = httpRequest('POST', "{$baseUrl}/api/logout", null, $newUserToken);
$rAfter = httpRequest('GET', "{$baseUrl}/api/profile", null, $newUserToken);
assertTest('TC-31', 'Logout mencabut token sehingga sesi tidak bisa dipakai lagi', $r['status'] === 200 && $rAfter['status'] === 401, "logout={$r['status']}, after={$rAfter['status']}");

echo implode(PHP_EOL, $results) . PHP_EOL;
echo "========================================" . PHP_EOL;
echo "TOTAL: " . ($passed + $failed) . " | PASSED: {$passed} | FAILED: {$failed}" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
