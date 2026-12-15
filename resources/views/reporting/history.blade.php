@extends('reporting.layout')

@section('title', 'History')

@section('content')
<div class="doc-top-bar">
    <div>
        <h1>History</h1>
        <p class="lead">Past screenings and saved reports for {{ $activeChild->full_name }}.</p>
    </div>
    <a href="{{ route('reporting.create') }}" class="btn btn-primary btn-sm">+ Generate Report</a>
</div>

<section class="sheet" aria-labelledby="past-screenings-heading">
    <div class="sheet-pad">
        <h2 id="past-screenings-heading" style="margin-bottom: 14px;">Past Screenings ({{ $screenings->count() }})</h2>

        @forelse($screenings as $screening)
            @php
                $sRisk = strtolower($screening->risk_level);
                $pct = min(100, (int) round(($screening->score / 20) * 100));
            @endphp
            <div class="screening-line">
                <div class="pane-head" style="margin-bottom: 4px;">
                    <strong>{{ $screening->screening_date->format('d M Y') }} <span class="muted" style="font-weight: 400;">· Confidence: {{ $screening->confidence_level }}</span></strong>
                    <span class="signal {{ $sRisk }}">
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
            <p class="muted">No past screenings yet.</p>
        @endforelse
    </div>
</section>

<search>
    <form method="GET" action="{{ route('reporting.history') }}" class="filter-row" aria-label="Filter reports">
        <div class="field">
            <label for="history-q">Search Reports</label>
            <input type="search" id="history-q" name="q" value="{{ $search }}" placeholder="Title or notes">
        </div>

        <div class="field" style="max-width: 200px;">
            <label for="history-risk">Risk Level</label>
            <select id="history-risk" name="risk">
                <option value="">All</option>
                @foreach(\App\Models\Report::RISK_LEVELS as $level)
                    <option value="{{ $level }}" @selected($riskFilter === $level)>{{ $level }}</option>
                @endforeach
            </select>
        </div>

        <div class="actions-row">
            <button type="submit" class="btn btn-primary">Filter</button>
            @if($search !== '' || $riskFilter !== '')
                <a href="{{ route('reporting.history') }}" class="btn btn-secondary">Clear</a>
            @endif
        </div>
    </form>
</search>

<section class="sheet" aria-labelledby="report-history-heading">
    <div class="sheet-pad" style="padding-bottom: 14px;">
        <h2 id="report-history-heading">Saved Reports ({{ $reports->total() }})</h2>
    </div>

    @if($reports->isEmpty())
        <div class="empty-quiet" style="border-top: 1px solid var(--rule);">
            <h3>No matching reports</h3>
            <p>
                @if($search !== '' || $riskFilter !== '')
                    Clear your filter to view all reports.
                @else
                    No reports saved yet for {{ $activeChild->full_name }}.
                @endif
            </p>
            <a href="{{ route('reporting.create') }}" class="btn btn-primary">Generate Report</a>
        </div>
    @else
        <div style="border-top: 1px solid var(--rule);">
            @foreach($reports as $report)
                @php $rClass = strtolower($report->risk_level); @endphp
                <article class="report-row">
                    <div class="score-stamp {{ $rClass }}">
                        <strong class="num">{{ $report->risk_score ?? 0 }}/20</strong>
                        <span>{{ $report->risk_level }}</span>
                    </div>
                    <div>
                        <a href="{{ route('reporting.show', $report) }}" class="report-row-title">{{ $report->title }}</a>
                        <div class="report-row-meta" style="margin-top: 4px;">
                            <span>{{ $report->report_date->format('d M Y') }}</span>
                            <span>{{ $report->status }}</span>
                            <span>{{ $report->next_step_action }}</span>
                        </div>
                    </div>
                    <div class="actions-row" style="gap: 4px;">
                        <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary btn-sm">Open</a>
                        <a href="{{ route('reporting.edit', $report) }}" class="btn btn-text btn-sm">Edit</a>
                    </div>
                </article>
            @endforeach
        </div>

        @if($reports->hasPages())
            <nav class="pagination-bar" aria-label="History pagination">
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
@endsection
