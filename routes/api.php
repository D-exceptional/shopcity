<?php

declare(strict_types=1);

use App\Facades\Route;

use App\Http\Middlewares\{
    JwtMiddleware,
    RoleMiddleware,
    RateLimitMiddleware,
};

use App\Http\Controllers\Api\{
    TestController, CartController, CategoryController, CheckoutController, LinkController,
    MailController, NotificationController, OrderController, ProductController,
    ProductMediaController, StoreController, UserController, WalletController, WishlistController,
};

/** @var \App\Facades\Route Route */

// -------------------------------------------------
// TEST ROUTES
// -------------------------------------------------
Route::controller(TestController::class)
    ->prefix('/api/test')
    ->name('api.test.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/ping', 'ping')->name('ping');
        Route::get('/redis', 'redis')->name('redis');
        Route::get('/event', 'event')->name('event');
    });

// -------------------------------------------------
// CART ROUTES
// -------------------------------------------------
Route::controller(CartController::class)
    ->prefix('/api/cart')
    ->name('api.cart.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('', 'view')->name('get')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]]);
        Route::get('/count-user', 'countUser')->name('countuser')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]]);
        Route::get('/count-all', 'countAll')->name('countall')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        Route::get('/users', 'getCartUsers')->name('getusers')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        Route::post('/product/{id}/quantity/{quantity}', 'add')->name('add')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber(['id', 'quantity']);
        Route::put('/product/{id}/quantity/{quantity}', 'update')->name('update')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber(['id', 'quantity']);
        Route::put('/merge', 'merge')->name('merge')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['user']]],
            ]);
        Route::delete('/{id}', 'remove')->name('delete')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber('id');
        Route::delete('/clear', 'clear')->name('clear')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]]);
    });

// -------------------------------------------------
// CATEGORY ROUTES
// -------------------------------------------------
Route::controller(CategoryController::class)
    ->prefix('/api/category')
    ->name('api.category.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('', 'all')->name('all');
        Route::get('/group', 'group')->name('group');
        Route::get('/subcategories/{category}', 'fetch')->name('fetch')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ]);
        Route::get('/count', 'count')->name('count')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        Route::post('', 'create')->name('create')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        Route::put('/{id}', 'update')->name('update')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
        Route::delete('/{id}', 'delete')->name('delete')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
    });

// -------------------------------------------------
// CHECKOUT ROUTES
// -------------------------------------------------
Route::controller(CheckoutController::class)
    ->prefix('/api/checkout')
    ->name('api.checkout.')
    ->middleware([
        JwtMiddleware::class,
        [RoleMiddleware::class, ['role' => ['user']]],
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::post('', 'processCheckout')->name('process');
    });

// -------------------------------------------------
// LINK ROUTES
// -------------------------------------------------
Route::controller(LinkController::class)
    ->prefix('/api/link')
    ->name('api.link.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/product/{id}', 'findAll')->name('all')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]])
            ->whereNumber('id');
        Route::get('/{id}', 'findOne')->name('one')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]])
            ->whereNumber('id');
        Route::post('', 'create')->name('create')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
        Route::put('/product/{id}', 'updateAll')->name('update.all')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        Route::put('/{id}', 'updateOne')->name('update.one')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        Route::delete('/product/{id}', 'deleteAll')->name('delete.all')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]])
            ->whereNumber('id');
        Route::delete('/{id}', 'deleteOne')->name('delete.one')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]])
            ->whereNumber('id');
    });

// -------------------------------------------------
// MAIL ROUTES
// -------------------------------------------------
Route::controller(MailController::class)
    ->prefix('/api/mail')
    ->name('api.mail.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/count', 'countMessages')->name('count');
        Route::get('/inbox/{page}', 'getInbox')->name('inbox')->whereNumber('page');
        Route::get('/outbox/{page}', 'getOutbox')->name('outbox')->whereNumber('page');
        Route::get('/{id}', 'getMail')->name('get')->whereNumber('id');
        Route::post('/send', 'sendBulk')->name('send')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        Route::delete('/{id}', 'deleteMail')->name('delete')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('id');
    });

// -------------------------------------------------
// PRODUCT MEDIA ROUTES
// -------------------------------------------------
Route::controller(ProductMediaController::class)
    ->prefix('/api/media')
    ->name('api.media.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/product/{id}', 'findAll')->name('getall')->whereNumber('id');
        Route::get('/{id}', 'findOne')->name('getone')->whereNumber('id');
        Route::put('/{id}', 'update')->name('update')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        Route::delete('/product/{id}', 'deleteAll')->name('deleteall')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        Route::delete('/{id}', 'deleteOne')->name('deleteone')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        Route::delete('/bulk', 'deleteBulk')->name('deletebulk')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
    });

// -------------------------------------------------
// NOTIFICATION ROUTES
// -------------------------------------------------
Route::controller(NotificationController::class)
    ->prefix('/api/notification')
    ->name('api.notification.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('', 'fetchById')->name('fetchid')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
        Route::get('/count-all', 'countAll')->name('countall')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        Route::get('/count-user', 'countAllById')->name('countuser')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]]);
        Route::get('/count-unread', 'countUnreadById')->name('countunread')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]]);
        Route::get('/unread', 'getUnread')->name('getunread')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
        Route::post('', 'create')->name('create');
        Route::put('/mark-read', 'markAsRead')->name('markread')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]]);
    });

// -------------------------------------------------
// ORDER ROUTES
// -------------------------------------------------
Route::controller(OrderController::class)
    ->prefix('/api/order')
    ->name('api.order.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/{id}', 'getOrder')->name('getone')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber('id');
        Route::get('/page/{page}', 'getAllOrders')->name('getall')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('page');
        Route::get('/status/{status}/page/{page}', 'getOrdersByStatus')->name('status')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('page');
        Route::get('/user/page/{page}', 'getUserOrders')->name('user')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber('page');
        Route::get('/store/{id}/page/{page}', 'getStoreOrders')->name('store')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber(['id', 'page']);
        Route::get('/store/{id}/status/{status}/page/{page}', 'getStoreOrdersByStatus')->name('storestatus')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber(['id', 'page']);
        Route::get('/track/{code}', 'trackOrder')->name('track')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]]);
        Route::get('/sales-summary', 'getSalesSummary')->name('summary')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
        Route::put('/{id}/complete', 'completeOrder')->name('complete')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('id');
        Route::put('/item/{id}/status/{status}', 'updateItemStatus')->name('itemupdate')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber('id');
        Route::delete('/{id}/cancel', 'cancelOrder')->name('cancel')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber('id');
    });

// -------------------------------------------------
// PRODUCT ROUTES
// -------------------------------------------------
Route::controller(ProductController::class)
    ->prefix('/api/product')
    ->name('api.product.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('', 'findByAll')->name('all');
        // Numeric id first, so it no clash with {category} slug below
        Route::get('/{id}', 'findOne')->name('one')->whereNumber('id');
        Route::get('/{category}', 'findByCategory')->name('category')
            ->where('category', '[a-zA-Z][a-zA-Z0-9_-]*');
        Route::get('/store/{id}', 'findByStore')->name('store')
            ->whereNumber('id');
        Route::get('/store/{id}/category/{category}', 'findByStoreCategory')->name('storecategory')
            ->whereNumber('id');
        Route::get('/recent', 'findNewArrivals')->name('recent');
        Route::get('/featured', 'findFeatured')->name('featured');
        Route::get('/top-selling', 'findTopSelling')->name('topselling');
        Route::get('/price-range', 'findByPriceRange')->name('pricerange');
        Route::get('/price-min', 'findByMinPrice')->name('pricemin');
        Route::get('/price-max', 'findByMaxPrice')->name('pricemax');
        Route::get('/category/group', 'findByGroupedCategory')->name('categorygroup');
        Route::get('/search/{query}', 'findBySearch')->name('search');
        Route::get('/color/{color}', 'findByColor')->name('color');
        Route::post('/store/{id}', 'create')->name('create')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        Route::post('/{id}/review', 'addReview')->name('review')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['user']]],
            ])->whereNumber('id');
        Route::put('/{id}', 'update')->name('update')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        Route::put('/{id}/metadata', 'metadata')->name('updatemetadata')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
        Route::delete('/{id}', 'delete')->name('delete')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
    });

// -------------------------------------------------
// STORE ROUTES
// -------------------------------------------------
Route::controller(StoreController::class)
    ->prefix('/api/store')
    ->name('api.store.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/{id}', 'findOne')->name('findone')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber('id');
        Route::get('/status/{status}/page/{page}', 'findByStatus')->name('findstatus')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('page');
        Route::get('/user/{id}/page/{page}', 'findByUser')->name('finduser')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber(['id', 'page']);
        Route::get('/{id}/coupon/page/{page}', 'findCouponsByStore')->name('findcoupon')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber(['id', 'page']);
        Route::get('/{id}/coupon/status/{status}/page/{page}', 'findCouponsByStoreAndStatus')->name('findcouponstatus')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber(['id', 'page']);
        Route::get('/count', 'countStoresByStatus')->name('count')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        Route::get('/{id}/customer', 'findStoreCustomers')->name('findcustomer')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        Route::get('/{id}/coupon/{code}', 'findCoupon')->name('findonecoupon')
            ->whereNumber('id');
        Route::post('', 'createStore')->name('create')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ]);
        Route::post('/{id}/coupon', 'createCoupon')->name('createcoupon')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        Route::put('/coupon/{id}', 'updateCoupon')->name('updatecoupon')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        Route::put('/{id}', 'updateStoreDetails')->name('updatedetails')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        Route::put('/{id}/socials', 'updateStoreSocials')->name('updatesocials')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        Route::put('/{id}/avatar', 'updateStoreAvatar')->name('updateavatar')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        Route::put('/{id}/status/{status}', 'updateStoreStatus')->name('updatestatus')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('id');
        Route::delete('/{id}', 'deleteStore')->name('delete')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('id');
        Route::delete('/coupon/{id}', 'deleteSingleCoupon')->name('deletecoupon')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber('id');
        Route::delete('/{id}/coupon', 'deleteCouponByStore')->name('deleteallcoupon')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber('id');
    });

// -------------------------------------------------
// USER ROUTES
// -------------------------------------------------
Route::controller(UserController::class)
    ->prefix('/api/user')
    ->name('api.user.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/count', 'count')->name('count')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        Route::get('/role/{role}/page/{page}', 'fetch')->name('fetch')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('page');
        Route::get('/{id}/doc', 'doc')->name('doc')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
        // ------- Auth routes start ------- //
        Route::post('/register', 'register')->name('register');
        Route::post('/login', 'login')->name('login');
        Route::post('/otp', 'otp')->name('otp');
        Route::post('/logout', 'logout')->name('logout');
        // ------- Auth routes end ------- //
        Route::post('/contact', 'contact')->name('contact');
        Route::post('/subscribe', 'subscribe')->name('subscribe')
            ->middleware([
                JwtMiddleware::class,
            ]);
        Route::put('/password-reset', 'reset')->name('passwordreset');
        Route::put('/update', 'update')->name('update')
            ->middleware([
                JwtMiddleware::class,
            ]);
        Route::put('/profile', 'profile')->name('profile')
            ->middleware([
                JwtMiddleware::class,
            ]);
        Route::put('/social', 'social')->name('social')
            ->middleware([
                JwtMiddleware::class,
            ]);
        Route::put('/password-change', 'password')->name('passwordchange')
            ->middleware([
                JwtMiddleware::class,
            ]);
        Route::put('/{id}/status/{status}', 'status')->name('status')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
        Route::put('/billing', 'billing')->name('billing')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['user']]],
            ]);
        Route::delete('/unsubscribe', 'unsubscribe')->name('unsubscribe')
            ->middleware([
                JwtMiddleware::class,
            ]);
        Route::delete('/{id}', 'delete')->name('delete')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
    });

// -------------------------------------------------
// WALLET ROUTES
// -------------------------------------------------
Route::controller(WalletController::class)
    ->prefix('/api/wallet')
    ->name('api.wallet.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('/payment-reference', 'getByReference')->name('getreference');
        Route::get('/payment-user', 'getPaymentsByUser')->name('getuser')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['customer', 'vendor']]],
            ]);
        Route::get('/payment-type', 'getPaymentsByType')->name('gettype')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        Route::get('/payment-status', 'getPaymentsByStatus')->name('getstatus')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        Route::get('/payout-status', 'getPayoutsByStatus')->name('getpayouts')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        Route::post('/fund', 'createPayment')->name('createpayment')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['user']]],
            ]);
        Route::post('/payment-verify', 'verifyPayment')->name('verifypayment');
        Route::post('/fund-redeem', 'redeemFunds')->name('redeemfund')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        Route::post('/fund-request', 'requestFunds')->name('requestfund')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ]);
        Route::post('/transfer-single', 'singleTransfer')->name('singletransfer')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        Route::post('/transfer-bulk', 'bulkTransfer')->name('bulktransfer')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        Route::put('/details-update', 'updateDetails')->name('updatedetails')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ]);
    });

// -------------------------------------------------
// WISHLIST ROUTES
// -------------------------------------------------
Route::controller(WishlistController::class)
    ->prefix('/api/wishlist')
    ->name('api.wishlist.')
    ->middleware([
        JwtMiddleware::class,
        [RoleMiddleware::class, ['role' => ['user']]],
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function () {
        Route::get('', 'view')->name('view');
        Route::post('/product/{id}', 'add')->name('add')
            ->whereNumber('id');
        Route::delete('/product/{id}', 'remove')->name('remove')
            ->whereNumber('id');
        Route::put('', 'merge')->name('merge');
        Route::delete('/clear', 'clear')->name('clear');
    });