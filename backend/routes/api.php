<?php

declare(strict_types=1);

use TelMe\Controllers\AdminController;
use TelMe\Controllers\AuthController;
use TelMe\Controllers\CartController;
use TelMe\Controllers\CourierController;
use TelMe\Controllers\MenuController;
use TelMe\Controllers\MerchantController;
use TelMe\Controllers\NotificationController;
use TelMe\Controllers\OrderController;
use TelMe\Controllers\PaymentController;
use TelMe\Controllers\ProfileController;
use TelMe\Controllers\RestaurantController;
use TelMe\Controllers\ReviewController;
use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Helpers\Router;
use TelMe\Middleware\AuthMiddleware;
use TelMe\Middleware\RoleMiddleware;

/**
 * Register all TelMe REST API routes.
 */
return static function (Router $router): void {
    $auth = AuthMiddleware::handle();
    $customer = [$auth, RoleMiddleware::allow(['pengguna'])];
    $merchant = [$auth, RoleMiddleware::allow(['penjual'])];
    $courier = [$auth, RoleMiddleware::allow(['kurir'])];
    $admin = [$auth, RoleMiddleware::allow(['admin'])];
    $customerOrMerchant = [$auth, RoleMiddleware::allow(['pengguna', 'penjual'])];

    // Health check
    $router->add('GET', '/api/health', static function (Request $req): void {
        Response::success('TelMe API berjalan.', ['status' => 'ok']);
    });

    // Autentikasi (FR-01, FR-02, FR-11)
    $router->add('POST', '/api/register', static fn (Request $r) => (new AuthController())->register($r));
    $router->add('POST', '/api/login', static fn (Request $r) => (new AuthController())->login($r));
    $router->add('POST', '/api/logout', static fn (Request $r) => (new AuthController())->logout($r), [$auth]);

    // Profil (FR-03)
    $router->add('GET', '/api/profile', static fn (Request $r) => (new ProfileController())->show($r), [$auth]);
    $router->add('PUT', '/api/profile', static fn (Request $r) => (new ProfileController())->update($r), [$auth]);
    $router->add('POST', '/api/profile/photo', static fn (Request $r) => (new ProfileController())->uploadPhoto($r), [$auth]);

    // Eksplorasi Restoran & Radius 2 km (FR-04, FR-10)
    $router->add('GET', '/api/campus', static fn (Request $r) => (new RestaurantController())->campus($r), [$auth]);
    $router->add('GET', '/api/restaurants', static fn (Request $r) => (new RestaurantController())->index($r), [$auth]);
    $router->add('GET', '/api/restaurants/{id}', static fn (Request $r) => (new RestaurantController())->show($r), [$auth]);

    // Menu (FR-04, FR-06)
    $router->add('GET', '/api/categories', static fn (Request $r) => (new MenuController())->categories($r), [$auth]);
    $router->add('GET', '/api/menus', static fn (Request $r) => (new MenuController())->index($r), [$auth]);
    $router->add('GET', '/api/menus/{id}', static fn (Request $r) => (new MenuController())->show($r), [$auth]);
    $router->add('POST', '/api/menus', static fn (Request $r) => (new MenuController())->store($r), $merchant);
    $router->add('PUT', '/api/menus/{id}', static fn (Request $r) => (new MenuController())->update($r), $merchant);
    $router->add('PATCH', '/api/menus/{id}/stock', static fn (Request $r) => (new MenuController())->updateStock($r), $merchant);
    $router->add('PATCH', '/api/menus/{id}/status', static fn (Request $r) => (new MenuController())->updateStatus($r), $merchant);
    $router->add('POST', '/api/menus/{id}/photo', static fn (Request $r) => (new MenuController())->uploadPhoto($r), $merchant);
    $router->add('DELETE', '/api/menus/{id}', static fn (Request $r) => (new MenuController())->destroy($r), $merchant);

    // Manajemen Toko Penjual (FR-06)
    $router->add('GET', '/api/merchant/dashboard', static fn (Request $r) => (new MerchantController())->dashboard($r), $merchant);
    $router->add('GET', '/api/merchant/store', static fn (Request $r) => (new MerchantController())->showStore($r), $merchant);
    $router->add('POST', '/api/merchant/store', static fn (Request $r) => (new MerchantController())->saveStore($r), $merchant);
    $router->add('PUT', '/api/merchant/store', static fn (Request $r) => (new MerchantController())->saveStore($r), $merchant);
    $router->add('POST', '/api/merchant/store/photo', static fn (Request $r) => (new MerchantController())->uploadStorePhoto($r), $merchant);
    $router->add('GET', '/api/merchant/menus', static fn (Request $r) => (new MerchantController())->menus($r), $merchant);

    // Keranjang (FR-04)
    $router->add('GET', '/api/cart', static fn (Request $r) => (new CartController())->show($r), $customer);
    $router->add('DELETE', '/api/cart', static fn (Request $r) => (new CartController())->clear($r), $customer);
    $router->add('POST', '/api/cart/items', static fn (Request $r) => (new CartController())->addItem($r), $customer);
    $router->add('PUT', '/api/cart/items/{id}', static fn (Request $r) => (new CartController())->updateItem($r), $customer);
    $router->add('DELETE', '/api/cart/items/{id}', static fn (Request $r) => (new CartController())->removeItem($r), $customer);

    // Pesanan (FR-04, FR-07)
    $router->add('POST', '/api/orders', static fn (Request $r) => (new OrderController())->store($r), $customer);
    $router->add('GET', '/api/orders', static fn (Request $r) => (new OrderController())->index($r), [$auth]);
    $router->add('GET', '/api/orders/{id}', static fn (Request $r) => (new OrderController())->show($r), [$auth]);
    $router->add('PUT', '/api/orders/{id}/status', static fn (Request $r) => (new OrderController())->updateStatus($r), $customerOrMerchant);

    // Pembayaran (FR-08)
    $router->add('POST', '/api/payments', static fn (Request $r) => (new PaymentController())->store($r), $customer);
    $router->add('GET', '/api/payments', static fn (Request $r) => (new PaymentController())->index($r), $customer);
    $router->add('GET', '/api/payments/{id}', static fn (Request $r) => (new PaymentController())->show($r), [$auth]);

    // Rating & Ulasan (FR-09)
    $router->add('POST', '/api/reviews', static fn (Request $r) => (new ReviewController())->store($r), $customer);
    $router->add('GET', '/api/reviews', static fn (Request $r) => (new ReviewController())->index($r), [$auth]);

    // Notifikasi (FR-05)
    $router->add('GET', '/api/notifications', static fn (Request $r) => (new NotificationController())->index($r), [$auth]);
    $router->add('GET', '/api/notifications/unread-count', static fn (Request $r) => (new NotificationController())->unreadCount($r), [$auth]);
    $router->add('PUT', '/api/notifications/read-all', static fn (Request $r) => (new NotificationController())->markAllRead($r), [$auth]);
    $router->add('PUT', '/api/notifications/{id}/read', static fn (Request $r) => (new NotificationController())->markRead($r), [$auth]);

    // Kurir
    $router->add('GET', '/api/courier/status', static fn (Request $r) => (new CourierController())->status($r), $courier);
    $router->add('PUT', '/api/courier/status', static fn (Request $r) => (new CourierController())->updateAvailability($r), $courier);
    $router->add('GET', '/api/courier/orders/available', static fn (Request $r) => (new CourierController())->availableOrders($r), $courier);
    $router->add('GET', '/api/courier/orders', static fn (Request $r) => (new CourierController())->myOrders($r), $courier);
    $router->add('POST', '/api/courier/orders/{id}/accept', static fn (Request $r) => (new CourierController())->acceptOrder($r), $courier);
    $router->add('PUT', '/api/courier/orders/{id}/status', static fn (Request $r) => (new CourierController())->updateDeliveryStatus($r), $courier);

    // Admin (D-01)
    $router->add('GET', '/api/admin/users', static fn (Request $r) => (new AdminController())->users($r), $admin);
    $router->add('GET', '/api/admin/orders', static fn (Request $r) => (new AdminController())->orders($r), $admin);
    $router->add('PUT', '/api/admin/merchants/{id}/status', static fn (Request $r) => (new AdminController())->updateMerchantStatus($r), $admin);
};
