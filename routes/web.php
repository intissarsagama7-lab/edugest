<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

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

    // Step 4+ : les modules seront ajoutés ici, par groupe de rôles, ex. :
    // Route::middleware('role:admin,directeur')->group(function () {
    //     Route::resource('classes', ClasseController::class);
    // });
});
