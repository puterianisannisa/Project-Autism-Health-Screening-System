@extends('reporting.layout')

@section('title', 'Confirm Delete · '.$report->title)

@section('content')
@php $riskClass = strtolower($report->risk_level); @endphp

<div class="doc-top-bar">
    <a href="{{ route('reporting.show', $report) }}" class="muted" style="font-weight: 600;">&larr; Back to Report</a>
</div>

<section class="sheet sheet-accent-high form-sheet" aria-labelledby="confirm-delete-heading">
    <div class="sheet-pad">
        <span class="kicker">Confirm Deletion</span>
        <h1 id="confirm-delete-heading">Delete this generated report?</h1>
        <p class="lead">
            You are about to permanently remove this report from the database. Past notification records will remain safely in the audit trail.
        </p>

        <div class="focal-next high" style="margin: 22px 0 0;">
            <strong>{{ $report->title }}</strong>
            <p>
                Child: {{ $report->child->full_name }} · Date: {{ $report->report_date->format('d F Y') }} ·
                <span class="signal {{ $riskClass }}" style="font-size: 0.84rem;">
                    <span class="dot" aria-hidden="true"></span>
                    {{ $report->risk_level }} Risk
                </span>
                · {{ $report->screenings_count }} screening(s), {{ $report->routines_count }} routine(s)
            </p>
        </div>
    </div>

    <div class="sheet-band sheet-band-subtle actions-row" style="justify-content: flex-end;">
        <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary">Cancel</a>
        <form method="POST" action="{{ route('reporting.destroy', $report) }}" class="inline-form">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger-solid">Confirm Delete Report</button>
        </form>
    </div>
</section>
@endsection
