@extends('reporting.layout')

@section('title', 'Results Visualizer & Reports')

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

    // Donut ring (r = 48 -> circumference = 301.59)
    $donutCirc = 301.59;
    $donutDash = round(($routineRate / 100) * $donutCirc, 1);
    $doneCount = $routines->where('status', 'Done')->count();
@endphp

{{-- Quiet flat journey breadcrumb (no pill blobs) --}}
<nav id="care-journey" class="journey-line" aria-label="Care journey">
    <span class="done">1. Profile &#10003;</span>
    <span class="sep" aria-hidden="true">/</span>
    <span class="done">2. M-CHAT-R Screening &#10003;</span>
    <span class="sep" aria-hidden="true">/</span>
    <span class="current" aria-current="step">3. Visual Results &amp; Report</span>
    <span class="sep" aria-hidden="true">/</span>
    <span>4. Next-Step Navigator ({{ $activeRiskLevel === 'Low' ? 'Observe' : 'Clinic/NGO' }})</span>
</nav>

{{-- ONE Unified Visual Stage: Hero Outcome + Score Trajectory + Routine Rhythm --}}
<section class="sheet sheet-accent-{{ $riskClass }}" aria-labelledby="screening-summary-heading">
    <div class="sheet-pad">
        <div class="focal-stage">
            <div>
                <div class="focal-meta">
                    <span class="signal {{ $riskClass }}">
                        <span class="dot" aria-hidden="true"></span>
                        {{ $activeRiskLevel }} Risk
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
                        {{ $activeChild->full_name }}'s screening suggests prompt support
                    @elseif($activeRiskLevel === 'Moderate')
                        {{ $activeChild->full_name }}'s screening recommends a follow-up check
                    @else
                        {{ $activeChild->full_name }}'s screening looks reassuring today
                    @endif
                </h1>

                <p class="lead">
                    @if($latestScreening)
                        {{ $latestScreening->summary }}
                    @else
                        Visual summary of {{ $activeChild->full_name }}'s latest screening result and daily routine rhythm.
                    @endif
                </p>

                <div class="focal-next {{ $riskClass }}">
                    <strong>Next Step: {{ $activeNextStep }}</strong>
                    <p>{{ \App\Models\Report::nextStepGuidanceForRisk($activeRiskLevel) }}</p>
                </div>

                <div class="actions-row">
                    <a href="{{ route('reporting.create') }}" class="btn btn-primary">Generate Report</a>
                    @if($latestReport)
                        <a href="{{ route('reporting.show', $latestReport) }}" class="btn btn-secondary">Open Latest Report &rarr;</a>
                    @endif
                    @if($navigatorUrl)
                        <a href="{{ $navigatorUrl }}" class="btn btn-text">Continue to Navigator &rarr;</a>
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

    {{-- Split Data Visualizer Band (Separated by 1px hairlines, ZERO nested boxes) --}}
    <div class="sheet-band sheet-band-subtle" style="padding: 0;">
        <div class="split-2">
            {{-- Left Pane: M-CHAT-R Score Trajectory --}}
            <div class="split-pane">
                <div class="pane-head">
                    <div>
                        <span class="kicker">Screening Trajectory</span>
                        <h2>M-CHAT-R Score Journey</h2>
                    </div>
                    @if($trendDelta !== null)
                        @if($trendDelta < 0)
                            <span class="delta-note">&darr; {{ abs($trendDelta) }} pt calmer</span>
                        @elseif($trendDelta > 0)
                            <span class="delta-note warn">&uarr; {{ $trendDelta }} pts higher</span>
                        @else
                            <span class="delta-note neutral">Unchanged</span>
                        @endif
                    @endif
                </div>

                @if($chronological->isEmpty())
                    <p class="muted">Complete an M-CHAT-R screening to view score progression.</p>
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

                    <svg class="trend-svg" viewBox="0 0 {{ $chartW }} {{ $chartH }}" role="img" aria-label="M-CHAT-R score progression chart">
                        {{-- Clean horizontal threshold guides (subtle, zero garish blocks) --}}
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
                        <a href="{{ route('reporting.history') }}" style="font-size: 0.84rem;">View full screening history &rarr;</a>
                    </div>
                @endif
            </div>

            {{-- Right Pane: Daily Routine Rhythm Donut + Flat Hairline List --}}
            <div class="split-pane">
                <div class="pane-head">
                    <div>
                        <span class="kicker">Daily Context</span>
                        <h2>Routine Rhythm Snapshot</h2>
                    </div>
                    <span class="muted num">{{ $doneCount }} of {{ $routines->count() }} done</span>
                </div>

                <div class="donut-split">
                    <svg width="122" height="122" viewBox="0 0 122 122" role="img" aria-label="Daily routine adherence {{ $routineRate }} percent">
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
                            <li class="muted">No routine logs recorded yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Generated Reports Section (Clean Flat Editorial List — Full CRUD) --}}
<div class="section-head">
    <div>
        <span class="kicker">Shareable Summaries</span>
        <h2>Generated Reports ({{ $reports->total() }})</h2>
    </div>
    <a href="{{ route('reporting.create') }}" class="btn btn-secondary btn-sm">+ Generate Report</a>
</div>

<section class="sheet" aria-label="Generated reports for {{ $activeChild->full_name }}">
    @if($reports->isEmpty())
        <div class="empty-quiet">
            <h3>No reports generated yet for {{ $activeChild->full_name }}</h3>
            <p>
                Combine {{ $activeChild->full_name }}'s M-CHAT-R screening and daily routine rhythm with your own notes into a clean shareable report.
            </p>
            <a href="{{ route('reporting.create') }}" class="btn btn-primary">Generate First Report</a>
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
                    <p class="report-row-excerpt">{{ \Illuminate\Support\Str::limit($report->child_situation_notes, 145) }}</p>
                    <div class="report-row-meta">
                        <span>{{ $report->report_date->format('d M Y') }}</span>
                        <span>{{ $report->screenings_count }} screening(s)</span>
                        <span>{{ $report->routines_count }} routine(s)</span>
                        <span>{{ $report->status }}</span>
                        <span>Next: {{ $report->next_step_action }}</span>
                    </div>
                </div>

                <div class="actions-row" style="gap: 4px;">
                    <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary btn-sm">Open</a>
                    <a href="{{ route('reporting.edit', $report) }}" class="btn btn-text btn-sm">Edit</a>
                    <form method="POST" action="{{ route('reporting.destroy', $report) }}" class="inline-form">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger-text btn-sm">Delete</button>
                    </form>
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

@if($unreadCount > 0)
    <p class="muted" style="margin: 0 0 8px;">
        <strong>{{ $unreadCount }} unread report notification{{ $unreadCount === 1 ? '' : 's' }}</strong> for {{ $activeChild->full_name }} —
        <a href="{{ route('reporting.notifications') }}">Review in Notification Center &rarr;</a>
    </p>
@endif

<footer class="clinical-footnote" aria-label="Clinical non-diagnosis disclaimer">
    <strong>Preliminary Screening Support Only — </strong>{{ \App\Models\Report::CLINICAL_DISCLAIMER }}
</footer>
@endsection
