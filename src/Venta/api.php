<?php

use App\Http\Controllers\ApiDashboardController;
use App\Http\Controllers\ApiReportesController;
use Illuminate\Support\Facades\Route;
use Src\Venta\Application\Controllers\ApiVentaController;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/dashboard', [ApiDashboardController::class, 'index'])->name('api.dashboard');
    Route::get('/reportes', [ApiReportesController::class, 'index'])->name('api.reportes');

    Route::get('/ventas', [ApiVentaController::class, 'index'])->name('api.ventas.index');
    Route::get('/ventas/{venta}', [ApiVentaController::class, 'show'])->name('api.ventas.show');
    Route::post('/ventas', [ApiVentaController::class, 'store'])->name('api.ventas.store');
    Route::post('/ventas/{venta}/pagos', [ApiVentaController::class, 'pago'])->name('api.ventas.pago');
    Route::patch('/ventas/{venta}/anular', [ApiVentaController::class, 'anular'])->name('api.ventas.anular');
});
