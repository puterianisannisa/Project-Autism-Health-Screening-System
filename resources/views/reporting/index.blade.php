@extends('reporting.layout')

@section('title', 'Reporting & Analytics')

@section('content')
@php
    $riskClass = strtolower($activeRiskLevel);
    $riskTone = $riskClass === 'high' ? 'risk-high' : ($riskClass === 'moderate' ? 'risk-moderate' : '');
    $navigatorUrl = $moduleLinks['navigator']['url'] ?? null;
@endphp

<div class="page-header">
    <div>
        <h1>Reporting &amp; Analytics</h1>
        <p class="lead">
            Compile M-CHAT-R screening results, daily routine logs, and child situation notes into shareable reports for {{ $activeChild['name'] }}.
        </p>
    </div>
    <div class="actions-row">
        <a href="{{ route('reporting.history') }}" class="btn btn-secondary">Screening &amp; Report History</a>
        <a href="{{ route('reporting.create') }}" class="btn btn-primary">+ Build New Report</a>
    </div>
</div>

{{-- Module-to-Module Flow Indicator --}}
<section id="module-flow" class="flow-strip" aria-label="AutisLab module flow">
    <span class="flow-step">
        1. Profile
        <small>({{ ($moduleLinks['profile']['connected'] ?? false) ? 'Live' : 'Demo Child' }})</small>
    </span>
    <span class="flow-arrow" aria-hidden="true">&rarr;</span>
    <span class="flow-step">
        2. Screening
        <small>({{ count($screenings) }} result{{ count($screenings) === 1 ? '' : 's' }})</small>
    </span>
    <span class="flow-arrow" aria-hidden="true">+</span>
    <span class="flow-step">
        4. Daily Routine
        <small>({{ count($routines) }} log{{ count($routines) === 1 ? '' : 's' }})</small>
    </span>
    <span class="flow-arrow" aria-hidden="true">&rarr;</span>
    <span class="flow-step current" aria-current="step">3. Reporting &amp; Analytics</span>
    <span class="flow-arrow" aria-hidden="true">&rarr;</span>
    <span class="flow-step">
        5. Next-Step Navigator
        <small>({{ $activeRiskLevel === 'Low' ? 'Low Path' : 'Mod/High Path' }})</small>
    </span>
</section>

{{-- Hero Status & Next-Step Handoff Card --}}
<section class="hero-card {{ $riskTone }}" aria-labelledby="active-pathway-heading">
    <div>
        <span class="risk-pill {{ $riskClass }}">
            <span class="dot" aria-hidden="true"></span>
            {{ $activeRiskLevel }} Risk
            @if($activeRiskScore !== null)
                · M-CHAT-R {{ $activeRiskScore }}/20
            @endif
        </span>

        <h2 id="active-pathway-heading" style="margin-top: 12px; font-size: 1.55rem;">
            {{ $activeNextStep }}
        </h2>
        <p style="margin: 8px 0 16px; color: var(--text-secondary);">
            {{ \App\Models\Report::nextStepGuidanceForRisk($activeRiskLevel) }}
        </p>

        <div class="actions-row">
            <a href="{{ route('reporting.create') }}" class="btn btn-primary">Compile New Report</a>
            @if($latestReport)
                <a href="{{ route('reporting.show', $latestReport) }}" class="btn btn-secondary">View Latest Report &rarr;</a>
            @endif
            @if($navigatorUrl)
                <a href="{{ $navigatorUrl }}" class="btn btn-secondary">Open Smart Navigator &rarr;</a>
            @endif
        </div>
    </div>

    <div class="hero-aside">
        <div class="kpi-label">Persisted Next-Step Routing</div>
        <h3 style="margin-top: 6px;">{{ \App\Models\Report::navigatorPathwayForRisk($activeRiskLevel) }}</h3>
        <p class="muted" style="margin: 6px 0 0;">
            @if($latestReport)
                Saved in database on {{ $latestReport->report_date->format('d M Y') }} ({{ $latestReport->status }}).
            @else
                No report saved yet for {{ $activeChild['name'] }}. Build a report to persist risk routing for Module 5.
            @endif
        </p>
    </div>
</section>

{{-- KPI Summary Cards --}}
<section class="kpi-grid" aria-label="Reporting summary metrics">
    <div class="kpi-card">
        <div class="kpi-label">Saved Reports</div>
        <div class="kpi-value">{{ $reports->count() }}</div>
        <div class="muted">For {{ $activeChild['name'] }}</div>
    </div>

    <div class="kpi-card sage">
        <div class="kpi-label">Latest Risk Tier</div>
        <div class="kpi-value">{{ $activeRiskLevel }}</div>
        <div class="muted">
            @if($activeRiskScore !== null)
                M-CHAT-R Score {{ $activeRiskScore }}/20
            @else
                Pending screening
            @endif
        </div>
    </div>

    <div class="kpi-card peach">
        <div class="kpi-label">Daily Routine Adherence</div>
        <div class="kpi-value">{{ $routineRate }}%</div>
        <div class="progress-track" aria-hidden="true">
            <div class="progress-fill" style="width: {{ $routineRate }}%;"></div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-label">Unread Report Alerts</div>
        <div class="kpi-value">{{ $unreadCount }}</div>
        <div class="muted">
            <a href="{{ route('reporting.notifications') }}">Open Notification Center &rarr;</a>
        </div>
    </div>
</section>

{{-- Saved Reports Table (Full CRUD) --}}
<section class="card" aria-labelledby="saved-reports-heading">
    <div class="page-header" style="margin-bottom: 14px;">
        <div>
            <h2 id="saved-reports-heading">Saved Reports ({{ $activeChild['name'] }})</h2>
            <p class="muted" style="margin: 0;">Create, inspect, edit (triggers parent alert), or delete compiled reports.</p>
        </div>
        <a href="{{ route('reporting.create') }}" class="btn btn-primary btn-sm">+ Create Report</a>
    </div>

    @if($reports->isEmpty())
        <div class="empty-state">
            <h3>No reports compiled yet for {{ $activeChild['name'] }}</h3>
            <p>
                Select one or more M-CHAT-R screening results and daily routine logs, add notes explaining your child's situation, and save your first report.
            </p>
            <a href="{{ route('reporting.create') }}" class="btn btn-primary">Build First Report</a>
        </div>
    @else
        <div tabindex="0" role="region" aria-labelledby="saved-reports-heading" class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Report Title</th>
                        <th scope="col">Date</th>
                        <th scope="col">Included Data</th>
                        <th scope="col">Risk Tier &amp; Next Step</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reports as $report)
                        @php
                            $rowRiskClass = strtolower($report->risk_level);
                            $screeningCount = count($report->screening_snapshots ?? []);
                            $routineCount = count($report->routine_snapshots ?? []);
                        @endphp
                        <tr>
                            <th scope="row">
                                <a href="{{ route('reporting.show', $report) }}">{{ $report->title }}</a>
                                <div class="muted" style="font-weight: 400; margin-top: 2px;">
                                    {{ \Illuminate\Support\Str::limit($report->child_situation_notes, 85) }}
                                </div>
                            </th>
                            <td data-label="Date">{{ $report->report_date->format('d M Y') }}</td>
                            <td data-label="Included Data">
                                <div>{{ $screeningCount }} screening{{ $screeningCount === 1 ? '' : 's' }}</div>
                                <div class="muted">{{ $routineCount }} routine log{{ $routineCount === 1 ? '' : 's' }}</div>
                            </td>
                            <td data-label="Risk & Next Step">
                                <span class="risk-pill {{ $rowRiskClass }}">
                                    <span class="dot" aria-hidden="true"></span>
                                    {{ $report->risk_level }}
                                    @if($report->risk_score !== null)
                                        ({{ $report->risk_score }}/20)
                                    @endif
                                </span>
                                <div class="muted" style="margin-top: 4px;">{{ $report->next_step_action }}</div>
                            </td>
                            <td data-label="Status">
                                <span class="status-chip">{{ $report->status }}</span>
                            </td>
                            <td data-label="Actions">
                                <div class="actions-row" style="gap: 6px;">
                                    <a href="{{ route('reporting.show', $report) }}" class="btn btn-secondary btn-sm">View</a>
                                    <a href="{{ route('reporting.edit', $report) }}" class="btn btn-ghost btn-sm">Edit</a>
                                    <button
                                        type="button"
                                        class="btn btn-danger btn-sm"
                                        data-delete-action="{{ route('reporting.destroy', $report) }}"
                                        data-delete-label="&ldquo;{{ $report->title }}&rdquo;">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

{{-- Bottom Two-Column Shortcut Cards: Recent Alerts & Available Source Logs --}}
<div class="two-col-grid">
    <section class="card card-sage" aria-labelledby="source-data-heading">
        <h2 id="source-data-heading">Available Module Inputs</h2>
        <p class="muted" style="margin-top: 0;">
            Data ready to be selected when building a report for {{ $activeChild['name'] }}:
        </p>
        <ul style="padding-left: 18px; margin: 10px 0 16px;">
            <li><strong>{{ count($screenings) }} M-CHAT-R screening result(s)</strong> (from Screening Module)</li>
            <li><strong>{{ count($routines) }} daily routine log(s)</strong> (from Daily Routine Module, {{ $routineRate }}% completed)</li>
        </ul>
        <a href="{{ route('reporting.history') }}" class="btn btn-secondary btn-sm">Inspect Past Screenings &rarr;</a>
    </section>

    <section class="card card-peach" aria-labelledby="recent-alerts-heading">
        <h2 id="recent-alerts-heading">Recent Report Notifications</h2>
        @if($recentNotifications->isEmpty())
            <p class="muted" style="margin: 4px 0 14px;">
                No report notifications yet. Updating any saved report will automatically notify the parent here.
            </p>
        @else
            <ul style="padding-left: 18px; margin: 10px 0 16px;">
                @foreach($recentNotifications as $notif)
                    <li style="margin-bottom: 6px;">
                        <strong>{{ $notif->title }}</strong>
                        @if(!$notif->is_read)
                            <span class="status-chip missed" style="margin-left: 4px;">Unread</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('reporting.notifications') }}" class="btn btn-secondary btn-sm">Manage Notifications &rarr;</a>
    </section>
</div>

<aside class="disclaimer-box" aria-label="Clinical non-diagnosis disclaimer">
    <strong>Preliminary Screening Support Only</strong>
    {{ \App\Models\Report::CLINICAL_DISCLAIMER }}
</aside>
@endsection
