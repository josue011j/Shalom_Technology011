<?php

use Illuminate\Support\Facades\Route;
use Src\OrdenServicio\Application\Controllers\OrdenServicioController;

Route::middleware(['auth', 'role:programador,dueno,vendedor,tecnico'])->group(function (): void {
    Route::get('/ordenes', [OrdenServicioController::class, 'index'])->name('ordenes.index');
});

Route::middleware(['auth', 'role:admin,tecnico'])->group(function (): void {
    Route::get('/ordenes/crear', [OrdenServicioController::class, 'create'])->name('ordenes.create');
    Route::post('/ordenes', [OrdenServicioController::class, 'store'])->name('ordenes.store');
    Route::get('/ordenes/{orden}/editar', [OrdenServicioController::class, 'edit'])->name('ordenes.edit');
    Route::put('/ordenes/{orden}', [OrdenServicioController::class, 'update'])->name('ordenes.update');
    Route::patch('/ordenes/{orden}/estado', [OrdenServicioController::class, 'updateEstado'])->name('ordenes.estado');
});

Route::middleware(['auth', 'role:programador,dueno,vendedor,tecnico'])->group(function (): void {
    Route::get('/ordenes/{orden}', [OrdenServicioController::class, 'show'])->name('ordenes.show');
});

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::delete('/ordenes/{orden}', [OrdenServicioController::class, 'destroy'])->name('ordenes.destroy');
});
