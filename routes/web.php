<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/profile');

require __DIR__.'/profile.php';
