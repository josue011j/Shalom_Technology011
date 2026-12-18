<?php

use Illuminate\Support\Facades\Route;
use Src\Cliente\Application\Controllers\ApiClienteController;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/clientes', [ApiClienteController::class, 'index'])->name('api.clientes.index');
    Route::get('/clientes/{cliente}', [ApiClienteController::class, 'show'])->name('api.clientes.show');
    Route::post('/clientes', [ApiClienteController::class, 'store'])->name('api.clientes.store');
});
