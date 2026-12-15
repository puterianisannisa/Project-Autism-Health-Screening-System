@extends('reporting.layout')

@section('title', 'Overview')

@section('content')
@php
    $riskClass = strtolower($activeRiskLevel);
    $navigatorUrl = $moduleLinks['navigator']['url'] ?? null;
    $latestScreening = $screenings->first();
    $confidenceLevel = $latestReport?->confidence_level ?? ($latestScreening?->confidence_level ?? 'High');

    $chronological = $screenings->sortBy('screening_date')->values();
    $trendDelta = null;
    if ($chronological->count() >= 2) {
        $trendDelta = $chronological->last()->score - $chronological->get($chronological->count() - 2)->score;
    }

    $donutCirc = 301.59;
    $donutDash = round(($routineRate / 100) * $donutCirc, 1);
    $doneCount = $routines->where('status', 'Done')->count();
@endphp

<nav id="care-journey" class="journey-line" aria-label="Screening steps">
    <span class="done">1. Profile &#10003;</span>
    <span class="sep" aria-hidden="true">/</span>
    <span class="done">2. Screening &#10003;</span>
    <span class="sep" aria-hidden="true">/</span>
    <span class="done">3. Daily Routine &#10003;</span>
    <span class="sep" aria-hidden="true">/</span>
    <span class="current" aria-current="step">4. Reporting</span>
    <span class="sep" aria-hidden="true">/</span>
    <span>5. Next-Step Navigator</span>
</nav>

<section class="sheet sheet-accent-{{ $riskClass }}" aria-labelledby="screening-summary-heading">
    <div class="sheet-pad">
        <div class="focal-stage">
            <div>
                <div class="focal-meta">
                    <span class="traffic-badge {{ $riskClass }}">
                        <span class="dot" aria-hidden="true"></span>
                        {{ strtoupper($activeRiskLevel) }} RISK
                        @if($activeRiskScore !== null)
                            · {{ $activeRiskScore }}/20
                        @endif
                    </span>
                    @if($latestScreening)
                        <span>Screened {{ $latestScreening->screening_date->format('d M Y') }}</span>
                    @endif
                </div>

                <h1 id="screening-summary-heading">
                    @if($activeRiskLevel === 'High')
                        High Risk — Clinical Referral Recommended
                    @elseif($activeRiskLevel === 'Moderate')
                        Moderate Risk — Follow-Up Recommended
                    @else
                        Low Risk — Routine Monitoring
                    @endif
                </h1>

                @if($latestScreening)
                    <p class="lead">{{ $latestScreening->summary }}</p>
                @endif

                <div class="focal-next {{ $riskClass }}">
                    <strong>Next Step: {{ $activeNextStep }}</strong>
                    <p>{{ \App\Models\Report::nextStepGuidanceForRisk($activeRiskLevel) }}</p>
                </div>

                <div class="actions-row">
                    <a href="{{ route('reporting.create') }}" class="btn btn-primary">Generate Report</a>
                    @if($latestReport)
                        <a href="{{ route('reporting.show', $latestReport) }}" class="btn btn-secondary">Open Report &rarr;</a>
                    @endif
                    @if($navigatorUrl)
                        <a href="{{ $navigatorUrl }}" class="btn btn-text">Next-Step Navigator &rarr;</a>
                    @endif
                </div>
            </div>

            @include('reporting._risk_gauge', [
                'score' => $activeRiskScore ?? 0,
                'riskLevel' => $activeRiskLevel,
                'confidenceLevel' => $confidenceLevel,
            ])
        </div>
    </div>

    <div class="sheet-band sheet-band-subtle" style="padding: 0;">
        <div class="split-2">
            {{-- Left: Screening Trend --}}
            <div class="split-pane">
                <div class="pane-head">
                    <h2>Screening Trend</h2>
                    @if($trendDelta !== null)
                        @if($trendDelta < 0)
                            <span class="delta-note">&darr; {{ abs($trendDelta) }} pt</span>
                        @elseif($trendDelta > 0)
                            <span class="delta-note warn">&uarr; {{ $trendDelta }} pts</span>
                        @else
                            <span class="delta-note neutral">No change</span>
                        @endif
                    @endif
                </div>

                @if($chronological->isEmpty())
                    <p class="muted">No completed screenings yet.</p>
                @else
                    @php
                        $chartW = 440;
                        $chartH = 166;
                        $padL = 38;
                        $padR = 22;
                        $padT = 18;
                        $padB = 30;
                        $plotW = $chartW - $padL - $padR;
                        $plotH = $chartH - $padT - $padB;

                        $yForScore = fn (int $s): float => round($padT + $plotH - (min(20, max(0, $s)) / 20) * $plotH, 1);

                        $yModLine = $yForScore(8);
                        $yLowLine = $yForScore(3);
                        $yZero = $yForScore(0);

                        $points = [];
                        $countPts = $chronological->count();
                        foreach ($chronological as $idx => $item) {
                            $px = $countPts === 1
                                ? round($padL + $plotW / 2, 1)
                                : round($padL + 42 + ($idx / ($countPts - 1)) * ($plotW - 84), 1);
                            $py = $yForScore($item->score);
                            $points[] = [
                                'x' => $px,
                                'y' => $py,
                                'score' => $item->score,
                                'date' => $item->screening_date->format('d M Y'),
                                'color' => match ($item->risk_level) {
                                    'High' => '#D94838',
                                    'Moderate' => '#B87D0A',
                                    default => '#2F8546',
                                },
                            ];
                        }
                        $polyline = collect($points)->map(fn ($p) => "{$p['x']},{$p['y']}")->implode(' ');
                    @endphp

                    <svg class="trend-svg" viewBox="0 0 {{ $chartW }} {{ $chartH }}" role="img" aria-label="M-CHAT-R score trend">
                        <line x1="{{ $padL }}" y1="{{ $yModLine }}" x2="{{ $chartW - $padR }}" y2="{{ $yModLine }}" stroke="#E9C2BC" stroke-dasharray="3 4" stroke-width="1"/>
                        <line x1="{{ $padL }}" y1="{{ $yLowLine }}" x2="{{ $chartW - $padR }}" y2="{{ $yLowLine }}" stroke="#E2D399" stroke-dasharray="3 4" stroke-width="1"/>
                        <line x1="{{ $padL }}" y1="{{ $yZero }}" x2="{{ $chartW - $padR }}" y2="{{ $yZero }}" stroke="#DCE9E4" stroke-width="1"/>

                        <text x="2" y="{{ $yModLine - 5 }}" font-size="9" font-weight="600" fill="#B54D40">High 8+</text>
                        <text x="2" y="{{ $yLowLine - 5 }}" font-size="9" font-weight="600" fill="#9E7015">Mod 3–7</text>
                        <text x="2" y="{{ $yZero - 3 }}" font-size="9" font-weight="600" fill="#2F8546">Low 0–2</text>

                        @if(count($points) > 1)
                            <polyline points="{{ $polyline }}" fill="none" stroke="#104E43" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        @endif

                        @foreach($points as $pt)
                            <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="6.5" fill="#FFFFFF" stroke="{{ $pt['color'] }}" stroke-width="3.2"/>
                            <text x="{{ $pt['x'] }}" y="{{ max(13, $pt['y'] - 13) }}" text-anchor="middle" font-size="11" font-weight="800" fill="#083C2F" class="num">{{ $pt['score'] }}/20</text>
                            <text x="{{ $pt['x'] }}" y="{{ $chartH - 8 }}" text-anchor="middle" font-size="10" font-weight="600" fill="#68857D">{{ $pt['date'] }}</text>
                        @endforeach
                    </svg>

                    <div style="margin-top: 10px;">
                        <a href="{{ route('reporting.history') }}" style="font-size: 0.84rem;">Full history &rarr;</a>
                    </div>
                @endif
            </div>

            {{-- Right: Daily Routine --}}
            <div class="split-pane">
                <div class="pane-head">
                    <h2>Daily Routine</h2>
                    <span class="muted num">{{ $doneCount }} of {{ $routines->count() }} done</span>
                </div>

                <div class="donut-split">
                    <svg width="122" height="122" viewBox="0 0 122 122" role="img" aria-label="Daily routine {{ $routineRate }} percent completed">
                        <circle cx="61" cy="61" r="48" fill="none" stroke="#E2EFEA" stroke-width="11"/>
                        <circle cx="61" cy="61" r="48" fill="none" stroke="#2F8546" stroke-width="11"
                                stroke-linecap="round"
                                stroke-dasharray="{{ $donutDash }} {{ $donutCirc }}"
                                transform="rotate(-90 61 61)"/>
                        <text x="61" y="59" text-anchor="middle" font-size="22" font-weight="800" fill="#083C2F" class="num">{{ $routineRate }}%</text>
                        <text x="61" y="76" text-anchor="middle" font-size="9" font-weight="700" fill="#68857D" letter-spacing="0.06em">DONE</text>
                    </svg>

                    <ul class="flat-list">
                        @forelse($routines as $routine)
                            @php $rClass = strtolower($routine->status); @endphp
                            <li class="flat-row">
                                <div>
                                    <div style="font-weight: 600; font-size: 0.88rem; color: var(--ink);">{{ $routine->category }}</div>
                                    <div class="muted" style="font-size: 0.78rem;">{{ $routine->scheduled_time }} · {{ \Illuminate\Support\Str::limit($routine->title, 26) }}</div>
                                </div>
                                <span class="signal {{ $rClass }}" style="font-size: 0.78rem;">
                                    <span class="dot" aria-hidden="true"></span>
                                    {{ $routine->status }}
                                </span>
                            </li>
                        @empty
                            <li class="muted">No routine logs yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="section-head">
    <h2>Saved Reports ({{ $reports->total() }})</h2>
    <a href="{{ route('reporting.create') }}" class="btn btn-secondary btn-sm">+ Generate Report</a>
</div>

<section class="sheet" aria-label="Saved reports">
    @if($reports->isEmpty())
        <div class="empty-quiet">
            <h3>No reports yet</h3>
            <p>Select screening results, daily routine logs, and add notes to generate a report for {{ $activeChild->full_name }}.</p>
            <a href="{{ route('reporting.create') }}" class="btn btn-primary">Generate Report</a>
        </div>
    @else
        @foreach($reports as $report)
            @php $rowRisk = strtolower($report->risk_level); @endphp
            <article class="report-row">
                <div class="score-stamp {{ $rowRisk }}">
                    <strong class="num">{{ $report->risk_score ?? 0 }}/20</strong>
                    <span>{{ $report->risk_level }}</span>
                </div>

                <div>
                    <a href="{{ route('reporting.show', $report) }}" class="report-row-title">{{ $report->title }}</a>
                    <p class="report-row-excerpt">{{ \Illuminate\Support\Str::limit($report->child_situation_notes, 140) }}</p>
                    <div class="report-row-meta">
                        <span>{{ $report->report_date->format('d M Y') }}</span>
                        <span>{{ $report->screenings_count }} screening(s)</span>
                        <span>{{ $report->routines_count }} routine(s)</span>
                        <span>{{ $report->status }}</span>
                    </div>
                </div>

                <div class="actions-row" style="gap: 4px;">
                    <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary btn-sm">Open</a>
                    <a href="{{ route('reporting.edit', $report) }}" class="btn btn-text btn-sm">Edit</a>
                    <a href="{{ route('reporting.confirm-delete', $report) }}" class="btn btn-danger-text btn-sm">Delete</a>
                </div>
            </article>
        @endforeach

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
</section>

<aside class="disclaimer-bar" aria-label="Medical disclaimer">
    <strong>Not a Medical Diagnosis:</strong> {{ \App\Models\Report::CLINICAL_DISCLAIMER }}
</aside>
@endsection
