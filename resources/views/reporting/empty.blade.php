@extends('reporting.layout')

@section('title', 'Reporting & Analytics')

@section('content')
<div class="page-header">
    <div>
        <h1>Reporting &amp; Analytics</h1>
        <p class="lead">No child records have been seeded in this database yet.</p>
    </div>
</div>

<div class="empty-state">
    <h3>Load Sample Presentation Data</h3>
    <p>
        Click below to run <code>ReportingSeeder</code> and populate sample BPPOKU child profiles, M-CHAT-R screening results, daily routine logs, and reports.
    </p>
    <form method="POST" action="{{ route('reporting.demo-reset') }}">
        @csrf
        <button type="submit" class="btn btn-primary">Load Sample Data</button>
    </form>
</div>
@endsection
