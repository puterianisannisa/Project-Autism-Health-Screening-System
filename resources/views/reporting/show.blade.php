@extends('reporting.layout')

@section('title', $report->title)

@section('content')
@php
    $riskClass = strtolower($report->risk_level);
    $completionRate = $report->routineCompletionRate();
    $navigatorUrl = $moduleLinks['navigator']['url'] ?? route('reporting.navigator-handoff', $report);

    $donutCirc = 301.59;
    $donutDash = $completionRate !== null ? round(($completionRate / 100) * $donutCirc, 1) : 0;
@endphp

<div class="doc-top-bar no-print">
    <a href="{{ route('reporting.index') }}" class="muted" style="font-weight: 600;">&larr; Overview</a>
    <div class="actions-row" style="gap: 6px;">
        <a href="{{ route('reporting.edit', $report) }}" class="btn btn-primary btn-sm">Edit Report</a>
        <a href="{{ route('reporting.confirm-delete', $report) }}" class="btn btn-danger-text btn-sm">Delete</a>
    </div>
</div>

<article class="sheet sheet-accent-{{ $riskClass }}">
    <header class="sheet-pad" style="padding-bottom: 22px;">
        <span class="kicker">Screening Report · BPPOKU Bahagian A</span>
        <h1>{{ $report->title }}</h1>
        <div class="doc-header-meta">
            <span>Child: <strong>{{ $report->child->full_name }}</strong> ({{ $report->child->age_months }}m)</span>
            <span>MyKid: <strong>{{ $report->child->mykid_num }}</strong></span>
            <span>Guardian: <strong>{{ $report->child->guardian_relationship }}</strong></span>
            <span>Date: <strong>{{ $report->report_date->format('d M Y') }}</strong></span>
            <span>Status: <strong>{{ $report->status }}</strong></span>
        </div>
    </header>

    <section class="sheet-band sheet-band-subtle" aria-labelledby="risk-outcome-heading">
        <div class="focal-stage">
            <div>
                <div class="focal-meta">
                    <span class="traffic-badge {{ $riskClass }}">
                        <span class="dot" aria-hidden="true"></span>
                        {{ strtoupper($report->risk_level) }} RISK
                        @if($report->risk_score !== null)
                            · {{ $report->risk_score }}/20
                        @endif
                    </span>
                    <span>Confidence: {{ $report->confidence_level }}</span>
                </div>

                <h2 id="risk-outcome-heading" style="font-size: 1.48rem;">
                    Next Step: {{ $report->next_step_action }}
                </h2>

                <p class="secondary" style="margin: 8px 0 16px; max-width: 58ch;">
                    {{ \App\Models\Report::nextStepGuidanceForRisk($report->risk_level) }}
                </p>

                <a href="{{ $navigatorUrl }}" class="btn btn-primary btn-sm no-print">Open Next-Step Navigator &rarr;</a>
            </div>

            @include('reporting._risk_gauge', [
                'score' => $report->risk_score ?? 0,
                'riskLevel' => $report->risk_level,
                'confidenceLevel' => $report->confidence_level,
            ])
        </div>
    </section>

    <section class="sheet-band" aria-labelledby="situation-heading">
        <h2 id="situation-heading">Parent Notes</h2>
        <p class="narrative-block pre-wrap">{{ $report->child_situation_notes }}</p>

        @if($report->reviewer_notes)
            <div style="margin-top: 22px; padding-top: 18px; border-top: 1px solid #EBF3F0;">
                <h3>Reviewer Notes</h3>
                <p class="secondary pre-wrap" style="margin: 6px 0 0; max-width: 72ch;">{{ $report->reviewer_notes }}</p>
            </div>
        @endif
    </section>

    <section class="sheet-band" style="padding: 0;" aria-label="Included screening and routine records">
        <div class="split-2">
            <div class="split-pane">
                <div class="pane-head">
                    <h2>M-CHAT-R Results ({{ $report->screenings->count() }})</h2>
                </div>

                @forelse($report->screenings as $screening)
                    @php
                        $sRisk = strtolower($screening->risk_level);
                        $pct = min(100, (int) round(($screening->score / 20) * 100));
                    @endphp
                    <div class="screening-line">
                        <div class="pane-head" style="margin-bottom: 4px;">
                            <strong style="font-size: 0.92rem;">{{ $screening->screening_date->format('d M Y') }}</strong>
                            <span class="signal {{ $sRisk }}" style="font-size: 0.82rem;">
                                <span class="dot" aria-hidden="true"></span>
                                {{ $screening->risk_level }} · {{ $screening->score }}/20
                            </span>
                        </div>
                        <div class="bar-track" aria-hidden="true">
                            <div class="bar-fill {{ $sRisk }}" style="width: {{ max(6, $pct) }}%;"></div>
                        </div>
                        <p class="muted" style="margin: 4px 0 0;">{{ $screening->summary }}</p>
                    </div>
                @empty
                    <p class="muted">No screening results included.</p>
                @endforelse
            </div>

            <div class="split-pane">
                <div class="pane-head">
                    <h2>Daily Routines ({{ $report->routines->count() }})</h2>
                    @if($completionRate !== null)
                        <span class="muted num">{{ $completionRate }}% done</span>
                    @endif
                </div>

                @if($report->routines->isEmpty())
                    <p class="muted">No routine logs included.</p>
                @else
                    <div class="donut-split">
                        <svg width="122" height="122" viewBox="0 0 122 122" role="img" aria-label="Routine completion {{ $completionRate ?? 0 }} percent">
                            <circle cx="61" cy="61" r="48" fill="none" stroke="#E2EFEA" stroke-width="11"/>
                            <circle cx="61" cy="61" r="48" fill="none" stroke="#2F8546" stroke-width="11"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ $donutDash }} {{ $donutCirc }}"
                                    transform="rotate(-90 61 61)"/>
                            <text x="61" y="59" text-anchor="middle" font-size="22" font-weight="800" fill="#083C2F" class="num">{{ $completionRate ?? 0 }}%</text>
                            <text x="61" y="76" text-anchor="middle" font-size="9" font-weight="700" fill="#68857D" letter-spacing="0.06em">DONE</text>
                        </svg>

                        <ul class="flat-list">
                            @foreach($report->routines as $routine)
                                @php $rStatus = strtolower($routine->status); @endphp
                                <li class="flat-row">
                                    <div>
                                        <div style="font-weight: 600; font-size: 0.88rem; color: var(--ink);">{{ $routine->title }}</div>
                                        <div class="muted" style="font-size: 0.78rem;">{{ $routine->category }} · {{ $routine->scheduled_time }}</div>
                                    </div>
                                    <span class="signal {{ $rStatus }}" style="font-size: 0.78rem;">
                                        <span class="dot" aria-hidden="true"></span>
                                        {{ $routine->status }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <footer class="sheet-band" aria-label="Medical disclaimer">
        <div class="disclaimer-bar" style="margin-top: 0;">
            <strong>Not a Medical Diagnosis:</strong> {{ \App\Models\Report::CLINICAL_DISCLAIMER }}
        </div>
    </footer>
</article>

@if($report->notifications->isNotEmpty())
    <section class="no-print" aria-labelledby="report-notifs-heading">
        <div class="section-head" style="margin-top: 8px;">
            <h2 id="report-notifs-heading">Report Updates</h2>
            <a href="{{ route('reporting.notifications') }}" style="font-size: 0.86rem;">All notifications &rarr;</a>
        </div>

        <div class="sheet">
            @foreach($report->notifications as $notif)
                <div @class(['notif-row', 'unread' => !$notif->is_read])>
                    <div>
                        <strong>{{ $notif->title }}</strong>
                        <p class="muted" style="margin: 3px 0 0;">{{ $notif->message }}</p>
                    </div>
                    <span class="signal {{ $notif->is_read ? 'done' : 'high' }}" style="font-size: 0.8rem;">
                        <span class="dot" aria-hidden="true"></span>
                        {{ $notif->is_read ? 'Read' : 'Unread' }}
                    </span>
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection
