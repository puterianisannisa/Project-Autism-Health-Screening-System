<?php

use App\Http\Controllers\DailyRoutineController;
use App\Http\Controllers\ScreeningController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::resource('daily-routines', DailyRoutineController::class);
Route::patch('daily-routines/{dailyRoutine}/toggle', [DailyRoutineController::class, 'toggle'])
    ->name('daily-routines.toggle');

Route::resource('screening', ScreeningController::class)->parameters([
    'screening' => 'session',
]);
require __DIR__.'/profile.php';
