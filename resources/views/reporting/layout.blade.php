<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Visual Results & Reports') · AutisLab Parent Space</title>
    <link rel="stylesheet" href="{{ asset('reporting.css') }}">
</head>
<body>
@php
    $initials = $activeChild
        ? collect(explode(' ', $activeChild->full_name))
            ->filter()
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->implode('')
        : 'AL';
@endphp

<div class="app-shell">
    <aside class="sidebar" aria-label="Reporting navigation">
        <a class="brand-link" href="{{ route('reporting.index') }}">
            <span class="brand-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19h16"/>
                    <path d="M8 15v-4"/>
                    <path d="M12 15V7"/>
                    <path d="M16 15v-2"/>
                </svg>
            </span>
            <span>
                <span class="brand-title">AutisLab</span>
                <span class="brand-sub">Parent Space · Insights</span>
            </span>
        </a>

        <div class="sidebar-section-label">Reporting &amp; Insights</div>
        <nav class="sidebar-nav" aria-label="Reporting pages">
            <a href="{{ route('reporting.index') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.index', 'reporting.show')])
               @if(request()->routeIs('reporting.index')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 12 17 9"/><path d="M12 7v5"/></svg>
                <span>Results Visualizer</span>
            </a>

            <a href="{{ route('reporting.create') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.create', 'reporting.edit')])
               @if(request()->routeIs('reporting.create')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="M9 15h6"/></svg>
                <span>Generate Report</span>
            </a>

            <a href="{{ route('reporting.history') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.history')])
               @if(request()->routeIs('reporting.history')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                <span>Screening History</span>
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

        <div class="sidebar-section-label">Care Journey</div>
        <div class="module-pill-list">
            @foreach(($moduleLinks ?? []) as $mod)
                @if(!empty($mod['url']))
                    <a class="module-link" href="{{ $mod['url'] }}">
                        <span>{{ $mod['label'] }}</span>
                        <span class="module-tag live">Live</span>
                    </a>
                @else
                    <a class="module-link" href="{{ route('reporting.index') }}#care-journey">
                        <span>{{ $mod['label'] }}</span>
                        <span class="module-tag">Module</span>
                    </a>
                @endif
            @endforeach
        </div>

        <div class="sidebar-footer">
            <a class="nav-item" href="{{ url('/') }}">
                <span>&larr; System Home</span>
            </a>
        </div>
    </aside>

    <div class="workspace-main">
        <header class="topbar">
            <div class="child-identity">
                <div class="child-avatar" aria-hidden="true">{{ $initials }}</div>
                @if($activeChild)
                    <div>
                        <div class="child-name">{{ $activeChild->full_name }}</div>
                        <div class="child-meta">
                            {{ $activeChild->age_months }} months · MyKid {{ $activeChild->mykid_num }} · {{ $activeChild->guardian_relationship }}
                        </div>
                    </div>
                @else
                    <div>
                        <div class="child-name">AutisLab Insights</div>
                        <div class="child-meta">No child records loaded yet</div>
                    </div>
                @endif
            </div>

            <div class="topbar-controls">
                @if(isset($children) && $children->count() > 1 && $activeChild)
                    <form method="POST" action="{{ route('reporting.switch-child') }}" class="switcher-form" aria-label="Switch active child">
                        @csrf
                        <label for="active-child-select">Choose Child</label>
                        <select id="active-child-select" name="child_id">
                            @foreach($children as $child)
                                <option value="{{ $child->id }}" @selected($child->id === $activeChild->id)>
                                    {{ $child->full_name }} ({{ $child->age_months }}m)
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-secondary btn-sm">Switch</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('reporting.demo-reset') }}" aria-label="Reset sample presentation data">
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
</body>
</html>
