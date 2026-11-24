<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MatiereController;
use App\Http\Controllers\SalleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClasseController;
use App\Http\Controllers\EleveController;
// --- Invités ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
});

Route::redirect('/', '/dashboard');

// --- Utilisateurs connectés ---
Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Administration seulement
    Route::middleware('role:admin')->group(function () {
        Route::resource('salles', SalleController::class)->except('show');
    });

    // Administration + Direction
    Route::middleware('role:admin,directeur')->group(function () {
        Route::resource('matieres', MatiereController::class)->except('show');
            Route::resource('classes', ClasseController::class)
            ->parameters(['classes' => 'classe'])
            ->except('show');
    });
        // Administration + Direction + Comptable (secrétariat)
    Route::middleware('role:admin,directeur,comptable')->group(function () {
        Route::resource('eleves', EleveController::class)
            ->parameters(['eleves' => 'eleve'])
            ->except('show');
    });
    
});