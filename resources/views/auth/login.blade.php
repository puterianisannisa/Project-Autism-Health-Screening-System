@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<form class="card" method="post" action="{{ route('login') }}">
    @csrf
    <h1>Log in</h1>
    <label>Email <input type="email" name="email" value="{{ old('email') }}" required></label>
    <label>Password <input type="password" name="password" required></label>
    <button>Log in</button>
    <p>New here? <a href="{{ route('register') }}">Sign up</a></p>
</form>
@endsection
