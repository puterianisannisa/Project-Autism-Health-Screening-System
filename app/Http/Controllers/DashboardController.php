<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\FamilyData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        if ($user->role === 'ngo') {
            return view('admin-dashboard', compact('user'));
        }

        $children = Child::with('document')->where('user_id', $user->id)->orderBy('id')->get();
        $child = $children->firstWhere('id', session('child_id')) ?? $children->first();
        session(['child_id' => $child?->id]);
        $data = $child ? FamilyData::summary($child) : [];
        $routines = $data['routines'] ?? collect();

        return view('home', compact('user', 'children', 'child') + $data + ['total' => $routines->count(), 'done' => $routines->where('is_completed', true)->count()]);
    }
}
