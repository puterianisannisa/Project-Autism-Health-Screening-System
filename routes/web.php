<?php

use App\Http\Controllers\ReportingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::redirect('/reports', '/reporting');

Route::prefix('reporting')->name('reporting.')->controller(ReportingController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/history', 'history')->name('history');
    Route::get('/notifications', 'notifications')->name('notifications');
    Route::post('/notifications/read-all', 'markAllNotificationsRead')->name('notifications.read-all');
    Route::patch('/notifications/{notification}/toggle', 'toggleNotificationRead')->name('notifications.toggle');
    Route::delete('/notifications/{notification}', 'destroyNotification')->name('notifications.destroy');
    Route::post('/switch-child', 'switchChild')->name('switch-child');
    Route::post('/demo-reset', 'resetDemo')->name('demo-reset');
    Route::get('/{report}', 'show')->whereNumber('report')->name('show');
    Route::get('/{report}/edit', 'edit')->whereNumber('report')->name('edit');
    Route::put('/{report}', 'update')->whereNumber('report')->name('update');
    Route::delete('/{report}', 'destroy')->whereNumber('report')->name('destroy');
});
