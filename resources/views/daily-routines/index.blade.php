<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Routine Checklist</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 p-6">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Daily Routine &amp; Checklist</h1>
                <p class="text-sm text-slate-600">Configure daily routines, check off completed items, and view reminders.</p>
            </div>
            <a href="{{ route('daily-routines.create') }}"
               class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700">
                + Add Routine
            </a>
        </div>

        @if (session('success'))
            <div class="p-3 rounded-lg bg-emerald-100 text-emerald-800 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if (!empty($beforeDueAlerts))
            <div class="p-4 rounded-lg bg-amber-100 border border-amber-300 text-amber-900 space-y-1">
                <p class="font-semibold text-sm">Upcoming Routine Reminders (Before Due)</p>
                <ul class="list-disc list-inside text-sm">
                    @foreach ($beforeDueAlerts as $alert)
                        <li>
                            <strong>{{ $alert->title }}</strong> scheduled at {{ \Carbon\Carbon::parse($alert->scheduled_time)->format('g:i A') }}
                            (within {{ $alert->notify_before_minutes }} mins)
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (!empty($overdueAlerts))
            <div class="p-4 rounded-lg bg-rose-100 border border-rose-300 text-rose-900 space-y-1">
                <p class="font-semibold text-sm">Overdue Routine Alerts</p>
                <ul class="list-disc list-inside text-sm">
                    @foreach ($overdueAlerts as $alert)
                        <li>
                            <strong>{{ $alert->title }}</strong> was scheduled at {{ \Carbon\Carbon::parse($alert->scheduled_time)->format('g:i A') }} and is not completed yet.
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 divide-y">
            @forelse ($routines as $routine)
                <div class="p-4 flex items-center justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <form action="{{ route('daily-routines.toggle', $routine) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="mt-0.5 w-6 h-6 rounded border flex items-center justify-center text-xs font-bold {{ $routine->is_completed ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 text-transparent hover:border-blue-500' }}">
                                ✓
                            </button>
                        </form>

                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold {{ $routine->is_completed ? 'line-through text-slate-400' : 'text-slate-900' }}">
                                    {{ $routine->title }}
                                </span>
                                <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                                    {{ \Carbon\Carbon::parse($routine->scheduled_time)->format('g:i A') }}
                                </span>
                                @if ($routine->category)
                                    <span class="text-xs px-2 py-0.5 rounded bg-blue-50 text-blue-700">
                                        {{ $routine->category }}
                                    </span>
                                @endif
                                @if (! $routine->is_active)
                                    <span class="text-xs px-2 py-0.5 rounded bg-slate-200 text-slate-600">
                                        Paused
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs text-slate-500 mt-1">
                                Repeat: {{ ucfirst($routine->repeat_type) }}
                                @if ($routine->repeat_type === 'custom' && !empty($routine->repeat_days))
                                    ({{ strtoupper(implode(', ', $routine->repeat_days)) }})
                                @endif
                                · Before alert: {{ $routine->notify_before_enabled ? $routine->notify_before_minutes . 'm' : 'Off' }}
                                · Overdue alert: {{ $routine->notify_overdue_enabled ? '+' . $routine->overdue_after_minutes . 'm' : 'Off' }}
                            </p>

                            @if ($routine->notes)
                                <p class="text-xs text-slate-600 mt-1">{{ $routine->notes }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('daily-routines.edit', $routine) }}"
                           class="px-3 py-1.5 text-xs rounded-lg border border-slate-300 hover:bg-slate-50">
                            Edit
                        </a>
                        <form action="{{ route('daily-routines.destroy', $routine) }}" method="POST"
                              onsubmit="return confirm('Delete this daily routine?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-3 py-1.5 text-xs rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-500 text-sm">
                    No daily routines configured yet. Click <strong>+ Add Routine</strong> to create your first one.
                </div>
            @endforelse
        </div>
    </div>
</body>
</html>