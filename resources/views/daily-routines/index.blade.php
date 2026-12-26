@php
    $sections = ['plan'=>'Build schedule','schedule'=>'Schedule','checklist'=>'Checklist','progress'=>'Progress'];
    $mode = in_array(request('view'),array_keys($sections),true) ? request('view') : 'schedule';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $sections[$mode] }} · AESSS Daily Routines</title>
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
    <style>
        aside nav a[aria-current] { background:#14533c; color:white; box-shadow:inset 4px 0 #ffd96a; }
        #my-routines-list { overflow-wrap:anywhere; }
        @media(max-width:640px){#my-routines-list .divide-y > div { flex-wrap:wrap; padding:16px }}
        aside nav a, aside a[href] { color:white; }
        .timing { flex-wrap:wrap; }
        @media(max-width:640px){header, #my-routines-list > div > div {flex-wrap:wrap}}
            @media (prefers-reduced-motion: no-preference) {
            @keyframes routineCompletePop {
                0% { transform: scale(.98); background-color: #dcfce7; }
                60% { transform: scale(1.01); background-color: #eaf5ef; }
                100% { transform: scale(1); }
            }
            .animate-routine-complete { animation: routineCompletePop .9s ease-out; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/aesss.css') }}">
</head>
<body data-space="routine" class="bg-mintbg text-slate-800 antialiased">
    <div class="min-h-screen flex">
        {{-- Left Forest Green Sidebar (Smart Navigator Parent Space) --}}
        <aside class="hidden lg:flex lg:sticky lg:top-0 lg:h-screen overflow-y-auto w-60 shrink-0 bg-forest-sidebar text-white flex-col justify-between py-5 px-3 select-none">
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
                        <div class="font-bold text-base tracking-tight text-white">AESSS</div>
                        <div class="text-[10px] font-semibold tracking-widest uppercase text-emerald-100/80">Daily routines</div>
                    </div>
                </div>

                {{-- Navigation Links --}}
                <nav class="space-y-1 text-sm font-medium">
                    <a href="{{ route('daily-routines.index') }}" @if($mode==='schedule') aria-current="page" @endif
                       title="Recurring schedule"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"></path>
                        </svg>
                        <span>Schedule</span>
                    </a>

                    <a href="{{ route('daily-routines.index',['view'=>'plan']) }}" @if($mode==='plan') aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-white hover:bg-white/10">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Build schedule</span>
                    </a>

                    <a href="{{ route('daily-routines.index',['view'=>'checklist']) }}#my-routines-list" @if($mode==='checklist') aria-current="page" @endif
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                        <span>Checklist</span>
                    </a>

                    <a href="{{ route('daily-routines.index',['view'=>'progress']) }}" @if($mode==='progress') aria-current="page" @endif
                       title="Routine progress"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-emerald-50/90 hover:bg-white/10 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span>Progress</span>
                    </a>

                    @php $totalAlerts = count($beforeDueAlerts) + count($overdueAlerts); @endphp
                    <a href="{{ route('daily-routines.index') }}#routine-alerts"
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
        </aside>

        {{-- Right Main Area --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Context Strip --}}


            {{-- Main Content Canvas --}}
            <main class="flex-1 px-4 sm:px-8 py-7 max-w-6xl w-full mx-auto space-y-6">
                <x-demo-step step="5" destination="navigator.page" label="Smart Navigator" />
                <p class="family-date">{{ Auth::user()->name }} · {{ now()->format('l, j M Y') }}</p>
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ ['plan'=>'Plan a daily routine','schedule'=>'My routines','checklist'=>'Today’s checklist','progress'=>'Routine progress'][$mode] }}</h1>
                        <p class="text-sm text-slate-600 mt-0.5">
                            {{ ['plan'=>'Choose activities and set times that work for your family.','schedule'=>'Manage repeating activities, reminders and task details.','checklist'=>'Tick an activity when it’s done. Tap again to undo.','progress'=>'Review today’s activities and see how the week is going.'][$mode] }}
                        </p>
                    </div>
                    @if($mode==='schedule')
                        <a href="{{ route('daily-routines.create') }}" class="bg-forest text-white font-semibold px-5 py-3 rounded-xl">+ Custom activity</a>
                    @elseif($mode==='checklist')
                        <a href="{{ route('daily-routines.index') }}" class="text-forest font-semibold">Edit schedule →</a>
                    @endif
                </div>

                <nav class="grid grid-cols-2 text-center lg:hidden gap-2" aria-label="Routine views">
                    @foreach($sections as $key=>$title)
                        <a href="{{ route('daily-routines.index',['view'=>$key]) }}" @if($key===$mode) aria-current="page" @endif
                           class="rounded-full text-sm px-2 py-2 font-semibold {{ $key===$mode?'bg-forest text-white':'bg-white text-forest hover:bg-forest-soft' }}">{{ $title }}</a>
                    @endforeach
                </nav>
                @if (session('success'))
                    <div class="px-4 py-3 rounded-2xl bg-forest-soft border border-forest-border text-forest-dark text-sm font-medium flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-forest text-white text-xs flex items-center justify-center font-bold">✓</span>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($mode==='plan')
                    @include('daily-routines.planner')
                @elseif($mode==='progress')
                    @include('daily-routines.progress')
                @elseif($mode==='checklist')
                    @include('daily-routines.checklist')
                @else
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


                <section id="my-routines-list" class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Recurring schedule</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $routines->count() }} activities · {{ $due->count() }} scheduled today
                            </p>
                        </div>
                        <div class="flex gap-4 items-center flex-wrap">
                            <a class="font-semibold text-forest" href="{{ route('daily-routines.index',['view'=>'plan']) }}">Build schedule</a>
                            <a class="bg-forest text-white font-semibold px-4 py-2 rounded-xl" href="{{ route('daily-routines.index',['view'=>'checklist']) }}">Open checklist →</a>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse ($routines as $routine)
                            <div class="px-6 py-4 flex items-center justify-between gap-4 hover:bg-mintbg/60 transition">
                                <div class="flex items-start gap-3.5 min-w-0">
                                    <div class="rounded-xl text-center px-3 py-2 bg-forest-soft text-forest-dark shrink-0">
                                        <strong class="block">{{ \Carbon\Carbon::parse($routine->scheduled_time)->format('g:i A') }}</strong>
                                        <span class="text-xs">{{ $routine->duration_minutes }} min</span>
                                    </div>

                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-semibold text-base text-slate-900">
                                                {{ $routine->title }}
                                            </span>
                                            @if($routine->startsLater())
                                                <span class="rounded-full bg-amber-100 text-amber-900 text-xs font-bold px-3 py-1">Starts tomorrow</span>
                                            @endif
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

                                        <details class="text-sm mt-2">
                                            <summary class="cursor-pointer text-forest font-semibold"><span class="inline-flex justify-center items-center border border-current rounded-full h-5 w-5">i</span> Task details</summary>
                                            <p class="mt-2 rounded-xl bg-forest-soft p-4 whitespace-pre-line">{{ $routine->notes ?: 'Show your child what comes next. Break the activity into small steps and allow time for a break.' }}</p>
                                        </details>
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
                                        @csrf <input type="hidden" name="_child" value="{{ session('child_id') }}">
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
                                <p class="text-slate-600">No activities scheduled yet.</p>
                                <a class="inline-flex font-bold text-forest" href="{{ route('daily-routines.index',['view'=>'plan']) }}">Choose suggested activities →</a>
                            </div>
                        @endforelse
                    </div>
                </section>
                @endif
            </main>
        </div>
    </div>
</body>
</html>
