<?php

use App\Http\Controllers\Api\V1\ApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/openapi.json', [ApiController::class, 'openApi'])->name('api.v1.openapi');

    Route::middleware('throttle:120,1')->group(function () {
        Route::get('/me', [ApiController::class, 'me'])->middleware('api.token');

        Route::get('/products', [ApiController::class, 'productsIndex'])->middleware('api.token:catalog:read');
        Route::post('/products', [ApiController::class, 'productsStore'])->middleware('api.token:catalog:write');
        Route::patch('/products/{product}/stock', [ApiController::class, 'adjustStock'])->middleware('api.token:catalog:write');

        Route::get('/cash-register/active', [ApiController::class, 'activeCashRegister'])->middleware('api.token:cash:read');

        Route::get('/sales', [ApiController::class, 'salesIndex'])->middleware('api.token:sales:read');
        Route::post('/sales', [ApiController::class, 'salesStore'])->middleware('api.token:sales:write');
        Route::post('/sales/{sale}/cancel', [ApiController::class, 'salesCancel'])->middleware('api.token:sales:write');

        Route::get('/webhooks', [ApiController::class, 'webhooksIndex'])->middleware('api.token:webhooks:manage');
        Route::post('/webhooks', [ApiController::class, 'webhooksStore'])->middleware('api.token:webhooks:manage');
    });
});
