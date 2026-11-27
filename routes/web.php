<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AppointmentController; // agrégalo junto a los demás 'use'
use App\Http\Controllers\AdminController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;

// ===== Citas: solo usuarios autenticados =====
Route::middleware('auth')->group(function () {
    Route::get('/citas', [AppointmentController::class, 'index'])->name('citas.index');
    Route::get('/citas/reservar', [AppointmentController::class, 'create'])->name('citas.create');
    Route::post('/citas', [AppointmentController::class, 'store'])->name('citas.store');
    Route::get('/citas/disponibilidad', [AppointmentController::class, 'disponibilidad'])->name('citas.disponibilidad');
    Route::get('/citas/{cita}/editar', [AppointmentController::class, 'edit'])->name('citas.edit');
    Route::put('/citas/{cita}', [AppointmentController::class, 'update'])->name('citas.update');
    Route::post('/citas/{cita}/cancelar', [AppointmentController::class, 'cancelar'])->name('citas.cancelar');
});

// ===== Rutas públicas =====
Route::get('/', [HomeController::class, 'index'])->name('inicio');
Route::get('/servicios', [ServiceController::class, 'catalogo'])->name('servicios.index');

// ===== Solo visitantes NO autenticados =====
Route::middleware('guest')->group(function () {
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register']);

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');   // máx. 5 intentos por minuto

    Route::get('/confirmar/{token}', [AuthController::class, 'confirm'])->name('confirmar');
});

// ===== Usuarios autenticados =====
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ===== Solo administradores: auth (sesión) + admin (rol) =====
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    
    Route::get('usuarios', [UserController::class, 'index'])->name('usuarios.index');
    Route::patch('usuarios/{usuario}/activo', [UserController::class, 'toggleActivo'])->name('usuarios.toggleActivo');
    Route::patch('usuarios/{usuario}/rol', [UserController::class, 'actualizarRol'])->name('usuarios.actualizarRol');

    Route::get('agenda', [AdminController::class, 'agenda'])->name('agenda');
    Route::get('agenda/eventos', [AdminController::class, 'agendaEventos'])->name('agenda.eventos');
    Route::get('reportes', [ReportController::class, 'index'])->name('reportes.index');
    Route::get('reportes/exportar/csv', [ReportController::class, 'exportarCsv'])->name('reportes.csv');
    Route::get('reportes/exportar/pdf', [ReportController::class, 'exportarPdf'])->name('reportes.pdf');
// Genera: index, create, store, edit, update, destroy
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::resource('servicios', ServiceController::class)
        ->except(['show'])
        ->parameters(['servicios' => 'servicio']);
});