<?php

namespace App\Services;

use App\Models\DailyRoutine;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoutinePlan
{
    public const ACTIVITIES = [
        'Morning' => [
            'wake' => ['Wake up', '07:00', 10, 'Open the curtains gradually if comfortable. Show the first two activities on a picture card and give your child time to wake up.'],
            'wash' => ['Bathroom and brushing', '07:10', 15, 'Lay out the towel and toothbrush. Show one step at a time, model it, and offer help if your child asks or seems unsure.'],
            'dress' => ['Get dressed', '07:25', 15, 'Offer two comfortable outfits. Lay the clothes out in order and let your child choose what to put on first.'],
            'breakfast' => ['Breakfast', '07:40', 25, 'Show what is available and offer familiar choices. Keep the table calm and let your child signal when finished.'],
            'leave' => ['Pack and get ready', '08:05', 15, 'Use a picture list for shoes, water and bag. Let your child tick each item and preview where you are going.']],
        'Midday and afternoon' => [
            'lunch' => ['Lunch', '12:00', 30, 'Give a short warning before changing activities. Let your child help set the table and choose a seat.'],
            'rest' => ['Quiet break', '12:30', 30, 'Offer a favourite book or a quiet space. Let your child choose whether to rest alone nearby or with you.'],
            'snack' => ['After-school snack', '15:00', 20, 'Offer a familiar snack and water. Allow time to settle before asking about the day.'],
            'play' => ['Free play', '15:20', 30, 'Offer two safe play options. Follow your child’s interests, join in when invited and give a warning before finishing.'],
            'learn' => ['Learning together', '16:00', 15, 'Choose a short age-appropriate activity such as matching pictures or reading. Demonstrate one step and pause for a movement break when needed.']],
        'Evening and bedtime' => [
            'prepare' => ['Prepare for dinner', '18:00', 15, 'Invite your child to place napkins or spoons. Show where each goes and acknowledge their contribution.'],
            'dinner' => ['Family dinner', '18:15', 30, 'Preview the meal and what comes next. Reduce distracting sounds if helpful and allow breaks.'],
            'bath' => ['Bath and pyjamas', '19:15', 25, 'Show the wash, dry and dress sequence. Check water temperature and supervise closely throughout.'],
            'calm' => ['Wind down', '20:00', 20, 'Offer a choice of a story or quiet music. Adjust lights and sounds to your child’s preferences.'],
            'sleep' => ['Bedtime routine', '20:20', 20, 'Follow a familiar sequence such as brushing teeth, choosing a story and saying goodnight. Use the same closing cue each evening.']]];

    public static function days(array $data): array
    {
        return match ($data['repeat_type']) {
            'weekdays' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            'custom' => $data['repeat_days'] ?? [],
            default => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']
        };
    }

    public static function check(array $rows, ?int $except = null): void
    {
        $busy = [];
        $existing = DailyRoutine::where('child_id', session('child_id'))->where('is_active', true)->when($except, fn ($q) => $q->where('id', '!=', $except))->get();
        foreach ([$existing->toArray(), $rows] as $group => $tasks) {
            foreach ($tasks as $row) {
                if (! ($row['is_active'] ?? true)) {
                    continue;
                }
                $time = substr($row['scheduled_time'], 0, 5);
                $start = (int) substr($time, 0, 2) * 60 + (int) substr($time, 3);
                $end = $start + ($row['duration_minutes'] ?? 15);
                $days = self::days($row);
                if ($group) {
                    if ($end > 1440) {
                        throw ValidationException::withMessages(['scheduled_time' => 'Please finish each activity by midnight.']);
                    }
                    foreach ($busy as [$a,$b,$week,$name]) {
                        if ($start < $b && $end > $a && array_intersect($days, $week)) {
                            throw ValidationException::withMessages(['scheduled_time' => $row['title'].' at '.$time.' overlaps '.$name.'. Choose a different time or duration.']);
                        }
                    }
                }
                $busy[] = [$start, $end, $days, $row['title']];
            }
        }
    }

    public static function closeDays(DailyRoutine $task): void
    {
        $from = Carbon::parse($task->schedule_from ?? $task->created_at)->startOfDay();
        if ($from->gte(today())) {
            return;
        }
        if ($task->is_active) {
            $days = self::days($task->toArray());
            while ($from->lt(today())) {
                if (in_array(strtolower($from->format('D')), $days, true)) {
                    DB::table('routine_logs')->insertOrIgnore(['daily_routine_id' => $task->id, 'routine_date' => $from->toDateString(), 'child_id' => $task->child_id, 'title' => $task->title]);
                }
                $from->addDay();
            }
        }
        $task->update(['schedule_from' => today()->toDateString()]);
    }

    public static function progress(Collection $tasks): array
    {
        $tasks->each(fn ($task) => self::closeDays($task));
        $due = $tasks->filter(fn ($task) => $task->dueToday());
        $complete = $due->where('is_completed', true);
        $pending = $due->where('is_completed', false);
        $start = today()->startOfMonth()->min(today()->startOfWeek(Carbon::MONDAY));
        $past = DB::table('routine_logs')->where('child_id', session('child_id'))->where('routine_date', '>=', $start->toDateString())->where('routine_date', '<', today()->toDateString())->orderByDesc('routine_date')->get();
        $month = $past->where('routine_date', '>=', today()->startOfMonth()->toDateString());
        $done = $month->whereNotNull('completed_at')->count() + $complete->count();
        $missed = $month->whereNull('completed_at');
        $total = $month->count() + $due->count();
        $week = [];
        for ($i = 0; $i < 7; $i++) {
            $date = today()->startOfWeek(Carbon::MONDAY)->addDays($i);
            $items = $past->where('routine_date', $date->toDateString());
            $n = $date->isToday() ? $due->count() : $items->count();
            $d = $date->isToday() ? $complete->count() : $items->whereNotNull('completed_at')->count();
            $week[] = [$date->format('D'), $n ? round(100 * $d / $n) : null, $d, $n];
        }

        return compact('week', 'due', 'pending', 'complete', 'missed', 'total', 'done');
    }
}
