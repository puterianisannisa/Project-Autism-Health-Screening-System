@extends('reporting.layout')

@section('title', 'Generate Report')

@section('content')
<div class="doc-top-bar">
    <div>
        <h1 id="form-heading">Generate Report</h1>
        <p class="lead">For {{ $activeChild->full_name }} ({{ $activeChild->age_months }} months · MyKid {{ $activeChild->mykid_num }})</p>
    </div>
    <a href="{{ route('reporting.index') }}" class="btn btn-secondary btn-sm">&larr; Overview</a>
</div>

@include('reporting._form', ['formAction' => route('reporting.store')])
@endsection
