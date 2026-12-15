<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Routine · Smart Navigator</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: {
                            DEFAULT: '#2b644a',
                            dark: '#22523c',
                            sidebar: '#2f6f53',
                            active: '#488469',
                            soft: '#eaf5ef',
                            border: '#cfe3d8',
                        },
                        mintbg: '#f4f9f7',
                        sand: '#fdf6ea',
                        peach: '#fff3e6',
                        amberbell: '#f5b727',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-mintbg text-slate-800 antialiased">
    <div class="min-h-screen flex">
        {{-- Left Forest Green Sidebar (Smart Navigator Parent Space) --}}
        <aside class="w-60 shrink-0 bg-forest-sidebar text-white flex flex-col justify-between py-5 px-3 select-none">
            <div class="space-y-6">
                {{-- Brand Header --}}
                <div class="px-2 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 9.5l-1.5 4-4 1.5 1.5-4 4-1.5z"></path>
                        </svg>
                    </div>
                    <div class="leading-tight">
                        <div class="font-bold text-base tracking-tight text-white">Smart Navigator</div>
                        <div class="text-[10px] font-semibold tracking-widest uppercase text-emerald-100/80">Parent Space</div>
                    </div>
                </div>

                {{-- Navigation Links --}}
                <nav class="space-y-1 text-sm font-medium">
                    <a href="{{ url('/') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"></path>
                        </svg>
                        <span>Overview</span>
                    </a>

                    <a href="{{ route('daily-routines.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-forest-active text-white font-semibold shadow-sm">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Daily routine</span>
                    </a>

                    <a href="{{ url('/#check-in') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span>Daily check-in</span>
                    </a>

                    <a href="{{ url('/#journal') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"></path>
                        </svg>
                        <span>My journal</span>
                    </a>

                    <a href="{{ url('/#support') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Find support</span>
                    </a>

                    <a href="{{ url('/#history') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="18" cy="5" r="3"></circle>
                            <circle cx="6" cy="12" r="3"></circle>
                            <circle cx="18" cy="19" r="3"></circle>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.59 13.51l6.83 3.98M15.41 6.51l-6.82 3.98"></path>
                        </svg>
                        <span>Sharing history</span>
                    </a>

                    <a href="{{ url('/#feedback') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                        </svg>
                        <span>Feedback</span>
                    </a>

                    @php $totalAlerts = count($beforeDueAlerts) + count($overdueAlerts); @endphp
                    <a href="#routine-alerts"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            <span>Notifications</span>
                        </span>
                        @if ($totalAlerts > 0)
                            <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-rose-500 text-white">
                                {{ $totalAlerts }}
                            </span>
                        @endif
                    </a>
                </nav>
            </div>

            {{-- Bottom Back Link --}}
            <div class="pt-4 border-t border-white/15 px-2">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-xs font-medium text-emerald-100/90 hover:text-white transition">
                    <span>← Back to dashboard</span>
                </a>
            </div>
        </aside>

        {{-- Right Main Area --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Context Strip --}}
            <header class="bg-mintbg border-b border-forest-border/70 px-8 py-3.5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 text-sm">
                    <div class="w-8 h-8 rounded-full bg-amber-100 border border-amber-300 flex items-center justify-center text-amber-800 font-bold text-xs">
                        {{ strtoupper(substr(Auth::user()->name ?? 'P', 0, 1)) }}
                    </div>
                    <span class="font-semibold text-slate-800">
                        {{ Auth::user()->name ?? 'Parent Space' }}
                    </span>
                    <span class="text-slate-300">|</span>
                    <span class="px-3 py-1 rounded-lg bg-white border border-slate-200 text-xs font-medium text-slate-600">
                        {{ now()->format('l, j M Y') }}
                    </span>
                </div>

                <div class="flex items-center gap-2.5">
                    <a href="{{ route('daily-routines.index') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                        <span>↻ Refresh checklist</span>
                    </a>
                    <a href="{{ route('daily-routines.create') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-forest text-white text-xs font-semibold hover:bg-forest-dark transition shadow-sm">
                        <span>+ Add routine</span>
                    </a>
                </div>
            </header>

            {{-- Main Content Canvas --}}
            <main class="flex-1 px-8 py-7 max-w-6xl w-full mx-auto space-y-6">
                {{-- Page Title Row --}}
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Daily routine &amp; checklist</h1>
                        <p class="text-sm text-slate-600 mt-0.5">
                            Gentle daily structure, checklist tracking, and timely reminders for your child’s routine.
                        </p>
                    </div>
                    <a href="{{ route('daily-routines.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-forest text-forest text-sm font-semibold bg-white hover:bg-forest-soft transition">
                        <span>Configure new routine →</span>
                    </a>
                </div>

                {{-- Flash Success Message --}}
                @if (session('success'))
                    <div class="px-4 py-3 rounded-2xl bg-forest-soft border border-forest-border text-forest-dark text-sm font-medium flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-forest text-white text-xs flex items-center justify-center font-bold">✓</span>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                {{-- Before-Due & Overdue Alert Cards --}}
                <div id="routine-alerts" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Before-Due Card (Warm Sand / Reminder Tone) --}}
                    <div class="rounded-2xl bg-sand border border-amber-200/80 p-5 flex flex-col justify-between gap-3">
                        <div class="flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 2a6 6 0 00-6 6v3.586l-.707.707A1 1 0 004 14h12a1 1 0 00.707-1.707L16 11.586V8a6 6 0 00-6-6zm0 16a2 2 0 01-2-2h4a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <div class="space-y-1 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="font-bold text-slate-900 text-base">Upcoming routine reminders</h2>
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-amber-200/70 text-amber-900">
                                        {{ count($beforeDueAlerts) }} due soon
                                    </span>
                                </div>
                                @if (!empty($beforeDueAlerts))
                                    <ul class="space-y-1 pt-1 text-sm text-slate-700">
                                        @foreach ($beforeDueAlerts as $alert)
                                            <li class="flex items-center justify-between gap-2 bg-white/75 px-3 py-1.5 rounded-xl border border-amber-200/60">
                                                <span><strong class="text-slate-900">{{ $alert->title }}</strong> ({{ \Carbon\Carbon::parse($alert->scheduled_time)->format('g:i A') }})</span>
                                                <span class="text-xs font-semibold text-amber-800 shrink-0">in {{ $alert->notify_before_minutes }}m</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="text-sm text-slate-600">Gentle prompts to keep today’s routine smooth and predictable.</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Overdue Alert Card (Soft Rose / Attention Tone) --}}
                    <div class="rounded-2xl bg-rose-50/90 border border-rose-200 p-5 flex flex-col justify-between gap-3">
                        <div class="flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 font-bold text-base">
                                !
                            </div>
                            <div class="space-y-1 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="font-bold text-slate-900 text-base">Overdue routine alerts</h2>
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ !empty($overdueAlerts) ? 'bg-rose-200 text-rose-900' : 'bg-white text-slate-600 border border-rose-200' }}">
                                        {{ count($overdueAlerts) }} overdue
                                    </span>
                                </div>
                                @if (!empty($overdueAlerts))
                                    <ul class="space-y-1 pt-1 text-sm text-rose-950">
                                        @foreach ($overdueAlerts as $alert)
                                            <li class="flex items-center justify-between gap-2 bg-white/85 px-3 py-1.5 rounded-xl border border-rose-200">
                                                <span><strong>{{ $alert->title }}</strong> was scheduled at {{ \Carbon\Carbon::parse($alert->scheduled_time)->format('g:i A') }}</span>
                                                <span class="text-xs font-bold text-rose-700 shrink-0">Pending</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="text-sm text-slate-600">No overdue routines right now—everything is on track.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Checklist Card --}}
                @php
                    $completedCount = $routines->where('is_completed', true)->count();
                    $totalCount = $routines->count();
                @endphp
                <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Today’s routine checklist</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $completedCount }} of {{ $totalCount }} routines completed today
                            </p>
                        </div>
                        <a href="{{ route('daily-routines.create') }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-forest text-white text-xs font-semibold hover:bg-forest-dark transition">
                            <span>+ Add routine</span>
                        </a>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse ($routines as $routine)
                            <div class="px-6 py-4 flex items-center justify-between gap-4 hover:bg-mintbg/60 transition">
                                <div class="flex items-start gap-3.5 min-w-0">
                                    {{-- Completion Toggle Form --}}
                                    <form action="{{ route('daily-routines.toggle', $routine) }}" method="POST" class="pt-0.5">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                title="{{ $routine->is_completed ? 'Mark as pending' : 'Mark as completed' }}"
                                                class="w-6 h-6 rounded-lg border flex items-center justify-center text-xs font-bold transition {{ $routine->is_completed ? 'bg-forest border-forest text-white' : 'bg-white border-slate-300 text-transparent hover:border-forest' }}">
                                            ✓
                                        </button>
                                    </form>

                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-semibold text-base {{ $routine->is_completed ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                                {{ $routine->title }}
                                            </span>
                                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-forest-soft text-forest-dark">
                                                {{ \Carbon\Carbon::parse($routine->scheduled_time)->format('g:i A') }}
                                            </span>
                                            @if ($routine->category)
                                                <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                                    {{ $routine->category }}
                                                </span>
                                            @endif
                                            @if (! $routine->is_active)
                                                <span class="text-xs font-medium px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                                    Paused
                                                </span>
                                            @endif
                                        </div>

                                        <p class="text-xs text-slate-500 mt-1">
                                            Repeat: <span class="font-medium text-slate-700">{{ ucfirst($routine->repeat_type) }}</span>
                                            @if ($routine->repeat_type === 'custom' && !empty($routine->repeat_days))
                                                ({{ strtoupper(implode(', ', $routine->repeat_days)) }})
                                            @endif
                                            · Before alert: <span class="font-medium text-slate-700">{{ $routine->notify_before_enabled ? $routine->notify_before_minutes . 'm' : 'Off' }}</span>
                                            · Overdue alert: <span class="font-medium text-slate-700">{{ $routine->notify_overdue_enabled ? '+' . $routine->overdue_after_minutes . 'm' : 'Off' }}</span>
                                        </p>

                                        @if ($routine->notes)
                                            <p class="text-xs text-slate-600 mt-1.5 bg-slate-50 px-3 py-1.5 rounded-lg inline-block">
                                                {{ $routine->notes }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                {{-- Row Actions --}}
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('daily-routines.edit', $routine) }}"
                                       class="px-3.5 py-1.5 text-xs font-semibold rounded-xl border border-forest text-forest bg-white hover:bg-forest-soft transition">
                                        Edit
                                    </a>
                                    <form action="{{ route('daily-routines.destroy', $routine) }}" method="POST"
                                          onsubmit="return confirm('Delete this daily routine?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3.5 py-1.5 text-xs font-semibold rounded-xl bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 transition">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="p-10 text-center space-y-3">
                                <p class="text-sm font-medium text-slate-600">No daily routines configured yet.</p>
                                <a href="{{ route('daily-routines.create') }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-forest text-white text-xs font-semibold hover:bg-forest-dark transition">
                                    + Create your first routine
                                </a>
                            </div>
                        @endforelse
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>