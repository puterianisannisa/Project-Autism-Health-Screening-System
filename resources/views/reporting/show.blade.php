@extends('reporting.layout')

@section('title', $report->title)

@section('content')
@php
    $riskClass = strtolower($report->risk_level);
    $riskTone = $riskClass === 'high' ? 'risk-high' : ($riskClass === 'moderate' ? 'risk-moderate' : '');
    $completionRate = $report->routineCompletionRate();
    $navigatorUrl = $moduleLinks['navigator']['url'] ?? null;

    $donutCirc = 326.73;
    $donutDash = $completionRate !== null ? round(($completionRate / 100) * $donutCirc, 1) : 0;
@endphp

<div class="page-header no-print">
    <div>
        <span class="eyebrow">Visual Screening &amp; Care Report</span>
        <h1>{{ $report->title }}</h1>
        <p class="lead">
            Generated {{ $report->report_date->format('d F Y') }} · Status: <strong>{{ $report->status }}</strong>
        </p>
    </div>
    <div class="actions-row">
        <a href="{{ route('reporting.index') }}" class="btn btn-ghost btn-sm">&larr; Results Visualizer</a>
        <a href="{{ route('reporting.edit', $report) }}" class="btn btn-primary btn-sm">Edit Report</a>
        <form method="POST" action="{{ route('reporting.destroy', $report) }}" class="inline-form">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">Delete Report</button>
        </form>
    </div>
</div>

{{-- Visual Risk Outcome & Gauge Hero --}}
<section class="visual-hero {{ $riskTone }}" aria-labelledby="risk-outcome-heading">
    <div class="hero-copy">
        <div class="actions-row" style="gap: 8px;">
            <span class="risk-pill {{ $riskClass }}">
                <span class="dot" aria-hidden="true"></span>
                {{ $report->risk_level }} Risk
                @if($report->risk_score !== null)
                    · M-CHAT-R {{ $report->risk_score }}/20
                @endif
            </span>
            <span class="status-chip">Confidence: {{ $report->confidence_level }}</span>
            <span class="status-chip">{{ $report->status }}</span>
        </div>

        <h2 id="risk-outcome-heading" style="margin-top: 12px; font-size: 1.55rem;">
            Recommended Next Step: {{ $report->next_step_action }}
        </h2>

        <p class="hero-story" style="margin-bottom: 14px;">
            {{ \App\Models\Report::nextStepGuidanceForRisk($report->risk_level) }}
        </p>

        <div class="hero-takeaway">
            <strong>Next-Step Navigator Pathway (Saved in Database)</strong>
            <span>{{ \App\Models\Report::navigatorPathwayForRisk($report->risk_level) }}</span>
        </div>

        @if($navigatorUrl)
            <a href="{{ $navigatorUrl }}" class="btn btn-primary btn-sm no-print">Continue to Smart Navigator &rarr;</a>
        @endif
    </div>

    @include('reporting._risk_gauge', [
        'score' => $report->risk_score ?? 0,
        'riskLevel' => $report->risk_level,
        'confidenceLevel' => $report->confidence_level,
    ])
</section>

{{-- Child Profile Strip + Parent Situation Story --}}
<div class="viz-grid">
    <section class="viz-card white" aria-labelledby="child-header-heading">
        <div>
            <span class="eyebrow">BPPOKU Bahagian A</span>
            <h2 id="child-header-heading">Child Profile Header</h2>
        </div>
        <dl class="meta-grid" style="margin: 0; grid-template-columns: repeat(2, minmax(0, 1fr));">
            <div class="meta-item">
                <dt>Child Full Name</dt>
                <dd>{{ $report->child->full_name }}</dd>
            </div>
            <div class="meta-item">
                <dt>MyKid Number</dt>
                <dd>{{ $report->child->mykid_num }}</dd>
            </div>
            <div class="meta-item">
                <dt>Age at Report</dt>
                <dd>{{ $report->child->age_months }} months</dd>
            </div>
            <div class="meta-item">
                <dt>Guardian</dt>
                <dd>{{ $report->child->guardian_relationship }}</dd>
            </div>
        </dl>
    </section>

    <section class="viz-card" aria-labelledby="situation-heading">
        <div>
            <span class="eyebrow">In the Parent's Words</span>
            <h2 id="situation-heading">Child Situation Explanation</h2>
        </div>
        <p class="pre-wrap" style="margin: 0; color: var(--text-primary); font-size: 0.96rem;">{{ $report->child_situation_notes }}</p>
    </section>
</div>

{{-- Included Screenings & Routine Visual Breakdown --}}
<div class="viz-grid">
    <section class="viz-card white" aria-labelledby="included-screenings-heading">
        <div>
            <span class="eyebrow">Module 2 Input</span>
            <h2 id="included-screenings-heading">Attached M-CHAT-R Screenings ({{ $report->screenings->count() }})</h2>
        </div>

        @forelse($report->screenings as $screening)
            @php
                $sRisk = strtolower($screening->risk_level);
                $pct = min(100, (int) round(($screening->score / 20) * 100));
            @endphp
            <div style="padding: 14px 16px; border-radius: 14px; background: var(--surface-card-warm); border: 1px solid var(--border-subtle);">
                <div class="viz-header" style="margin-bottom: 6px;">
                    <strong>{{ $screening->screening_date->format('d F Y') }}</strong>
                    <span class="risk-pill {{ $sRisk }}">
                        <span class="dot" aria-hidden="true"></span>
                        {{ $screening->risk_level }} ({{ $screening->score }}/20)
                    </span>
                </div>
                <div class="progress-track" aria-hidden="true">
                    <div class="progress-fill {{ $sRisk }}" style="width: {{ max(6, $pct) }}%;"></div>
                </div>
                <p class="muted" style="margin: 8px 0 0;">Confidence: <strong>{{ $screening->confidence_level }}</strong> · {{ $screening->summary }}</p>
            </div>
        @empty
            <p class="muted" style="margin: 0;">No M-CHAT-R screening results were attached to this report.</p>
        @endforelse
    </section>

    <section class="viz-card sage" aria-labelledby="included-routines-heading">
        <div class="viz-header">
            <div>
                <span class="eyebrow">Module 4 Input</span>
                <h2 id="included-routines-heading">Attached Daily Routines ({{ $report->routines->count() }})</h2>
            </div>
            @if($completionRate !== null)
                <span class="status-chip done">{{ $completionRate }}% done</span>
            @endif
        </div>

        @if($report->routines->isEmpty())
            <p class="muted" style="margin: 0;">No daily routine logs were attached to this report.</p>
        @else
            <div class="donut-layout">
                <div class="donut-wrap">
                    <svg width="136" height="136" viewBox="0 0 136 136" role="img" aria-label="Attached routine adherence {{ $completionRate ?? 0 }} percent">
                        <circle cx="68" cy="68" r="52" fill="#FFFFFF" stroke="#D5EDDF" stroke-width="14"/>
                        <circle cx="68" cy="68" r="52" fill="none" stroke="#3B9444" stroke-width="14"
                                stroke-linecap="round"
                                stroke-dasharray="{{ $donutDash }} {{ $donutCirc }}"
                                transform="rotate(-90 68 68)"/>
                        <text x="68" y="66" text-anchor="middle" font-size="25" font-weight="800" fill="#083C2F" class="num">{{ $completionRate ?? 0 }}%</text>
                        <text x="68" y="84" text-anchor="middle" font-size="10" font-weight="700" fill="#3A5F55">COMPLETED</text>
                    </svg>
                </div>

                <div class="rhythm-list">
                    @foreach($report->routines as $routine)
                        @php $rStatus = strtolower($routine->status); @endphp
                        <div class="rhythm-item">
                            <div>
                                <div style="font-weight: 700; color: var(--brand-forest-dark);">{{ $routine->title }}</div>
                                <div class="rhythm-meta">{{ $routine->category }} · {{ $routine->scheduled_time }} ({{ $routine->log_date->format('Y-m-d') }})</div>
                            </div>
                            <span class="status-chip {{ $rStatus }}">{{ $routine->status }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
</div>

@if($report->reviewer_notes)
    <section class="card card-sage" aria-labelledby="reviewer-notes-heading">
        <span class="eyebrow">Professional Guidance</span>
        <h2 id="reviewer-notes-heading">Reviewer Recommendation Notes</h2>
        <p class="pre-wrap" style="margin: 8px 0 0; color: var(--text-primary);">{{ $report->reviewer_notes }}</p>
    </section>
@endif

<aside class="disclaimer-box" aria-label="Clinical non-diagnosis disclaimer">
    <strong>Mandatory Clinical Disclaimer (Not a Formal ASD Diagnosis)</strong>
    {{ \App\Models\Report::CLINICAL_DISCLAIMER }}
</aside>

<section class="card no-print" style="margin-top: 20px;" aria-labelledby="report-notifs-heading">
    <div class="page-header" style="margin-bottom: 10px;">
        <div>
            <h2 id="report-notifs-heading">Parent Notifications Triggered by This Report</h2>
            <p class="muted" style="margin: 0;">Updating this report automatically logs an alert here and in the Notification Center.</p>
        </div>
        <a href="{{ route('reporting.notifications') }}" class="btn btn-secondary btn-sm">All Notifications &rarr;</a>
    </div>

    @forelse($report->notifications as $notif)
        @if($loop->first)
            <div class="notification-list">
        @endif
        <div @class(['notification-card', 'unread' => !$notif->is_read])>
            <div>
                <strong>{{ $notif->title }}</strong>
                <p class="muted" style="margin: 4px 0 0;">{{ $notif->message }}</p>
            </div>
            <span class="status-chip {{ $notif->is_read ? 'done' : 'missed' }}">
                {{ $notif->is_read ? 'Read' : 'Unread' }}
            </span>
        </div>
        @if($loop->last)
            </div>
        @endif
    @empty
        <p class="muted" style="margin: 6px 0 0;">No update alerts triggered for this report yet. Click <strong>Edit Report</strong> and save a change to notify the parent automatically.</p>
    @endforelse
</section>
@endsection
