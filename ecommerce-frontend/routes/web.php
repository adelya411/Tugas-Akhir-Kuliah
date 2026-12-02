<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForgotController;

use App\Http\Controllers\PetaniProfileController;
use App\Http\Controllers\PetaniProductController;
use App\Http\Controllers\PetaniStoreController;
use App\Http\Controllers\PetaniOrderController;

use App\Http\Controllers\PelangganProfileController;

use App\Http\Controllers\ProductController;
use App\Http\Controllers\StoreController;

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatDriverController;

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaymentController;

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminUsersController;
use App\Http\Controllers\Admin\AdminPaymentsController;
use App\Http\Controllers\Admin\AdminShipmentsController;
use App\Http\Controllers\Admin\AdminRankingController;

use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderHistoryController;

use App\Http\Controllers\ReviewController;

/*
|--------------------------------------------------------------------------
| PUBLIC
|--------------------------------------------------------------------------
*/
Route::get('/', [WelcomeController::class, 'welcome'])->name('welcome');
Route::get('/about', [WelcomeController::class, 'about'])->name('about');

/*
|--------------------------------------------------------------------------
| AUTH (PUBLIC)
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.perform');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.perform');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| FORGOT & RESET PASSWORD (PUBLIC)
|--------------------------------------------------------------------------
*/
Route::get('/forgot-password', [ForgotController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [ForgotController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [ForgotController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [ForgotController::class, 'resetPassword'])->name('password.update');

/*
|--------------------------------------------------------------------------
| PRODUCTS (PUBLIC)
|--------------------------------------------------------------------------
*/
Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{id}', [ProductController::class, 'detail'])->name('product.detail');
Route::get('/produk/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/image/product', [ProductController::class, 'image'])->name('product.image');

/*
|--------------------------------------------------------------------------
| STORE (PUBLIC)
|--------------------------------------------------------------------------
*/
Route::get('/store/{id}', [StoreController::class, 'show'])->name('store.show');

/*
|--------------------------------------------------------------------------
| CHAT (PUBLIC / atau kamu bisa taruh di auth kalau mau)
|--------------------------------------------------------------------------
*/
Route::get('/chat/seller/{id}', [ChatController::class, 'seller'])->name('chat.seller');
Route::get('/chat/driver/{id}', [ChatDriverController::class, 'show'])->name('chat.driver');

/*
|--------------------------------------------------------------------------
| CART (PUBLIC UI, tapi aksi add/checkout sebaiknya pelanggan)
|--------------------------------------------------------------------------
| NOTE:
| - cart page boleh public, tapi kalau belum login, tombol checkout/buyNow akan diarahkan ke login oleh middleware.
*/
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');

/*
|--------------------------------------------------------------------------
| BUY NOW (PUSH CHECKOUT SESSION)
|--------------------------------------------------------------------------
*/
Route::post('/buy-now', [CheckoutController::class, 'buyNow'])->name('buy.now');

/*
|--------------------------------------------------------------------------
| CHECKOUT + PAYMENTS (PELAGGAN ONLY)
|--------------------------------------------------------------------------
*/
Route::middleware(['backend.auth:Pelanggan'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout/place', [CheckoutController::class, 'place'])->name('checkout.place');

    Route::get('/payments/{id}', [PaymentController::class, 'show'])->name('payment.show');
    Route::get('/payments/{id}/snap', [PaymentController::class, 'getSnap'])->name('payment.snap');
    Route::post('/payments/{id}/confirm', [PaymentController::class, 'confirm'])->name('payment.confirm');
});

/*
|--------------------------------------------------------------------------
| PETANI (AUTH: PETANI)
|--------------------------------------------------------------------------
*/
Route::middleware(['backend.auth:Petani'])->group(function () {

    // profile
    Route::get('/petani/profile', [PetaniProfileController::class, 'show'])->name('petani.profile');
    Route::put('/petani/profile', [PetaniProfileController::class, 'update'])->name('petani.profile.update');

    // alamat
    Route::get('/petani/alamat', [PetaniProfileController::class, 'address'])->name('petani.address');
    Route::get('/petani/alamat/edit', [PetaniProfileController::class, 'addressEdit'])->name('petani.address.edit');
    Route::put('/petani/alamat', [PetaniProfileController::class, 'updateAddress'])->name('petani.address.update');

    // password
    Route::get('/petani/password', [PetaniProfileController::class, 'password'])->name('petani.password');
    Route::put('/petani/password', [PetaniProfileController::class, 'updatePassword'])->name('petani.password.update');

    // store
    Route::get('/petani/toko', [PetaniStoreController::class, 'show'])->name('petani.store');
    Route::get('/petani/toko/edit', [PetaniStoreController::class, 'edit'])->name('petani.store.edit');
    Route::put('/petani/toko', [PetaniStoreController::class, 'update'])->name('petani.store.update');

    // products
    Route::get('/petani/produk', [PetaniProductController::class, 'index'])->name('petani.products.index');
    Route::get('/petani/produk/tambah', [PetaniProductController::class, 'create'])->name('petani.product.create');
    Route::post('/petani/produk', [PetaniProductController::class, 'store'])->name('petani.product.store');

    Route::get('/petani/produk/{id}/edit', [PetaniProductController::class, 'edit'])->name('petani.product.edit');
    Route::put('/petani/produk/{id}', [PetaniProductController::class, 'update'])->name('petani.product.update');
    Route::delete('/petani/produk/{id}', [PetaniProductController::class, 'destroy'])->name('petani.product.destroy');

    Route::get('/petani/produk/{id}/kualitas', [PetaniProductController::class, 'qualityForm'])->name('petani.product.quality');
    Route::post('/petani/produk/{id}/kualitas', [PetaniProductController::class, 'saveQuality'])->name('petani.product.quality.store');

    Route::get('/petani/toko/produk', [PetaniProductController::class, 'myStoreProducts'])->name('petani.store.products');

    // orders (PETANI)
    Route::get('/petani/pesanan', [PetaniOrderController::class, 'index'])->name('petani.orders');
    Route::get('/petani/pesanan/{id}', [PetaniOrderController::class, 'show'])->name('petani.orders.show');

    Route::get('/petani/orders/{id}', [PetaniOrderController::class, 'show'])
        ->name('petani.orders.show');
    Route::post('petani/pesanan/{id}/proses', [PetaniOrderController::class, 'process'])
        ->name('petani.orders.process');
    // Route::post('/pesanan/{id}/packed', [PetaniOrderController::class, 'packed'])
    //         ->name('petani.orders.packed');
});

/*
|--------------------------------------------------------------------------
| PELANGGAN (AUTH: PELANGGAN)
|--------------------------------------------------------------------------
*/
Route::middleware(['backend.auth:Pelanggan'])->group(function () {

    // profile
    Route::get('/pelanggan/profile', [PelangganProfileController::class, 'show'])->name('pelanggan.profile');
    Route::put('/pelanggan/profile', [PelangganProfileController::class, 'update'])->name('pelanggan.profile.update');

    // account
    Route::get('/pelanggan/account', [PelangganProfileController::class, 'account'])->name('profile.account');

    // alamat
    Route::get('/pelanggan/alamat', [PelangganProfileController::class, 'address'])->name('pelanggan.address');
    Route::get('/pelanggan/alamat/edit', [PelangganProfileController::class, 'addressEdit'])->name('pelanggan.address.edit');
    Route::put('/pelanggan/alamat', [PelangganProfileController::class, 'updateAddress'])->name('pelanggan.address.update');

    // password
    Route::get('/pelanggan/password', [PelangganProfileController::class, 'password'])->name('pelanggan.password');
    Route::put('/pelanggan/password', [PelangganProfileController::class, 'updatePassword'])->name('pelanggan.password.update');

    Route::get('/orders/{id}/review', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/orders/{id}/review', [ReviewController::class, 'store'])->name('reviews.store');

});

/*
|--------------------------------------------------------------------------
| ADMIN (AUTH: ADMIN)
|--------------------------------------------------------------------------
*/

Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'loginAdmin'])->name('admin.login.perform');

Route::middleware(['backend.auth:Admin'])
    ->prefix('admin')
    ->group(function () {

        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

        Route::get('/users', [AdminUsersController::class, 'index'])->name('admin.users');

        Route::get('/payments', [AdminPaymentsController::class, 'index'])->name('admin.payments');
        Route::post('/payments/{id}/verify', [AdminPaymentsController::class, 'verify'])->name('admin.payments.verify');

        Route::get('/shipments', [AdminShipmentsController::class, 'index'])->name('admin.shipments');
        Route::post('/shipments', [AdminShipmentsController::class, 'store'])
            ->name('admin.shipments.store');
        Route::post('/shipments/{id}/status', [AdminShipmentsController::class, 'updateStatus'])->name('admin.shipments.status');

        Route::get('/ranking/petani', [AdminRankingController::class, 'petani'])->name('admin.ranking.petani');
        Route::get('/ranking/cf', [AdminRankingController::class, 'cf'])
                ->name('admin.ranking.cf');
        Route::post('/ranking/cf/{id}/verify', [AdminRankingController::class, 'verifyProduct'])
                ->name('admin.products.verify');

});

Route::middleware('backend.auth')->group(function () {
    Route::get('/orders', [OrderController::class, 'index'])->name('orders');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
});

Route::get('/order-history/{no}', [OrderHistoryController::class, 'show'])->name('order.history');
