<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return 'MY CONNECT - Backend is running!';
});

Route::get('/login', function () {
    return response()->json(['message' => 'Unauthenticated'], 401);
})->name('login');
