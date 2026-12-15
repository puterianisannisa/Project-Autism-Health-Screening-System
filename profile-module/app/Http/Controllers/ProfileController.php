<?php

namespace App\Http\Controllers;

use App\Models\Child;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $children = Child::where('user_id', $request->user()->id)->orderBy('id')->get();
        $child = $children->firstWhere('id', session('child_id')) ?? $children->first();

        return view('profile.show', compact('children', 'child'));
    }

    public function updateParent(Request $request)
    {
        $request->user()->update($request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$request->user()->id,
        ]));

        return back()->with('status', 'Your details are saved.');
    }

    public function storeChild(Request $request)
    {
        $child = Child::create($this->childData($request) + ['user_id' => $request->user()->id]);
        session(['child_id' => $child->id]);

        return back()->with('status', 'Child added.');
    }

    public function updateChild(Request $request, int $id)
    {
        $this->ownChild($request, $id)->update($this->childData($request));

        return back()->with('status', 'Child details are saved.');
    }

    public function selectChild(Request $request)
    {
        session(['child_id' => $this->ownChild($request, (int) $request->input('child_id'))->id]);

        return back();
    }

    // A parent can only open their own children.
    private function ownChild(Request $request, int $id): Child
    {
        return Child::where('user_id', $request->user()->id)->findOrFail($id);
    }

    private function childData(Request $request): array
    {
        return $request->validate([
            'child_name' => 'required|string|max:255',
            'birth_date' => 'required|date|before_or_equal:today',
            'gender' => 'required|in:male,female',
        ]);
    }
}
