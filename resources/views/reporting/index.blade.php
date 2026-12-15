@extends('reporting.layout')

@section('title', 'Results Visualizer & Reports')

@section('content')
@php
    $riskClass = strtolower($activeRiskLevel);
    $riskTone = $riskClass === 'high' ? 'risk-high' : ($riskClass === 'moderate' ? 'risk-moderate' : '');
    $navigatorUrl = $moduleLinks['navigator']['url'] ?? null;
    $latestScreening = $screenings->first();
    $confidenceLevel = $latestReport?->confidence_level ?? ($latestScreening?->confidence_level ?? 'High');

    // Chronological screening trend (oldest -> newest) for SVG progression chart
    $chronological = $screenings->sortBy('screening_date')->values();
    $trendDelta = null;
    if ($chronological->count() >= 2) {
        $prevScore = $chronological->get($chronological->count() - 2)->score;
        $currScore = $chronological->last()->score;
        $trendDelta = $currScore - $prevScore;
    }

    // Donut ring circumference (r = 52 -> 326.73)
    $donutCirc = 326.73;
    $donutDash = round(($routineRate / 100) * $donutCirc, 1);
    $doneCount = $routines->where('status', 'Done')->count();
@endphp

{{-- Post-Screening Care Journey Stepper --}}
<nav id="care-journey" class="journey-stepper" aria-label="Screening to next-step journey">
    <span class="journey-step done">&#10003; 1. Profile Ready</span>
    <span class="journey-sep" aria-hidden="true">&rarr;</span>
    <span class="journey-step done">&#10003; 2. M-CHAT-R Screening Completed</span>
    <span class="journey-sep" aria-hidden="true">&rarr;</span>
    <span class="journey-step current" aria-current="step">&#9679; 3. Visual Results &amp; Report</span>
    <span class="journey-sep" aria-hidden="true">&rarr;</span>
    <span class="journey-step">4. Next-Step Navigator ({{ $activeRiskLevel === 'Low' ? 'Observe' : 'Clinic/NGO' }})</span>
</nav>

{{-- Post-Screening Hero Visual Showcase --}}
<section class="visual-hero {{ $riskTone }}" aria-labelledby="screening-summary-heading">
    <svg class="hero-hills" viewBox="0 0 900 120" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 95 Q180 28 380 78 T760 54 T900 84 L900 120 L0 120 Z" fill="#89CBB3"/>
        <path d="M0 108 Q260 54 520 92 T900 68 L900 120 L0 120 Z" fill="#428E74"/>
    </svg>

    <div class="hero-copy">
        <div class="actions-row" style="gap: 8px;">
            <span class="risk-pill {{ $riskClass }}">
                <span class="dot" aria-hidden="true"></span>
                {{ $activeRiskLevel }} Risk
                @if($activeRiskScore !== null)
                    · M-CHAT-R {{ $activeRiskScore }}/20
                @endif
            </span>
            @if($latestScreening)
                <span class="status-chip">Screened {{ $latestScreening->screening_date->format('d M Y') }}</span>
            @endif
        </div>

        <h1 id="screening-summary-heading">
            @if($activeRiskLevel === 'High')
                {{ $activeChild->full_name }}'s screening suggests prompt support
            @elseif($activeRiskLevel === 'Moderate')
                {{ $activeChild->full_name }}'s screening recommends a follow-up check
            @else
                {{ $activeChild->full_name }}'s screening looks reassuring today
            @endif
        </h1>

        <p class="hero-story">
            @if($latestScreening)
                {{ $latestScreening->summary }}
            @else
                Here is the visual overview of {{ $activeChild->full_name }}'s latest screening score and daily routine rhythm.
            @endif
        </p>

        <div class="hero-takeaway">
            <strong>Recommended Next Step: {{ $activeNextStep }}</strong>
            <span>{{ \App\Models\Report::nextStepGuidanceForRisk($activeRiskLevel) }}</span>
        </div>

        <div class="actions-row">
            <a href="{{ route('reporting.create') }}" class="btn btn-primary">Generate Report</a>
            @if($latestReport)
                <a href="{{ route('reporting.show', $latestReport) }}" class="btn btn-secondary">Open Latest Visual Report &rarr;</a>
            @endif
            @if($navigatorUrl)
                <a href="{{ $navigatorUrl }}" class="btn btn-ghost">Continue to Next-Step Navigator &rarr;</a>
            @endif
        </div>
    </div>

    @include('reporting._risk_gauge', [
        'score' => $activeRiskScore ?? 0,
        'riskLevel' => $activeRiskLevel,
        'confidenceLevel' => $confidenceLevel,
    ])
</section>

{{-- Visual Insight Row: Screening Progression Chart + Daily Routine Rhythm Ring --}}
<section class="viz-grid" aria-label="Visual screening and routine analytics">
    {{-- Card 1: M-CHAT-R Score Progression Visualizer --}}
    <article class="viz-card">
        <div class="viz-header">
            <div>
                <span class="eyebrow">Screening Trajectory</span>
                <h2>M-CHAT-R Score Journey</h2>
            </div>
            @if($trendDelta !== null)
                @if($trendDelta < 0)
                    <span class="insight-pill">&darr; {{ abs($trendDelta) }} pt calmer since last check</span>
                @elseif($trendDelta > 0)
                    <span class="insight-pill warn">&uarr; {{ $trendDelta }} pts higher since last check</span>
                @else
                    <span class="insight-pill neutral">Steady score across screenings</span>
                @endif
            @endif
        </div>

        @if($chronological->isEmpty())
            <p class="muted">Complete an M-CHAT-R screening to see {{ $activeChild->full_name }}'s score trajectory here.</p>
        @else
            @php
                $chartW = 460;
                $chartH = 176;
                $padL = 42;
                $padR = 26;
                $padT = 18;
                $padB = 34;
                $plotW = $chartW - $padL - $padR;
                $plotH = $chartH - $padT - $padB;

                $yForScore = fn (int $s): float => round($padT + $plotH - (min(20, max(0, $s)) / 20) * $plotH, 1);

                $yHighTop = $yForScore(20);
                $yModTop = $yForScore(8);
                $yLowTop = $yForScore(3);
                $yZero = $yForScore(0);

                $points = [];
                $countPts = $chronological->count();
                foreach ($chronological as $idx => $item) {
                    $px = $countPts === 1
                        ? round($padL + $plotW / 2, 1)
                        : round($padL + 44 + ($idx / ($countPts - 1)) * ($plotW - 88), 1);
                    $py = $yForScore($item->score);
                    $points[] = [
                        'x' => $px,
                        'y' => $py,
                        'score' => $item->score,
                        'risk' => $item->risk_level,
                        'date' => $item->screening_date->format('d M Y'),
                        'color' => match ($item->risk_level) {
                            'High' => '#ED5C49',
                            'Moderate' => '#D99B16',
                            default => '#3B9444',
                        },
                    ];
                }
                $polyline = collect($points)->map(fn ($p) => "{$p['x']},{$p['y']}")->implode(' ');
            @endphp

            <div class="trend-chart-wrap">
                <svg class="trend-chart-svg" viewBox="0 0 {{ $chartW }} {{ $chartH }}" role="img" aria-label="M-CHAT-R score progression chart">
                    {{-- Risk threshold background bands --}}
                    <rect x="{{ $padL }}" y="{{ $yHighTop }}" width="{{ $plotW }}" height="{{ $yModTop - $yHighTop }}" fill="#FDECE9" opacity="0.65"/>
                    <rect x="{{ $padL }}" y="{{ $yModTop }}" width="{{ $plotW }}" height="{{ $yLowTop - $yModTop }}" fill="#FFF6D6" opacity="0.78"/>
                    <rect x="{{ $padL }}" y="{{ $yLowTop }}" width="{{ $plotW }}" height="{{ $yZero - $yLowTop }}" fill="#E6F8EE" opacity="0.9"/>

                    {{-- Zone labels on left axis --}}
                    <text x="6" y="{{ $yHighTop + 14 }}" font-size="9.5" font-weight="700" fill="#8E2417">High</text>
                    <text x="6" y="{{ $yModTop + 14 }}" font-size="9.5" font-weight="700" fill="#6B4706">Mod</text>
                    <text x="6" y="{{ $yZero - 3 }}" font-size="9.5" font-weight="700" fill="#1E6327">Low</text>

                    {{-- Threshold guide lines --}}
                    <line x1="{{ $padL }}" y1="{{ $yModTop }}" x2="{{ $chartW - $padR }}" y2="{{ $yModTop }}" stroke="#E9B8AC" stroke-dasharray="4 4" stroke-width="1"/>
                    <line x1="{{ $padL }}" y1="{{ $yLowTop }}" x2="{{ $chartW - $padR }}" y2="{{ $yLowTop }}" stroke="#D9C26D" stroke-dasharray="4 4" stroke-width="1"/>

                    {{-- Connecting trajectory path --}}
                    @if(count($points) > 1)
                        <polyline points="{{ $polyline }}" fill="none" stroke="#104E43" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    @endif

                    {{-- Data nodes + labels --}}
                    @foreach($points as $pt)
                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="7" fill="#FFFFFF" stroke="{{ $pt['color'] }}" stroke-width="3.5"/>
                        <rect x="{{ $pt['x'] - 24 }}" y="{{ max(4, $pt['y'] - 28) }}" width="48" height="18" rx="9" fill="#083C2F"/>
                        <text x="{{ $pt['x'] }}" y="{{ max(16, $pt['y'] - 16) }}" text-anchor="middle" font-size="10" font-weight="700" fill="#FFFFFF" class="num">{{ $pt['score'] }}/20</text>
                        <text x="{{ $pt['x'] }}" y="{{ $chartH - 10 }}" text-anchor="middle" font-size="10.5" font-weight="600" fill="#3A5F55">{{ $pt['date'] }}</text>
                    @endforeach
                </svg>
            </div>

            <div class="actions-row" style="justify-content: space-between; margin-top: auto;">
                <span class="muted">{{ $screenings->count() }} completed screening(s) on record</span>
                <a href="{{ route('reporting.history') }}" class="btn btn-secondary btn-sm">Explore Full History &rarr;</a>
            </div>
        @endif
    </article>

    {{-- Card 2: Daily Routine Rhythm Donut Visualizer --}}
    <article class="viz-card sage">
        <div class="viz-header">
            <div>
                <span class="eyebrow">Daily Context</span>
                <h2>Routine Rhythm Snapshot</h2>
            </div>
            <span class="status-chip done">{{ $doneCount }}/{{ $routines->count() }} done</span>
        </div>

        <div class="donut-layout">
            <div class="donut-wrap">
                <svg width="136" height="136" viewBox="0 0 136 136" role="img" aria-label="Daily routine adherence {{ $routineRate }} percent">
                    <circle cx="68" cy="68" r="52" fill="#FFFFFF" stroke="#D5EDDF" stroke-width="14"/>
                    <circle cx="68" cy="68" r="52" fill="none" stroke="#3B9444" stroke-width="14"
                            stroke-linecap="round"
                            stroke-dasharray="{{ $donutDash }} {{ $donutCirc }}"
                            transform="rotate(-90 68 68)"/>
                    <text x="68" y="66" text-anchor="middle" font-size="25" font-weight="800" fill="#083C2F" class="num">{{ $routineRate }}%</text>
                    <text x="68" y="84" text-anchor="middle" font-size="10" font-weight="700" fill="#3A5F55">COMPLETED</text>
                </svg>
            </div>

            <div class="rhythm-list">
                @forelse($routines as $routine)
                    @php $rClass = strtolower($routine->status); @endphp
                    <div class="rhythm-item">
                        <div>
                            <div style="font-weight: 700; color: var(--brand-forest-dark);">{{ $routine->category }}</div>
                            <div class="rhythm-meta">{{ $routine->scheduled_time }} · {{ \Illuminate\Support\Str::limit($routine->title, 28) }}</div>
                        </div>
                        <span class="status-chip {{ $rClass }}">{{ $routine->status }}</span>
                    </div>
                @empty
                    <p class="muted">No routine logs recorded yet.</p>
                @endforelse
            </div>
        </div>
    </article>
</section>

{{-- Generated Reports Visual Gallery (Full CRUD) --}}
<div class="section-bar">
    <div>
        <span class="eyebrow">Shareable Summaries</span>
        <h2>Generated Reports for {{ $activeChild->full_name }} ({{ $reports->total() }})</h2>
    </div>
    <a href="{{ route('reporting.create') }}" class="btn btn-primary btn-sm">+ Generate Report</a>
</div>

@if($reports->isEmpty())
    <div class="empty-state">
        <h3>No reports generated yet for {{ $activeChild->full_name }}</h3>
        <p>
            Turn {{ $activeChild->full_name }}'s latest M-CHAT-R screening and daily routine rhythm into a clean, shareable visual report with your own notes.
        </p>
        <a href="{{ route('reporting.create') }}" class="btn btn-primary">Generate First Report</a>
    </div>
@else
    <div class="report-gallery">
        @foreach($reports as $report)
            @php $tileRisk = strtolower($report->risk_level); @endphp
            <article class="report-tile {{ $tileRisk }}">
                <div class="report-tile-top">
                    <div>
                        <span class="muted">{{ $report->report_date->format('d F Y') }}</span>
                        <h3 style="margin-top: 3px; font-size: 1.08rem;">
                            <a href="{{ route('reporting.show', $report) }}">{{ $report->title }}</a>
                        </h3>
                    </div>
                    <div class="score-orb {{ $tileRisk }}" aria-label="Score {{ $report->risk_score ?? 0 }} out of 20">
                        <strong class="num">{{ $report->risk_score ?? 0 }}</strong>
                        <span>/ 20</span>
                    </div>
                </div>

                <div class="report-tile-chips">
                    <span class="risk-pill {{ $tileRisk }}">
                        <span class="dot" aria-hidden="true"></span>
                        {{ $report->risk_level }} Risk
                    </span>
                    <span class="status-chip">{{ $report->status }}</span>
                    <span class="status-chip">{{ $report->screenings_count }} screening(s)</span>
                    <span class="status-chip">{{ $report->routines_count }} routine(s)</span>
                </div>

                <p class="report-tile-quote">
                    &ldquo;{{ \Illuminate\Support\Str::limit($report->child_situation_notes, 130) }}&rdquo;
                </p>

                <div class="muted">
                    <strong>Next Step:</strong> {{ $report->next_step_action }}
                </div>

                <div class="report-tile-footer">
                    <a href="{{ route('reporting.show', $report) }}" class="btn btn-primary btn-sm">Open Visual Report &rarr;</a>
                    <div class="actions-row" style="gap: 6px;">
                        <a href="{{ route('reporting.edit', $report) }}" class="btn btn-ghost btn-sm">Edit</a>
                        <form method="POST" action="{{ route('reporting.destroy', $report) }}" class="inline-form">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    @if($reports->hasPages())
        <nav class="pagination-bar" aria-label="Reports pagination">
            <span class="muted">Page {{ $reports->currentPage() }} of {{ $reports->lastPage() }}</span>
            <div class="actions-row">
                @if($reports->previousPageUrl())
                    <a href="{{ $reports->previousPageUrl() }}" class="btn btn-secondary btn-sm">&larr; Previous</a>
                @endif
                @if($reports->nextPageUrl())
                    <a href="{{ $reports->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next &rarr;</a>
                @endif
            </div>
        </nav>
    @endif
@endif

{{-- Compact Notification Highlight Strip --}}
@if($recentNotifications->isNotEmpty())
    <section class="viz-card peach" style="margin-top: 20px;" aria-labelledby="recent-alerts-heading">
        <div class="viz-header">
            <div>
                <span class="eyebrow">Parent Updates</span>
                <h2 id="recent-alerts-heading">Latest Report Alerts</h2>
            </div>
            <a href="{{ route('reporting.notifications') }}" class="btn btn-secondary btn-sm">
                View All ({{ $unreadCount }} unread) &rarr;
            </a>
        </div>
        <div class="rhythm-list">
            @foreach($recentNotifications as $notif)
                <div class="rhythm-item">
                    <div>
                        <strong>{{ $notif->title }}</strong>
                        <div class="rhythm-meta">{{ \Illuminate\Support\Str::limit($notif->message, 110) }}</div>
                    </div>
                    <span class="status-chip {{ $notif->is_read ? 'done' : 'missed' }}">
                        {{ $notif->is_read ? 'Read' : 'Unread' }}
                    </span>
                </div>
            @endforeach
        </div>
    </section>
@endif

<aside class="disclaimer-box" aria-label="Clinical non-diagnosis disclaimer">
    <strong>Preliminary Screening Support Only</strong>
    {{ \App\Models\Report::CLINICAL_DISCLAIMER }}
</aside>
@endsection
