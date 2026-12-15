@extends('reporting.layout')

@section('title', 'Past Screening & Report History')

@section('content')
<div class="page-header">
    <div>
        <h1>Past Screening &amp; Report History</h1>
        <p class="lead">
            Chronological record of M-CHAT-R screening outcomes and compiled reports for {{ $activeChild->full_name }} (UC09).
        </p>
    </div>
    <a href="{{ route('reporting.create') }}" class="btn btn-primary">+ Generate Report</a>
</div>

<section class="card" aria-labelledby="past-screenings-heading">
    <h2 id="past-screenings-heading">Past M-CHAT-R Screenings ({{ $screenings->count() }})</h2>
    <p class="muted" style="margin-top: 0;">Track score progression over time (0–2 Low · 3–7 Moderate · 8–20 High).</p>

    @if($screenings->isEmpty())
        <div class="empty-state">
            <h3>No past screening results found</h3>
            <p>Completed M-CHAT-R screenings will appear here automatically.</p>
        </div>
    @else
        <div class="two-col-grid" style="margin-bottom: 0;">
            @foreach($screenings as $screening)
                @php
                    $sRisk = strtolower($screening->risk_level);
                    $pct = min(100, (int) round(($screening->score / 20) * 100));
                @endphp
                <article class="card card-white" style="margin-bottom: 0;">
                    <div class="page-header" style="margin-bottom: 8px;">
                        <div>
                            <h3 style="margin: 0;">{{ $screening->screening_date->format('d F Y') }}</h3>
                            <div class="muted">{{ $screening->completion_status }} · Confidence: {{ $screening->confidence_level }}</div>
                        </div>
                        <span class="risk-pill {{ $sRisk }}">
                            <span class="dot" aria-hidden="true"></span>
                            {{ $screening->risk_level }} ({{ $screening->score }}/20)
                        </span>
                    </div>

                    <div class="progress-track" aria-hidden="true">
                        <div class="progress-fill {{ $sRisk }}" style="width: {{ max(6, $pct) }}%;"></div>
                    </div>

                    <p class="muted" style="margin: 10px 0 0;">{{ $screening->summary }}</p>
                </article>
            @endforeach
        </div>
    @endif
</section>

<search>
    <form method="GET" action="{{ route('reporting.history') }}" class="filter-bar" aria-label="Filter saved reports">
        <div class="field">
            <label for="history-q">Search Saved Reports</label>
            <input type="search" id="history-q" name="q" value="{{ $search }}" placeholder="Search by title, situation notes, or next step">
        </div>

        <div class="field" style="max-width: 240px;">
            <label for="history-risk">Risk Tier</label>
            <select id="history-risk" name="risk">
                <option value="">All Risk Tiers</option>
                @foreach(\App\Models\Report::RISK_LEVELS as $level)
                    <option value="{{ $level }}" @selected($riskFilter === $level)>{{ $level }} Risk</option>
                @endforeach
            </select>
        </div>

        <div class="actions-row">
            <button type="submit" class="btn btn-primary">Apply Filter</button>
            @if($search !== '' || $riskFilter !== '')
                <a href="{{ route('reporting.history') }}" class="btn btn-secondary">Clear</a>
            @endif
        </div>
    </form>
</search>

<section class="card card-white" aria-labelledby="report-history-heading">
    <h2 id="report-history-heading">Compiled Report History ({{ $reports->total() }})</h2>

    @if($reports->isEmpty())
        <div class="empty-state" style="margin-top: 12px;">
            <h3>No matching reports found</h3>
            <p>
                @if($search !== '' || $riskFilter !== '')
                    Try clearing your search or risk tier filter to see all saved reports for {{ $activeChild->full_name }}.
                @else
                    No reports have been compiled yet for {{ $activeChild->full_name }}.
                @endif
            </p>
            <a href="{{ route('reporting.create') }}" class="btn btn-primary">Generate a Report</a>
        </div>
    @else
        <div tabindex="0" role="region" aria-labelledby="report-history-heading" class="table-wrapper" style="margin-top: 12px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Report Title</th>
                        <th scope="col">Date</th>
                        <th scope="col">Risk Tier</th>
                        <th scope="col">Next-Step Pathway</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reports as $report)
                        @php $rClass = strtolower($report->risk_level); @endphp
                        <tr>
                            <th scope="row">
                                <a href="{{ route('reporting.show', $report) }}">{{ $report->title }}</a>
                            </th>
                            <td data-label="Date">{{ $report->report_date->format('d M Y') }}</td>
                            <td data-label="Risk Tier">
                                <span class="risk-pill {{ $rClass }}">
                                    <span class="dot" aria-hidden="true"></span>
                                    {{ $report->risk_level }}
                                </span>
                            </td>
                            <td data-label="Next-Step Pathway">{{ $report->next_step_action }}</td>
                            <td data-label="Status"><span class="status-chip">{{ $report->status }}</span></td>
                            <td data-label="Actions">
                                <div class="actions-row" style="gap: 6px;">
                                    <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary btn-sm">Open</a>
                                    <a href="{{ route('reporting.edit', $report) }}" class="btn btn-ghost btn-sm">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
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
