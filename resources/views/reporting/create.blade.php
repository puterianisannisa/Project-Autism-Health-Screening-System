@extends('reporting.layout')

@section('title', 'Build New Report')

@section('content')
<div class="page-header">
    <div>
        <h1 id="form-heading">Build New Report</h1>
        <p class="lead">
            Select screening results and daily routine logs for {{ $activeChild->full_name }} and explain their current situation.
        </p>
    </div>
    <a href="{{ route('reporting.index') }}" class="btn btn-secondary">&larr; Back to Overview</a>
</div>

@include('reporting._form', ['formAction' => route('reporting.store')])
@endsection
