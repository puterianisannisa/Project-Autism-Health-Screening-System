@extends('reporting.layout')

@section('title', 'Generate Report')

@section('content')
<div class="doc-top-bar">
    <div>
        <span class="kicker">Post-Screening Summary</span>
        <h1 id="form-heading">Generate Report</h1>
        <p class="lead">
            Select screening results and daily routine logs for {{ $activeChild->full_name }} and add your situation notes.
        </p>
    </div>
    <a href="{{ route('reporting.index') }}" class="btn btn-secondary btn-sm">&larr; Back to Visualizer</a>
</div>

@include('reporting._form', ['formAction' => route('reporting.store')])
@endsection
