@extends('reporting.layout')

@section('title', 'Edit Report · '.$report->title)

@section('content')
<div class="page-header">
    <div>
        <span class="eyebrow">Update Summary</span>
        <h1 id="form-heading">Edit Report</h1>
        <p class="lead">
            Revise attached logs, child situation notes, risk tier, or professional notes for "{{ $report->title }}".
        </p>
    </div>
    <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary">&larr; Back to Report</a>
</div>

@include('reporting._form', ['formAction' => route('reporting.update', $report)])
@endsection
