<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'updateParent'])->name('profile.update');
    Route::post('/children', [ProfileController::class, 'storeChild'])->name('children.store');
    Route::put('/children/{id}', [ProfileController::class, 'updateChild'])->name('children.update');
    Route::post('/children/select', [ProfileController::class, 'selectChild'])->name('children.select');
});
