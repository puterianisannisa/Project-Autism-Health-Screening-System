@extends('layouts.app')
@section('title', 'Sign up')
@section('content')
<form class="card signup" method="post" action="{{ route('register') }}">
    @csrf
    <h1>Parent sign up</h1>
    <input type="hidden" name="role" value="parent">
    <div class="auth-pair">
        <label>Full name <input name="name" autocomplete="name" placeholder="Enter your full name" value="{{ old('name') }}" required></label>
        <label>Contact number <input name="contact_no" type="tel" autocomplete="tel" placeholder="Enter your contact number" value="{{ old('contact_no') }}" required></label>
    </div>
    <label>Email <input type="email" autocomplete="email" placeholder="Enter your email" name="email" value="{{ old('email') }}" required></label>
    <div class="auth-pair">
        <div>
            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="new-password" required>
                        <button hidden type="button" aria-label="Show password" aria-pressed="false">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path class="slash" d="M3 3L21 21"/>
            </svg>
        </button>
            </div>
        </div>
        <div>
            <label for="confirmation">Confirm password</label>
            <div class="password-field">
                <input id="confirmation" type="password" name="password_confirmation" placeholder="Confirm your password" autocomplete="new-password" required>
                        <button hidden type="button" aria-label="Show confirmation password" aria-pressed="false">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/>
                <circle cx="12" cy="12" r="3"/>
                <path class="slash" d="M3 3L21 21"/>
            </svg>
        </button>
            </div>
        </div>
    </div>
    <small>Use at least 8 characters.</small>
    <button>Create account</button>
    <p>Already registered? <a href="{{ route('login') }}">Log in</a></p>
</form>
@endsection

