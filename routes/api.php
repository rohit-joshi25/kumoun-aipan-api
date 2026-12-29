<?php

use App\Http\Controllers\Api\V1\BootstrapController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\EnquiryController;
use App\Http\Controllers\Api\V1\GalleryController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\TestimonialController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'service' => 'kumoun-aipan-api',
        'timestamp' => now()->toIso8601String(),
    ]));

    Route::middleware('throttle:120,1')->group(function () {
        Route::get('/bootstrap', BootstrapController::class);
        Route::get('/settings', [SettingsController::class, 'show']);
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/products', [ProductController::class, 'index']);
        Route::get('/products/{slug}', [ProductController::class, 'show']);
        Route::get('/gallery', [GalleryController::class, 'index']);
        Route::get('/testimonials', [TestimonialController::class, 'index']);
    });

    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/enquiries', [EnquiryController::class, 'store']);
    });

    Route::middleware('throttle:20,1')->group(function () {
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{orderNumber}', [OrderController::class, 'show']);
        Route::post('/payments/verify', [PaymentController::class, 'verify']);
    });

    Route::post('/webhooks/razorpay', [PaymentController::class, 'webhook']);
});
