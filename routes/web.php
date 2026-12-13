<?php

use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Auth\SecurityController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\Store\AccountController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// ─── Pages ────────────────────────────────────────────────────────────────────
Route::get('/', [WebController::class, 'home'])->name('home');
Route::get('/about', [WebController::class, 'about'])->name('about');
Route::get('/philosophy', [WebController::class, 'philosophy'])->name('philosophy');
Route::get('/ritual', [WebController::class, 'ritual'])->name('ritual');
Route::get('/terms', [WebController::class, 'terms'])->name('terms');
Route::get('/privacy', [WebController::class, 'privacy'])->name('privacy');
Route::get('/contact', [WebController::class, 'contact'])->name('contact');
Route::post('/contact', [WebController::class, 'contactPost'])->name('contact.post')->middleware('throttle:6,1');

// Dynamic XML sitemap for Google Search Console
Route::get('/sitemap.xml', function () {
    $pages = [
        ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
        ['loc' => route('products'), 'priority' => '0.9', 'changefreq' => 'daily'],
        ['loc' => route('about'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => route('philosophy'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => route('ritual'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => route('contact'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ['loc' => route('terms'), 'priority' => '0.3', 'changefreq' => 'yearly'],
        ['loc' => route('privacy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
    ];

    $products = \App\Models\Product::where('is_active', true)->orderBy('id')->get(['id', 'updated_at']);
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach ($pages as $p) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>'.e($p['loc'])."</loc>\n";
        $xml .= '    <changefreq>'.$p['changefreq']."</changefreq>\n";
        $xml .= '    <priority>'.$p['priority']."</priority>\n";
        $xml .= "  </url>\n";
    }
    foreach ($products as $product) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>'.e(route('product', ['id' => $product->id]))."</loc>\n";
        if ($product->updated_at) {
            $xml .= '    <lastmod>'.$product->updated_at->toAtomString()."</lastmod>\n";
        }
        $xml .= "    <changefreq>weekly</changefreq>\n";
        $xml .= "    <priority>0.8</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

// ─── Shop ─────────────────────────────────────────────────────────────────────
Route::get('/products', [WebController::class, 'products'])->name('products');
Route::get('/product', [WebController::class, 'product'])->name('product');
Route::get('/cart', [WebController::class, 'cart'])->name('cart');
Route::post('/cart/quote', [CheckoutController::class, 'quote'])->name('cart.quote')->middleware('throttle:60,1');

// Uploaded images (stored in the database)
Route::get('/media/{id}', function (int $id) {
    $media = DB::table('media')->find($id);
    abort_unless($media, 404);

    return response(base64_decode($media->data), 200, [
        'Content-Type' => $media->mime,
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->whereNumber('id')->name('media');

// ─── Sign in / sign up ────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AccountController::class, 'showLogin'])->name('login');
    Route::post('/login', [AccountController::class, 'login']);
    Route::get('/register', [AccountController::class, 'showRegister'])->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:register');
    Route::get('/forgot-password', [AccountController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AccountController::class, 'sendCode'])->name('password.email')->middleware('throttle:reset-request');
    Route::get('/reset-password', [AccountController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AccountController::class, 'reset'])->name('password.update')->middleware('throttle:8,10');
});

Route::middleware('throttle:oauth')->whereIn('provider', ['google', 'facebook'])->group(function () {
    Route::get('/auth/{provider}', [SocialAuthController::class, 'redirect'])->name('auth.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('auth.callback');
});

// ─── Account security ─────────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/two-step/setup', [MfaController::class, 'showSetup'])->name('mfa.setup');
    Route::post('/two-step/setup', [MfaController::class, 'setup'])->name('mfa.enable');
    Route::get('/two-step', [MfaController::class, 'showChallenge'])->name('mfa.challenge');
    Route::post('/two-step', [MfaController::class, 'challenge'])->name('mfa.verify');

    Route::get('/session/status', [SecurityController::class, 'status'])->name('session.status');
    Route::post('/session/keep-alive', [SecurityController::class, 'keepAlive'])->name('session.keep');

    Route::get('/confirm-password', [SecurityController::class, 'showConfirm'])->name('password.confirm');
    Route::post('/confirm-password', [SecurityController::class, 'confirm']);

    Route::get('/profile/security', [SecurityController::class, 'index'])->name('security');
    Route::delete('/profile/sessions', [SecurityController::class, 'revokeOthers'])->name('sessions.others');
    Route::delete('/profile/sessions/{session}', [SecurityController::class, 'revoke'])->whereNumber('session')->name('sessions.revoke');
    Route::middleware('recent')->group(function () {
        Route::post('/profile/two-step/recovery-codes', [MfaController::class, 'recovery'])->name('security.recovery');
        Route::delete('/profile/two-step', [MfaController::class, 'disable'])->name('security.mfa.disable');
        Route::post('/profile/connect/{provider}', [SocialAuthController::class, 'link'])->whereIn('provider', ['google', 'facebook'])->name('security.connect');
    });

    Route::get('/email/verify', [SecurityController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [SecurityController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [SecurityController::class, 'resend'])->middleware('throttle:verify-resend')->name('verification.send');
});

// ─── Signed-in customers ──────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
    Route::get('/profile', [AccountController::class, 'account'])->name('account');
    Route::put('/profile', [AccountController::class, 'update'])->name('account.update');
    Route::put('/profile/password', [AccountController::class, 'password'])->name('account.password');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store')->middleware(['verified.maybe', 'throttle:10,1']);
    Route::get('/orders/{order}', [CheckoutController::class, 'order'])->name('orders.show');
    Route::post('/orders/{order}/verify', [CheckoutController::class, 'verify'])->name('orders.verify');
    Route::post('/orders/{order}/cancel', [CheckoutController::class, 'cancel'])->name('orders.cancel');
    Route::post('/products/{product}/reviews', [CheckoutController::class, 'review'])->name('reviews.store')->middleware(['verified.maybe', 'throttle:6,1']);
});

// ─── Admin ────────────────────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AccountController::class, 'showAdminLogin'])->name('login');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [WebController::class, 'adminDashboard'])->name('dashboard');
        Route::redirect('/dashboard', '/admin');
        Route::get('/products', [WebController::class, 'adminProducts'])->name('products');
        Route::get('/orders', [WebController::class, 'adminOrders'])->name('orders');
        Route::get('/users', [WebController::class, 'adminUsers'])->name('users');
        Route::get('/reviews', [WebController::class, 'adminReviews'])->name('reviews');
        Route::get('/categories', [WebController::class, 'adminCategories'])->name('categories');
        Route::get('/coupons', [WebController::class, 'adminCoupons'])->name('coupons');
        Route::get('/banners', [WebController::class, 'adminBanners'])->name('banners');
        Route::get('/home-sections', [\App\Http\Controllers\SectionController::class, 'index'])->name('sections');
        Route::post('/home-sections/{key}', [\App\Http\Controllers\SectionController::class, 'update'])->name('sections.update');
        Route::delete('/home-sections/{key}', [\App\Http\Controllers\SectionController::class, 'reset'])->name('sections.reset');
        Route::get('/ai-studio', [\App\Http\Controllers\AiStudioController::class, 'index'])->name('ai');
        Route::get('/integrations', [\App\Http\Controllers\IntegrationsController::class, 'index'])->name('integrations');
        Route::get('/social-posts', [\App\Http\Controllers\SocialPostController::class, 'index'])->name('social');
        Route::post('/social-posts', [\App\Http\Controllers\SocialPostController::class, 'store'])->name('social.store');
        Route::patch('/social-posts/{post}', [\App\Http\Controllers\SocialPostController::class, 'update'])->name('social.update');
        Route::delete('/social-posts/{post}', [\App\Http\Controllers\SocialPostController::class, 'destroy'])->name('social.destroy');
        Route::get('/posts', [\App\Http\Controllers\PostController::class, 'index'])->name('posts');
        Route::post('/posts', [\App\Http\Controllers\PostController::class, 'store'])->name('posts.store');
        Route::patch('/posts/{post}', [\App\Http\Controllers\PostController::class, 'update'])->name('posts.update');
        Route::post('/posts/{post}/toggle', [\App\Http\Controllers\PostController::class, 'toggle'])->name('posts.toggle');
        Route::delete('/posts/{post}', [\App\Http\Controllers\PostController::class, 'destroy'])->name('posts.destroy');
        Route::get('/subscriptions', [WebController::class, 'adminSubscriptions'])->name('subscriptions');
        Route::get('/emails', [WebController::class, 'adminEmails'])->name('emails');
        Route::get('/register', [WebController::class, 'adminRegister'])->name('register');
        Route::get('/login-history', [WebController::class, 'adminLoginHistory'])->name('login-history');
    });
});
