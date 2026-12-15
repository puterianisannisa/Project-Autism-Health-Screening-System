@extends('layouts.app')
@section('title', 'Sign up')
@section('content')
<form class="card" method="post" action="{{ route('register') }}">
    @csrf
    <h1>Sign up</h1>
    <label>I am a <select name="role"><option value="parent">Parent / Guardian</option><option value="ngo" @selected(old('role') === 'ngo')>NGO / Clinic Administrator</option></select></label>
    <label>Contact number <input name="contact_no" value="{{ old('contact_no') }}" required></label>
    <label>Your name <input name="name" value="{{ old('name') }}" required></label>
    <label>Email <input type="email" name="email" value="{{ old('email') }}" required></label>
    <label>Password (at least 8 characters) <input type="password" name="password" required></label>
    <label>Type the password again <input type="password" name="password_confirmation" required></label>
    <button>Create account</button>
    <p>Already registered? <a href="{{ route('login') }}">Log in</a></p>
</form>
@endsection
