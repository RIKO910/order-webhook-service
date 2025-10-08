<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Optional: Keep a test route
Route::get('/test', function () {
    return response()->json(['message' => 'Web route working! Use API routes for webhooks.']);
});
