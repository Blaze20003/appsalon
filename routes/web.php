<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ServiceController;

// Ruta del catálogo/listado de servicios  
Route::get('/servicios', [ServiceController::class, 'index'])->name('servicios.index');

// Ruta principal redirige al login
Route::get('/', function () {
    return redirect()->route('login');
});

// Rutas de Autenticación
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
Route::post('/registro', [AuthController::class, 'register'])->name('register.post');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

 
use App\Http\Controllers\CitaController; 

Route::get('/citas/crear/{id}', [CitaController::class, 'crear'])->name('citas.crear');
Route::post('/citas/guardar', [CitaController::class, 'guardar'])->name('citas.guardar');

Route::get('/citas/mis-citas', [CitaController::class, 'indexCliente'])->name('citas.index');

 
Route::get('/admin/citas', [CitaController::class, 'indexAdmin'])->name('citas.admin');
Route::patch('/admin/citas/{id}/estado', [CitaController::class, 'actualizarEstado'])->name('citas.actualizarEstado');
Route::get('/admin/citas/{id}/edit', [CitaController::class, 'edit'])->name('citas.edit');
Route::put('/admin/citas/{id}', [CitaController::class, 'update'])->name('citas.update');
 
Route::delete('/admin/citas/{id}', [CitaController::class, 'destruir'])->name('citas.destruir');

Route::middleware('admin')->prefix('admin')->group(function () {
    Route::get('/citas', [CitaController::class, 'indexAdmin'])->name('citas.admin');
    Route::patch('/citas/{id}/estado', [CitaController::class, 'actualizarEstado'])->name('citas.actualizarEstado');
    Route::get('/citas/{id}/edit', [CitaController::class, 'edit'])->name('citas.edit');
    Route::put('/citas/{id}', [CitaController::class, 'update'])->name('citas.update');
    Route::delete('/citas/{id}', [CitaController::class, 'destruir'])->name('citas.destruir');

    Route::patch('/usuarios/{id}/rol', [CitaController::class, 'actualizarUsuario'])->name('admin.usuarios.actualizar');
    Route::post('/disponibilidad', [CitaController::class, 'guardarDisponibilidad'])->name('admin.disponibilidad.guardar');
    Route::get('/reportes/exportar-csv', [CitaController::class, 'exportarCsv'])->name('admin.reportes.csv');
    Route::get('/reportes/exportar-pdf', [CitaController::class, 'exportarPdf'])->name('admin.reportes.pdf');
});

Route::get('/', function () {
    if (!session()->has('user_id')) {
        return redirect()->route('login');
    }

    return (int) session('user_admin') === 1
        ? redirect()->route('citas.admin')
        : redirect()->route('servicios.index');
});