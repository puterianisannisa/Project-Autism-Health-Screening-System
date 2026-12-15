<?php

use App\Http\Controllers\ScreeningController;
use Illuminate\Support\Facades\Route;

Route::resource('screening', ScreeningController::class)->parameters([
    'screening' => 'session',
]);