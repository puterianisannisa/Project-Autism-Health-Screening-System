<?php

use App\Http\Controllers\NavigatorController;
use Illuminate\Support\Facades\Route;

if (app()->environment('local', 'testing')) {
    Route::prefix('navigator')->name('navigator.')->controller(NavigatorController::class)->group(function () {
        Route::get('/{page?}', 'show')->name('page');
        Route::post('/scenario', 'scenario')->name('scenario');
        Route::post('/advance', 'advance')->name('advance');
        Route::post('/reset', 'reset')->name('reset');
        Route::post('/start', 'start')->name('start');
        Route::post('/entry/{day}', 'record')->whereNumber('day')->name('record');
        Route::delete('/entry/{day}', 'remove')->whereNumber('day')->name('remove');
        Route::post('/support/{place}', 'support')->name('support');
        Route::get('/sample/{place}', 'sample')->name('sample');
        Route::post('/alerts', 'preferences')->name('alerts');
    });
}

Route::get('/', function () {
    return view('welcome');
});
