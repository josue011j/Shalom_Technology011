<?php

use Illuminate\Support\Facades\Route;
use Src\Cliente\Application\Controllers\ClienteController;

Route::middleware(['auth', 'role:programador,dueno,vendedor,tecnico'])->group(function (): void {
    Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/crear', [ClienteController::class, 'create'])->name('clientes.create');
    Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
    Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');
});

Route::middleware(['auth', 'role:admin,vendedor'])->group(function (): void {
    Route::get('/clientes/{cliente}/editar', [ClienteController::class, 'edit'])->name('clientes.edit');
    Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
});

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy'])->name('clientes.destroy');
});
