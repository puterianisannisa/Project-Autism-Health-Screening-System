<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'role' => 'required|in:parent',
            'name' => 'required|string|max:255',
            'contact_no' => 'required|string|max:20',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|min:8|confirmed',
        ]);

        // forceFill, because the default User model does not list the new columns.
        $user = (new User)->forceFill(['password' => Hash::make($data['password'])] + $data);
        $user->save();
        Auth::login($user);
        $this->startSession($request);

        return redirect()->route('profile')->with('status', 'Welcome! Please complete your profile first.');
    }

    public function login(Request $request): RedirectResponse
    {
        $admin = $request->routeIs('admin.authenticate');
        $rules = ['email' => 'required|email', 'password' => 'required|string'];
        if ($admin) {
            $rules['username'] = 'required|string|max:50';
        }
        $fields = $request->validate($rules);
        $credentials = [
            'email' => $fields['email'],
            'password' => $fields['password'],
            'role' => $admin ? 'ngo' : 'parent',
        ];
        if ($admin) {
            $credentials['staff_id'] = $fields['username'];
        }
        if (! Auth::attempt($credentials)) {
            return to_route($admin ? 'admin.login' : 'login')
                ->withErrors(['email' => 'Check your login details and selected account type.'])
                ->onlyInput('email', 'username');
        }
        $this->startSession($request);

        return to_route('home');
    }

    public function logout(Request $request)
    {
        UserSession::where('id', session('user_session_id'))->update(['is_active' => false]);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function startSession(Request $request): void
    {
        $request->session()->regenerate();
        $record = UserSession::create([
            'user_id' => Auth::id(),
            'login_time' => now(),
            'ip_address' => $request->ip(),
        ]);
        session(['user_session_id' => $record->id]);
    }
}
