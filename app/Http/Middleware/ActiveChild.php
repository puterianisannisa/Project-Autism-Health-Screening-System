<?php

namespace App\Http\Middleware;

use App\Models\Child;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActiveChild
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->role === 'parent', 403);
        $owned = Child::where('user_id', $request->user()->id);
        $child = session('child_id') ? $owned->find(session('child_id')) : $owned->oldest('id')->first();
        if (! $child) {
            session()->forget('child_id');

            return to_route('profile')->withErrors(['child' => 'Please select or add a child first.']);
        }
        session(['child_id' => $child->id]);
        $request->attributes->set('familyChild', $child);
        if ($request->has('_child')) {
            abort_unless($request->integer('_child') === $child->id, 409, 'Child changed. Please reopen this form.');
        }
        foreach (['session', 'daily_routine', 'dailyRoutine'] as $key) {
            $item = $request->route($key);
            if (is_object($item)) {
                abort_unless((int) $item->child_id === $child->id, 404);
            }
        }

        return $next($request);
    }
}
