<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// API routes (no CSRF protection)
Route::post('/webhook/order', [WebhookController::class, 'handleOrder']);
Route::get('/orders/{orderId}', [WebhookController::class, 'show']);
Route::get('/status', [WebhookController::class, 'status']);
