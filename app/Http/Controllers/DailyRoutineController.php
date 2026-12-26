<?php

namespace App\Http\Controllers;

use App\Models\DailyRoutine;
use App\Services\RoutinePlan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DailyRoutineController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();

        $routines = DailyRoutine::where('child_id', session('child_id'))
            ->when(Auth::check(), fn ($query) => $query->where('user_id', Auth::id()))
            ->orderBy('scheduled_time')
            ->get();

        $beforeDueAlerts = [];
        $overdueAlerts = [];

        foreach ($routines as $routine) {
            if ($routine->is_completed || ! $routine->dueToday()) {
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

        return view('daily-routines.index', compact('routines', 'beforeDueAlerts', 'overdueAlerts') + RoutinePlan::progress($routines));
    }

    public function build(Request $request): RedirectResponse
    {
        $startDate = $this->startDate($request);
        $catalog = [];
        foreach (RoutinePlan::ACTIVITIES as $phase => $options) {
            foreach ($options as $id => $option) {
                $catalog[$id] = [$phase, ...$option];
            }
        }
        $selection = $request->validate(['activities' => 'required|array|min:1', 'activities.*' => ['string', 'distinct', Rule::in(array_keys($catalog))]]);
        $rows = [];
        foreach ($selection['activities'] as $id) {
            $request->validate(["times.$id" => 'required|date_format:H:i', "minutes.$id" => 'required|integer|min:1|max:720']);
            [$category,$title,$time,$minutes,$notes] = $catalog[$id];
            $rows[] = ['title' => $title, 'category' => $category, 'notes' => $notes, 'scheduled_time' => $request->input("times.$id"), 'duration_minutes' => $request->integer("minutes.$id"), 'repeat_type' => 'daily', 'user_id' => Auth::id(), 'child_id' => session('child_id'), 'schedule_from' => $startDate];
        }
        DB::transaction(function () use ($rows): void {
            RoutinePlan::check($rows);
            foreach ($rows as $row) {
                DailyRoutine::create($row);
            }
        });

        return to_route('daily-routines.index', ['view' => 'schedule'])->with('success', 'Your daily schedule is ready.');
    }

    public function create(): View
    {
        $existingRoutines = DailyRoutine::where('child_id', session('child_id'))
            ->where('user_id', Auth::id())
            ->orderBy('scheduled_time')
            ->get();

        return view('daily-routines.create', compact('existingRoutines'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRoutine($request);
        $validated['child_id'] = session('child_id');
        $validated['user_id'] = Auth::id();

        RoutinePlan::check([$validated]);
        DailyRoutine::create($validated + ['schedule_from' => $this->startDate($request)]);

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

        RoutinePlan::check([$validated], $dailyRoutine->id);
        RoutinePlan::closeDays($dailyRoutine);
        $dailyRoutine->update($validated);

        return redirect()
            ->route('daily-routines.index')
            ->with('success', 'Daily routine updated successfully.');
    }

    public function destroy(DailyRoutine $dailyRoutine): RedirectResponse
    {
        RoutinePlan::closeDays($dailyRoutine);
        $dailyRoutine->delete();

        return redirect()
            ->route('daily-routines.index')
            ->with('success', 'Daily routine deleted.');
    }

    public function toggle(DailyRoutine $dailyRoutine): RedirectResponse
    {
        if (! $dailyRoutine->dueToday()) {
            return back()->with('success', 'This task is not scheduled today.');
        }

        return DB::transaction(function () use ($dailyRoutine): RedirectResponse {
            $completed = ! $dailyRoutine->is_completed;

            DB::table('routine_logs')->updateOrInsert(['daily_routine_id' => $dailyRoutine->id, 'routine_date' => today()->toDateString()], ['child_id' => session('child_id'), 'title' => $dailyRoutine->title, 'completed_at' => $completed ? now() : null]);
            $dailyRoutine->update([
                'is_completed' => $completed,
                'completed_at' => $completed ? Carbon::now() : null,
            ]);

            return redirect()
                ->route('daily-routines.index', request('view') === 'checklist' ? ['view' => 'checklist'] : [])
                ->with('just_completed_id', $completed ? $dailyRoutine->id : null)
                ->with('success', $completed ? 'Task Completed — routine marked as done!' : 'Routine marked as pending.');
        });
    }

    private function validateRoutine(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'repeat_type' => ['required', 'in:daily,weekdays,custom'],
            'duration_minutes' => ['sometimes', 'required', 'integer', 'min:1', 'max:720'],
            'repeat_days' => ['required_if:repeat_type,custom', 'nullable', 'array'],
            'repeat_days.*' => ['in:mon,tue,wed,thu,fri,sat,sun'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'notify_before_enabled' => ['nullable', 'boolean'],
            'notify_before_minutes' => ['required', 'integer', 'min:1', 'max:180'],
            'notify_overdue_enabled' => ['nullable', 'boolean'],
            'overdue_after_minutes' => ['required', 'integer', 'min:0', 'max:180'],
        ]);

        $data['duration_minutes'] ??= 15;
        $data['is_active'] = $request->boolean('is_active', true);
        $data['notify_before_enabled'] = $request->boolean('notify_before_enabled');
        $data['notify_overdue_enabled'] = $request->boolean('notify_overdue_enabled');
        $data['repeat_days'] = $data['repeat_type'] === 'custom' ? ($data['repeat_days'] ?? []) : null;

        return $data;
    }

    private function startDate(Request $request): string
    {
        $request->validate(['start_tomorrow' => ['sometimes', 'boolean']]);

        return today()->addDays($request->boolean('start_tomorrow') ? 1 : 0)->toDateString();
    }
}
