@php
    $gaugeScore = $score ?? 0;
    $gaugeRisk = $riskLevel ?? 'Low';
    $gaugeConfidence = $confidenceLevel ?? 'High';

    // Map 0-2 (Low), 3-7 (Moderate), 8-20 (High) onto 3 visually legible arc segments
    if ($gaugeScore <= 2) {
        $ratio = ($gaugeScore / 2) * 0.22;
    } elseif ($gaugeScore <= 7) {
        $ratio = 0.22 + (($gaugeScore - 2) / 5) * 0.34;
    } else {
        $ratio = 0.56 + ((min(20, $gaugeScore) - 7) / 13) * 0.44;
    }

    $cx = 130;
    $cy = 132;
    $r = 96;

    $arcPoint = function (float $pct) use ($cx, $cy, $r): array {
        $rad = M_PI * (1 - $pct);
        return [
            round($cx + $r * cos($rad), 2),
            round($cy - $r * sin($rad), 2),
        ];
    };

    [$lStartX, $lStartY] = $arcPoint(0.0);
    [$lEndX, $lEndY] = $arcPoint(0.21);

    [$mStartX, $mStartY] = $arcPoint(0.235);
    [$mEndX, $mEndY] = $arcPoint(0.545);

    [$hStartX, $hStartY] = $arcPoint(0.57);
    [$hEndX, $hEndY] = $arcPoint(1.0);

    $theta = M_PI * (1 - $ratio);
    $dotX = round($cx + $r * cos($theta), 2);
    $dotY = round($cy - $r * sin($theta), 2);
    $tickInnerX = round($cx + 75 * cos($theta), 2);
    $tickInnerY = round($cy - 75 * sin($theta), 2);
    $tickOuterX = round($cx + 86 * cos($theta), 2);
    $tickOuterY = round($cy - 86 * sin($theta), 2);

    $accentColor = match ($gaugeRisk) {
        'High' => '#ED5C49',
        'Moderate' => '#D99B16',
        default => '#3B9444',
    };
@endphp

<div class="hero-gauge-panel" aria-label="M-CHAT-R visual risk gauge showing score {{ $gaugeScore }} out of 20 ({{ $gaugeRisk }} Risk)">
    <svg class="gauge-svg" viewBox="0 0 260 158" role="img" aria-hidden="true">
        {{-- Background soft track --}}
        <path d="M {{ $lStartX }} {{ $lStartY }} A {{ $r }} {{ $r }} 0 0 1 {{ $hEndX }} {{ $hEndY }}"
              fill="none" stroke="#E5F1EC" stroke-width="18" stroke-linecap="round"/>

        {{-- Low Risk Zone (0-2) --}}
        <path d="M {{ $lStartX }} {{ $lStartY }} A {{ $r }} {{ $r }} 0 0 1 {{ $lEndX }} {{ $lEndY }}"
              fill="none" stroke="#479C55" stroke-width="16" stroke-linecap="round"/>

        {{-- Moderate Risk Zone (3-7) --}}
        <path d="M {{ $mStartX }} {{ $mStartY }} A {{ $r }} {{ $r }} 0 0 1 {{ $mEndX }} {{ $mEndY }}"
              fill="none" stroke="#F4C746" stroke-width="16" stroke-linecap="round"/>

        {{-- High Risk Zone (8-20) --}}
        <path d="M {{ $hStartX }} {{ $hStartY }} A {{ $r }} {{ $r }} 0 0 1 {{ $hEndX }} {{ $hEndY }}"
              fill="none" stroke="#ED5C49" stroke-width="16" stroke-linecap="round"/>

        {{-- Subtle inner tick + glowing marker on active zone (keeps center score unobstructed) --}}
        <line x1="{{ $tickInnerX }}" y1="{{ $tickInnerY }}" x2="{{ $tickOuterX }}" y2="{{ $tickOuterY }}"
              stroke="#083C2F" stroke-width="3" stroke-linecap="round"/>
        <circle cx="{{ $dotX }}" cy="{{ $dotY }}" r="11" fill="#FFFFFF" stroke="{{ $accentColor }}" stroke-width="4.5"/>

        {{-- Score readout --}}
        <text x="{{ $cx }}" y="114" text-anchor="middle" font-size="34" font-weight="800" fill="#083C2F" class="num">
            {{ $gaugeScore }}<tspan font-size="16" font-weight="700" fill="#3A5F55">/20</tspan>
        </text>
        <text x="{{ $cx }}" y="144" text-anchor="middle" font-size="11.5" font-weight="700" fill="{{ $accentColor }}" letter-spacing="0.06em">
            {{ strtoupper($gaugeRisk) }} LIKELIHOOD
        </text>
    </svg>

    <div class="gauge-legend">
        <span><i class="swatch low"></i> Low (0–2)</span>
        <span><i class="swatch mod"></i> Mod (3–7)</span>
        <span><i class="swatch high"></i> High (8–20)</span>
    </div>

    <div class="confidence-strip">
        <span class="muted">Screening confidence</span>
        <span class="status-chip done">{{ $gaugeConfidence }}</span>
    </div>
</div>
