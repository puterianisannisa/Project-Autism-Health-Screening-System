@extends('reporting.layout')

@section('title', 'Edit Report')

@section('content')
<div class="doc-top-bar">
    <div>
        <h1 id="form-heading">Edit Report</h1>
        <p class="lead">{{ $report->title }}</p>
    </div>
    <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary btn-sm">&larr; Back</a>
</div>

@include('reporting._form', ['formAction' => route('reporting.update', $report)])
@endsection
