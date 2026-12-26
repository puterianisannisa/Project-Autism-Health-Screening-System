<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Daily Routine · AESSS</title>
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
                            soft: '#eaf5ef',
                            border: '#cfe3d8',
                        },
                        mintbg: '#f4f9f7',
                        sand: '#fdf6ea',
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/aesss.css') }}">
</head>
<body data-space="activity" class="bg-mintbg text-slate-800 antialiased py-8 px-4">
    <div class="max-w-2xl mx-auto bg-white p-7 rounded-2xl border border-slate-200/90 shadow-sm space-y-6">
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-forest">AESSS · {{ request()->attributes->get('familyChild')->child_name }}</p>
                <h1 class="text-xl font-bold text-slate-900 mt-0.5">Configure daily routine</h1>
            </div>
            <a href="{{ route('daily-routines.index') }}"
               class="px-3.5 py-1.5 rounded-xl border border-forest text-forest text-xs font-semibold hover:bg-forest-soft transition">
                ← Back to schedule
            </a>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('daily-routines.store') }}" method="POST" class="space-y-5">

<label class="flex gap-3 items-start rounded-2xl border border-emerald-200 bg-emerald-50 p-4 cursor-pointer">
    <input class="mt-1 w-5 h-5 accent-emerald-800 shrink-0" type="checkbox" name="start_tomorrow" value="1" @checked(old('start_tomorrow'))>
    <span><strong>Start tomorrow · {{ today()->addDay()->format('j M') }}</strong>
    <span class="block text-sm text-slate-600 mt-1">Save now and start checklists and reminders tomorrow. Leave unchecked to start today.</span></span>
</label>
            @csrf <input type="hidden" name="_child" value="{{ session('child_id') }}">

            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Routine title *</label>
                <input type="text" name="title" value="{{ old('title') }}" required
                       placeholder="e.g., Morning sensory & breakfast"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-forest">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-800 mb-1.5">Scheduled time *</label>
                    <input type="time" name="scheduled_time" value="{{ old('scheduled_time', '08:00') }}" required
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-forest">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800 mb-1.5">Category</label>
                    <input type="text" name="category" value="{{ old('category') }}"
                           placeholder="e.g., Morning, Therapy, Meal"
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-forest">
                </div>
            </div>

            <div><label class="block text-sm font-semibold">Duration (minutes)
<input class="block mt-2 border rounded-xl p-3 w-full" type="number" name="duration_minutes" min="1" max="720" required value="{{ old('duration_minutes',15) }}"></label></div>
            <div>
                <label for="repeat_type" class="block text-sm font-semibold text-slate-800 mb-1.5">Repeat schedule *</label>
                <select id="repeat_type" name="repeat_type" class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-forest">
                    <option value="daily" @selected(old('repeat_type', 'daily') === 'daily')>Every day</option>
                    <option value="weekdays" @selected(old('repeat_type') === 'weekdays')>Weekdays (Mon–Fri)</option>
                    <option value="custom" @selected(old('repeat_type') === 'custom')>Custom days</option>
                </select>
            </div>

            <div id="custom-days" class="p-4 rounded-xl bg-mintbg border border-forest-border/70">
                <p class="text-sm font-semibold text-slate-800 mb-2">Choose one or more days</p>
                @php $selectedDays = old('repeat_days', []); @endphp
                <div class="flex flex-wrap gap-3.5 text-sm">
                    @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $key => $label)
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="repeat_days[]" value="{{ $key }}" @checked(in_array($key, $selectedDays))
                                   class="rounded border-slate-300 text-forest focus:ring-forest">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-1.5">Notes</label>
                <textarea name="notes" rows="2" placeholder="Optional visual cues or calming tips..."
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-forest">{{ old('notes') }}</textarea>
            </div>

            <div class="p-4 rounded-xl bg-sand border border-amber-200/80 space-y-3.5">
                <p class="text-sm font-bold text-slate-900">Before-due &amp; overdue reminder settings</p>

                <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="notify_before_enabled" value="1" @checked(old('notify_before_enabled', true))
                               class="rounded border-slate-300 text-forest focus:ring-forest">
                        <span>Notify before due (minutes):</span>
                    </label>
                    <input type="number" name="notify_before_minutes" min="1" max="180"
                           value="{{ old('notify_before_minutes', 15) }}"
                           class="w-24 bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-sm">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="notify_overdue_enabled" value="1" @checked(old('notify_overdue_enabled', true))
                               class="rounded border-slate-300 text-forest focus:ring-forest">
                        <span>Notify after overdue (minutes after due time):</span>
                    </label>
                    <input type="number" name="overdue_after_minutes" min="0" max="180"
                           value="{{ old('overdue_after_minutes', 0) }}"
                           class="w-24 bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-sm">
                </div>

                <div class="pt-1 border-t border-amber-200/70">
                    <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                        <input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))
                               class="rounded border-slate-300 text-forest focus:ring-forest">
                        <span>Routine is active</span>
                    </label>
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-2.5">
                <a href="{{ route('daily-routines.index') }}"
                   class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Cancel
                </a>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-forest text-white text-sm font-semibold hover:bg-forest-dark transition shadow-sm">
                    Save routine
                </button>
            </div>
        </form>
    </div>
<script>
    const repeat = document.getElementById('repeat_type');
    function showDays() {
        document.getElementById('custom-days').hidden = repeat.value !== 'custom';
    }
    repeat.addEventListener('change', showDays);
    showDays();
</script>
</body>
</html>
