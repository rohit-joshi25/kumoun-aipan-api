<?php

use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'service' => 'Kumoun Aipan Art API',
        'health' => url('/api/v1/health'),
        'admin' => url('/admin'),
    ]);
});

Route::get('/sitemap.xml', SitemapController::class);
