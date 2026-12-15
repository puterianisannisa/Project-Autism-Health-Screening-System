<?php

namespace Database\Seeders;

use App\Models\Report;
use App\Models\ReportChild;
use App\Models\ReportNotification;
use App\Models\ReportRoutine;
use App\Models\ReportScreening;
use Illuminate\Database\Seeder;

class ReportingSeeder extends Seeder
{
    public function run(): void
    {
        $adam = ReportChild::updateOrCreate(
            ['mykid_num' => '241215-01-5431'],
            [
                'full_name' => 'Adam Tan',
                'age_months' => 24,
                'gender' => 'Male',
                'guardian_relationship' => 'Mother (Sarah Tan)',
                'address' => 'Taman Universiti, Johor Bahru, Johor',
            ]
        );

        $adamDecScreening = ReportScreening::updateOrCreate(
            ['child_id' => $adam->id, 'screening_date' => '2026-12-10'],
            [
                'score' => 1,
                'risk_level' => 'Low',
                'confidence_level' => 'High',
                'completion_status' => 'Completed (20/20)',
                'summary' => 'Responds consistently to name, points to show interest, and engages in joint play. 1 flagged item on pretend play variation.',
            ]
        );

        ReportScreening::updateOrCreate(
            ['child_id' => $adam->id, 'screening_date' => '2026-10-18'],
            [
                'score' => 2,
                'risk_level' => 'Low',
                'confidence_level' => 'Moderate',
                'completion_status' => 'Completed (20/20)',
                'summary' => 'Baseline 22-month M-CHAT-R screening. Mild delay in pointing to request; parent advised to monitor social reciprocity.',
            ]
        );

        $adamRoutines = collect([
            [
                'title' => 'Morning Visual Picture Cards & Greeting',
                'category' => 'Learning',
                'scheduled_time' => '08:00',
                'log_date' => '2026-12-14',
                'status' => 'Done',
                'notes' => 'Made eye contact and waved goodbye enthusiastically.',
            ],
            [
                'title' => 'Structured Breakfast & Choice Board',
                'category' => 'Meals',
                'scheduled_time' => '08:45',
                'log_date' => '2026-12-14',
                'status' => 'Done',
                'notes' => 'Pointed clearly to banana picture card.',
            ],
            [
                'title' => 'Interactive Speech & Joint Play (20 mins)',
                'category' => 'Therapy',
                'scheduled_time' => '15:30',
                'log_date' => '2026-12-14',
                'status' => 'Done',
                'notes' => 'Shared stacking blocks and imitated animal sounds.',
            ],
            [
                'title' => 'Calm Bedtime Story & Wind-Down',
                'category' => 'Bedtime',
                'scheduled_time' => '20:30',
                'log_date' => '2026-12-14',
                'status' => 'Pending',
                'notes' => 'Scheduled for evening routine.',
            ],
        ])->map(fn (array $row) => ReportRoutine::updateOrCreate(
            ['child_id' => $adam->id, 'title' => $row['title']],
            $row
        ));

        $adamReport = Report::query()->firstOrNew([
            'child_id' => $adam->id,
            'title' => 'December 2026 Early Screening & Routine Summary',
        ]);
        $adamReport->fill([
            'report_date' => '2026-12-14',
            'risk_score' => 1,
            'risk_level' => 'Low',
            'confidence_level' => 'High',
            'next_step_action' => Report::nextStepActionForRisk('Low'),
            'child_situation_notes' => 'Adam responds well to his name and loves pointing out vehicles during morning walks. He stays calm when we use visual picture cards before mealtime transitions. We want to keep observing his pretend play over the next 2 weeks.',
            'reviewer_notes' => 'Steady low-risk screening trend (2/20 -> 1/20). Continue home observation check-ins and schedule routine 30-month rescreening.',
            'status' => 'Finalized',
        ]);
        $adamReport->child()->associate($adam);
        $adamReport->save();
        $adamReport->screenings()->sync([$adamDecScreening->id]);
        $adamReport->routines()->sync($adamRoutines->take(3)->pluck('id')->all());

        $adamNotif = ReportNotification::query()->firstOrNew([
            'report_id' => $adamReport->id,
            'title' => 'Report Updated: December 2026 Early Screening & Routine Summary',
        ]);
        $adamNotif->fill([
            'type' => 'report_updated',
            'message' => 'Professional reviewer notes were added to Adam Tan\'s report. Risk level remains Low — continue rescreening & continuous observation.',
            'is_read' => true,
            'read_at' => now(),
        ]);
        $adamNotif->report()->associate($adamReport);
        $adamNotif->child()->associate($adam);
        $adamNotif->save();

        // Child 2: Aina Sofia (High Risk profile)
        $aina = ReportChild::updateOrCreate(
            ['mykid_num' => '240819-10-8824'],
            [
                'full_name' => 'Aina Sofia binti Ahmad',
                'age_months' => 28,
                'gender' => 'Female',
                'guardian_relationship' => 'Father (Ahmad Faiz)',
                'address' => 'Skudai, Johor Bahru, Johor',
            ]
        );

        $ainaDecScreening = ReportScreening::updateOrCreate(
            ['child_id' => $aina->id, 'screening_date' => '2026-12-12'],
            [
                'score' => 9,
                'risk_level' => 'High',
                'confidence_level' => 'High',
                'completion_status' => 'Completed (20/20)',
                'summary' => 'Limited eye contact during shared activities, rare response to name, and sensitive to loud household sounds. Prompt clinical referral indicated.',
            ]
        );

        $ainaNovScreening = ReportScreening::updateOrCreate(
            ['child_id' => $aina->id, 'screening_date' => '2026-11-05'],
            [
                'score' => 5,
                'risk_level' => 'Moderate',
                'confidence_level' => 'Moderate',
                'completion_status' => 'Completed (20/20)',
                'summary' => 'Initial screening showed moderate risk markers in social imitation and pointing gestures; follow-up recommended.',
            ]
        );

        $ainaRoutines = collect([
            [
                'title' => 'Sensory Warm-Up & Deep Pressure Play',
                'category' => 'Therapy',
                'scheduled_time' => '09:00',
                'log_date' => '2026-12-14',
                'status' => 'Done',
                'notes' => 'Calmed down after 10 minutes with weighted blanket.',
            ],
            [
                'title' => 'Name-Response & Eye-Contact Exercises',
                'category' => 'Learning',
                'scheduled_time' => '11:00',
                'log_date' => '2026-12-14',
                'status' => 'Missed',
                'notes' => 'Distressed by renovation noise outside; skipped session.',
            ],
            [
                'title' => 'Lunchtime Sensory-Friendly Transition',
                'category' => 'Meals',
                'scheduled_time' => '12:30',
                'log_date' => '2026-12-14',
                'status' => 'Done',
                'notes' => 'Transition timer helped reduce meltdown.',
            ],
            [
                'title' => 'Evening Quiet Routine & Visual Schedule',
                'category' => 'Bedtime',
                'scheduled_time' => '20:00',
                'log_date' => '2026-12-14',
                'status' => 'Done',
                'notes' => 'Followed 3-step bedtime visual strip independently.',
            ],
        ])->map(fn (array $row) => ReportRoutine::updateOrCreate(
            ['child_id' => $aina->id, 'title' => $row['title']],
            $row
        ));

        $ainaReport = Report::query()->firstOrNew([
            'child_id' => $aina->id,
            'title' => 'December 2026 Clinical Referral Preparation Report',
        ]);
        $ainaReport->fill([
            'report_date' => '2026-12-14',
            'risk_score' => 9,
            'risk_level' => 'High',
            'confidence_level' => 'High',
            'next_step_action' => Report::nextStepActionForRisk('High'),
            'child_situation_notes' => 'Aina avoids eye contact during unfamiliar activities and becomes distressed around sudden loud sounds like drills or blenders. Visual bedtime strips and sensory warm-up play noticeably calm her down. Preparing this report to share with an NGO/KKM specialist.',
            'reviewer_notes' => 'Score increased from 5/20 (Moderate) to 9/20 (High). Recommend sharing this report with a verified clinic or NGO in Smart Next-Step Navigator for formal developmental assessment.',
            'status' => 'Shared with Professional',
        ]);
        $ainaReport->child()->associate($aina);
        $ainaReport->save();
        $ainaReport->screenings()->sync([$ainaDecScreening->id, $ainaNovScreening->id]);
        $ainaReport->routines()->sync($ainaRoutines->pluck('id')->all());

        $ainaNotif = ReportNotification::query()->firstOrNew([
            'report_id' => $ainaReport->id,
            'title' => 'Report Updated: Clinical Referral Pathway Recommended',
        ]);
        $ainaNotif->fill([
            'type' => 'pathway_escalated',
            'message' => 'Aina Sofia\'s latest report persisted High risk (9/20). Next step updated to Professional Documentation & Urgent Clinical/NGO Referral.',
            'is_read' => true,
            'read_at' => now(),
        ]);
        $ainaNotif->report()->associate($ainaReport);
        $ainaNotif->child()->associate($aina);
        $ainaNotif->save();
    }
}
