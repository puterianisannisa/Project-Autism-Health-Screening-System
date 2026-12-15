@extends('layouts.app')
@section('title', 'Home')
@section('content')
<h1>Welcome, {{ auth()->user()->name }}</h1>
<section class="card"><p>Your profile is complete. The other modules open from here.</p></section>
@endsection
