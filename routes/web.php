<?php

use App\Http\Controllers\ReportingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::redirect('/reports', '/reporting');

// Static Reporting routes declared before resource wildcards (Lesson 3 & Lesson 6)
Route::prefix('reporting')->name('reporting.')->controller(ReportingController::class)->group(function () {
    Route::get('/history', 'history')->name('history');
    Route::get('/notifications', 'notifications')->name('notifications');
    Route::post('/notifications/read-all', 'markAllNotificationsRead')->name('notifications.read-all');
    Route::patch('/notifications/{notification}/toggle', 'toggleNotificationRead')
        ->whereNumber('notification')
        ->name('notifications.toggle');
    Route::delete('/notifications/{notification}', 'destroyNotification')
        ->whereNumber('notification')
        ->name('notifications.destroy');
    Route::post('/switch-child', 'switchChild')->name('switch-child');
    Route::post('/demo-reset', 'resetDemo')->name('demo-reset');
    Route::get('/{report}/delete', 'confirmDelete')
        ->whereNumber('report')
        ->name('confirm-delete');
    Route::get('/{report}/navigator', 'navigatorHandoff')
        ->whereNumber('report')
        ->name('navigator-handoff');
});

Route::resource('reporting', ReportingController::class)
    ->parameters(['reporting' => 'report'])
    ->whereNumber('report');
