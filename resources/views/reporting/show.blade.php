@extends('reporting.layout')

@section('title', $report->title)

@section('content')
@php
    $riskClass = strtolower($report->risk_level);
    $completionRate = $report->routineCompletionRate();
    $navigatorUrl = $moduleLinks['navigator']['url'] ?? null;

    $donutCirc = 301.59;
    $donutDash = $completionRate !== null ? round(($completionRate / 100) * $donutCirc, 1) : 0;
@endphp

{{-- Quiet top utility bar outside the document sheet --}}
<div class="doc-top-bar no-print">
    <a href="{{ route('reporting.index') }}" class="muted" style="font-weight: 600;">&larr; Back to Results Visualizer</a>
    <div class="actions-row" style="gap: 6px;">
        <a href="{{ route('reporting.edit', $report) }}" class="btn btn-primary btn-sm">Edit Report</a>
        <form method="POST" action="{{ route('reporting.destroy', $report) }}" class="inline-form">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger-text btn-sm">Delete Report</button>
        </form>
    </div>
</div>

{{-- ONE Unified Editorial Visual Report Sheet (Zero Nested Blobs) --}}
<article class="sheet sheet-accent-{{ $riskClass }}">
    {{-- Band 1: Document Title & Compact BPPOKU Child Line --}}
    <header class="sheet-pad" style="padding-bottom: 22px;">
        <span class="kicker">AutisLab Screening &amp; Care Summary · BPPOKU Bahagian A</span>
        <h1>{{ $report->title }}</h1>
        <div class="doc-header-meta">
            <span>Child: <strong>{{ $report->child->full_name }}</strong> ({{ $report->child->age_months }} months)</span>
            <span>MyKid: <strong>{{ $report->child->mykid_num }}</strong></span>
            <span>Guardian: <strong>{{ $report->child->guardian_relationship }}</strong></span>
            <span>Date: <strong>{{ $report->report_date->format('d F Y') }}</strong></span>
            <span>Status: <strong>{{ $report->status }}</strong></span>
        </div>
    </header>

    {{-- Band 2: Focal Visual Verdict + Pure SVG Risk Gauge --}}
    <section class="sheet-band sheet-band-subtle" aria-labelledby="risk-outcome-heading">
        <div class="focal-stage">
            <div>
                <div class="focal-meta">
                    <span class="signal {{ $riskClass }}">
                        <span class="dot" aria-hidden="true"></span>
                        {{ $report->risk_level }} Risk
                        @if($report->risk_score !== null)
                            · M-CHAT-R {{ $report->risk_score }}/20
                        @endif
                    </span>
                    <span>Confidence: {{ $report->confidence_level }}</span>
                </div>

                <h2 id="risk-outcome-heading" style="font-size: 1.48rem;">
                    Recommended Next Step: {{ $report->next_step_action }}
                </h2>

                <p class="secondary" style="margin: 8px 0 0; max-width: 58ch;">
                    {{ \App\Models\Report::nextStepGuidanceForRisk($report->risk_level) }}
                </p>

                <div class="focal-next {{ $riskClass }}" style="margin-bottom: 0;">
                    <strong>Next-Step Navigator Pathway (Saved in Database)</strong>
                    <p>{{ \App\Models\Report::navigatorPathwayForRisk($report->risk_level) }}</p>
                </div>

                @if($navigatorUrl)
                    <div style="margin-top: 16px;">
                        <a href="{{ $navigatorUrl }}" class="btn btn-primary btn-sm no-print">Continue to Smart Navigator &rarr;</a>
                    </div>
                @endif
            </div>

            @include('reporting._risk_gauge', [
                'score' => $report->risk_score ?? 0,
                'riskLevel' => $report->risk_level,
                'confidenceLevel' => $report->confidence_level,
            ])
        </div>
    </section>

    {{-- Band 3: Parent's Situation Explanation (Clean Editorial Quote, No Box) --}}
    <section class="sheet-band" aria-labelledby="situation-heading">
        <span class="kicker">In the Parent's Words</span>
        <h2 id="situation-heading">Child Situation Explanation</h2>
        <p class="narrative-block pre-wrap">{{ $report->child_situation_notes }}</p>

        @if($report->reviewer_notes)
            <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid #EBF3F0;">
                <span class="kicker">Professional Guidance</span>
                <h3>Reviewer Recommendation Notes</h3>
                <p class="secondary pre-wrap" style="margin: 6px 0 0; max-width: 72ch;">{{ $report->reviewer_notes }}</p>
            </div>
        @endif
    </section>

    {{-- Band 4: Attached Screenings & Attached Daily Routines (Clean Hairline Split) --}}
    <section class="sheet-band" style="padding: 0;" aria-label="Attached screening and routine evidence">
        <div class="split-2">
            {{-- Left: Attached Screenings --}}
            <div class="split-pane">
                <div class="pane-head">
                    <div>
                        <span class="kicker">Screening Evidence</span>
                        <h2>M-CHAT-R Results ({{ $report->screenings->count() }})</h2>
                    </div>
                </div>

                @forelse($report->screenings as $screening)
                    @php
                        $sRisk = strtolower($screening->risk_level);
                        $pct = min(100, (int) round(($screening->score / 20) * 100));
                    @endphp
                    <div class="screening-line">
                        <div class="pane-head" style="margin-bottom: 4px;">
                            <strong style="font-size: 0.92rem;">{{ $screening->screening_date->format('d F Y') }}</strong>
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
                    <p class="muted">No M-CHAT-R screening results attached to this report.</p>
                @endforelse
            </div>

            {{-- Right: Attached Routines + SVG Donut Ring --}}
            <div class="split-pane">
                <div class="pane-head">
                    <div>
                        <span class="kicker">Daily Context</span>
                        <h2>Daily Routines ({{ $report->routines->count() }})</h2>
                    </div>
                    @if($completionRate !== null)
                        <span class="muted num">{{ $completionRate }}% completed</span>
                    @endif
                </div>

                @if($report->routines->isEmpty())
                    <p class="muted">No daily routine logs attached to this report.</p>
                @else
                    <div class="donut-split">
                        <svg width="122" height="122" viewBox="0 0 122 122" role="img" aria-label="Attached routine completion {{ $completionRate ?? 0 }} percent">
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
                                        <div class="muted" style="font-size: 0.78rem;">{{ $routine->category }} · {{ $routine->scheduled_time }} ({{ $routine->log_date->format('Y-m-d') }})</div>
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

    {{-- Band 5: Quiet Clinical Disclaimer Footer --}}
    <footer class="sheet-band sheet-band-subtle" aria-label="Clinical non-diagnosis disclaimer">
        <p class="muted" style="margin: 0; font-size: 0.82rem;">
            <strong style="color: var(--ink-secondary);">Mandatory Clinical Disclaimer (Not a Formal ASD Diagnosis):</strong>
            {{ \App\Models\Report::CLINICAL_DISCLAIMER }}
        </p>
    </footer>
</article>

{{-- Quiet Activity Trail Below the Document --}}
<section class="no-print" aria-labelledby="report-notifs-heading">
    <div class="section-head" style="margin-top: 8px;">
        <div>
            <span class="kicker">Update Trail</span>
            <h2 id="report-notifs-heading">Notifications Triggered by This Report</h2>
        </div>
        <a href="{{ route('reporting.notifications') }}" style="font-size: 0.86rem;">Open Notification Center &rarr;</a>
    </div>

    <div class="sheet">
        @forelse($report->notifications as $notif)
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
        @empty
            <div style="padding: 18px 26px;">
                <p class="muted" style="margin: 0;">No update alerts yet. Editing and saving this report automatically notifies the parent.</p>
            </div>
        @endforelse
    </div>
</section>
@endsection
