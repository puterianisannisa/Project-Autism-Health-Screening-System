<?php

namespace App\Http\Controllers;

use App\Models\DailyRoutine;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DailyRoutineController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();
        $todayKey = strtolower($now->format('D')); // mon, tue, wed, thu, fri, sat, sun

        $routines = DailyRoutine::query()
            ->when(Auth::check(), fn ($query) => $query->where('user_id', Auth::id()))
            ->orderBy('scheduled_time')
            ->get();

        $beforeDueAlerts = [];
        $overdueAlerts = [];

        foreach ($routines as $routine) {
            // Completed or inactive routines do not trigger pending alerts (SD013 alarm dismissal)
            if (! $routine->is_active || $routine->is_completed || ! $this->appliesToday($routine, $todayKey)) {
                continue;
            }

            $scheduledToday = Carbon::today()->setTimeFromTimeString($routine->scheduled_time);
            $notifyBeforeTime = $scheduledToday->copy()->subMinutes($routine->notify_before_minutes);
            $overdueTime = $scheduledToday->copy()->addMinutes($routine->overdue_after_minutes);

            // Check before-due window
            if ($routine->notify_before_enabled && $now->between($notifyBeforeTime, $scheduledToday)) {
                if (! $routine->before_notified_at || ! $routine->before_notified_at->isToday()) {
                    $routine->update(['before_notified_at' => $now]);
                }
                $beforeDueAlerts[] = $routine;
            }

            // Check overdue window
            if ($routine->notify_overdue_enabled && $now->greaterThan($overdueTime)) {
                if (! $routine->overdue_notified_at || ! $routine->overdue_notified_at->isToday()) {
                    $routine->update(['overdue_notified_at' => $now]);
                }
                $overdueAlerts[] = $routine;
            }
        }

        return view('daily-routines.index', compact('routines', 'beforeDueAlerts', 'overdueAlerts'));
    }

    public function create(): View
    {
        // SD007: fetch existing schedules when opening routine setup
        $existingRoutines = DailyRoutine::query()
            ->when(Auth::check(), fn ($query) => $query->where('user_id', Auth::id()))
            ->orderBy('scheduled_time')
            ->get();

        return view('daily-routines.create', compact('existingRoutines'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRoutine($request);
        $validated['user_id'] = Auth::id();

        DailyRoutine::create($validated);

        return redirect()
            ->route('daily-routines.index')
            ->with('success', 'Daily routine added successfully.');
    }

    public function show(DailyRoutine $dailyRoutine): RedirectResponse
    {
        return redirect()->route('daily-routines.edit', $dailyRoutine);
    }

    public function edit(DailyRoutine $dailyRoutine): View
    {
        return view('daily-routines.edit', compact('dailyRoutine'));
    }

    public function update(Request $request, DailyRoutine $dailyRoutine): RedirectResponse
    {
        $validated = $this->validateRoutine($request);

        // Reset daily notification flags if scheduled time changed
        if ($dailyRoutine->scheduled_time !== $validated['scheduled_time']) {
            $validated['before_notified_at'] = null;
            $validated['overdue_notified_at'] = null;
        }

        $dailyRoutine->update($validated);

        return redirect()
            ->route('daily-routines.index')
            ->with('success', 'Daily routine updated successfully.');
    }

    public function destroy(DailyRoutine $dailyRoutine): RedirectResponse
    {
        $dailyRoutine->delete();

        return redirect()
            ->route('daily-routines.index')
            ->with('success', 'Daily routine deleted.');
    }

    public function toggle(DailyRoutine $dailyRoutine): RedirectResponse
    {
        $completed = ! $dailyRoutine->is_completed;

        $dailyRoutine->update([
            'is_completed' => $completed,
            'completed_at' => $completed ? Carbon::now() : null,
        ]);

        $redirect = redirect()
            ->route('daily-routines.index')
            ->with('success', $completed ? 'Task Completed — routine marked as done!' : 'Routine marked as pending.');

        // SD008: trigger completion animation highlight on the toggled routine
        if ($completed) {
            $redirect->with('just_completed_id', $dailyRoutine->id);
        }

        return $redirect;
    }

    private function validateRoutine(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'repeat_type' => ['required', 'in:daily,weekdays,custom'],
            'repeat_days' => ['nullable', 'array'],
            'repeat_days.*' => ['in:mon,tue,wed,thu,fri,sat,sun'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'notify_before_enabled' => ['nullable', 'boolean'],
            'notify_before_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'notify_overdue_enabled' => ['nullable', 'boolean'],
            'overdue_after_minutes' => ['required', 'integer', 'min:0', 'max:180'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $data['notify_before_enabled'] = $request->boolean('notify_before_enabled');
        $data['notify_overdue_enabled'] = $request->boolean('notify_overdue_enabled');
        $data['repeat_days'] = $data['repeat_type'] === 'custom' ? ($data['repeat_days'] ?? []) : null;

        return $data;
    }

    private function appliesToday(DailyRoutine $routine, string $todayKey): bool
    {
        return match ($routine->repeat_type) {
            'daily' => true,
            'weekdays' => in_array($todayKey, ['mon', 'tue', 'wed', 'thu', 'fri'], true),
            'custom' => in_array($todayKey, $routine->repeat_days ?? [], true),
            default => true,
        };
    }
}