@extends('reporting.layout')

@section('title', 'Generate Report')

@section('content')
<div class="page-header">
    <div>
        <span class="eyebrow">Post-Screening Summary</span>
        <h1 id="form-heading">Generate Report</h1>
        <p class="lead">
            Choose which M-CHAT-R screening results and daily routine logs to include for {{ $activeChild->full_name }}, and explain their current situation.
        </p>
    </div>
    <a href="{{ route('reporting.index') }}" class="btn btn-secondary">&larr; Back to Visualizer</a>
</div>

@include('reporting._form', ['formAction' => route('reporting.store')])
@endsection
