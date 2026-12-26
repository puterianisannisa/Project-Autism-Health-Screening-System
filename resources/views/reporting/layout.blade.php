<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Reports & Results') · AESSS</title>
    <link rel="stylesheet" href="{{ asset('reporting.css') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/aesss.css') }}">
</head>
<body data-space="reports">
@php

    $unreadCount=$unread->count();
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
                <span class="brand-title">AESSS</span>
                <span class="brand-sub">Reporting</span>
            </span>
        </a>

        <div class="sidebar-section-label">Reporting</div>
        <nav class="sidebar-nav" aria-label="Reporting pages">
            <a href="{{ route('reporting.index') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.index', 'reporting.show')])
               @if(request()->routeIs('reporting.index')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 12 17 9"/><path d="M12 7v5"/></svg>
                <span>Overview</span>
            </a>

            <a href="{{ route('reporting.history') }}"
               @class(['nav-item', 'active' => request()->routeIs('reporting.history')])
               @if(request()->routeIs('reporting.history')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                <span>History</span>
            </a>

            <a href="{{ route('notifications') }}"
               @class(['nav-item', 'active' => request()->routeIs('notifications')])
               @if(request()->routeIs('notifications')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <span>Notifications</span>
                @if(($unreadCount ?? 0) > 0)
                    <span class="nav-badge" aria-label="{{ $unreadCount }} unread notifications">{{ $unreadCount }}</span>
                @endif
            </a>
        </nav>
    </aside>

    <div class="workspace-main">
        <main class="content-container">
            <x-demo-step destination="home" label="Continue to dashboard" />
            @if(session('success'))
                <div class="flash-banner flash-success" role="status" aria-live="polite">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="flash-banner flash-error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
