<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Reporting & Analytics') · AutisLab Parent Space</title>
    <link rel="stylesheet" href="{{ asset('reporting-assets/reporting.css') }}">
</head>
<body>
@php
    $initials = collect(explode(' ', $activeChild['name'] ?? 'AT'))
        ->filter()
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp

<div class="app-shell">
    <aside class="sidebar" aria-label="Reporting navigation">
        <a class="brand-link" href="{{ route('reporting.index') }}">
            <span class="brand-mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 17v-6"/>
                    <path d="M13 17V7"/>
                    <path d="M17 17v-3"/>
                    <path d="M4 19h16"/>
                </svg>
            </span>
            <span>
                <span class="brand-title">AutisLab</span>
                <span class="brand-sub">Parent Space · Reporting</span>
            </span>
        </a>

        <div class="sidebar-section-label">Reporting Module</div>
        <nav class="sidebar-nav" aria-label="Reporting pages">
            <a href="{{ route('reporting.index') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.index', 'reporting.show')])
               @if(request()->routeIs('reporting.index')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/></svg>
                <span>Overview &amp; Reports</span>
            </a>

            <a href="{{ route('reporting.create') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.create', 'reporting.edit')])
               @if(request()->routeIs('reporting.create')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="M9 15h6"/></svg>
                <span>Build Report</span>
            </a>

            <a href="{{ route('reporting.history') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.history')])
               @if(request()->routeIs('reporting.history')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span>Screening &amp; History</span>
            </a>

            <a href="{{ route('reporting.notifications') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.notifications')])
               @if(request()->routeIs('reporting.notifications')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <span>Notifications</span>
                @if(($unreadCount ?? 0) > 0)
                    <span class="nav-badge" aria-label="{{ $unreadCount }} unread notifications">{{ $unreadCount }}</span>
                @endif
            </a>
        </nav>

        <hr class="sidebar-divider">

        <div class="sidebar-section-label">Connected Modules</div>
        <div class="module-pill-list">
            @foreach(($moduleLinks ?? []) as $key => $mod)
                @if(!empty($mod['url']))
                    <a class="module-link" href="{{ $mod['url'] }}">
                        <span>{{ $mod['label'] }}</span>
                        <span class="module-tag live">Live</span>
                    </a>
                @else
                    <a class="module-link" href="{{ route('reporting.index') }}#module-flow">
                        <span>{{ $mod['label'] }}</span>
                        <span class="module-tag">Prototype</span>
                    </a>
                @endif
            @endforeach
        </div>

        <div class="sidebar-footer">
            <a class="nav-item" href="{{ url('/') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                <span>System Home</span>
            </a>
        </div>
    </aside>

    <div class="workspace-main">
        <header class="topbar">
            <div class="child-identity">
                <div class="child-avatar" aria-hidden="true">{{ $initials }}</div>
                <div>
                    <div class="child-name">{{ $activeChild['name'] }}</div>
                    <div class="child-meta">
                        {{ $activeChild['age_months'] }} months · MyKid {{ $activeChild['mykid'] }} · {{ $activeChild['guardian_relationship'] }}
                    </div>
                </div>
            </div>

            <div class="topbar-controls">
                @if(count($children ?? []) > 1)
                    <form method="POST" action="{{ route('reporting.switch-child') }}" class="switcher-form" aria-label="Switch active child">
                        @csrf
                        <label for="active-child-select">Choose Child</label>
                        <select id="active-child-select" name="child_id">
                            @foreach($children as $child)
                                <option value="{{ $child['id'] }}" @selected($child['id'] === $activeChild['id'])>
                                    {{ $child['name'] }} ({{ $child['age_months'] }}m)
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-secondary btn-sm">Switch</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('reporting.demo-reset') }}" aria-label="Reset presentation demo data">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Reset Demo</button>
                </form>
            </div>
        </header>

        <main class="content-container">
            @if(session('success'))
                <div class="flash-banner flash-success" role="status" aria-live="polite">
                    <strong>Saved:</strong> <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="flash-banner flash-error" role="alert">
                    <div>
                        <strong>Please check the form:</strong>
                        <span>{{ $errors->first() }}</span>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Native confirmation <dialog> (modern-web-guidance: dialog) --}}
<dialog id="delete-confirm-dialog" class="confirm-dialog" closedby="any" aria-labelledby="delete-confirm-heading">
    <h1 id="delete-confirm-heading">Delete this record?</h1>
    <p>
        You are about to permanently remove <strong id="delete-confirm-item">this report</strong> from the database.
        This action cannot be undone.
    </p>
    <div class="dialog-actions">
        <form method="dialog">
            <button type="submit" value="cancel" class="btn btn-secondary" autofocus>Cancel</button>
        </form>
        <form id="delete-confirm-form" method="POST" action="">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger-solid">Delete</button>
        </form>
    </div>
</dialog>

<script src="{{ asset('reporting-assets/reporting.js') }}" defer></script>
</body>
</html>
