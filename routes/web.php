<?php

declare(strict_types=1);

use App\Facades\Route;

use App\Http\Middlewares\{
    AuthMiddleware,
    RoleMiddleware,
    RateLimitMiddleware,
    GuestMiddleware,
    SessionMiddleware,
};

use App\Http\Controllers\Web\{
    AuthController,
    AdminController,
    HomeController,
    StoreController,
    VendorController,
};

// -------------------------------------------------
// AUTH ROUTES
// -------------------------------------------------
Route::controller(AuthController::class)
    ->prefix('/auth')
    ->name('auth.')
    ->middleware([
        SessionMiddleware::class,
        GuestMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 10, 'guest' => 5]],
    ])
    ->group(function () {
        Route::get('/user/login', 'userLogin')->name('user.login');
        Route::get('/user/register', 'userRegister')->name('user.register');
        Route::get('/admin/login', 'adminLogin')->name('admin.login');
        Route::get('/admin/verify', 'adminVerify')->name('admin.verify');
        Route::get('/admin/update', 'adminUpdate')->name('admin.update');
    });

// -------------------------------------------------
// ADMIN ROUTES
// -------------------------------------------------
Route::controller(AdminController::class)
    ->prefix('/admin')
    ->name('web.admin.')
    ->middleware([
        SessionMiddleware::class,
        [AuthMiddleware::class, ['role' => 'admin']],
        [RoleMiddleware::class, ['role' => 'admin']],
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/dashboard', 'dashboard')->name('dashboard');
        Route::get('/mail/compose', 'mailCompose')->name('mail.compose');
        Route::get('/mail/{id}', 'mailRead')->name('mail.read')->whereNumber('id');
        Route::get('/mail/outbox/page/{page}', 'mailSent')->name('mail.sent')->whereNumber('page');
        Route::get('/mail/inbox/page/{page}', 'mailBox')->name('mailbox')->whereNumber('page');
        Route::get('/notification', 'notification')->name('notification');
        Route::get('/order/status/{status}/page/{page}', 'orderList')->name('order.list')->whereNumber('page');
        Route::get('/order/{id}', 'orderView')->name('order.view')->whereNumber('id');
        Route::get('/payouts/status/{status}/page/{page}', 'payouts')->name('payouts')->whereNumber('page');
        Route::get('/products/page/{page}', 'productList')->name('product.list')->whereNumber('page');
        Route::get('/product/{id}', 'productView')->name('product.view')->whereNumber('id');
        Route::get('/profile', 'profile')->name('profile');
        Route::get('/stores/status/{status}/page/{page}', 'storeList')->name('store.list')->whereNumber('page');
        Route::get('/users/role/{role}/page/{page}', 'users')->name('users')->whereNumber('page');
    });

// -------------------------------------------------
// VENDOR ROUTES
// -------------------------------------------------
Route::controller(VendorController::class)
    ->prefix('/vendor')
    ->name('web.vendor.')
    ->middleware([
        SessionMiddleware::class,
        [AuthMiddleware::class, ['role' => 'vendor']],
        [RoleMiddleware::class, ['role' => 'vendor']],
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/dashboard', 'dashboard')->name('dashboard');
        Route::get('/mail/compose', 'mailCompose')->name('mail.compose');
        Route::get('/mail/{id}', 'mailRead')->name('mail.read')->whereNumber('id');
        Route::get('/mail/outbox/page/{page}', 'mailSent')->name('mail.sent')->whereNumber('page');
        Route::get('/mail/inbox/page/{page}', 'mailBox')->name('mailbox')->whereNumber('page');
        Route::get('/notification', 'notification')->name('notification');
        Route::get('/profile', 'profile')->name('profile');
        Route::get('/store/create', 'storeCreate')->name('store.create');
        Route::get('/stores', 'storeList')->name('store.list');
        Route::get('/wallet', 'wallet')->name('wallet');
        Route::get('/payouts', 'withdrawal')->name('withdrawal');
    });

// -------------------------------------------------
// STORE ROUTES
// -------------------------------------------------
Route::controller(StoreController::class)
    ->prefix('/store')
    ->name('web.store.')
    ->middleware([
        SessionMiddleware::class,
        [AuthMiddleware::class, ['role' => 'vendor']],
        [RoleMiddleware::class, ['role' => 'vendor']],
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/{id}/dashboard', 'dashboard')->name('dashboard')->whereNumber('id');
        Route::get('/{id}/settings', 'settings')->name('settings')->whereNumber('id');
        Route::get('/{id}/product/create', 'productCreate')->name('product.create')->whereNumber('id');
        Route::get('/{id}/products/page/{page}', 'productList')->name('product.list')->whereNumber(['id', 'page']);
        Route::get('/{id}/product/{pid}/view', 'productView')->name('product.view')->whereNumber(['id', 'pid']);
        Route::get('/{id}/orders/status/{status}/page/{page}', 'orderList')->name('orders')->whereNumber(['id', 'page']);
        Route::get('/{id}/customers/type/{type}/page/{page}', 'customers')->name('customers')->whereNumber(['id', 'page']);
        Route::get('/{id}/coupon/create', 'couponCreate')->name('coupon.create')->whereNumber('id');
        Route::get('/{id}/coupons/page/{page}', 'couponList')->name('coupon.list')->whereNumber(['id', 'page']);
    });

// -------------------------------------------------
// HOME ROUTES
// -------------------------------------------------
Route::controller(HomeController::class)
    ->name('web.public.')
    ->middleware([
        SessionMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('/page/{page}', 'homePaginated')->name('home.paginated')->whereNumber('page');
        Route::get('/about', 'about')->name('about');
        Route::get('/brands', 'brands')->name('brands');
        Route::get('/brands/page/{page}', 'brandsPaginated')->name('brands.paginated')->whereNumber('page');
        Route::get('/cart', 'cart')->name('cart');
        Route::get('/contact', 'contact')->name('contact');
        Route::get('/delivery', 'delivery')->name('delivery');
        Route::get('/faq', 'faq')->name('faq');
        Route::get('/order/{id}', 'orderView')->name('order.view')->whereNumber('id');
        Route::get('/orders', 'orders')->name('orders');
        Route::get('/orders/page/{page}', 'ordersPaginated')->name('orders.paginated')->whereNumber('page');
        Route::get('/privacy', 'privacy')->name('privacy');
        Route::get('/product/{id}', 'productView')->name('product.view')->whereNumber('id');
        Route::get('/products/{filter}/{value}/page/{page}', 'productList')->name('product.list')->whereNumber('page');
        Route::get('/store/{id}', 'store')->name('store.view')->whereNumber('id');
        Route::get('/store/{id}/page/{page}', 'storePaginated')->name('store.view.paginated')->whereNumber(['id', 'page']);
        Route::get('/store/{id}/{filter}/{value}/page/{page}', 'productStore')->name('product.store')->whereNumber(['id', 'page']);
        Route::get('/product/{search}/search', 'productSearch')->name('product.search');
        Route::get('/product/{search}/search/page/{page}', 'productSearchPaginated')->name('product.search.paginated')->whereNumber('page');
        Route::get('/profile', 'profile')->name('profile');
        Route::get('/returns', 'returns')->name('returns');
        Route::get('/support', 'support')->name('support');
        Route::get('/terms', 'terms')->name('terms');
        Route::get('/testimonials', 'testimonials')->name('testimonials');
        Route::get('/track', 'track')->name('track');
        Route::get('/wallet', 'wallet')->name('wallet');
        Route::get('/warranty', 'warranty')->name('warranty');
        Route::get('/wishlist', 'wishlist')->name('wishlist');
        Route::get('/wishlist/page/{page}', 'wishlistPaginated')->name('wishlist.paginated')->whereNumber('page');
    });