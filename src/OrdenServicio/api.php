<?php

use Illuminate\Support\Facades\Route;
use Src\OrdenServicio\Application\Controllers\ApiOrdenServicioController;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/ordenes', [ApiOrdenServicioController::class, 'index'])->name('api.ordenes.index');
    Route::get('/ordenes/{orden}', [ApiOrdenServicioController::class, 'show'])->name('api.ordenes.show');
    Route::post('/ordenes', [ApiOrdenServicioController::class, 'store'])->name('api.ordenes.store');
    Route::patch('/ordenes/{orden}/estado', [ApiOrdenServicioController::class, 'updateEstado'])->name('api.ordenes.estado');
    Route::patch('/ordenes/{orden}/diagnostico', [ApiOrdenServicioController::class, 'updateDiagnostico'])->name('api.ordenes.diagnostico');
});
