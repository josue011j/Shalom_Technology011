<?php

use Illuminate\Support\Facades\Route;
use Src\Equipo\Application\Controllers\ApiEquipoController;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/equipos', [ApiEquipoController::class, 'index'])->name('api.equipos.index');
    Route::get('/equipos/{equipo}', [ApiEquipoController::class, 'show'])->name('api.equipos.show');
    Route::post('/equipos', [ApiEquipoController::class, 'store'])->name('api.equipos.store');
});
