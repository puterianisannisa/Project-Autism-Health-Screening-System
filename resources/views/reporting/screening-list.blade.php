<div class="section-head">
    <h2>Screening history</h2>
    @if($draft)<a class="btn btn-secondary" href="{{ route('screening.edit',$draft) }}">Resume draft →</a>@endif
</div>
<section class="sheet">
    @forelse($history as $item)
        <article class="report-row">
            <div class="score-stamp {{ strtolower($item->risk_level) }}">
                <strong class="num">{{ $item->total_score }}/20</strong>
                <span>{{ $item->risk_level }}</span>
            </div>
            <div>
                <a class="report-row-title" href="{{ route('reporting.show',$item->id) }}">Screening #{{ $item->screening_id }} · {{ \Illuminate\Support\Carbon::parse($item->screening_date)->format('j M Y') }}</a>
                <div class="report-row-meta">{{ $item->risk_level }} likelihood {{ $item->archived_at?'· Archived':'' }} · {{ $cases->get($item->screening_id)?->entries->count() ?? 0 }}/14 journal days</div>
            </div>
            <a class="btn btn-secondary btn-sm" href="{{ route('reporting.show',$item->id) }}">Open report →</a>
        </article>
    @empty
        <div class="empty-quiet">{{ request('risk')?'No reports match this filter.':'No completed screenings for this child.' }}</div>
    @endforelse
    <div class="sheet-band sheet-band-subtle muted">Screening results are not diagnoses. Score changes alone cannot establish developmental progress.</div>
</section>
