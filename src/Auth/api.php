<?php

use Illuminate\Support\Facades\Route;
use Src\Auth\Application\Controllers\ApiAuthController;

Route::post('/login', [ApiAuthController::class, 'login'])->name('api.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [ApiAuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [ApiAuthController::class, 'logout'])->name('api.logout');
});
