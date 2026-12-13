<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AdminRegisterController;
use App\Http\Controllers\InventoryController;



// Shop assistant (public, rate limited) and admin drafting helper
Route::post('/assistant', [\App\Http\Controllers\AssistantController::class, 'ask'])->middleware(['web', 'throttle:12,1']);
Route::middleware(['web', 'auth:web', 'admin', 'throttle:20,1'])->group(function () {
    Route::post('/admin/assistant/draft', [\App\Http\Controllers\AssistantController::class, 'draft']);
    Route::post('/admin/ai/insights', [\App\Http\Controllers\AiStudioController::class, 'insights']);
    Route::post('/admin/ai/image', [\App\Http\Controllers\AiStudioController::class, 'generateImage']);
});

// Public banner routes
Route::get('/banners', [BannerController::class, 'publicIndex']);

// Customer sign-in, cart and checkout use the session-based routes in web.php.
Route::middleware(['web', 'auth:web', 'admin'])->group(function () {
    Route::post('/admin/register', [AdminRegisterController::class, 'register'])->middleware('recent');
});

// Public product routes
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/products/{id}/reviews', [ReviewController::class, 'getProductReviews']);

// Public category routes
Route::get('/categories', [CategoryController::class, 'index']);

// Protected admin routes (require session or token + admin role)
Route::middleware(['web', 'auth:web', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard']);

    // User management
    Route::get('/users', [AdminController::class, 'users']);
    Route::get('/users/{id}', [AdminController::class, 'getUser']);
    Route::put('/users/{id}', [AdminController::class, 'updateUser']);
    Route::delete('/users/{id}', [AdminController::class, 'deleteUser'])->middleware('recent');

    // Product management (the admin read includes hidden products)
    Route::get('/products/{id}', [ProductController::class, 'adminShow'])->whereNumber('id');
    Route::apiResource('products', ProductController::class)->except(['index', 'show']);

    // Order management
    Route::get('/orders', [AdminController::class, 'orders']);
    Route::get('/orders/{id}', [AdminController::class, 'getOrder']);
    Route::put('/orders/{id}/status', [AdminController::class, 'updateOrderStatus']);

    // Review management
    Route::get('/reviews', [AdminController::class, 'reviews']);
    Route::put('/reviews/{id}/status', [AdminController::class, 'updateReviewStatus']);
    Route::delete('/reviews/{id}', [AdminController::class, 'deleteReview']);

    // Login history
    Route::get('/login-history', [AdminController::class, 'loginHistory']);

    // Category management
    Route::apiResource('categories', CategoryController::class)->except(['show']);

    // Coupon management
    Route::get('/coupons', [CouponController::class, 'index']);
    Route::post('/coupons', [CouponController::class, 'store']);
    Route::put('/coupons/{id}', [CouponController::class, 'update']);
    Route::delete('/coupons/{id}', [CouponController::class, 'destroy']);
    Route::put('/coupons/{id}/toggle', [CouponController::class, 'toggle']);

    // Subscription plan management (admin CRUD)
    Route::apiResource('subscriptions', \App\Http\Controllers\Admin\SubscriptionController::class);

    // User subscription admin management
    Route::get('/user-subscriptions', [\App\Http\Controllers\UserSubscriptionController::class, 'adminList']);
    Route::post('/user-subscriptions/{id}/cancel', [\App\Http\Controllers\UserSubscriptionController::class, 'adminCancel']);
    Route::post('/user-subscriptions/{id}/extend', [\App\Http\Controllers\UserSubscriptionController::class, 'adminExtend']);

    // Admin Management (Super Admin only)
    Route::prefix('admins')->middleware('recent')->group(function () {
        Route::get('/', [AdminManagementController::class, 'index']);
        Route::post('/', [AdminManagementController::class, 'store']);
        Route::put('/{id}', [AdminManagementController::class, 'update']);
        Route::post('/{id}/reset-password', [AdminManagementController::class, 'resetPassword']);
        Route::put('/{id}/toggle-status', [AdminManagementController::class, 'toggleStatus']);
        Route::delete('/{id}', [AdminManagementController::class, 'destroy']);
    });

    // Activity Logs
    Route::get('/activity-logs', [AdminManagementController::class, 'activityLogs']);
    
    // Change Own Password
    Route::post('/change-password', [AdminManagementController::class, 'changeOwnPassword']);

    // Email Campaign (promotional broadcasts)
    Route::post('/email/send-promo', [\App\Http\Controllers\EmailController::class, 'sendPromoEmail'])->middleware('recent');

    // Analytics & Reports
    Route::get('/analytics/top-products', [AnalyticsController::class, 'topProducts']);
    Route::get('/analytics/top-customers', [AnalyticsController::class, 'topCustomers']);
    Route::get('/analytics/sales-report', [AnalyticsController::class, 'salesReport']);

    // Export System
    Route::get('/export/orders', [AnalyticsController::class, 'exportOrders']);
    Route::get('/export/users', [AnalyticsController::class, 'exportUsers'])->middleware('recent');
    Route::get('/export/products', [AnalyticsController::class, 'exportProducts']);

    // Inventory Management
    Route::post('/inventory/{productId}/adjust', [InventoryController::class, 'adjustStock']);
    Route::get('/inventory/low-stock', [InventoryController::class, 'getLowStock']);
    Route::get('/inventory/{productId}/history', [InventoryController::class, 'getStockHistory']);
    Route::post('/inventory/bulk-update', [InventoryController::class, 'bulkUpdateStock']);
    Route::get('/inventory/stats', [InventoryController::class, 'getInventoryStats']);

    // Banner management
    Route::get('/banners', [BannerController::class, 'index']);
    Route::post('/banners', [BannerController::class, 'store']);
    Route::put('/banners/{id}', [BannerController::class, 'update']);
    Route::put('/banners/{id}/toggle', [BannerController::class, 'toggle']);
    Route::delete('/banners/{id}', [BannerController::class, 'destroy']);
    Route::get('/banners/{id}/versions', [BannerController::class, 'versions']);
    Route::post('/banners/{id}/versions/{version}/restore', [BannerController::class, 'restore']);
    Route::post('/banners/upload', [BannerController::class, 'upload']);
    Route::post('/banners/delete', [BannerController::class, 'delete']);
});

// Razorpay server-to-server notifications (signature checked in the controller)
Route::post('/payment/webhook', [\App\Http\Controllers\PaymentController::class, 'webhook']);
