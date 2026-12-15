<?php

namespace App\Services;

use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Integration-ready data adapter for Module 3 (Reporting & Analytics).
 *
 * Reads live records from teammates' tables (child_profiles, screening_sessions,
 * daily_routines) once merged into main, while seamlessly providing realistic
 * BPPOKU / M-CHAT-R / Daily Routine prototype data when running standalone.
 */
class ReportingDataAdapter
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getChildren(): array
    {
        if (Schema::hasTable('child_profiles')) {
            $rows = DB::table('child_profiles')->orderBy('id')->get();
            if ($rows->isNotEmpty()) {
                return $rows->map(function ($row) {
                    $dob = $row->date_of_birth ?? $row->dateOfBirth ?? null;
                    $ageMonths = $dob ? (int) Carbon::parse($dob)->diffInMonths(now()) : 24;

                    return [
                        'id' => (int) ($row->id ?? $row->child_id ?? 1),
                        'name' => (string) ($row->full_name ?? $row->fullName ?? $row->name ?? 'Child Profile'),
                        'mykid' => (string) ($row->mykid_num ?? $row->myKidNum ?? $row->mykid ?? '000000-00-0000'),
                        'age_months' => $ageMonths,
                        'gender' => (string) ($row->gender ?? 'Not specified'),
                        'guardian_relationship' => (string) ($row->guardian_relationship ?? $row->guardianRelationship ?? 'Parent / Guardian'),
                        'address' => (string) ($row->address ?? 'Malaysia'),
                        'source' => 'live',
                    ];
                })->values()->all();
            }
        }

        return [
            [
                'id' => 1,
                'name' => 'Adam Tan',
                'mykid' => '241215-01-5431',
                'age_months' => 24,
                'gender' => 'Male',
                'guardian_relationship' => 'Mother (Sarah Tan)',
                'address' => 'Taman Universiti, Johor Bahru, Johor',
                'source' => 'demo',
            ],
            [
                'id' => 2,
                'name' => 'Aina Sofia binti Ahmad',
                'mykid' => '240819-10-8824',
                'age_months' => 28,
                'gender' => 'Female',
                'guardian_relationship' => 'Father (Ahmad Faiz)',
                'address' => 'Skudai, Johor Bahru, Johor',
                'source' => 'demo',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function findChild(?int $childId): array
    {
        $children = $this->getChildren();
        foreach ($children as $child) {
            if ($child['id'] === $childId) {
                return $child;
            }
        }

        return $children[0];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getScreeningsForChild(int $childId): array
    {
        if (Schema::hasTable('screening_sessions')) {
            $query = DB::table('screening_sessions');
            if (Schema::hasColumn('screening_sessions', 'child_id')) {
                $query->where('child_id', $childId);
            }
            $rows = $query->orderByDesc('screening_date')->get();

            if ($rows->isNotEmpty()) {
                return $rows->map(function ($row) {
                    $score = (int) ($row->total_score ?? 0);
                    $risk = $row->risk_level ?: Report::riskLevelFromScore($score);

                    return [
                        'id' => (int) ($row->screening_id ?? $row->id),
                        'date' => (string) ($row->screening_date ?? now()->toDateString()),
                        'score' => $score,
                        'risk_level' => ucfirst(strtolower((string) $risk)),
                        'confidence_level' => (string) ($row->confidence_level ?? 'High'),
                        'completion_status' => (string) ($row->completion_status ?? 'Completed'),
                        'summary' => sprintf('M-CHAT-R Score %d/20 (%s Risk)', $score, ucfirst(strtolower((string) $risk))),
                        'source' => 'live',
                    ];
                })->values()->all();
            }
        }

        $demoByChild = [
            1 => [
                [
                    'id' => 101,
                    'date' => '2026-12-10',
                    'score' => 1,
                    'risk_level' => 'Low',
                    'confidence_level' => 'High',
                    'completion_status' => 'Completed (20/20)',
                    'summary' => 'Responds consistently to name, points to show interest, and engages in joint play. 1 flagged item on pretend play variation.',
                    'source' => 'demo',
                ],
                [
                    'id' => 102,
                    'date' => '2026-10-18',
                    'score' => 2,
                    'risk_level' => 'Low',
                    'confidence_level' => 'Moderate',
                    'completion_status' => 'Completed (20/20)',
                    'summary' => 'Baseline 22-month M-CHAT-R screening. Mild delay in pointing to request; parent advised to monitor social reciprocity.',
                    'source' => 'demo',
                ],
            ],
            2 => [
                [
                    'id' => 201,
                    'date' => '2026-12-12',
                    'score' => 9,
                    'risk_level' => 'High',
                    'confidence_level' => 'High',
                    'completion_status' => 'Completed (20/20)',
                    'summary' => 'Limited eye contact during shared activities, rare response to name, and sensitive to loud household sounds. Prompt clinical referral indicated.',
                    'source' => 'demo',
                ],
                [
                    'id' => 202,
                    'date' => '2026-11-05',
                    'score' => 5,
                    'risk_level' => 'Moderate',
                    'confidence_level' => 'Moderate',
                    'completion_status' => 'Completed (20/20)',
                    'summary' => 'Initial screening showed moderate risk markers in social imitation and pointing gestures; follow-up recommended.',
                    'source' => 'demo',
                ],
            ],
        ];

        return $demoByChild[$childId] ?? $demoByChild[1];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRoutineLogsForChild(int $childId): array
    {
        if (Schema::hasTable('daily_routines')) {
            $query = DB::table('daily_routines');
            if (Schema::hasColumn('daily_routines', 'child_id')) {
                $rowsForChild = (clone $query)->where('child_id', $childId)->orderBy('scheduled_time')->get();
                $rows = $rowsForChild->isNotEmpty()
                    ? $rowsForChild
                    : $query->orderBy('scheduled_time')->get();
            } else {
                $rows = $query->orderBy('scheduled_time')->get();
            }

            if ($rows->isNotEmpty()) {
                return $rows->map(function ($row) {
                    $status = ! empty($row->is_completed) ? 'Done' : (! empty($row->overdue_notified_at) ? 'Missed' : 'Pending');

                    return [
                        'id' => (int) $row->id,
                        'title' => (string) $row->title,
                        'category' => (string) ($row->category ?: 'Daily Care'),
                        'scheduled_time' => (string) ($row->scheduled_time ?? '08:00:00'),
                        'date' => $row->completed_at ? Carbon::parse($row->completed_at)->toDateString() : now()->toDateString(),
                        'status' => $status,
                        'notes' => (string) ($row->notes ?? ''),
                        'source' => 'live',
                    ];
                })->values()->all();
            }
        }

        $demoByChild = [
            1 => [
                [
                    'id' => 301,
                    'title' => 'Morning Visual Picture Cards & Greeting',
                    'category' => 'Learning',
                    'scheduled_time' => '08:00',
                    'date' => '2026-12-14',
                    'status' => 'Done',
                    'notes' => 'Made eye contact and waved goodbye enthusiastically.',
                    'source' => 'demo',
                ],
                [
                    'id' => 302,
                    'title' => 'Structured Breakfast & Choice Board',
                    'category' => 'Meals',
                    'scheduled_time' => '08:45',
                    'date' => '2026-12-14',
                    'status' => 'Done',
                    'notes' => 'Pointed clearly to banana picture card.',
                    'source' => 'demo',
                ],
                [
                    'id' => 303,
                    'title' => 'Interactive Speech & Joint Play (20 mins)',
                    'category' => 'Therapy',
                    'scheduled_time' => '15:30',
                    'date' => '2026-12-14',
                    'status' => 'Done',
                    'notes' => 'Shared stacking blocks and imitated animal sounds.',
                    'source' => 'demo',
                ],
                [
                    'id' => 304,
                    'title' => 'Calm Bedtime Story & Wind-Down',
                    'category' => 'Bedtime',
                    'scheduled_time' => '20:30',
                    'date' => '2026-12-14',
                    'status' => 'Pending',
                    'notes' => 'Scheduled for evening routine.',
                    'source' => 'demo',
                ],
            ],
            2 => [
                [
                    'id' => 401,
                    'title' => 'Sensory Warm-Up & Deep Pressure Play',
                    'category' => 'Therapy',
                    'scheduled_time' => '09:00',
                    'date' => '2026-12-14',
                    'status' => 'Done',
                    'notes' => 'Calmed down after 10 minutes with weighted blanket.',
                    'source' => 'demo',
                ],
                [
                    'id' => 402,
                    'title' => 'Name-Response & Eye-Contact Exercises',
                    'category' => 'Learning',
                    'scheduled_time' => '11:00',
                    'date' => '2026-12-14',
                    'status' => 'Missed',
                    'notes' => 'Distressed by renovation noise outside; skipped session.',
                    'source' => 'demo',
                ],
                [
                    'id' => 403,
                    'title' => 'Lunchtime Sensory-Friendly Transition',
                    'category' => 'Meals',
                    'scheduled_time' => '12:30',
                    'date' => '2026-12-14',
                    'status' => 'Done',
                    'notes' => 'Transition timer helped reduce meltdown.',
                    'source' => 'demo',
                ],
                [
                    'id' => 404,
                    'title' => 'Evening Quiet Routine & Visual Schedule',
                    'category' => 'Bedtime',
                    'scheduled_time' => '20:00',
                    'date' => '2026-12-14',
                    'status' => 'Done',
                    'notes' => 'Followed 3-step bedtime visual strip independently.',
                    'source' => 'demo',
                ],
            ],
        ];

        return $demoByChild[$childId] ?? $demoByChild[1];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getModuleLinks(): array
    {
        return [
            'profile' => [
                'label' => 'Profile',
                'connected' => Schema::hasTable('child_profiles'),
                'url' => Route::has('profile.index') ? route('profile.index') : null,
            ],
            'screening' => [
                'label' => 'Screening',
                'connected' => Schema::hasTable('screening_sessions') || Route::has('screening.index'),
                'url' => Route::has('screening.index') ? route('screening.index') : null,
            ],
            'daily_routine' => [
                'label' => 'Daily Routine',
                'connected' => Schema::hasTable('daily_routines') || Route::has('daily-routines.index'),
                'url' => Route::has('daily-routines.index') ? route('daily-routines.index') : null,
            ],
            'navigator' => [
                'label' => 'Next-Step Navigator',
                'connected' => Route::has('navigator.page'),
                'url' => Route::has('navigator.page') ? route('navigator.page', 'overview') : null,
            ],
        ];
    }
}
