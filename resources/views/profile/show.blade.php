@extends('layouts.app')
@section('title', 'Profile')
@section('content')
<h1>{{ $user->role === 'ngo' ? 'NGO / Clinic profile' : 'My family profile' }}</h1>
@php($todo = \App\Support\ProfileStatus::missing($user))
@if ($todo)
    <p class="error">To open other pages, finish your profile. {{ $todo }}</p>
@endif

@if ($user->role === 'parent' && ! $todo)
    <div id="children"></div>
    @if($child)
        <p><a href="{{ route('screening.index') }}">Screening for {{ $child->child_name }} →</a></p>
    @else
        <p>Add your first child to begin screening.</p>
    @endif
    @if ($children->count() > 1)
    <form class="switch" method="post" action="{{ route('children.select') }}">
        @csrf
        <span>Which child?</span>
        @foreach ($children as $c)
            <button name="child_id" value="{{ $c->id }}" class="{{ $c->id === $child->id ? 'on' : '' }}">{{ $c->child_name }}</button>
        @endforeach
    </form>
    @endif

    @if ($child)
    <section class="card">
        <h2>{{ $child->child_name }}, {{ $child->ageLabel() }}</h2>
        <form method="post" action="{{ route('children.update', $child->id) }}">
            @csrf @method('PUT')
            @include('profile.fields', ['item' => $child])
            <button>Save child</button>
        </form>
        <form method="post" action="{{ route('children.destroy', $child->id) }}" onsubmit="return confirm('Delete this child and their screenings, reports, observations and routines?')">
            @csrf @method('DELETE')
            <button class="danger">Delete child</button>
        </form>
    </section>

    <section class="card">
        <h2>BPPOKU (Bahagian A)</h2>
        <p>Status: {{ $child->document?->jkm_reg_status ?? 'Not filled in yet' }}</p>
        <a href="{{ route('bppoku.show', $child->id) }}">Open BPPOKU form →</a>
    </section>
    @endif

    <details class="card" @if (! $child) open @endif>
        <summary>Add a child</summary>
        <form method="post" action="{{ route('children.store') }}">
            @csrf
            @include('profile.fields', ['item' => null])
            <button>Add child</button>
        </form>
    </details>
@endif

<section class="card">
    <h2 id="account">{{ $user->role === 'ngo' ? 'Administrator details' : 'Parent details' }}</h2>
    <form method="post" action="{{ route('profile.update') }}">
        @csrf @method('PUT')
        <label>Full name <input name="name" value="{{ $user->name }}" required></label>
        <label>Contact number <input name="contact_no" value="{{ $user->contact_no }}" required></label>
        <label>Email <input type="email" name="email" value="{{ $user->email }}" required></label>
        @if ($user->role === 'ngo')
            <label>Staff ID <input name="staff_id" value="{{ $user->staff_id }}" required></label>
            <label>Department <input name="department" value="{{ $user->department }}" required></label>
        @else
            <label>Relationship to child <input name="relationship" value="{{ $user->relationship }}" required></label>
        @endif
        <label>New password (leave empty to keep the old one) <input type="password" name="password"></label>
        <button>Save my details</button>
    </form>
</section>

@unless ($todo)
<section class="card">
    <h2>Login history</h2>
    @forelse ($logins as $l)
        <p>{{ $l->login_time }} · {{ $l->ip_address }} · {{ $l->is_active ? 'Active' : 'Ended' }}</p>
    @empty
        <p>No login records.</p>
    @endforelse
    <form method="post" action="{{ route('logins.clear') }}">
        @csrf @method('DELETE')
        <button class="danger">Delete history</button>
    </form>
</section>

<details class="card">
    <summary>Delete my account</summary>
    <form method="post" action="{{ route('profile.destroy') }}" onsubmit="return confirm('Delete your account and all its data?')">
        @csrf @method('DELETE')
        <label>Type your password <input type="password" name="current_password" required></label>
        <button class="danger">Delete account</button>
    </form>
</details>
@endunless
@endsection
