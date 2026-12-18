<?php

use Illuminate\Support\Facades\Route;
use Src\Venta\Application\Controllers\VentaController;

Route::middleware(['auth', 'role:programador,dueno,vendedor'])->group(function (): void {
    Route::get('/ventas', [VentaController::class, 'index'])->name('ventas.index');
    Route::get('/ventas/nueva', [VentaController::class, 'create'])->name('ventas.create');
    Route::post('/ventas', [VentaController::class, 'store'])->name('ventas.store');
    Route::get('/ventas/{venta}', [VentaController::class, 'show'])->name('ventas.show');
    Route::get('/ventas/{venta}/comprobante', [VentaController::class, 'comprobante'])->name('ventas.comprobante');
    Route::post('/ventas/{venta}/pagos', [VentaController::class, 'pago'])->name('ventas.pago');
    Route::patch('/ventas/{venta}/anular', [VentaController::class, 'anular'])->name('ventas.anular');
});

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::delete('/ventas/{venta}', [VentaController::class, 'destroy'])->name('ventas.destroy');
});
