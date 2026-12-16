<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\HotelGuestServiceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Restaurant;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::middleware('locale')->group(function () {
    Route::get('/', [PublicController::class, 'landing'])->name('home');
    Route::view('/demo', 'public.demo')->name('demo');
    Route::post('/demo-request', [PublicController::class, 'storeDemoRequest'])->middleware('throttle:5,1')->name('demo-requests.store');
    Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');
});
Route::get('/index.md', fn () => app(\App\Http\Controllers\AgentDiscoveryController::class)->markdown())->name('agent.markdown');
Route::get('/llms.txt', [\App\Http\Controllers\AgentDiscoveryController::class, 'llms'])->name('agent.llms');
foreach (['about','contact','terms','privacy'] as $publicPage) {
    Route::get('/'.$publicPage, [\App\Http\Controllers\AgentDiscoveryController::class, 'page'])->defaults('page',$publicPage)->name('public.'.$publicPage);
}
Route::get('/.well-known/mcp/server-card.json', [\App\Http\Controllers\AgentDiscoveryController::class, 'card'])->name('agent.card');
Route::match(['get','post','delete'], '/mcp', [\App\Http\Controllers\AgentDiscoveryController::class, 'mcp'])->middleware('throttle:60,1')->name('agent.mcp');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::get('/qr/card-background/{id}', [Restaurant\TableController::class, 'background'])->whereUuid('id')->name('qr.card-background');

// Readiness complements /up by checking whether the database can answer a query.
Route::get('/ready', function () {
    $readinessCache = \Illuminate\Support\Facades\Cache::store('file');
    $readinessKey = 'zemtab:readiness:database';
    $cached = $readinessCache->get($readinessKey);
    if (is_array($cached) && isset($cached['status'], $cached['checked_at'])) {
        return response()->json($cached)->header('Cache-Control', 'no-store')->header('X-Readiness-Cache', 'hit');
    }

    try {
        \Illuminate\Support\Facades\DB::select('SELECT 1');
        $result = ['status' => 'ok', 'checked_at' => now()->toIso8601String()];
        $readinessCache->put($readinessKey, $result, now()->addSeconds(15));
        return response()->json($result)->header('Cache-Control', 'no-store')->header('X-Readiness-Cache', 'miss');
    } catch (\Throwable $exception) {
        report($exception);
        $result = ['status' => 'unavailable', 'checked_at' => now()->toIso8601String()];
        // Cache failures briefly so an outage monitor cannot open a new
        // database connection on every retry while MySQL is unavailable.
        $readinessCache->put($readinessKey, $result, now()->addSeconds(5));
        return response()->json($result, 503)->header('Cache-Control', 'no-store')->header('X-Readiness-Cache', 'miss');
    }
})->middleware('throttle:60,1')->name('ready');

// SetupController enforces admin access for normal/prod operation, while
// allowing one-time bootstrap only for an empty staging database.
Route::get('/setup', [SetupController::class, 'show'])
    ->middleware('throttle:20,1')
    ->name('setup.show');
Route::post('/setup/run', [SetupController::class, 'run'])
    ->middleware('throttle:5,1')
    ->name('setup.run');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// A session-bound, short-lived signed URL lets an open Work Board check its
// file-backed revision without running the database-backed auth provider on
// every background poll. Full snapshots still use the database after a write.
Route::get('/restaurant/orders/poll/{restaurantId}', [Restaurant\DashboardController::class, 'poll'])
    ->middleware(['signed', 'throttle:300,1', 'locale'])
    ->whereNumber('restaurantId')
    ->name('restaurant.orders.poll');

// Prepared QR print files live outside the public webroot and are served from
// disk through a time-limited signed URL, without loading auth or MySQL.
Route::get('/qr-print/{restaurantId}/{token}', [Restaurant\TableController::class, 'servePreparedPack'])
    ->middleware(['signed', 'throttle:30,1'])
    ->whereNumber('restaurantId')
    ->where('token', '[A-Za-z0-9]{48}')
    ->name('qr.print');

// Short-lived signed build links serve snapshot-backed QR pages without
// repeating database-backed session authentication for each page.
Route::get('/qr-setup-pack/{restaurantId}/{token}/{page}', [Restaurant\TableController::class, 'setupPackBatch'])
    ->middleware('signed')
    ->whereNumber('restaurantId')
    ->where('token', '[A-Za-z0-9]{48}')
    ->whereNumber('page')
    ->name('qr.setup-pack.batch');

Route::get('/r/{restaurant_slug}/table/{table_number}', [MenuController::class, 'show'])
    ->middleware(['locale', 'throttle:300,1'])
    ->name('menu.show');
Route::get('/r/{restaurant_slug}/menu', [MenuController::class, 'catalog'])
    ->middleware(['locale', 'throttle:300,1'])->name('menu.catalog');
Route::prefix('/r/{slug}/room/{number}/services')->middleware('locale')->name('hotel.guest.')->group(function () {
    Route::get('/', [HotelGuestServiceController::class, 'show'])->middleware('throttle:120,1')->name('show');
    Route::post('/unlock', [HotelGuestServiceController::class, 'unlock'])->middleware('throttle:5,1')->name('unlock');
    Route::post('/requests', [HotelGuestServiceController::class, 'submit'])->middleware('throttle:8,1')->name('submit');
    Route::post('/requests/{id}/quote', [HotelGuestServiceController::class, 'answerQuote'])->middleware('throttle:8,1')->name('quote');
    Route::post('/preference', [HotelGuestServiceController::class, 'preference'])->middleware('throttle:15,1')->name('preference');
});
Route::post('/r/{restaurant_slug}/table/{table_number}/orders', [OrderController::class, 'store'])->middleware(['locale', 'throttle:30,1'])->name('orders.store');
Route::patch('/r/{restaurant_slug}/table/{table_number}/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
Route::post('/r/{restaurant_slug}/table/{table_number}/service-requests', [ServiceRequestController::class, 'store'])->middleware(['locale', 'throttle:30,1'])->name('service-requests.store');
Route::get('/r/{restaurant_slug}/table/{table_number}/orders/{order}/status', [MenuController::class, 'orderStatus'])
    ->whereNumber('order')->middleware('throttle:120,1')->name('menu.order-status');
Route::get('/r/{restaurant_slug}/table/{table_number}/confirmation', [MenuController::class, 'confirmation'])->middleware('locale')->name('menu.confirmation');

Route::middleware(['auth', 'role:restaurant_owner,staff', 'locale'])->prefix('restaurant')->name('restaurant.')->group(function () {
    Route::get('/access-required', [Restaurant\AccessController::class, 'show'])->name('access-required');

    // Profile selection (after login, before dashboard)
    Route::get('/profile-select', [AuthController::class, 'showProfileSelect'])->name('profile-select');
    Route::post('/profile-login', [AuthController::class, 'profileLogin'])->middleware('throttle:10,1')->name('profile-login');

    Route::middleware(['restaurant.access', 'profile.selected'])->group(function () {
        Route::post('/staff/live/auth', [\App\Support\StaffLive::class, 'authorize'])->middleware('throttle:60,1')->name('staff.live');
        Route::get('/dashboard', [Restaurant\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/analytics', [Restaurant\DashboardController::class, 'analytics'])->name('analytics');
        Route::post('/settings/guest-services/custom/{key?}', [HotelGuestServiceController::class, 'saveCustomService'])->name('hotel-services.custom');
        Route::patch('/settings/guest-services', [HotelGuestServiceController::class, 'managerSettings'])->name('hotel-services.settings');
        Route::get('/guest-services/rooms/{roomId}/qr/{service}', [HotelGuestServiceController::class, 'printQr'])->name('hotel-services.qr');
        Route::get('/guest-services', [HotelGuestServiceController::class, 'board'])->name('hotel-services');
        Route::post('/guest-services/rooms/{roomId}', [HotelGuestServiceController::class, 'manageRoom'])->name('hotel-services.room');
        Route::patch('/guest-services/requests/{id}', [HotelGuestServiceController::class, 'updateRequest'])->name('hotel-services.request');
        Route::patch('/guest-services/staff/{profileId}', [HotelGuestServiceController::class, 'department'])->name('hotel-services.department');
        Route::get('/orders', [Restaurant\DashboardController::class, 'orders'])->name('orders.index');
        Route::post('/orders/manual', [Restaurant\DashboardController::class, 'storeManualOrder'])->name('orders.manual.store');
        Route::patch('/orders/{order}/confirm', [Restaurant\DashboardController::class, 'confirmOrder'])->name('orders.confirm');
        Route::patch('/orders/{order}/credit-paid', [Restaurant\DashboardController::class, 'markCreditPaid'])->name('orders.credit-paid');
        Route::patch('/orders/{order}', [Restaurant\DashboardController::class, 'updateOrder'])->name('orders.update');
        Route::patch('/menu-items/reorder', [Restaurant\MenuItemController::class, 'reorder'])->name('menu-items.reorder');
        Route::patch('/menu-items/{menu_item}/availability', [Restaurant\MenuItemController::class, 'toggleAvailability'])->name('menu-items.availability');
        Route::patch('/menu-items/{menu_item}/remove-photo', [Restaurant\MenuItemController::class, 'removePhoto'])->name('menu-items.remove-photo');
        Route::resource('/menu-items', Restaurant\MenuItemController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('/menus', Restaurant\MenuController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('/categories', Restaurant\CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/tables/{table}/qr', [Restaurant\TableController::class, 'qr'])->name('tables.qr');
        Route::get('/menu-qr', [Restaurant\TableController::class, 'menuQr'])->name('tables.menu-qr');
        Route::get('/tables/qr/setup-pack', [Restaurant\TableController::class, 'setupPack'])->name('tables.setup-pack');
        Route::post('/tables/qr/setup-pack/publish', [Restaurant\TableController::class, 'publishSetupPack'])->middleware('throttle:5,1')->name('tables.setup-pack.publish');
        // Accept a native POST so multipart logo uploads are parsed reliably;
        // PATCH remains supported for older clients/bookmarked forms.
        Route::match(['post', 'patch'], '/tables/qr/design', [Restaurant\TableController::class, 'saveDesign'])->name('tables.design');
        Route::get('/tables/qr/design', fn () => redirect()->route('restaurant.tables.index'))->name('tables.design.open');
        Route::get('/tables', [Restaurant\TableController::class, 'index'])->middleware('cache.headers:no_store')->name('tables.index');
        Route::resource('/tables', Restaurant\TableController::class)->only(['store', 'update', 'destroy']);
        Route::get('/service-requests', [Restaurant\ServiceRequestController::class, 'index'])->name('service-requests.index');
        Route::patch('/service-requests/{serviceRequest}', [Restaurant\ServiceRequestController::class, 'update'])->name('service-requests.update');
        Route::get('/reviews', [\App\Http\Controllers\ReviewController::class,'index'])->name('reviews.index');
        Route::get('/settings', [Restaurant\SettingsController::class, 'edit'])->name('settings.edit');
        Route::patch('/settings', [Restaurant\SettingsController::class, 'update'])->name('settings.update');

        // Cashier reports (owner/manager only)
        Route::get('/cashier-reports', [Restaurant\CashierReportController::class, 'index'])->name('cashier-reports');

        // Delivery orders (owner/manager only)
        Route::get('/delivery', [Restaurant\DeliveryOrderController::class, 'index'])->name('delivery.index');
        Route::post('/delivery', [Restaurant\DeliveryOrderController::class, 'store'])->name('delivery.store');

        // Staff profile management (owner/manager only)
        Route::get('/staff-profiles', [Restaurant\StaffProfileController::class, 'index'])->name('staff-profiles.index');
        Route::get('/staff-profiles/{staffProfile}', [Restaurant\StaffProfileController::class, 'show'])->name('staff-profiles.show');
        Route::post('/staff-profiles', [Restaurant\StaffProfileController::class, 'store'])->name('staff-profiles.store');
        Route::patch('/staff-profiles/{staffProfile}', [Restaurant\StaffProfileController::class, 'update'])->name('staff-profiles.update');
        Route::delete('/staff-profiles/{staffProfile}', [Restaurant\StaffProfileController::class, 'destroy'])->name('staff-profiles.destroy');
    });
});

Route::middleware(['auth', 'role:admin', 'locale'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::patch('/restaurants/{restaurant}/guest-services', [HotelGuestServiceController::class, 'settings'])->name('restaurants.guest-services');
    Route::get('/database', [Admin\DashboardController::class, 'database'])->name('database');
    Route::get('/database/health', [Admin\DashboardController::class, 'databaseHealth'])->middleware('throttle:10,1')->name('database.health');
    Route::post('/database/complete-test', [Admin\CompleteReleaseTestController::class, 'start'])->middleware('throttle:1,5')->name('database.complete-test.start');
    Route::get('/database/complete-test/{runId}', [Admin\CompleteReleaseTestController::class, 'status'])->middleware('throttle:60,1')->name('database.complete-test.status');
    Route::post('/database/full-scan', [Admin\ReleaseScanController::class, 'run'])->middleware('throttle:1,5')->name('database.full-scan');
    Route::get('/database/workboard-reset/preview', [Admin\WorkboardResetController::class, 'preview'])->middleware('throttle:10,1')->name('database.workboard-reset.preview');
    Route::post('/database/workboard-reset', [Admin\WorkboardResetController::class, 'reset'])->middleware('throttle:1,5')->name('database.workboard-reset');
    Route::post('/setup-run', [SetupController::class, 'run'])->name('setup.run');
    Route::post('/review-import', [Admin\ReviewImportController::class, 'store'])->name('review-import.store');
    Route::post('/information-import', [Admin\InformationImportController::class, 'store'])->name('information-import.store');
    Route::post('/menu-import', [Admin\MenuImportController::class, 'store'])->name('menu-import.store');
    Route::get('/location-import/template', [Admin\LocationImportController::class, 'template'])->name('location-import.template');
    Route::post('/location-import', [Admin\LocationImportController::class, 'store'])->name('location-import.store');
    Route::patch('/restaurants/{restaurant}/password', [Admin\RestaurantController::class, 'updatePassword'])->name('restaurants.password.update');
    Route::post('/restaurants/{restaurant}/logins', [Admin\RestaurantController::class, 'saveLogin'])->name('restaurants.logins.store');
    Route::patch('/restaurants/{restaurant}/logins/{user}', [Admin\RestaurantController::class, 'saveLogin'])->name('restaurants.logins.update');
    Route::post('/restaurants/{restaurant}/staff-profiles', [Admin\StaffProfileController::class, 'store'])->name('restaurants.staff-profiles.store');
    Route::patch('/restaurants/{restaurant}/staff-profiles/{staffProfile}', [Admin\StaffProfileController::class, 'update'])->name('restaurants.staff-profiles.update');
    Route::delete('/restaurants/{restaurant}/staff-profiles/{staffProfile}', [Admin\StaffProfileController::class, 'destroy'])->name('restaurants.staff-profiles.destroy');
    Route::resource('/restaurants', Admin\RestaurantController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::resource('/users', Admin\UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/demo-requests', [Admin\DemoRequestController::class, 'index'])->name('demo-requests.index');
    Route::patch('/demo-requests/{demoRequest}', [Admin\DemoRequestController::class, 'update'])->name('demo-requests.update');
    Route::resource('/subscriptions', Admin\SubscriptionController::class)->only(['store', 'update']);
    Route::get('/billing', [Admin\PaymentController::class, 'index'])->name('billing.index');
    Route::get('/subscriptions', fn () => redirect()->route('admin.billing.index'))->name('subscriptions.index');
    Route::get('/payments', fn () => redirect()->route('admin.billing.index'))->name('payments.index');
    Route::post('/payments/{subscription}/mark-paid', [Admin\PaymentController::class, 'markPaid'])->name('payments.mark-paid');
    Route::get('/payment-settings', [Admin\PaymentController::class, 'settings'])->name('payment-settings.index');
    Route::post('/payment-settings', [Admin\PaymentController::class, 'saveSettings'])->name('payment-settings.save');
});

Route::post('/release-test/callback/{runId}', [Admin\CompleteReleaseTestController::class, 'callback'])
    ->middleware('throttle:120,1')
    ->name('release-test.callback');

Route::get('/release-test/next', [Admin\CompleteReleaseTestController::class, 'nextFallback'])
    ->middleware('throttle:30,1')
    ->name('release-test.next');

Route::get('/r/{restaurant_slug}/review', [\App\Http\Controllers\ReviewController::class,'show'])->middleware(['locale','throttle:120,1'])->name('reviews.show');
Route::post('/r/{restaurant_slug}/review', [\App\Http\Controllers\ReviewController::class,'store'])->middleware(['locale','throttle:5,10'])->name('reviews.store');
