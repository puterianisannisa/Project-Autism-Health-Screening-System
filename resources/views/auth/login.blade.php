@extends('layouts.app')
@php($admin = request()->routeIs('admin.login'))
@section('title', $admin ? 'Admin login' : 'Log in')
@section('content')
<form class="card" method="post" action="{{ route($admin ? 'admin.authenticate' : 'login') }}">
    @csrf
    <h1>{{ $admin ? 'Admin login' : 'Log in' }}</h1>
    <nav class="account-choice" aria-label="Account type">
        <a href="{{ route('login') }}" @unless($admin) aria-current="page" @endunless>Parent / Guardian</a>
        <a href="{{ route('admin.login') }}" @if($admin) aria-current="page" @endif>NGO / Admin</a>
    </nav>
    @if($admin)
        <label>Admin username <input name="username" placeholder="Enter your staff ID" value="{{ old('username') }}" autocomplete="username" required></label>
    @endif
    <label>Email <input type="email" autocomplete="email" placeholder="Enter your email" name="email" value="{{ old('email') }}" required></label>
    <label for="password">Password</label>
    <div class="password-field">
        <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                <button hidden type="button" aria-label="Show password" aria-pressed="false">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path class="slash" d="M3 3L21 21"/>
            </svg>
        </button>
    </div>
    <button>Log in</button>
    @unless($admin)<p>New here? <a href="{{ route('register') }}">Sign up</a></p>@endunless
</form>
@endsection
