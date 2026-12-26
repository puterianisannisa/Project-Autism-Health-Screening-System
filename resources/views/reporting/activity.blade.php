@php
    $chronological = $history->take(5)->reverse()->values();
    $trendDelta = $history->count() > 1 ? $history[0]->total_score - $history[1]->total_score : null;
    $doneCount = $routines->where('is_completed',true)->count();
    $routineRate = $routines->count() ? round(100*$doneCount/$routines->count()) : 0;
    $donutCirc = 301.59;
    $donutDash = round($routineRate*$donutCirc/100,1);
@endphp
<section class="sheet" aria-label="Recent activity">
    <div class="sheet-band sheet-band-subtle" style="padding: 0;">
        <div class="split-2">
            {{-- Left: Recent screenings --}}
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
                            $py = $yForScore($item->total_score);
                            $points[] = [
                                'x' => $px,
                                'y' => $py,
                                'score' => $item->total_score,
                                'date' => \Illuminate\Support\Carbon::parse($item->screening_date)->format('d M'),
                                'color' => match ($item->risk_level) {
                                    'High' => '#D94838',
                                    'Moderate' => '#B87D0A',
                                    default => '#2F8546',
                                },
                            ];
                        }
                        $polyline = collect($points)->map(fn ($p) => "{$p['x']},{$p['y']}")->implode(' ');
                    @endphp

                    <svg class="trend-svg" viewBox="0 0 {{ $chartW }} {{ $chartH }}" role="img" aria-label="M-CHAT-R score trend for up to five recent screenings">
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
                        <a href="{{ route('reporting.history') }}" style="font-size: 0.84rem;">All screenings &rarr;</a>
                    </div>
                @endif
            </div>

            {{-- Right: Today’s routine --}}
            <div class="split-pane">
                <div class="pane-head">
                    <h2>Daily Routine</h2>
                    <span class="muted num">{{ $doneCount }} of {{ $routines->count() }} done</span>
                </div>

                <div class="donut-split">
                    <svg width="122" height="122" viewBox="0 0 122 122" role="img" aria-label="{{ $routines->isEmpty()?'No scheduled routines':'Daily routine '.$routineRate.' percent completed' }}">
                        <circle cx="61" cy="61" r="48" fill="none" stroke="#E2EFEA" stroke-width="11"/>
                        <circle cx="61" cy="61" r="48" fill="none" stroke="#2F8546" stroke-width="11"
                                stroke-linecap="round"
                                stroke-dasharray="{{ $donutDash }} {{ $donutCirc }}"
                                transform="rotate(-90 61 61)"/>
                        <text x="61" y="59" text-anchor="middle" font-size="22" font-weight="800" fill="#083C2F" class="num">{{ $routines->isEmpty() ? "–" : $routineRate."%" }}</text>
                        <text x="61" y="76" text-anchor="middle" font-size="9" font-weight="700" fill="#68857D" letter-spacing="0.06em">DONE</text>
                    </svg>

                    <ul class="flat-list" style="max-height:265px;overflow:auto" aria-label="Today's activities" tabindex="0">
                        @forelse($routines as $routine)
                            @php $rClass = strtolower(($routine->is_completed ? 'Done' : 'Pending')); @endphp
                            <li class="flat-row">
                                <div>
                                    <div style="font-weight: 600; font-size: 0.88rem; color: var(--ink);">{{ $routine->category }}</div>
                                    <div class="muted" style="font-size: 0.78rem;">{{ $routine->scheduled_time }} · {{ \Illuminate\Support\Str::limit($routine->title, 26) }}</div>
                                </div>
                                <span class="signal {{ $rClass }}" style="font-size: 0.78rem;">
                                    <span class="dot" aria-hidden="true"></span>
                                    {{ ($routine->is_completed ? 'Done' : 'Pending') }}
                                </span>
                            </li>
                        @empty
                            <li class="muted">Nothing scheduled today.</li>
                        @endforelse
                    </ul>
                </div>
                <a class="no-print" href="{{ route('daily-routines.index',['view'=>'checklist']) }}">Open checklist →</a>
            </div>
        </div>
    </div>
</section>
