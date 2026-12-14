<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Daily Routine</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 p-6">
    <div class="max-w-2xl mx-auto bg-white p-6 rounded-xl shadow-sm border border-slate-200 space-y-5">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-bold">Update Daily Routine</h1>
            <a href="{{ route('daily-routines.index') }}" class="text-sm text-blue-600 hover:underline">Back to Checklist</a>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-lg bg-rose-100 text-rose-800 text-sm">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('daily-routines.update', $dailyRoutine) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium mb-1">Routine Title *</label>
                <input type="text" name="title" value="{{ old('title', $dailyRoutine->title) }}" required
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Scheduled Time *</label>
                    <input type="time" name="scheduled_time"
                           value="{{ old('scheduled_time', \Illuminate\Support\Str::substr($dailyRoutine->scheduled_time, 0, 5)) }}"
                           required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Category</label>
                    <input type="text" name="category" value="{{ old('category', $dailyRoutine->category) }}"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Repeat Schedule *</label>
                <select name="repeat_type" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                    <option value="daily" @selected(old('repeat_type', $dailyRoutine->repeat_type) === 'daily')>Every Day</option>
                    <option value="weekdays" @selected(old('repeat_type', $dailyRoutine->repeat_type) === 'weekdays')>Weekdays (Mon–Fri)</option>
                    <option value="custom" @selected(old('repeat_type', $dailyRoutine->repeat_type) === 'custom')>Custom Days</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Custom Days (used when Repeat Schedule is Custom)</label>
                @php $selectedDays = old('repeat_days', $dailyRoutine->repeat_days ?? []); @endphp
                <div class="flex flex-wrap gap-3 text-sm">
                    @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $key => $label)
                        <label class="inline-flex items-center gap-1.5">
                            <input type="checkbox" name="repeat_days[]" value="{{ $key }}" @checked(in_array($key, $selectedDays))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Notes</label>
                <textarea name="notes" rows="2" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">{{ old('notes', $dailyRoutine->notes) }}</textarea>
            </div>

            <div class="border-t pt-4 space-y-3">
                <p class="text-sm font-semibold">Before-Due &amp; Overdue Reminder Settings</p>

                <div class="flex flex-wrap items-center gap-4 text-sm">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="notify_before_enabled" value="1"
                               @checked(old('notify_before_enabled', $dailyRoutine->notify_before_enabled))>
                        <span>Notify before due (minutes):</span>
                    </label>
                    <input type="number" name="notify_before_minutes" min="1" max="180"
                           value="{{ old('notify_before_minutes', $dailyRoutine->notify_before_minutes) }}"
                           class="w-24 border border-slate-300 rounded-lg px-2 py-1 text-sm">
                </div>

                <div class="flex flex-wrap items-center gap-4 text-sm">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="notify_overdue_enabled" value="1"
                               @checked(old('notify_overdue_enabled', $dailyRoutine->notify_overdue_enabled))>
                        <span>Notify after overdue (minutes after due time):</span>
                    </label>
                    <input type="number" name="overdue_after_minutes" min="0" max="180"
                           value="{{ old('overdue_after_minutes', $dailyRoutine->overdue_after_minutes) }}"
                           class="w-24 border border-slate-300 rounded-lg px-2 py-1 text-sm">
                </div>

                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1"
                           @checked(old('is_active', $dailyRoutine->is_active))>
                    <span>Routine is active</span>
                </label>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <a href="{{ route('daily-routines.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">Cancel</a>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700">
                    Update Routine
                </button>
            </div>
        </form>
    </div>
</body>
</html>