<?php

use App\Http\Controllers\Api\ProductController;
use App\Support\RequestMetrics;
use Illuminate\Support\Facades\Route;

// Dibaca Prometheus. Ada di grup "api" sehingga tidak membuat sesi database.
Route::get('/metrics', function () {
    return response(RequestMetrics::render(), 200)
        ->header('Content-Type', 'text/plain; version=0.0.4; charset=utf-8');
});

Route::apiResource('products', ProductController::class)->names('api.products');
