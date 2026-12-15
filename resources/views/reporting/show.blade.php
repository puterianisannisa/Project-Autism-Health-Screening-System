@extends('reporting.layout')

@section('title', $report->title)

@section('content')
@php
    $riskClass = strtolower($report->risk_level);
    $riskTone = $riskClass === 'high' ? 'risk-high' : ($riskClass === 'moderate' ? 'risk-moderate' : '');
    $screeningsList = $report->screening_snapshots ?? [];
    $routinesList = $report->routine_snapshots ?? [];
    $completionRate = $report->routineCompletionRate();
    $navigatorUrl = $moduleLinks['navigator']['url'] ?? null;
@endphp

<div class="page-header no-print">
    <div>
        <h1>{{ $report->title }}</h1>
        <p class="lead">
            Compiled on {{ $report->report_date->format('d M Y') }} · Status: <strong>{{ $report->status }}</strong>
        </p>
    </div>
    <div class="actions-row">
        <a href="{{ route('reporting.index') }}" class="btn btn-ghost btn-sm">&larr; All Reports</a>
        <button type="button" class="btn btn-secondary btn-sm" data-print-report>Print / Save PDF</button>
        <a href="{{ route('reporting.edit', $report) }}" class="btn btn-primary btn-sm">Edit Report</a>
        <button
            type="button"
            class="btn btn-danger btn-sm"
            data-delete-action="{{ route('reporting.destroy', $report) }}"
            data-delete-label="&ldquo;{{ $report->title }}&rdquo;">
            Delete
        </button>
    </div>
</div>

{{-- BPPOKU Child Header Card --}}
<section class="card card-white" aria-labelledby="child-header-heading">
    <h2 id="child-header-heading">BPPOKU Child Summary (Bahagian A)</h2>
    <dl class="meta-grid" style="margin: 12px 0 0;">
        <div class="meta-item">
            <dt>Child Full Name</dt>
            <dd>{{ $report->child_name }}</dd>
        </div>
        <div class="meta-item">
            <dt>MyKid Number</dt>
            <dd>{{ $report->child_mykid ?: 'Not recorded' }}</dd>
        </div>
        <div class="meta-item">
            <dt>Age at Report</dt>
            <dd>{{ $report->child_age_months ? $report->child_age_months.' months' : 'Not recorded' }}</dd>
        </div>
        <div class="meta-item">
            <dt>Guardian</dt>
            <dd>{{ $activeChild['guardian_relationship'] ?? 'Parent / Guardian' }}</dd>
        </div>
        <div class="meta-item">
            <dt>Report Date</dt>
            <dd>{{ $report->report_date->format('d F Y') }}</dd>
        </div>
        <div class="meta-item">
            <dt>Report Status</dt>
            <dd><span class="status-chip">{{ $report->status }}</span></dd>
        </div>
    </dl>
</section>

{{-- Persisted Traffic-Light Risk Tier & Next-Step Routing Card --}}
<section class="hero-card {{ $riskTone }}" aria-labelledby="risk-outcome-heading">
    <div>
        <div class="actions-row" style="gap: 8px; margin-bottom: 10px;">
            <span class="risk-pill {{ $riskClass }}">
                <span class="dot" aria-hidden="true"></span>
                {{ $report->risk_level }} Risk
                @if($report->risk_score !== null)
                    · M-CHAT-R {{ $report->risk_score }}/20
                @endif
            </span>
            <span class="status-chip">Confidence: {{ $report->confidence_level }}</span>
        </div>

        <h2 id="risk-outcome-heading" style="font-size: 1.45rem;">
            Recommended Next Step: {{ $report->next_step_action }}
        </h2>
        <p style="margin: 8px 0 0; color: var(--text-secondary);">
            {{ \App\Models\Report::nextStepGuidanceForRisk($report->risk_level) }}
        </p>
    </div>

    <div class="hero-aside">
        <div class="kpi-label">Module 5 Handoff (Persisted in DB)</div>
        <h3 style="margin-top: 6px;">{{ \App\Models\Report::navigatorPathwayForRisk($report->risk_level) }}</h3>
        <p class="muted" style="margin: 6px 0 12px;">
            @if($report->risk_level === 'Low')
                Routes parent to continuous observation check-ins and scheduled rescreening.
            @else
                Routes parent to verified Malaysian NGO/Clinic directory and consented report sharing.
            @endif
        </p>
        @if($navigatorUrl)
            <a href="{{ $navigatorUrl }}" class="btn btn-primary btn-sm no-print">Continue to Smart Navigator &rarr;</a>
        @else
            <span class="status-chip">Ready for Smart Navigator handoff</span>
        @endif
    </div>
</section>

{{-- Child Situation Notes --}}
<section class="card" aria-labelledby="situation-heading">
    <h2 id="situation-heading">Child Situation Explanation (Parent Notes)</h2>
    <p style="margin: 8px 0 0; white-space: pre-line; color: var(--text-primary);">{{ $report->child_situation_notes }}</p>
</section>

{{-- Included M-CHAT-R Screening Results --}}
<section class="card card-white" aria-labelledby="included-screenings-heading">
    <h2 id="included-screenings-heading">Included M-CHAT-R Screening Results ({{ count($screeningsList) }})</h2>
    @if(count($screeningsList) === 0)
        <p class="muted" style="margin: 6px 0 0;">No M-CHAT-R screening results were attached to this report (routine-focused report).</p>
    @else
        <div tabindex="0" role="region" aria-labelledby="included-screenings-heading" class="table-wrapper" style="margin-top: 12px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Screening Date</th>
                        <th scope="col">Score</th>
                        <th scope="col">Risk Level</th>
                        <th scope="col">Confidence</th>
                        <th scope="col">Summary</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($screeningsList as $s)
                        @php $sRisk = strtolower($s['risk_level'] ?? 'low'); @endphp
                        <tr>
                            <th scope="row">{{ \Carbon\Carbon::parse($s['date'])->format('d M Y') }}</th>
                            <td data-label="Score"><strong>{{ $s['score'] ?? 0 }}/20</strong></td>
                            <td data-label="Risk Level">
                                <span class="risk-pill {{ $sRisk }}">
                                    <span class="dot" aria-hidden="true"></span>
                                    {{ $s['risk_level'] ?? 'Low' }}
                                </span>
                            </td>
                            <td data-label="Confidence">{{ $s['confidence_level'] ?? 'High' }}</td>
                            <td data-label="Summary">{{ $s['summary'] ?? 'Completed M-CHAT-R screening.' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

{{-- Included Daily Routine Logs --}}
<section class="card card-white" aria-labelledby="included-routines-heading">
    <div class="page-header" style="margin-bottom: 10px;">
        <div>
            <h2 id="included-routines-heading">Included Daily Routine Logs ({{ count($routinesList) }})</h2>
            @if($completionRate !== null)
                <p class="muted" style="margin: 0;">Selected routine completion rate: <strong>{{ $completionRate }}%</strong></p>
            @endif
        </div>
    </div>

    @if($completionRate !== null)
        <div class="progress-track" style="margin-bottom: 14px;" aria-hidden="true">
            <div class="progress-fill" style="width: {{ $completionRate }}%;"></div>
        </div>
    @endif

    @if(count($routinesList) === 0)
        <p class="muted" style="margin: 6px 0 0;">No daily routine logs were attached to this report (screening-focused report).</p>
    @else
        <div tabindex="0" role="region" aria-labelledby="included-routines-heading" class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Routine Activity</th>
                        <th scope="col">Category</th>
                        <th scope="col">Time &amp; Date</th>
                        <th scope="col">Status</th>
                        <th scope="col">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($routinesList as $r)
                        @php $rStatus = strtolower($r['status'] ?? 'pending'); @endphp
                        <tr>
                            <th scope="row">{{ $r['title'] }}</th>
                            <td data-label="Category">{{ $r['category'] ?? 'Daily Care' }}</td>
                            <td data-label="Time">{{ $r['scheduled_time'] ?? '-' }} ({{ $r['date'] ?? '-' }})</td>
                            <td data-label="Status"><span class="status-chip {{ $rStatus }}">{{ $r['status'] ?? 'Pending' }}</span></td>
                            <td data-label="Notes">{{ $r['notes'] ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@if($report->reviewer_notes)
    <section class="card card-sage" aria-labelledby="reviewer-notes-heading">
        <h2 id="reviewer-notes-heading">Professional / Reviewer Recommendation Notes</h2>
        <p style="margin: 8px 0 0; white-space: pre-line; color: var(--text-primary);">{{ $report->reviewer_notes }}</p>
    </section>
@endif

{{-- Mandatory Non-Diagnosis Clinical Disclaimer --}}
<aside class="disclaimer-box" aria-label="Clinical non-diagnosis disclaimer">
    <strong>Mandatory Clinical Disclaimer (Not a Formal ASD Diagnosis)</strong>
    {{ \App\Models\Report::CLINICAL_DISCLAIMER }}
</aside>

{{-- Notification Audit Trail for this Report --}}
<section class="card no-print" style="margin-top: 20px;" aria-labelledby="report-notifs-heading">
    <div class="page-header" style="margin-bottom: 10px;">
        <div>
            <h2 id="report-notifs-heading">Parent Notifications Triggered by This Report</h2>
            <p class="muted" style="margin: 0;">Updating this report automatically logs an alert here and in the Notification Center.</p>
        </div>
        <a href="{{ route('reporting.notifications') }}" class="btn btn-secondary btn-sm">All Notifications &rarr;</a>
    </div>

    @if($reportNotifications->isEmpty())
        <p class="muted" style="margin: 6px 0 0;">No update alerts triggered for this report yet. Click <strong>Edit Report</strong> and save a change to test the automatic parent alert.</p>
    @else
        <div class="notification-list">
            @foreach($reportNotifications as $notif)
                <div @class(['notification-card', 'unread' => !$notif->is_read])>
                    <div>
                        <strong>{{ $notif->title }}</strong>
                        <p class="muted" style="margin: 4px 0 0;">{{ $notif->message }}</p>
                    </div>
                    <span class="status-chip {{ $notif->is_read ? 'done' : 'missed' }}">
                        {{ $notif->is_read ? 'Read' : 'Unread' }}
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
