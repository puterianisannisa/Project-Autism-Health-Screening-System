<?php

use App\Http\Controllers\DailyRoutineController;
use App\Http\Controllers\FamilyReportController;
use App\Http\Controllers\NavigatorController;
use App\Http\Controllers\ScreeningController;
use App\Http\Middleware\ActiveChild;
use App\Http\Middleware\EnsureProfileComplete;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? to_route('home') : view('auth.login'));
require __DIR__.'/profile.php';
Route::middleware(['auth', EnsureProfileComplete::class, ActiveChild::class])->group(function (): void {
    Route::post('daily-routines/build', [DailyRoutineController::class, 'build'])->name('daily-routines.build');
    Route::resource('daily-routines', DailyRoutineController::class);
    Route::patch('daily-routines/{dailyRoutine}/toggle', [DailyRoutineController::class, 'toggle'])->name('daily-routines.toggle');
    Route::resource('screening', ScreeningController::class)->parameters(['screening' => 'session']);
    Route::redirect('/reports', '/reporting');
    Route::controller(FamilyReportController::class)->group(function (): void {
        Route::get('/notifications', 'notifications')->name('notifications');
        Route::post('/notifications/read', 'read')->name('notifications.read');
        Route::get('/reporting', 'show')->name('reporting.index');
        Route::get('/reporting/history', 'show')->name('reporting.history');
        Route::post('/reporting/generate', 'generate')->name('reporting.generate');
        Route::get('/reporting/files/{file}', 'download')->name('reporting.file');
        Route::get('/reporting/{report}', 'show')->whereNumber('report')->name('reporting.show');
        Route::post('/reporting/{report}', 'update')->whereNumber('report')->name('reporting.update');
    });
    Route::prefix('navigator')->name('navigator.')->controller(NavigatorController::class)->group(function (): void {
        Route::get('/{page?}', 'show')->name('page');
        Route::post('/start', 'start')->name('start');
        Route::post('/entry/{day}', 'record')->whereNumber('day')->name('record');
        Route::delete('/entry/{day}', 'remove')->whereNumber('day')->name('remove');
        Route::post('/support/{place}', 'support')->name('support');
        Route::get('/sample/{place}', 'sample')->name('sample');
        Route::post('/alerts', 'preferences')->name('alerts');
    });
});
