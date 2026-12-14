<?php

use App\Http\Controllers\DailyRoutineController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::resource('daily-routines', DailyRoutineController::class);
Route::patch('daily-routines/{dailyRoutine}/toggle', [DailyRoutineController::class, 'toggle'])
    ->name('daily-routines.toggle');