<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seller\ListingController as SellerListingController;
use App\Http\Controllers\Seller\ReportController as SellerReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WishlistController;
use App\Models\Listing;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AgriMarket – unified routes (Customer interface + Administrator interface)
|--------------------------------------------------------------------------
| Customer routes keep their original URLs and names (landing, home, products,
| wishlist, settings.*, seller.* ...). Administrator routes live under /admin
| and are named admin.* (admin.dashboard, admin.users, ...).
|
| Pages are Blade views. Authentication ("auth") and authorization ("admin")
| are separate middleware. "cache.headers" stops the browser from showing a
| protected page from its cache after logout.
*/

$signedIn = ['auth', 'cache.headers:no_store;private'];
$adminOnly = ['auth', 'admin', 'cache.headers:no_store;private'];

/*
|--------------------------------------------------------------------------
| Customer interface
|--------------------------------------------------------------------------
*/

// ---- Public pages (top navbar) -------------------------------------------
Route::view('/', 'pages.landing')->name('landing');
Route::view('/about', 'pages.about')->name('about');
Route::get('/products', [ProductController::class, 'index'])->name('products');
Route::get('/products/{listing}', [ProductController::class, 'show'])->whereNumber('listing')->name('products.show');

// ---- Authentication (shared by customers and administrators) -------------
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::view('/signup', 'auth.signup')->name('signup');
    Route::post('/signup', [RegisteredUserController::class, 'store'])->name('signup.store');

    // Forgot password (Laravel password broker; e-mail goes through the configured mailer)
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

// Terms & Policy (linked from the sign-up form)
Route::view('/terms', 'pages.terms')->name('terms');

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ---- Signed-in pages (sidebar layout) ------------------------------------
Route::middleware($signedIn)->group(function () {
    Route::view('/home', 'app.home')->name('home');
    Route::view('/search', 'app.search')->name('search');

    // Notifications and messages. Ownership is checked in the controllers.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}', [NotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->whereUuid('notification')->name('notifications.destroy');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages');
    Route::get('/messages/{user}', [MessageController::class, 'show'])->whereNumber('user')->name('messages.show');
    Route::post('/messages/{user}', [MessageController::class, 'store'])->whereNumber('user')->middleware('throttle:30,1')->name('messages.store');
    Route::get('/messages/{user}/updates', [MessageController::class, 'updates'])->whereNumber('user')->name('messages.updates');

    // Wishlist (also the cart) and checkout. Item ownership is checked in the controller.
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
    Route::post('/wishlist/{listing}', [WishlistController::class, 'store'])->whereNumber('listing')->name('wishlist.store');
    Route::patch('/wishlist/items/{item}', [WishlistController::class, 'update'])->whereNumber('item')->name('wishlist.update');
    Route::delete('/wishlist/items/{item}', [WishlistController::class, 'destroy'])->whereNumber('item')->name('wishlist.destroy');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::redirect('/', '/settings/account');
        Route::view('/account', 'settings.account')->name('account');
        Route::view('/security', 'settings.security')->name('security');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile');
        Route::put('/contact', [ProfileController::class, 'contact'])->name('contact');
        Route::post('/avatar', [ProfileController::class, 'avatar'])->name('avatar');
        Route::put('/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('password');
    });

    // A customer sees and cancels only their own orders (ownership is checked in the controller).
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');

    // A customer sees only their own transactions and receipts (checked by TransactionPolicy).
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->whereNumber('transaction')->name('transactions.show');

    Route::prefix('seller')->name('seller.')->group(function () {
        Route::redirect('/', '/seller/listings');
        // Reports only ever read the signed-in seller's own data (see SellerReports).
        Route::get('/reports', [SellerReportController::class, 'index'])->name('reports');
        Route::get('/reports/listings/{listing}', [SellerReportController::class, 'listing'])->whereNumber('listing')->name('reports.listing');
        Route::get('/reports/export/{report}', [SellerReportController::class, 'export'])
            ->whereIn('report', ['orders', 'listings'])
            ->middleware('throttle:20,1')
            ->name('reports.export');

        Route::get('/listings', [SellerListingController::class, 'index'])->name('listings');
        Route::view('/listings/new', 'seller.choose-type')->name('choose-type');
        Route::get('/listings/new/{type}', [SellerListingController::class, 'create'])
            ->whereIn('type', array_keys(Listing::TYPES))
            ->name('create');
        Route::post('/listings/new/{type}', [SellerListingController::class, 'store'])
            ->whereIn('type', array_keys(Listing::TYPES))
            ->name('store');
        Route::patch('/listings/{listing}/sold', [SellerListingController::class, 'markSold'])
            ->whereNumber('listing')
            ->name('sold');
        Route::patch('/listings/{listing}/relist', [SellerListingController::class, 'relist'])->whereNumber('listing')->name('relist');
        Route::get('/listings/{listing}/edit', [SellerListingController::class, 'edit'])->whereNumber('listing')->name('edit');
        Route::put('/listings/{listing}', [SellerListingController::class, 'update'])->whereNumber('listing')->name('update');
        Route::delete('/listings/{listing}', [SellerListingController::class, 'destroy'])->whereNumber('listing')->name('destroy');
    });
});

/*
|--------------------------------------------------------------------------
| Administrator interface  (/admin/*, route names admin.*)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () use ($adminOnly) {
    // Administrator sign-in page: the shared login view and the shared login handler.
    Route::view('/login', 'auth.login')->middleware('guest')->name('login');

    Route::middleware($adminOnly)->group(function () {
        Route::redirect('/', '/admin/dashboard');
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');

        // Users
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users');
        Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create');
        Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [Admin\UserController::class, 'show'])->whereNumber('user')->name('users.show');
        Route::get('/users/{user}/edit', [Admin\UserController::class, 'edit'])->whereNumber('user')->name('users.edit');
        Route::put('/users/{user}', [Admin\UserController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');

        // Produce, Livestock and Service Providers share one controller. The type is a
        // route default, so it comes from the URL and never from submitted form data.
        foreach ([
            'produce' => ['produce', Listing::TYPE_PRODUCE],
            'livestock' => ['livestock', Listing::TYPE_LIVESTOCK],
            'service-providers' => ['service-providers', Listing::TYPE_SERVICE],
        ] as $path => [$name, $type]) {
            $c = Admin\ListingController::class;
            Route::get("/$path", [$c, 'index'])->defaults('type', $type)->name($name);
            Route::get("/$path/create", [$c, 'create'])->defaults('type', $type)->name("$name.create");
            Route::post("/$path", [$c, 'store'])->defaults('type', $type)->name("$name.store");
            Route::get("/$path/{listing}", [$c, 'show'])->whereNumber('listing')->defaults('type', $type)->name("$name.show");
            Route::get("/$path/{listing}/edit", [$c, 'edit'])->whereNumber('listing')->defaults('type', $type)->name("$name.edit");
            Route::put("/$path/{listing}", [$c, 'update'])->whereNumber('listing')->defaults('type', $type)->name("$name.update");
            Route::delete("/$path/{listing}", [$c, 'destroy'])->whereNumber('listing')->defaults('type', $type)->name("$name.destroy");
        }

        // Categories
        Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories');
        Route::get('/categories/create', [Admin\CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [Admin\CategoryController::class, 'edit'])->whereNumber('category')->name('categories.edit');
        Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
        Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->whereNumber('category')->name('categories.destroy');

        // Orders: read and change status only (no create, edit or delete).
        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders');
        Route::get('/orders/{order}', [Admin\OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::patch('/orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->whereNumber('order')->name('orders.status');

        // Transactions: read and change payment status only (created by checkout, never deleted).
        Route::get('/transactions', [Admin\TransactionController::class, 'index'])->name('transactions');
        Route::get('/transactions/{transaction}', [Admin\TransactionController::class, 'show'])->whereNumber('transaction')->name('transactions.show');
        Route::patch('/transactions/{transaction}/status', [Admin\TransactionController::class, 'updateStatus'])->whereNumber('transaction')->name('transactions.status');

        Route::prefix('settings')->name('settings.')->group(function () {
            Route::redirect('/', '/admin/settings/account');
            Route::view('/account', 'admin.settings.account')->name('account');
            Route::view('/security', 'admin.settings.security')->name('security');
            Route::put('/profile', [ProfileController::class, 'update'])->name('profile');
            Route::put('/contact', [ProfileController::class, 'contact'])->name('contact');
            Route::post('/avatar', [ProfileController::class, 'avatar'])->name('avatar');
            Route::put('/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('password');
        });
    });
});
