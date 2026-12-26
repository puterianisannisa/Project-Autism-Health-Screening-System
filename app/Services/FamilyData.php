<?php

namespace App\Services;

use App\Models\Child;
use App\Models\DailyRoutine;
use App\Models\NavigatorCase;
use App\Models\ScreeningSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FamilyData
{
    public static function generate(ScreeningSession $screen): int
    {
        abort_unless($screen->completion_status === 'completed' && $screen->child_id == session('child_id'), 404);

        return DB::transaction(function () use ($screen): int {
            $key = ['child_id' => $screen->child_id, 'screening_id' => $screen->screening_id];
            DB::table('family_reports')->insertOrIgnore($key + ['created_at' => now(), 'updated_at' => now()]);
            NavigatorCase::firstOrCreate($key, ['owner' => (string) Str::uuid(), 'scenario' => strtolower($screen->risk_level)]);

            return DB::table('family_reports')->where($key)->firstOrFail()->id;
        });
    }

    public static function latest(Child $child): ?ScreeningSession
    {
        return ScreeningSession::where('child_id', $child->id)->where('completion_status', 'completed')->whereNull('archived_at')->latest('updated_at')->latest('screening_id')->first();
    }

    public static function refresh(NavigatorCase $case): void
    {
        $shares = $case->requests ?? [];
        foreach ($case->awaitingFeedback() as $key => $share) {
            if ($share['sent'] < today()->timestamp) {
                $shares[$key]['reply'] = $case->simulatedReply($share);
            }
        }
        if ($shares !== ($case->requests ?? [])) {
            $case->requests = $shares;
            $case->save();
        }
    }

    public static function summary(Child $child): array
    {
        $latest = self::latest($child);
        $draft = ScreeningSession::where('child_id', $child->id)->where('completion_status', 'in_progress')->latest('screening_id')->first();
        $case = $latest ? NavigatorCase::where('screening_id', $latest->screening_id)->first() : null;
        $schedule = DailyRoutine::where('child_id', $child->id)->where('user_id', $child->user_id)->orderBy('scheduled_time')->get();
        $hasSchedule = $schedule->isNotEmpty();
        $routines = $schedule->filter(fn ($r) => $r->dueToday());
        $events = collect();
        foreach (DB::table('family_reports')->where('child_id', $child->id)->latest('id')->get() as $report) {
            $events['report-'.$report->id] = ['Report ready · Screening #'.$report->screening_id.' · '.substr($report->created_at, 0, 16), route('reporting.show', $report->id)];
        }
        foreach ($routines as $routine) {
            $at = today()->setTimeFromTimeString($routine->scheduled_time);
            if (! $routine->is_completed && (($routine->notify_before_enabled && now()->between($at->copy()->subMinutes($routine->notify_before_minutes), $at)) || ($routine->notify_overdue_enabled && now()->gte($at->copy()->addMinutes($routine->overdue_after_minutes))))) {
                $events['routine-'.$routine->id.today()->toDateString()] = [(now()->gte($at) ? 'Overdue' : 'Due soon').' · '.$routine->title.' · '.substr($routine->scheduled_time, 0, 5), route('daily-routines.index', ['view' => 'checklist'])];
            }
        }
        foreach (NavigatorCase::where('child_id', $child->id)->with('entries')->get() as $item) {
            self::refresh($item);
            foreach ($item->alerts() as $id => $message) {
                $feedback = str_starts_with($id, 'feedback-');
                if (! $feedback && $case?->id !== $item->id && ($item->day() === 0 || $item->day() > 14)) {
                    continue;
                }
                $page = $feedback ? 'feedback' : ($id === 'support' ? 'support' : ($id === 'summary' ? 'journal' : 'check-in'));
                $events['case-'.$item->id.'-'.$id] = [$message, route('navigator.page', ['page' => $page, 'screen' => $item->screening_id])];
            }
        }
        $reads = DB::table('family_reads')->where('child_id', $child->id)->pluck('event');
        $unread = $events->except($reads->all());

        return compact('latest', 'draft', 'case', 'routines', 'hasSchedule', 'events', 'unread');
    }
}
