<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Reporting & Analytics') · AutisLab Parent Space</title>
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
            <span class="brand-mark" aria-hidden="true">AL</span>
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
                <span>Overview &amp; Reports</span>
            </a>

            <a href="{{ route('reporting.create') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.create', 'reporting.edit')])
               @if(request()->routeIs('reporting.create')) aria-current="page" @endif>
                <span>Build Report</span>
            </a>

            <a href="{{ route('reporting.history') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.history')])
               @if(request()->routeIs('reporting.history')) aria-current="page" @endif>
                <span>Screening &amp; History</span>
            </a>

            <a href="{{ route('reporting.notifications') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.notifications')])
               @if(request()->routeIs('reporting.notifications')) aria-current="page" @endif>
                <span>Notifications</span>
                @if(($unreadCount ?? 0) > 0)
                    <span class="nav-badge" aria-label="{{ $unreadCount }} unread notifications">{{ $unreadCount }}</span>
                @endif
            </a>
        </nav>

        <hr class="sidebar-divider">

        <div class="sidebar-section-label">Connected Modules</div>
        <div class="module-pill-list">
            @foreach(($moduleLinks ?? []) as $mod)
                @if(!empty($mod['url']))
                    <a class="module-link" href="{{ $mod['url'] }}">
                        <span>{{ $mod['label'] }}</span>
                        <span class="module-tag live">Live</span>
                    </a>
                @else
                    <a class="module-link" href="{{ route('reporting.index') }}#module-flow">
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
                        <div class="child-name">AutisLab Reporting</div>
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

                <form method="POST" action="{{ route('reporting.demo-reset') }}" aria-label="Load or reset sample presentation data">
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
