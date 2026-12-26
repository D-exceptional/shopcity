<?php

declare(strict_types=1);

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

/** @var \App\Routing\Router $router */

// -------------------------------------------------
// TEST ROUTES
// -------------------------------------------------
$router->controller(TestController::class)
    ->prefix('/api/test')
    ->name('api.test.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/ping', 'ping')->name('ping');
        $router->get('/redis', 'redis')->name('redis');
        $router->get('/event', 'event')->name('event');
    });

// -------------------------------------------------
// CART ROUTES
// -------------------------------------------------
$router->controller(CartController::class)
    ->prefix('/api/cart')
    ->name('api.cart.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('', 'view')->name('get')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]]);
        $router->get('/count-user', 'countUser')->name('countuser')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]]);
        $router->get('/count-all', 'countAll')->name('countall')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        $router->get('/users', 'getCartUsers')->name('getusers')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        $router->post('/product/{id}/quantity/{quantity}', 'add')->name('add')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber(['id', 'quantity']);
        $router->put('/product/{id}/quantity/{quantity}', 'update')->name('update')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber(['id', 'quantity']);
        $router->put('/merge', 'merge')->name('merge')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['user']]],
            ]);
        $router->delete('/{id}', 'remove')->name('delete')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber('id');
        $router->delete('/clear', 'clear')->name('clear')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]]);
    });

// -------------------------------------------------
// CATEGORY ROUTES
// -------------------------------------------------
$router->controller(CategoryController::class)
    ->prefix('/api/category')
    ->name('api.category.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('', 'all')->name('all');
        $router->get('/group', 'group')->name('group');
        $router->get('/subcategories/{category}', 'fetch')->name('fetch')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ]);
        $router->get('/count', 'count')->name('count')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        $router->post('', 'create')->name('create')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        $router->put('/{id}', 'update')->name('update')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
        $router->delete('/{id}', 'delete')->name('delete')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
    });

// -------------------------------------------------
// CHECKOUT ROUTES
// -------------------------------------------------
$router->controller(CheckoutController::class)
    ->prefix('/api/checkout')
    ->name('api.checkout.')
    ->middleware([
        JwtMiddleware::class,
        [RoleMiddleware::class, ['role' => ['user']]],
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->post('', 'processCheckout')->name('process');
    });

// -------------------------------------------------
// LINK ROUTES
// -------------------------------------------------
$router->controller(LinkController::class)
    ->prefix('/api/link')
    ->name('api.link.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/product/{id}', 'findAll')->name('all')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]])
            ->whereNumber('id');
        $router->get('/{id}', 'findOne')->name('one')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]])
            ->whereNumber('id');
        $router->post('', 'create')->name('create')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
        $router->put('/product/{id}', 'updateAll')->name('update.all')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        $router->put('/{id}', 'updateOne')->name('update.one')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        $router->delete('/product/{id}', 'deleteAll')->name('delete.all')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]])
            ->whereNumber('id');
        $router->delete('/{id}', 'deleteOne')->name('delete.one')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]])
            ->whereNumber('id');
    });

// -------------------------------------------------
// MAIL ROUTES
// -------------------------------------------------
$router->controller(MailController::class)
    ->prefix('/api/mail')
    ->name('api.mail.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/count', 'countMessages')->name('count');
        $router->get('/inbox/{page}', 'getInbox')->name('inbox')->whereNumber('page');
        $router->get('/outbox/{page}', 'getOutbox')->name('outbox')->whereNumber('page');
        $router->get('/{id}', 'getMail')->name('get')->whereNumber('id');
        $router->post('/send', 'sendBulk')->name('send')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        $router->delete('/{id}', 'deleteMail')->name('delete')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('id');
    });

// -------------------------------------------------
// PRODUCT MEDIA ROUTES
// -------------------------------------------------
$router->controller(ProductMediaController::class)
    ->prefix('/api/media')
    ->name('api.media.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/product/{id}', 'findAll')->name('getall')->whereNumber('id');
        $router->get('/{id}', 'findOne')->name('getone')->whereNumber('id');
        $router->put('/{id}', 'update')->name('update')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        $router->delete('/product/{id}', 'deleteAll')->name('deleteall')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        $router->delete('/{id}', 'deleteOne')->name('deleteone')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        $router->delete('/bulk', 'deleteBulk')->name('deletebulk')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
    });

// -------------------------------------------------
// NOTIFICATION ROUTES
// -------------------------------------------------
$router->controller(NotificationController::class)
    ->prefix('/api/notification')
    ->name('api.notification.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('', 'fetchById')->name('fetchid')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
        $router->get('/count-all', 'countAll')->name('countall')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        $router->get('/count-user', 'countAllById')->name('countuser')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]]);
        $router->get('/count-unread', 'countUnreadById')->name('countunread')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]]);
        $router->get('/unread', 'getUnread')->name('getunread')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
        $router->post('', 'create')->name('create');
        $router->put('/mark-read', 'markAsRead')->name('markread')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin', 'vendor']]]]);
    });

// -------------------------------------------------
// ORDER ROUTES
// -------------------------------------------------
$router->controller(OrderController::class)
    ->prefix('/api/order')
    ->name('api.order.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/{id}', 'getOrder')->name('getone')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber('id');
        $router->get('/page/{page}', 'getAllOrders')->name('getall')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('page');
        $router->get('/status/{status}/page/{page}', 'getOrdersByStatus')->name('status')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('page');
        $router->get('/user/page/{page}', 'getUserOrders')->name('user')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber('page');
        $router->get('/store/{id}/page/{page}', 'getStoreOrders')->name('store')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber(['id', 'page']);
        $router->get('/store/{id}/status/{status}/page/{page}', 'getStoreOrdersByStatus')->name('storestatus')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber(['id', 'page']);
        $router->get('/track/{code}', 'trackOrder')->name('track')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]]);
        $router->get('/sales-summary', 'getSalesSummary')->name('summary')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ]);
        $router->put('/{id}/complete', 'completeOrder')->name('complete')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('id');
        $router->put('/item/{id}/status/{status}', 'updateItemStatus')->name('itemupdate')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber('id');
        $router->delete('/{id}/cancel', 'cancelOrder')->name('cancel')
            ->middleware([[RoleMiddleware::class, ['role' => ['user']]]])
            ->whereNumber('id');
    });

// -------------------------------------------------
// PRODUCT ROUTES
// -------------------------------------------------
$router->controller(ProductController::class)
    ->prefix('/api/product')
    ->name('api.product.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('', 'findByAll')->name('all');
        // Numeric id first, so it no clash with {category} slug below
        $router->get('/{id}', 'findOne')->name('one')->whereNumber('id');
        $router->get('/{category}', 'findByCategory')->name('category')
            ->where('category', '[a-zA-Z][a-zA-Z0-9_-]*');
        $router->get('/store/{id}', 'findByStore')->name('store')
            ->whereNumber('id');
        $router->get('/store/{id}/category/{category}', 'findByStoreCategory')->name('storecategory')
            ->whereNumber('id');
        $router->get('/recent', 'findNewArrivals')->name('recent');
        $router->get('/featured', 'findFeatured')->name('featured');
        $router->get('/top-selling', 'findTopSelling')->name('topselling');
        $router->get('/price-range', 'findByPriceRange')->name('pricerange');
        $router->get('/price-min', 'findByMinPrice')->name('pricemin');
        $router->get('/price-max', 'findByMaxPrice')->name('pricemax');
        $router->get('/category/group', 'findByGroupedCategory')->name('categorygroup');
        $router->get('/search/{query}', 'findBySearch')->name('search');
        $router->get('/color/{color}', 'findByColor')->name('color');
        $router->post('/store/{id}', 'create')->name('create')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        $router->post('/{id}/review', 'addReview')->name('review')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['user']]],
            ])->whereNumber('id');
        $router->put('/{id}', 'update')->name('update')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
        $router->put('/{id}/metadata', 'metadata')->name('updatemetadata')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
        $router->delete('/{id}', 'delete')->name('delete')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin', 'vendor']]],
            ])->whereNumber('id');
    });

// -------------------------------------------------
// STORE ROUTES
// -------------------------------------------------
$router->controller(StoreController::class)
    ->prefix('/api/store')
    ->name('api.store.')
    ->middleware([
        JwtMiddleware::class,
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/{id}', 'findOne')->name('findone')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber('id');
        $router->get('/status/{status}/page/{page}', 'findByStatus')->name('findstatus')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('page');
        $router->get('/user/{id}/page/{page}', 'findByUser')->name('finduser')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber(['id', 'page']);
        $router->get('/{id}/coupon/page/{page}', 'findCouponsByStore')->name('findcoupon')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber(['id', 'page']);
        $router->get('/{id}/coupon/status/{status}/page/{page}', 'findCouponsByStoreAndStatus')->name('findcouponstatus')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber(['id', 'page']);
        $router->get('/count', 'countStoresByStatus')->name('count')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]]);
        $router->get('/{id}/customer', 'findStoreCustomers')->name('findcustomer')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        $router->get('/{id}/coupon/{code}', 'findCoupon')->name('findonecoupon')
            ->whereNumber('id');
        $router->post('', 'createStore')->name('create')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ]);
        $router->post('/{id}/coupon', 'createCoupon')->name('createcoupon')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        $router->put('/coupon/{id}', 'updateCoupon')->name('updatecoupon')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        $router->put('/{id}', 'updateStoreDetails')->name('updatedetails')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        $router->put('/{id}/socials', 'updateStoreSocials')->name('updatesocials')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        $router->put('/{id}/avatar', 'updateStoreAvatar')->name('updateavatar')
            ->middleware([
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ])->whereNumber('id');
        $router->put('/{id}/status/{status}', 'updateStoreStatus')->name('updatestatus')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('id');
        $router->delete('/{id}', 'deleteStore')->name('delete')
            ->middleware([[RoleMiddleware::class, ['role' => ['admin']]]])
            ->whereNumber('id');
        $router->delete('/coupon/{id}', 'deleteSingleCoupon')->name('deletecoupon')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber('id');
        $router->delete('/{id}/coupon', 'deleteCouponByStore')->name('deleteallcoupon')
            ->middleware([[RoleMiddleware::class, ['role' => ['vendor']]]])
            ->whereNumber('id');
    });

// -------------------------------------------------
// USER ROUTES
// -------------------------------------------------
$router->controller(UserController::class)
    ->prefix('/api/user')
    ->name('api.user.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/count', 'count')->name('count')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        $router->get('/role/{role}/page/{page}', 'fetch')->name('fetch')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('page');
        $router->get('/{id}/doc', 'doc')->name('doc')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
        // ------- Auth routes start ------- //
        $router->post('/register', 'register')->name('register');
        $router->post('/login', 'login')->name('login');
        $router->post('/otp', 'otp')->name('otp');
        $router->post('/logout', 'logout')->name('logout');
        // ------- Auth routes end ------- //
        $router->post('/contact', 'contact')->name('contact');
        $router->post('/subscribe', 'subscribe')->name('subscribe')
            ->middleware([
                JwtMiddleware::class,
            ]);
        $router->put('/password-reset', 'reset')->name('passwordreset');
        $router->put('/update', 'update')->name('update')
            ->middleware([
                JwtMiddleware::class,
            ]);
        $router->put('/profile', 'profile')->name('profile')
            ->middleware([
                JwtMiddleware::class,
            ]);
        $router->put('/social', 'social')->name('social')
            ->middleware([
                JwtMiddleware::class,
            ]);
        $router->put('/password-change', 'password')->name('passwordchange')
            ->middleware([
                JwtMiddleware::class,
            ]);
        $router->put('/{id}/status/{status}', 'status')->name('status')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
        $router->put('/billing', 'billing')->name('billing')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['user']]],
            ]);
        $router->delete('/unsubscribe', 'unsubscribe')->name('unsubscribe')
            ->middleware([
                JwtMiddleware::class,
            ]);
        $router->delete('/{id}', 'delete')->name('delete')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ])->whereNumber('id');
    });

// -------------------------------------------------
// WALLET ROUTES
// -------------------------------------------------
$router->controller(WalletController::class)
    ->prefix('/api/wallet')
    ->name('api.wallet.')
    ->middleware([
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('/payment-reference', 'getByReference')->name('getreference');
        $router->get('/payment-user', 'getPaymentsByUser')->name('getuser')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['customer', 'vendor']]],
            ]);
        $router->get('/payment-type', 'getPaymentsByType')->name('gettype')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        $router->get('/payment-status', 'getPaymentsByStatus')->name('getstatus')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        $router->get('/payout-status', 'getPayoutsByStatus')->name('getpayouts')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        $router->post('/fund', 'createPayment')->name('createpayment')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['user']]],
            ]);
        $router->post('/payment-verify', 'verifyPayment')->name('verifypayment');
        $router->post('/fund-redeem', 'redeemFunds')->name('redeemfund')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        $router->post('/fund-request', 'requestFunds')->name('requestfund')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ]);
        $router->post('/transfer-single', 'singleTransfer')->name('singletransfer')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        $router->post('/transfer-bulk', 'bulkTransfer')->name('bulktransfer')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['admin']]],
            ]);
        $router->put('/details-update', 'updateDetails')->name('updatedetails')
            ->middleware([
                JwtMiddleware::class,
                [RoleMiddleware::class, ['role' => ['vendor']]],
            ]);
    });

// -------------------------------------------------
// WISHLIST ROUTES
// -------------------------------------------------
$router->controller(WishlistController::class)
    ->prefix('/api/wishlist')
    ->name('api.wishlist.')
    ->middleware([
        JwtMiddleware::class,
        [RoleMiddleware::class, ['role' => ['user']]],
        [RateLimitMiddleware::class, ['scope' => 'api', 'user' => 60, 'guest' => 20]],
    ])
    ->group(function ($router) {
        $router->get('', 'view')->name('view');
        $router->post('/product/{id}', 'add')->name('add')
            ->whereNumber('id');
        $router->delete('/product/{id}', 'remove')->name('remove')
            ->whereNumber('id');
        $router->put('', 'merge')->name('merge');
        $router->delete('/clear', 'clear')->name('clear');
    });