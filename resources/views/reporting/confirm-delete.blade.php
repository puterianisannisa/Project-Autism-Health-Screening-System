@extends('reporting.layout')

@section('title', 'Delete Report')

@section('content')
@php $riskClass = strtolower($report->risk_level); @endphp

<div class="doc-top-bar">
    <a href="{{ route('reporting.show', $report) }}" class="muted" style="font-weight: 600;">&larr; Back</a>
</div>

<section class="sheet sheet-accent-high form-sheet" aria-labelledby="confirm-delete-heading">
    <div class="sheet-pad">
        <h1 id="confirm-delete-heading">Delete this report?</h1>
        <p class="lead">This cannot be undone.</p>

        <div class="focal-next high" style="margin: 20px 0 0;">
            <strong>{{ $report->title }}</strong>
            <p>
                {{ $report->child->full_name }} · {{ $report->report_date->format('d M Y') }} ·
                <span class="signal {{ $riskClass }}" style="font-size: 0.84rem;">
                    <span class="dot" aria-hidden="true"></span>
                    {{ $report->risk_level }} Risk
                </span>
            </p>
        </div>
    </div>

    <div class="sheet-band sheet-band-subtle actions-row" style="justify-content: flex-end;">
        <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary">Cancel</a>
        <form method="POST" action="{{ route('reporting.destroy', $report) }}" class="inline-form">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger-solid">Delete Report</button>
        </form>
    </div>
</section>
@endsection
