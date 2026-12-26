<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\UserSession;
use App\Support\BppokuForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    // Account and role profile
    public function show(Request $request)
    {
        $id = $request->user()->id;
        $children = Child::with('document')->where('user_id', $id)->orderBy('id')->get();

        return view('profile.show', [
            'user' => $request->user(),
            'children' => $children,
            'child' => $children->firstWhere('id', session('child_id')) ?? $children->first(),
            'logins' => UserSession::where('user_id', $id)->latest('id')->limit(5)->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $role = $user->role === 'ngo'
            ? ['staff_id' => 'required|string|max:50', 'department' => 'required|string|max:100']
            : ['relationship' => 'required|string|max:30'];

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'contact_no' => 'required|string|max:20',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|min:8',
        ] + $role);

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }
        $user->forceFill($data)->save();

        return back()->with('status', 'Your profile is saved.');
    }

    public function destroy(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password']);
        $user = $request->user();
        $paths = Child::where('user_id', $user->id)->get()->flatMap(fn (Child $child) => $child->privatePaths());
        Auth::logout();
        $user->delete();
        Storage::disk('local')->delete($paths->all());
        $request->session()->invalidate();

        return redirect()->route('register')->with('status', 'Your account is deleted.');
    }

    // Child profile (parents only)
    public function storeChild(Request $request)
    {
        $this->parentOnly($request);
        $child = Child::create($this->childData($request) + ['user_id' => $request->user()->id]);
        session(['child_id' => $child->id]);

        return to_route('screening.create')->with('status', 'Child added.');
    }

    public function updateChild(Request $request, int $id)
    {
        $child = $this->ownChild($request, $id);
        $child->update($this->childData($request, $child->id));

        return back()->with('status', 'Child details are saved.');
    }

    public function destroyChild(Request $request, int $id)
    {
        $child = $this->ownChild($request, $id);
        $paths = $child->privatePaths();
        $child->delete();
        Storage::disk('local')->delete($paths);

        session()->forget('child_id');

        return back()->with('status', 'Child deleted.');
    }

    public function selectChild(Request $request)
    {
        session(['child_id' => $this->ownChild($request, (int) $request->input('child_id'))->id]);

        $destination = $request->input('destination');
        if (in_array($destination, ['home', 'daily-routines.index', 'screening.index', 'reporting.index', 'notifications', 'navigator.page'], true)) {
            $view = $request->input('view');
            $keepView = $destination === 'daily-routines.index' && in_array($view, ['schedule', 'checklist', 'plan', 'progress'], true);

            return to_route($destination, $keepView ? ['view' => $view] : []);
        }

        return $request->boolean('dashboard') ? to_route('home') : back();
    }

    // BPPOKU Bahagian A: one for each child
    public function showDocument(Request $request, int $id)
    {
        $child = $this->ownChild($request, $id);
        $parent = $request->user();
        $doc = $child->document;

        return view('profile.bppoku', [
            'child' => $child,
            'doc' => $doc,
            'sections' => BppokuForm::sections(),
            'values' => $doc?->form_data ?? ['w_nama' => $parent->name, 'w_tel_bimbit' => $parent->contact_no, 'w_emel' => $parent->email],
        ]);
    }

    public function saveDocument(Request $request, int $id)
    {
        $child = $this->ownChild($request, $id);
        $doc = $child->document;
        $strict = $request->input('action') === 'submit' || ($doc && $doc->jkm_reg_status !== 'Draft');
        $form = $request->validate(BppokuForm::rules($strict), [], BppokuForm::labels())['form'] ?? [];

        // Status and date are set by the system, not typed by the parent.
        $status = $doc?->jkm_reg_status ?? 'Draft';
        if ($status === 'Draft' && $request->input('action') === 'submit') {
            $status = 'Submitted';
        }

        $child->document()->updateOrCreate([], [
            'form_data' => $form,
            'jkm_reg_status' => $status,
            'submission_date' => $status === 'Draft' ? null : ($doc?->submission_date ?? now()->toDateString()),
        ]);

        return redirect()->route('profile')->with('status', $request->input('action') === 'submit' ? 'BPPOKU form submitted.' : 'BPPOKU form saved.');
    }

    public function destroyDocument(Request $request, int $id)
    {
        $this->ownChild($request, $id)->document()->where('jkm_reg_status', 'Draft')->delete();

        return redirect()->route('profile')->with('status', 'BPPOKU draft deleted.');
    }

    public function clearLogins(Request $request)
    {
        UserSession::where('user_id', $request->user()->id)->delete();

        return back()->with('status', 'Login history deleted.');
    }

    private function parentOnly(Request $request): void
    {
        abort_unless($request->user()->role === 'parent', 403);
    }

    private function ownChild(Request $request, int $id): Child
    {
        $this->parentOnly($request);

        return Child::where('user_id', $request->user()->id)->findOrFail($id);
    }

    private function childData(Request $request, ?int $ignore = null): array
    {
        return $request->validate([
            'child_name' => 'required|string|max:100',
            'my_kid_no' => ['required', 'digits:12', Rule::unique('children')->ignore($ignore)],
            'birth_date' => 'required|date|before_or_equal:today',
            'gender' => 'required|in:male,female',
        ]);
    }
}
