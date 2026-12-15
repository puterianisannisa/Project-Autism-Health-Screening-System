@extends('reporting.layout')

@section('title', 'Edit Report · '.$report->title)

@section('content')
<div class="doc-top-bar">
    <div>
        <span class="kicker">Revise Report</span>
        <h1 id="form-heading">Edit Report</h1>
        <p class="lead">
            Update attached logs, child situation notes, risk tier, or reviewer guidance for "{{ $report->title }}".
        </p>
    </div>
    <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary btn-sm">&larr; Back to Report</a>
</div>

@include('reporting._form', ['formAction' => route('reporting.update', $report)])
@endsection
