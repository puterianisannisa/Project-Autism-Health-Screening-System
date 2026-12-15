<?php

namespace App\Http\Middleware;

use App\Support\ProfileStatus;
use Closure;
use Illuminate\Http\Request;

// Use on any route that needs a finished profile:
// Route::get('/x', ...)->middleware(\App\Http\Middleware\EnsureProfileComplete::class);
class EnsureProfileComplete
{
    public function handle(Request $request, Closure $next)
    {
        $todo = $request->user() ? ProfileStatus::missing($request->user()) : null;

        return $todo ? redirect()->route('profile')->withErrors(['profile' => $todo]) : $next($request);
    }
}
