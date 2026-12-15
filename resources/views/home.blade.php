@extends('layouts.app')
@section('title', 'Home')
@section('content')
<h1>Welcome, {{ auth()->user()->name }}</h1>
<x-demo-step step="1" destination="profile" label="Next · Child information" />
@endsection
