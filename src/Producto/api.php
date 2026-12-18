<?php

use Illuminate\Support\Facades\Route;
use Src\Producto\Application\Controllers\ApiProductoController;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/productos', [ApiProductoController::class, 'index'])->name('api.productos.index');
    Route::get('/productos/{producto}', [ApiProductoController::class, 'show'])->name('api.productos.show');
});
