<?php

use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonationCampaignController as AdminCampaignController;
use App\Http\Controllers\Admin\DonationController as AdminDonationController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\LiveStreamController as AdminLiveStreamController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\ServerCapacityController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DonationCampaignController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventScannerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LiveStreamController;
use App\Http\Controllers\MpesaCheckoutCallbackController;
use App\Http\Controllers\PayHeroCallbackController;
use App\Http\Controllers\PublicCategoryController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ServerConsoleController;
use App\Http\Controllers\SodReportShareController;
use App\Http\Controllers\SodStreamController;
use App\Services\SecurityShieldService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// Public Editorial Homepage
Route::get('/', [HomeController::class, 'index'])->middleware('throttle:public-browse')->name('home');

// Public SEO, Sitemap & Syndication Feeds
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->middleware('throttle:public-browse')->name('seo.sitemap');
Route::get('/feed', [SeoController::class, 'rss'])->middleware('throttle:public-browse')->name('seo.rss');
Route::get('/rss.xml', [SeoController::class, 'rss'])->middleware('throttle:public-browse');
Route::get('/ads.txt', [SeoController::class, 'adsTxt'])->middleware('throttle:public-browse')->name('seo.ads-txt');

// Public Article & Category Routes
Route::get('/articles/{article}', [ArticleController::class, 'show'])->middleware('throttle:public-browse')->name('articles.show');
Route::get('/category/{category}', [PublicCategoryController::class, 'show'])->middleware('throttle:public-browse')->name('categories.show');

// Public Live Streaming & Viewer Donations Routes
Route::get('/live', [LiveStreamController::class, 'index'])->middleware('throttle:public-browse')->name('live.index');
Route::get('/live/{liveStream}', [LiveStreamController::class, 'show'])->middleware('throttle:public-browse')->name('live.show');

// SOD (Streaming On Demand — Paid, Device-Locked Streams)
Route::get('/sod/{liveStream}', [SodStreamController::class, 'show'])->middleware('throttle:public-browse')->name('sod.show');
Route::get('/sod/share/{token}', [SodStreamController::class, 'claimSharedPass'])->middleware('throttle:public-browse')->name('sod.share');
Route::post('/sod/{liveStream}/purchase', [SodStreamController::class, 'purchase'])->middleware('throttle:checkout-submit')->name('sod.purchase');
Route::get('/sod/{liveStream}/heartbeat', [SodStreamController::class, 'heartbeat'])->middleware('throttle:api-polling')->name('sod.heartbeat');
Route::post('/sod/{liveStream}/sync-device', [SodStreamController::class, 'syncDevice'])->middleware('throttle:api-polling')->name('sod.sync-device');
Route::get('/sod/checkout/callback/{gateway}', [SodStreamController::class, 'callback'])->middleware('throttle:api-polling')->name('sod.callback');
Route::get('/sod/checkout/{reference}', [SodStreamController::class, 'checkout'])->middleware('throttle:public-browse')->name('sod.checkout');
Route::post('/sod/checkout/{reference}/stk-push', [SodStreamController::class, 'initiateStkPush'])->middleware('throttle:stk-push')->name('sod.stk-push');
Route::get('/sod/checkout/{reference}/status', [SodStreamController::class, 'status'])->middleware('throttle:api-polling')->name('sod.status');
Route::get('/sod/checkout/{reference}/unlock', [SodStreamController::class, 'unlock'])->middleware('throttle:api-polling')->name('sod.unlock');
Route::post('/sod/checkout/{pass}/complete', [SodStreamController::class, 'complete'])->middleware('throttle:checkout-submit')->name('sod.complete');
Route::post('/sod/webhook/{gateway}', [DonationController::class, 'webhook'])->middleware('throttle:webhook-ingest')->name('sod.webhook');
Route::post('/paystack/webhook', [DonationController::class, 'webhook'])->defaults('gateway', 'paystack')->middleware('throttle:webhook-ingest')->name('paystack.webhook');
Route::get('/sod-report/{token}', [SodReportShareController::class, 'show'])->middleware('throttle:public-browse')->name('sod-report.show');
Route::post('/sod-report/{token}/authenticate', [SodReportShareController::class, 'authenticate'])
    ->middleware('throttle:auth-strict')
    ->name('sod-report.authenticate');
Route::post('/sod-report/{token}/sync-device', [SodReportShareController::class, 'syncDevice'])->middleware('throttle:api-polling')->name('sod-report.sync-device');
Route::post('/sod-report/{token}/lock', [SodReportShareController::class, 'lock'])->middleware('throttle:api-polling')->name('sod-report.lock');
Route::get('/sod-report/{token}/export', [SodReportShareController::class, 'export'])->middleware('throttle:checkout-submit')->name('sod-report.export');

// Standalone Shareable Server Node Console (IP + PIN SSH Terminal Login)
Route::get('/node', [ServerConsoleController::class, 'show'])->middleware('throttle:public-browse')->name('node.show');
Route::redirect('/ssh', '/node', 302);
Route::post('/node/authenticate', [ServerConsoleController::class, 'authenticate'])->middleware('throttle:auth-strict')->name('node.authenticate');
Route::match(['get', 'post'], '/node/telemetry', [ServerConsoleController::class, 'telemetry'])->middleware('throttle:api-polling')->name('node.telemetry');
Route::match(['get', 'post'], '/node/report', [ServerConsoleController::class, 'downloadReport'])->middleware('throttle:checkout-submit')->name('node.report');
Route::post('/node/logout', [ServerConsoleController::class, 'logout'])->middleware('throttle:api-polling')->name('node.logout');
Route::post('/mpesa/checkout/callback', MpesaCheckoutCallbackController::class)->middleware('throttle:webhook-ingest')->name('mpesa.checkout.callback');
Route::post('/payhero/callback', PayHeroCallbackController::class)->middleware('throttle:webhook-ingest')->name('payhero.callback');
Route::get('/donate', [DonationController::class, 'index'])->middleware('throttle:public-browse')->name('donations.index');
Route::get('/campaigns', [DonationCampaignController::class, 'index'])->middleware('throttle:public-browse')->name('campaigns.index');
Route::get('/campaigns/{campaign:slug}', [DonationCampaignController::class, 'show'])->middleware('throttle:public-browse')->name('campaigns.show');
Route::get('/donate/campaigns/{campaign:slug}', [DonationCampaignController::class, 'show'])->middleware('throttle:public-browse');
Route::post('/donations', [DonationController::class, 'store'])->middleware('throttle:checkout-submit')->name('donations.store');
Route::get('/donations/{donation}/checkout', [DonationController::class, 'checkout'])->middleware('throttle:public-browse')->name('donations.checkout');
Route::post('/donations/{donation}/stk-push', [DonationController::class, 'initiateStkPush'])->middleware('throttle:stk-push')->name('donations.stk-push');
Route::get('/donations/{donation}/status', [DonationController::class, 'status'])->middleware('throttle:api-polling')->name('donations.status');
Route::get('/donations/callback/{gateway}', [DonationController::class, 'callback'])->middleware('throttle:api-polling')->name('donations.callback');
Route::post('/donations/{donation}/complete', [DonationController::class, 'complete'])->middleware('throttle:checkout-submit')->name('donations.complete');
Route::post('/donations/webhook/{gateway}', [DonationController::class, 'webhook'])->middleware('throttle:webhook-ingest')->name('donations.webhook');

// Public Events & Digital Ticketing Routes
Route::get('/events', [EventController::class, 'index'])->middleware('throttle:public-browse')->name('events.index');
Route::get('/events/lookup-attendee', [EventController::class, 'lookupAttendee'])->middleware('throttle:api-lookup')->name('events.lookup-attendee');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->middleware('throttle:public-browse')->name('events.show');
Route::post('/events/{event:slug}/purchase', [EventController::class, 'purchase'])->middleware('throttle:checkout-submit')->name('events.purchase');
Route::get('/events/checkout/callback/{gateway}', [EventController::class, 'callback'])->middleware('throttle:api-polling')->name('events.checkout.callback');
Route::get('/events/checkout/{order}', [EventController::class, 'checkout'])->middleware('throttle:public-browse')->name('events.checkout');
Route::post('/events/checkout/{order}/stk-push', [EventController::class, 'initiateStkPush'])->middleware('throttle:stk-push')->name('events.checkout.stk-push');
Route::get('/events/checkout/{order}/status', [EventController::class, 'status'])->middleware('throttle:api-polling')->name('events.checkout.status');
Route::post('/events/checkout/{order}/complete', [EventController::class, 'complete'])->middleware('throttle:checkout-submit')->name('events.checkout.complete');
Route::get('/tickets/{ticket}', [EventController::class, 'showTicket'])->middleware('throttle:public-browse')->name('tickets.show');

// Public Event Gate Scanner (4-Digit Code Activated, Strictly Locked to Assigned Event)
Route::get('/scan/{scanner}', [EventScannerController::class, 'show'])->middleware('throttle:public-browse')->name('scanner.show');
Route::post('/scan/{scanner}/activate', [EventScannerController::class, 'activate'])
    ->middleware('throttle:auth-strict')
    ->name('scanner.activate');
Route::post('/scan/{scanner}/lock', [EventScannerController::class, 'lock'])->middleware('throttle:api-polling')->name('scanner.lock');
Route::post('/scan/{scanner}/verify', [EventScannerController::class, 'scan'])->middleware('throttle:scanner-verify')->name('scanner.verify');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-strict');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-strict');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:auth-strict')->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth-strict')->name('password.store');
});

// Authenticated Newsroom Admin Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('admin')->name('admin.')->middleware('staff')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Fast Action Routes for Super Admin
        Route::post('/breaking-news', [DashboardController::class, 'storeBreakingNews'])->name('breaking-news.store');
        Route::patch('/breaking-news/{breakingNews}/toggle', [DashboardController::class, 'toggleBreakingNews'])->name('breaking-news.toggle');
        Route::delete('/breaking-news/{breakingNews}', [DashboardController::class, 'destroyBreakingNews'])->name('breaking-news.destroy');
        Route::post('/articles/quick-create', [DashboardController::class, 'quickCreateArticle'])->name('articles.quick-create');
        Route::patch('/articles/{article}/publish', [DashboardController::class, 'publishArticle'])->name('articles.publish');

        // Navigation Menu & Category Management
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/bulk-save', [CategoryController::class, 'bulkSave'])->name('categories.bulk-save');
        Route::patch('/categories/toggle-events-menu', [CategoryController::class, 'toggleEventsMenu'])->name('categories.toggle-events-menu');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}/toggle-menu', [CategoryController::class, 'toggleMenu'])->name('categories.toggle-menu');
        Route::patch('/categories/{category}/toggle-active', [CategoryController::class, 'toggleActive'])->name('categories.toggle-active');
        Route::patch('/categories/{category}/move', [CategoryController::class, 'move'])->name('categories.move');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Articles & Editorial Management
        Route::post('/articles/bulk', [AdminArticleController::class, 'bulkAction'])->name('articles.bulk');
        Route::post('/articles/{article}/clone', [AdminArticleController::class, 'clone'])->name('articles.clone');
        Route::patch('/articles/{article}/toggle-status', [AdminArticleController::class, 'toggleStatus'])->name('articles.toggle-status');
        Route::patch('/articles/{article}/toggle-featured', [AdminArticleController::class, 'toggleFeatured'])->name('articles.toggle-featured');
        Route::patch('/articles/{article}/toggle-breaking', [AdminArticleController::class, 'toggleBreaking'])->name('articles.toggle-breaking');
        Route::patch('/articles/{article}/toggle-editors-pick', [AdminArticleController::class, 'toggleEditorsPick'])->name('articles.toggle-editors-pick');
        Route::resource('articles', AdminArticleController::class);

        // Staff & User Management (Admin / Super Admin Only)
        Route::middleware('admin')->group(function () {
            Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
            Route::post('/users/{user}/send-reset-link', [UserController::class, 'sendResetLink'])->name('users.send-reset-link');
            Route::resource('users', UserController::class);

            // Site Settings, Branding & Theme Customizer
            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/settings/test-sms', [SettingController::class, 'testSms'])->name('settings.test-sms');
            Route::post('/settings/test-email', [SettingController::class, 'testEmail'])->name('settings.test-email');

            // Payment Gateways Configuration (M-Pesa, Paystack, PayPal, Flutterwave)
            Route::get('/payment-gateways', [PaymentGatewayController::class, 'index'])->name('payment-gateways.index');
            Route::put('/payment-gateways/{paymentGateway}', [PaymentGatewayController::class, 'update'])->name('payment-gateways.update');
            Route::patch('/payment-gateways/{paymentGateway}/toggle-active', [PaymentGatewayController::class, 'toggleActive'])->name('payment-gateways.toggle-active');
            Route::patch('/payment-gateways/{paymentGateway}/toggle-mode', [PaymentGatewayController::class, 'toggleMode'])->name('payment-gateways.toggle-mode');
            Route::post('/payment-gateways/payhero/reconcile', [PaymentGatewayController::class, 'reconcilePayHero'])->name('payment-gateways.reconcile-payhero');

            // Security & Penetration Firewall Center
            Route::get('/security', [SecurityController::class, 'index'])->name('security.index');
            Route::get('/security/export', [SecurityController::class, 'export'])->name('security.export');
            Route::post('/security/block-ip', [SecurityController::class, 'blockIp'])->name('security.block-ip');
            Route::post('/security/block-all-attackers', [SecurityController::class, 'blockAllAttackers'])->name('security.block-all-attackers');
            Route::patch('/security/ips/{blockedIp}/toggle', [SecurityController::class, 'toggleIp'])->name('security.ips.toggle');
            Route::delete('/security/ips/{blockedIp}', [SecurityController::class, 'destroyIp'])->name('security.ips.destroy');
            Route::delete('/security/unban-all', [SecurityController::class, 'unbanAllIps'])->name('security.unban-all');
            Route::delete('/security/clear-logs', [SecurityController::class, 'clearLogs'])->name('security.clear-logs');

            // Server Node Interactive SSH Console & IP Whitelist
            Route::get('/node', [ServerCapacityController::class, 'index'])->name('node.index');
            Route::get('/node/telemetry', [ServerCapacityController::class, 'telemetry'])->name('node.telemetry');
            Route::post('/node/ips', [ServerCapacityController::class, 'storeAllowedIp'])->name('node.ips.store');
            Route::patch('/node/ips/{allowedIp}/toggle', [ServerCapacityController::class, 'toggleAllowedIp'])->name('node.ips.toggle');
            Route::delete('/node/ips/{allowedIp}', [ServerCapacityController::class, 'destroyAllowedIp'])->name('node.ips.destroy');
            Route::post('/node/rotate-pin', [ServerCapacityController::class, 'rotatePin'])->name('node.rotate-pin');
            Route::delete('/node/activities', [ServerCapacityController::class, 'clearActivityLogs'])->name('node.activities.clear');
            Route::match(['get', 'post'], '/node/report', [ServerCapacityController::class, 'downloadReport'])->name('node.report');
        });

        // Live Streaming Studio Management (YouTube, Facebook, Twitch)
        Route::get('/streams', [AdminLiveStreamController::class, 'index'])->name('streams.index');
        Route::post('/streams', [AdminLiveStreamController::class, 'store'])->name('streams.store');
        Route::patch('/streams/toggle-global-donations', [AdminLiveStreamController::class, 'toggleGlobalDonations'])->name('streams.toggle-global-donations');
        Route::put('/streams/{liveStream}', [AdminLiveStreamController::class, 'update'])->name('streams.update');
        Route::patch('/streams/{liveStream}/go-live', [AdminLiveStreamController::class, 'goLiveNow'])->name('streams.go-live');
        Route::patch('/streams/{liveStream}/toggle-header-promo', [AdminLiveStreamController::class, 'toggleHeaderPromo'])->name('streams.toggle-header-promo');
        Route::patch('/streams/{liveStream}/toggle-hero', [AdminLiveStreamController::class, 'toggleHero'])->name('streams.toggle-hero');
        Route::patch('/streams/{liveStream}/set-event-link-only', [AdminLiveStreamController::class, 'setEventLinkOnly'])->name('streams.set-event-link-only');
        Route::patch('/streams/{liveStream}/activate-public', [AdminLiveStreamController::class, 'activatePublic'])->name('streams.activate-public');
        Route::patch('/streams/{liveStream}/toggle-status', [AdminLiveStreamController::class, 'toggleStatus'])->name('streams.toggle-status');
        Route::patch('/streams/{liveStream}/toggle-donations', [AdminLiveStreamController::class, 'toggleDonations'])->name('streams.toggle-donations');
        Route::get('/streams/{liveStream}/sod', [AdminLiveStreamController::class, 'sodReport'])->name('streams.sod');
        Route::get('/streams/{liveStream}/sod/export', [AdminLiveStreamController::class, 'exportSodReport'])->name('streams.sod.export');
        Route::patch('/streams/{liveStream}/sod/share-toggle', [AdminLiveStreamController::class, 'toggleSodReportShare'])->name('streams.sod.share-toggle');
        Route::patch('/streams/{liveStream}/sod/share-regenerate-code', [AdminLiveStreamController::class, 'regenerateSodReportCode'])->name('streams.sod.share-regenerate-code');
        Route::patch('/streams/{liveStream}/sod/share-reset-device', [AdminLiveStreamController::class, 'resetSodReportDeviceLock'])->name('streams.sod.share-reset-device');
        Route::post('/streams/{liveStream}/sod/pins', [AdminLiveStreamController::class, 'storeSodReportPin'])->name('streams.sod.pins.store');
        Route::patch('/streams/{liveStream}/sod/pins/{pin}/toggle', [AdminLiveStreamController::class, 'toggleSodReportPin'])->name('streams.sod.pins.toggle');
        Route::patch('/streams/{liveStream}/sod/pins/{pin}/reset-device', [AdminLiveStreamController::class, 'resetSodReportPinDeviceLock'])->name('streams.sod.pins.reset-device');
        Route::delete('/streams/{liveStream}/sod/pins/{pin}', [AdminLiveStreamController::class, 'destroySodReportPin'])->name('streams.sod.pins.destroy');
        Route::post('/streams/{liveStream}/sod/share-links', [AdminLiveStreamController::class, 'storeSodShareLink'])->name('streams.sod.share-links.store');
        Route::patch('/streams/{liveStream}/sod/share-links/{pass}/reset-device', [AdminLiveStreamController::class, 'resetSodShareLinkDeviceLock'])->name('streams.sod.share-links.reset-device');
        Route::delete('/streams/{liveStream}/sod/share-links/{pass}', [AdminLiveStreamController::class, 'destroySodShareLink'])->name('streams.sod.share-links.destroy');
        Route::patch('/streams/{liveStream}/sod/passes/{pass}/status', [AdminLiveStreamController::class, 'updateSodPassStatus'])->name('streams.sod.passes.status');
        Route::post('/streams/{liveStream}/sod/passes/{pass}/resend', [AdminLiveStreamController::class, 'resendSodPassConfirmation'])->name('streams.sod.passes.resend');
        Route::post('/streams/{liveStream}/sod/passes/{pass}/sync', [AdminLiveStreamController::class, 'syncSodPassDetails'])->name('streams.sod.passes.sync');
        Route::post('/streams/{liveStream}/sod/flush-free-passes', [AdminLiveStreamController::class, 'flushFreePasses'])->name('streams.sod.flush-free-passes');
        Route::post('/streams/{liveStream}/sod/sync-pending-paystack', [AdminLiveStreamController::class, 'syncPendingPaystack'])->name('streams.sod.sync-pending');
        Route::delete('/streams/{liveStream}', [AdminLiveStreamController::class, 'destroy'])->name('streams.destroy');

        // Viewer Donations & Transactions Ledger
        Route::get('/donations', [AdminDonationController::class, 'index'])->name('donations.index');
        Route::patch('/donations/{donation}/status', [AdminDonationController::class, 'updateStatus'])->name('donations.update-status');
        Route::delete('/donations/{donation}', [AdminDonationController::class, 'destroy'])->name('donations.destroy');

        // Donation Campaigns Management (Create shareable campaign links)
        Route::patch('/campaigns/{campaign}/toggle-active', [AdminCampaignController::class, 'toggleActive'])->name('campaigns.toggle-active');
        Route::patch('/campaigns/{campaign}/toggle-featured', [AdminCampaignController::class, 'toggleFeatured'])->name('campaigns.toggle-featured');
        Route::resource('campaigns', AdminCampaignController::class);

        // Events & Digital Ticketing Management
        Route::patch('/events/{event}/toggle-published', [AdminEventController::class, 'togglePublished'])->name('events.toggle-published');
        Route::patch('/events/{event}/toggle-featured', [AdminEventController::class, 'toggleFeatured'])->name('events.toggle-featured');
        Route::patch('/events/{event}/toggle-hero', [AdminEventController::class, 'toggleHero'])->name('events.toggle-hero');
        Route::post('/events/{event}/duplicate', [AdminEventController::class, 'duplicate'])->name('events.duplicate');
        Route::get('/events/{event}/tickets', [AdminEventController::class, 'tickets'])->name('events.tickets');
        Route::post('/events/{event}/scanners', [AdminEventController::class, 'storeScanner'])->name('events.scanners.store');
        Route::get('/events/{event}/scanners/{scanner}', [AdminEventController::class, 'showScanner'])->name('events.scanners.show');
        Route::put('/events/{event}/scanners/{scanner}', [AdminEventController::class, 'updateScanner'])->name('events.scanners.update');
        Route::get('/events/{event}/scanners/{scanner}/export', [AdminEventController::class, 'exportScannerScans'])->name('events.scanners.export');
        Route::patch('/events/{event}/scanners/{scanner}/toggle', [AdminEventController::class, 'toggleScanner'])->name('events.scanners.toggle');
        Route::patch('/events/{event}/scanners/{scanner}/regenerate-code', [AdminEventController::class, 'regenerateScannerCode'])->name('events.scanners.regenerate-code');
        Route::delete('/events/{event}/scanners/{scanner}', [AdminEventController::class, 'destroyScanner'])->name('events.scanners.destroy');
        Route::patch('/events/tickets/{ticket}/check-in', [AdminEventController::class, 'checkInTicket'])->name('events.tickets.check-in');
        Route::patch('/events/orders/{order}/mark-paid', [AdminEventController::class, 'markOrderPaid'])->name('events.orders.mark-paid');
        Route::post('/events/orders/{order}/resend', [AdminEventController::class, 'resendOrderNotifications'])->name('events.orders.resend');
        Route::resource('events', AdminEventController::class);

        // Staff Profile Settings & Account Information
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    });
});

// Browser Deployment Manager (Fallback route if called through Laravel Front Controller)
Route::any('/migrate.php', function () {
    if (file_exists(public_path('migrate.php'))) {
        require_once public_path('migrate.php');
    } elseif (file_exists(base_path('migrate.php'))) {
        require_once base_path('migrate.php');
    }
    exit;
});

Route::any('/migrate', function () {
    if (file_exists(public_path('migrate.php'))) {
        require_once public_path('migrate.php');
    } elseif (file_exists(base_path('migrate.php'))) {
        require_once base_path('migrate.php');
    }
    exit;
});

Route::any('/deploy.php', function () {
    if (file_exists(public_path('deploy.php'))) {
        require_once public_path('deploy.php');
    } elseif (file_exists(base_path('deploy.php'))) {
        require_once base_path('deploy.php');
    }
    exit;
});

Route::any('/deploy', function () {
    if (file_exists(public_path('deploy.php'))) {
        require_once public_path('deploy.php');
    } elseif (file_exists(base_path('deploy.php'))) {
        require_once base_path('deploy.php');
    }
    exit;
});

Route::get('/seed-database', function (Request $request) {
    $expectedSecret = (string) env('DEPLOY_SECRET', 'deployer_admin_secret_key_2026');
    $providedSecret = (string) $request->query('key', '');

    if ($providedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
        app(SecurityShieldService::class)->logAttackAndBan(
            request: $request,
            attackType: 'scanner_probe',
            severity: 'critical',
            payloadSnippet: '/seed-database invalid key attempt',
            reason: 'Unauthorized access attempt to /seed-database endpoint.'
        );
        abort(403, 'Unauthorized. Please provide valid ?key= parameter.');
    }
    Artisan::call('migrate', ['--force' => true]);
    $migrateOutput = Artisan::output();

    Artisan::call('db:seed', ['--force' => true]);
    $seedOutput = Artisan::output();

    Artisan::call('optimize:clear');

    return response("<pre style='background:#030712;color:#34d399;padding:25px;font-family:monospace;border-radius:12px;border:1px solid #1e293b;line-height:1.6;'>===========================================\n🌱 DATABASE MIGRATIONS & SEEDING COMPLETED\n===========================================\n\n[MIGRATIONS OUTPUT]\n{$migrateOutput}\n\n[SEEDING OUTPUT]\n{$seedOutput}\n\n<a href='/' style='color:#38bdf8;text-decoration:none;font-weight:bold;'>&larr; View Live Site (kisiitv.co.ke)</a></pre>");
})->middleware('throttle:auth-strict');
