<?php

namespace Database\Seeders;

use App\Models\Report;
use App\Models\ReportNotification;
use App\Services\ReportingDataAdapter;
use Illuminate\Database\Seeder;

class ReportingSeeder extends Seeder
{
    public function run(): void
    {
        $adapter = new ReportingDataAdapter;

        $adam = $adapter->findChild(1);
        $adamScreenings = $adapter->getScreeningsForChild(1);
        $adamRoutines = $adapter->getRoutineLogsForChild(1);

        $adamReport = Report::updateOrCreate(
            ['child_id' => $adam['id'], 'title' => 'December 2026 Early Screening & Routine Summary'],
            [
                'child_name' => $adam['name'],
                'child_mykid' => $adam['mykid'],
                'child_age_months' => $adam['age_months'],
                'report_date' => '2026-12-14',
                'selected_screening_ids' => array_values(array_map(fn ($s) => $s['id'], array_slice($adamScreenings, 0, 1))),
                'selected_routine_ids' => array_values(array_map(fn ($r) => $r['id'], array_slice($adamRoutines, 0, 3))),
                'screening_snapshots' => array_slice($adamScreenings, 0, 1),
                'routine_snapshots' => array_slice($adamRoutines, 0, 3),
                'risk_score' => $adamScreenings[0]['score'] ?? 1,
                'risk_level' => 'Low',
                'confidence_level' => 'High',
                'next_step_action' => Report::nextStepActionForRisk('Low'),
                'child_situation_notes' => 'Adam responds well to his name and loves pointing out vehicles during morning walks. He stays calm when we use visual picture cards before mealtime transitions. We want to keep observing his pretend play over the next 2 weeks.',
                'reviewer_notes' => 'Steady low-risk screening trend (2/20 -> 1/20). Continue home observation check-ins and schedule routine 30-month rescreening.',
                'status' => 'Finalized',
            ]
        );

        $aina = $adapter->findChild(2);
        $ainaScreenings = $adapter->getScreeningsForChild(2);
        $ainaRoutines = $adapter->getRoutineLogsForChild(2);

        $ainaReport = Report::updateOrCreate(
            ['child_id' => $aina['id'], 'title' => 'December 2026 Clinical Referral Preparation Report'],
            [
                'child_name' => $aina['name'],
                'child_mykid' => $aina['mykid'],
                'child_age_months' => $aina['age_months'],
                'report_date' => '2026-12-14',
                'selected_screening_ids' => array_values(array_map(fn ($s) => $s['id'], $ainaScreenings)),
                'selected_routine_ids' => array_values(array_map(fn ($r) => $r['id'], $ainaRoutines)),
                'screening_snapshots' => $ainaScreenings,
                'routine_snapshots' => $ainaRoutines,
                'risk_score' => $ainaScreenings[0]['score'] ?? 9,
                'risk_level' => 'High',
                'confidence_level' => 'High',
                'next_step_action' => Report::nextStepActionForRisk('High'),
                'child_situation_notes' => 'Aina avoids eye contact during unfamiliar activities and becomes distressed around sudden loud sounds like drills or blenders. Visual bedtime strips and sensory warm-up play noticeably calm her down. Preparing this report to share with an NGO/KKM specialist.',
                'reviewer_notes' => 'Score increased from 5/20 (Moderate) to 9/20 (High). Recommend sharing this report with a verified clinic or NGO in Smart Next-Step Navigator for formal developmental assessment.',
                'status' => 'Shared with Professional',
            ]
        );

        ReportNotification::firstOrCreate(
            ['report_id' => $adamReport->id, 'title' => 'Report Updated: December 2026 Early Screening & Routine Summary'],
            [
                'child_id' => $adam['id'],
                'type' => 'report_updated',
                'message' => 'Professional reviewer notes were added to Adam Tan\'s report. Risk level remains Low — continue rescreening & continuous observation.',
                'is_read' => false,
            ]
        );

        ReportNotification::firstOrCreate(
            ['report_id' => $ainaReport->id, 'title' => 'Report Updated: Clinical Referral Pathway Recommended'],
            [
                'child_id' => $aina['id'],
                'type' => 'pathway_escalated',
                'message' => 'Aina Sofia\'s latest report persisted High risk (9/20). Next step updated to Professional Documentation & Urgent Clinical/NGO Referral.',
                'is_read' => false,
            ]
        );
    }
}
