@extends('reporting.layout')

@section('title', 'Next-Step Navigator')

@section('content')
@php
    $riskClass = strtolower($report->risk_level);
    $isLow = $report->risk_level === 'Low';
@endphp

<nav class="journey-line" aria-label="Screening steps">
    <span class="done">1. Profile &#10003;</span>
    <span class="sep" aria-hidden="true">/</span>
    <span class="done">2. Screening &#10003;</span>
    <span class="sep" aria-hidden="true">/</span>
    <span class="done">3. Daily Routine &#10003;</span>
    <span class="sep" aria-hidden="true">/</span>
    <span class="done">4. Reporting &#10003;</span>
    <span class="sep" aria-hidden="true">/</span>
    <span class="current" aria-current="step">5. Next-Step Navigator</span>
</nav>

<div class="doc-top-bar">
    <a href="{{ route('reporting.show', $report) }}" class="muted" style="font-weight: 600;">&larr; Back to Report</a>
    <a href="{{ route('reporting.index') }}" class="btn btn-secondary btn-sm">Overview</a>
</div>

<article class="sheet sheet-accent-{{ $riskClass }}">
    <header class="sheet-pad">
        <div class="focal-meta">
            <span class="traffic-badge {{ $riskClass }}">
                <span class="dot" aria-hidden="true"></span>
                {{ strtoupper($report->risk_level) }} RISK
                @if($report->risk_score !== null)
                    · {{ $report->risk_score }}/20
                @endif
            </span>
        </div>

        <h1>{{ \App\Models\Report::navigatorPathwayForRisk($report->risk_level) }}</h1>
        <p class="lead">
            Recommended next steps for <strong>{{ $report->child->full_name }}</strong> based on this report.
        </p>
    </header>

    <section class="sheet-band sheet-band-subtle" style="padding: 0;">
        <div class="split-2">
            <div class="split-pane">
                <h2 style="margin-bottom: 12px;">Report Summary</h2>
                <ul class="flat-list">
                    <li class="flat-row"><span class="muted">Child</span><strong>{{ $report->child->full_name }} ({{ $report->child->mykid_num }})</strong></li>
                    <li class="flat-row"><span class="muted">Report</span><strong>{{ $report->title }}</strong></li>
                    <li class="flat-row"><span class="muted">Risk Level</span><strong class="signal {{ $riskClass }}"><span class="dot"></span>{{ $report->risk_level }} ({{ $report->risk_score ?? 0 }}/20)</strong></li>
                    <li class="flat-row"><span class="muted">Next Step</span><strong>{{ $report->next_step_action }}</strong></li>
                </ul>
            </div>

            <div class="split-pane">
                <h2 style="margin-bottom: 12px;">Recommended Actions</h2>
                @if($isLow)
                    <ul class="flat-list">
                        <li class="flat-row"><strong>1. Home Observation</strong><span class="muted">Track play and communication over 14 days</span></li>
                        <li class="flat-row"><strong>2. Photo / Video Check</strong><span class="muted">Upload clips if you want a professional opinion</span></li>
                        <li class="flat-row"><strong>3. Repeat Screening</strong><span class="muted">Rescreen on schedule or if new concerns appear</span></li>
                    </ul>
                @else
                    <ul class="flat-list">
                        <li class="flat-row"><strong>1. Find a Clinic or NGO</strong><span class="muted">Browse verified Malaysian clinics and NGOs with direct contact</span></li>
                        <li class="flat-row"><strong>2. Share Report &amp; Media</strong><span class="muted">Send this report with photos or videos after giving consent</span></li>
                        <li class="flat-row"><strong>3. Receive Feedback</strong><span class="muted">Get notified when a clinician responds to your questions</span></li>
                    </ul>
                @endif
            </div>
        </div>
    </section>
</article>
@endsection
