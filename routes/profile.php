<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureProfileComplete;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::view('/admin/login', 'auth.login')->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('admin.authenticate');
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->controller(ProfileController::class)->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/home', DashboardController::class)->middleware(EnsureProfileComplete::class)->name('home');
    Route::get('/profile', 'show')->name('profile');
    Route::put('/profile', 'update')->name('profile.update');
    Route::delete('/profile', 'destroy')->name('profile.destroy');
    // Children and BPPOKU open only after the user's own profile is complete.
    Route::middleware(EnsureProfileComplete::class)->group(function () {
        Route::post('/children', 'storeChild')->name('children.store');
        Route::post('/children/select', 'selectChild')->name('children.select');
        Route::put('/children/{id}', 'updateChild')->name('children.update');
        Route::delete('/children/{id}', 'destroyChild')->name('children.destroy');
        Route::get('/children/{id}/bppoku', 'showDocument')->name('bppoku.show');
        Route::put('/children/{id}/bppoku', 'saveDocument')->name('bppoku.save');
        Route::delete('/children/{id}/bppoku', 'destroyDocument')->name('bppoku.destroy');
        Route::delete('/logins', 'clearLogins')->name('logins.clear');
    });
});
