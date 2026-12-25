<?php

declare(strict_types=1);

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
$router->controller(AuthController::class)
    ->prefix('/auth')
    ->name('auth.')
    ->middleware([
        SessionMiddleware::class,
        GuestMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 10, 'guest' => 5]],
    ])
    ->group(function ($router) {
        $router->get('/user/login', 'userLogin')->name('user.login');
        $router->get('/user/register', 'userRegister')->name('user.register');
        $router->get('/admin/login', 'adminLogin')->name('admin.login');
        $router->get('/admin/verify', 'adminVerify')->name('admin.verify');
        $router->get('/admin/update', 'adminUpdate')->name('admin.update');
    });

// -------------------------------------------------
// ADMIN ROUTES
// -------------------------------------------------
$router->controller(AdminController::class)
    ->prefix('/admin')
    ->name('web.admin.')
    ->middleware([
        SessionMiddleware::class,
        [AuthMiddleware::class, ['role' => 'admin']],
        [RoleMiddleware::class, ['role' => 'admin']],
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/dashboard', 'dashboard')->name('dashboard');
        $router->get('/mail/compose', 'mailCompose')->name('mail.compose');
        $router->get('/mail/{id}', 'mailRead')->name('mail.read')->whereNumber('id');
        $router->get('/mail/outbox/page/{page}', 'mailSent')->name('mail.sent')->whereNumber('page');
        $router->get('/mail/inbox/page/{page}', 'mailBox')->name('mailbox')->whereNumber('page');
        $router->get('/notification', 'notification')->name('notification');
        $router->get('/order/status/{status}/page/{page}', 'orderList')->name('order.list')->whereNumber('page');
        $router->get('/order/{id}', 'orderView')->name('order.view')->whereNumber('id');
        $router->get('/payouts/status/{status}/page/{page}', 'payouts')->name('payouts')->whereNumber('page');
        $router->get('/products/page/{page}', 'productList')->name('product.list')->whereNumber('page');
        $router->get('/product/{id}', 'productView')->name('product.view')->whereNumber('id');
        $router->get('/profile', 'profile')->name('profile');
        $router->get('/stores/status/{status}/page/{page}', 'storeList')->name('store.list')->whereNumber('page');
        $router->get('/users/role/{role}/page/{page}', 'users')->name('users')->whereNumber('page');
    });

// -------------------------------------------------
// VENDOR ROUTES
// -------------------------------------------------
$router->controller(VendorController::class)
    ->prefix('/vendor')
    ->name('web.vendor.')
    ->middleware([
        SessionMiddleware::class,
        [AuthMiddleware::class, ['role' => 'vendor']],
        [RoleMiddleware::class, ['role' => 'vendor']],
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/dashboard', 'dashboard')->name('dashboard');
        $router->get('/mail/compose', 'mailCompose')->name('mail.compose');
        $router->get('/mail/{id}', 'mailRead')->name('mail.read')->whereNumber('id');
        $router->get('/mail/outbox/page/{page}', 'mailSent')->name('mail.sent')->whereNumber('page');
        $router->get('/mail/inbox/page/{page}', 'mailBox')->name('mailbox')->whereNumber('page');
        $router->get('/notification', 'notification')->name('notification');
        $router->get('/profile', 'profile')->name('profile');
        $router->get('/store/create', 'storeCreate')->name('store.create');
        $router->get('/stores', 'storeList')->name('store.list');
        $router->get('/wallet', 'wallet')->name('wallet');
        $router->get('/payouts', 'withdrawal')->name('withdrawal');
    });

// -------------------------------------------------
// STORE ROUTES
// -------------------------------------------------
$router->controller(StoreController::class)
    ->prefix('/store')
    ->name('web.store.')
    ->middleware([
        SessionMiddleware::class,
        [AuthMiddleware::class, ['role' => 'vendor']],
        [RoleMiddleware::class, ['role' => 'vendor']],
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/{id}/dashboard', 'dashboard')->name('dashboard')->whereNumber('id');
        $router->get('/{id}/settings', 'settings')->name('settings')->whereNumber('id');
        $router->get('/{id}/product/create', 'productCreate')->name('product.create')->whereNumber('id');
        $router->get('/{id}/products/page/{page}', 'productList')->name('product.list')->whereNumber(['id', 'page']);
        $router->get('/{id}/product/{pid}/view', 'productView')->name('product.view')->whereNumber(['id', 'pid']);
        $router->get('/{id}/orders/status/{status}/page/{page}', 'orderList')->name('orders')->whereNumber(['id', 'page']);
        $router->get('/{id}/customers/type/{type}/page/{page}', 'customers')->name('customers')->whereNumber(['id', 'page']);
        $router->get('/{id}/coupon/create', 'couponCreate')->name('coupon.create')->whereNumber('id');
        $router->get('/{id}/coupons/page/{page}', 'couponList')->name('coupon.list')->whereNumber(['id', 'page']);
    });

// -------------------------------------------------
// HOME ROUTES
// -------------------------------------------------
$router->controller(HomeController::class)
    ->name('web.public.')
    ->middleware([
        SessionMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'web', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/', 'home')->name('home');
        $router->get('/page/{page}', 'homePaginated')->name('home.paginated')->whereNumber('page');
        $router->get('/about', 'about')->name('about');
        $router->get('/brands', 'brands')->name('brands');
        $router->get('/brands/page/{page}', 'brandsPaginated')->name('brands.paginated')->whereNumber('page');
        $router->get('/cart', 'cart')->name('cart');
        $router->get('/contact', 'contact')->name('contact');
        $router->get('/delivery', 'delivery')->name('delivery');
        $router->get('/faq', 'faq')->name('faq');
        $router->get('/order/{id}', 'orderView')->name('order.view')->whereNumber('id');
        $router->get('/orders', 'orders')->name('orders');
        $router->get('/orders/page/{page}', 'ordersPaginated')->name('orders.paginated')->whereNumber('page');
        $router->get('/privacy', 'privacy')->name('privacy');
        $router->get('/product/{id}', 'productView')->name('product.view')->whereNumber('id');
        $router->get('/products/{filter}/{value}/page/{page}', 'productList')->name('product.list')->whereNumber('page');
        $router->get('/store/{id}', 'store')->name('store.view')->whereNumber('id');
        $router->get('/store/{id}/page/{page}', 'storePaginated')->name('store.view.paginated')->whereNumber(['id', 'page']);
        $router->get('/store/{id}/{filter}/{value}/page/{page}', 'productStore')->name('product.store')->whereNumber(['id', 'page']);
        $router->get('/product/{search}/search', 'productSearch')->name('product.search');
        $router->get('/product/{search}/search/page/{page}', 'productSearchPaginated')->name('product.search.paginated')->whereNumber('page');
        $router->get('/profile', 'profile')->name('profile');
        $router->get('/returns', 'returns')->name('returns');
        $router->get('/support', 'support')->name('support');
        $router->get('/terms', 'terms')->name('terms');
        $router->get('/testimonials', 'testimonials')->name('testimonials');
        $router->get('/track', 'track')->name('track');
        $router->get('/wallet', 'wallet')->name('wallet');
        $router->get('/warranty', 'warranty')->name('warranty');
        $router->get('/wishlist', 'wishlist')->name('wishlist');
        $router->get('/wishlist/page/{page}', 'wishlistPaginated')->name('wishlist.paginated')->whereNumber('page');
    });