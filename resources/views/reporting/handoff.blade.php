@extends('reporting.layout')

@section('title', 'Next-Step Navigator Handoff')

@section('content')
@php
    $riskClass = strtolower($report->risk_level);
    $isLow = $report->risk_level === 'Low';
@endphp

<nav class="journey-line" aria-label="Care journey">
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
    <a href="{{ route('reporting.index') }}" class="btn btn-secondary btn-sm">Results Visualizer</a>
</div>

<article class="sheet sheet-accent-{{ $riskClass }}">
    <header class="sheet-pad">
        <div class="focal-meta">
            <span class="traffic-badge {{ $riskClass }}">
                <span class="dot" aria-hidden="true"></span>
                {{ strtoupper($report->risk_level) }} RISK HANDOFF
                @if($report->risk_score !== null)
                    · {{ $report->risk_score }}/20
                @endif
            </span>
            <span>Module 4 (Reporting) &rarr; Module 5 (Smart Next-Step Navigator)</span>
        </div>

        <h1>{{ \App\Models\Report::navigatorPathwayForRisk($report->risk_level) }}</h1>
        <p class="lead">
            Because <strong>{{ $report->child->full_name }}</strong>'s saved report persisted a <strong>{{ $report->risk_level }}</strong> risk tier in the database, Module 5 automatically opens the pathway below.
        </p>
    </header>

    <section class="sheet-band sheet-band-subtle" style="padding: 0;">
        <div class="split-2">
            <div class="split-pane">
                <span class="kicker">Database Values Passed to Module 5</span>
                <h2 style="margin-bottom: 12px;">Persisted Report Routing</h2>
                <ul class="flat-list">
                    <li class="flat-row"><span class="muted">Child</span><strong>{{ $report->child->full_name }} (MyKid {{ $report->child->mykid_num }})</strong></li>
                    <li class="flat-row"><span class="muted">Report</span><strong>{{ $report->title }}</strong></li>
                    <li class="flat-row"><span class="muted">Saved Risk Tier</span><strong class="signal {{ $riskClass }}"><span class="dot"></span>{{ $report->risk_level }} ({{ $report->risk_score ?? 0 }}/20)</strong></li>
                    <li class="flat-row"><span class="muted">Saved Next Step</span><strong>{{ $report->next_step_action }}</strong></li>
                </ul>
            </div>

            <div class="split-pane">
                <span class="kicker">Activated Module 5 Features</span>
                <h2 style="margin-bottom: 12px;">{{ $isLow ? 'Low Risk Support Flow' : 'Moderate / High Risk Support Flow' }}</h2>
                @if($isLow)
                    <ul class="flat-list">
                        <li class="flat-row"><strong>1. Continuous Observation Check-Ins</strong><span class="muted">14-day home play &amp; communication prompts (UC11)</span></li>
                        <li class="flat-row"><strong>2. Photo / Video Feedback</strong><span class="muted">Upload everyday clips for professional review</span></li>
                        <li class="flat-row"><strong>3. Scheduled Rescreening</strong><span class="muted">Auto-escalates if a future check reaches Moderate/High</span></li>
                    </ul>
                @else
                    <ul class="flat-list">
                        <li class="flat-row"><strong>1. Malaysian NGO &amp; Clinic Directory</strong><span class="muted">Browse verified clinics with Call / WhatsApp details (UC10)</span></li>
                        <li class="flat-row"><strong>2. Consented Report &amp; Media Sharing</strong><span class="muted">Attach this M-CHAT-R report + photos/videos with consent (UC12)</span></li>
                        <li class="flat-row"><strong>3. Professional Feedback Alerts</strong><span class="muted">Notifies parent automatically when NGO/clinic replies (US010)</span></li>
                    </ul>
                @endif
            </div>
        </div>
    </section>

    <footer class="sheet-band">
        <p class="muted" style="margin: 0;">
            <strong>Integration note:</strong> Once the Smart Next-Step Navigator branch (<code>/navigator</code>) is merged into <code>main</code>, clicking <em>Continue to Next-Step Navigator</em> automatically redirects straight into the live Navigator module.
        </p>
    </footer>
</article>
@endsection
