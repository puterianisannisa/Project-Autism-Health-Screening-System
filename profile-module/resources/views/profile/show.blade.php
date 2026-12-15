@extends('layouts.app')
@section('title', 'Profile')
@section('content')
<header>
    <h1>{{ $child ? $child->child_name.', '.$child->ageInMonths().' months' : 'Add your child' }}</h1>
    @if ($children->count() > 1)
    <form class="switch" method="post" action="{{ route('children.select') }}">
        @csrf
        <span>Which child?</span>
        @foreach ($children as $c)
            <button name="child_id" value="{{ $c->id }}" class="{{ $c->id === $child->id ? 'on' : '' }}">{{ $c->child_name }}</button>
        @endforeach
    </form>
    @endif
</header>

@if ($child)
<form class="card" method="post" action="{{ route('children.update', $child->id) }}">
    @csrf @method('PUT')
    <h2>Child profile</h2>
    @include('profile.fields', ['item' => $child])
    <button>Save child</button>
</form>
@endif

<form class="card" method="post" action="{{ route('profile.update') }}">
    @csrf @method('PUT')
    <h2>Parent profile</h2>
    <label>Name <input name="name" value="{{ auth()->user()->name }}" required></label>
    <label>Email <input type="email" name="email" value="{{ auth()->user()->email }}" required></label>
    <button>Save my details</button>
</form>

<details class="card" @if (! $child) open @endif>
    <summary>Add a child</summary>
    <form method="post" action="{{ route('children.store') }}">
        @csrf
        @include('profile.fields', ['item' => null])
        <button>Add child</button>
    </form>
</details>
@endsection
