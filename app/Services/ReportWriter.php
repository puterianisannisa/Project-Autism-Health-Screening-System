<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportChild;
use App\Models\ReportNotification;
use App\Models\ReportRoutine;
use App\Models\ReportScreening;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Coordinates multi-table report writes, pivot synchronization, risk routing,
 * and update notifications inside database transactions (mirrors PostWriter).
 */
class ReportWriter
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(ReportChild $child, array $data, ?int $userId = null): Report
    {
        return DB::transaction(function () use ($child, $data, $userId): Report {
            $screenings = $this->resolveChildScreenings($child, $data['screening_ids'] ?? []);
            $routineIds = $this->resolveChildRoutineIds($child, $data['routine_ids'] ?? []);

            // On report generation, risk tier & confidence are always derived from selected screening(s)
            [$riskScore, $riskLevel, $confidenceLevel] = $this->deriveRiskMetadata($screenings, null, null);

            $report = new Report([
                'title' => $data['title'],
                'report_date' => $data['report_date'] ?? now()->toDateString(),
                'risk_score' => $riskScore,
                'risk_level' => $riskLevel,
                'confidence_level' => $confidenceLevel,
                'next_step_action' => Report::nextStepActionForRisk($riskLevel),
                'child_situation_notes' => $data['child_situation_notes'],
                'reviewer_notes' => null,
                'status' => 'Finalized',
            ]);
            $report->child()->associate($child);
            if ($userId !== null) {
                $report->user_id = $userId;
            }
            $report->save();

            $report->screenings()->sync($screenings->pluck('id')->all());
            $report->routines()->sync($routineIds);

            return $report->load(['child', 'screenings', 'routines']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Report $report, array $data): Report
    {
        return DB::transaction(function () use ($report, $data): Report {
            $report->loadMissing('child');
            $child = $report->child;

            $screenings = $this->resolveChildScreenings($child, $data['screening_ids'] ?? []);
            $routineIds = $this->resolveChildRoutineIds($child, $data['routine_ids'] ?? []);

            $previousRisk = $report->risk_level;
            $previousStatus = $report->status;

            [$riskScore, $riskLevel, $confidenceLevel] = $this->deriveRiskMetadata(
                $screenings,
                $data['risk_level'] ?? null,
                $data['confidence_level'] ?? $report->confidence_level
            );

            $nextStepAction = Report::nextStepActionForRisk($riskLevel);

            $report->update([
                'title' => $data['title'],
                'report_date' => $data['report_date'] ?? $report->report_date->toDateString(),
                'risk_score' => $riskScore,
                'risk_level' => $riskLevel,
                'confidence_level' => $confidenceLevel,
                'next_step_action' => $nextStepAction,
                'child_situation_notes' => $data['child_situation_notes'],
                'reviewer_notes' => $data['reviewer_notes'] ?? null,
                'status' => $data['status'] ?? $report->status,
            ]);

            $report->screenings()->sync($screenings->pluck('id')->all());
            $report->routines()->sync($routineIds);

            $this->recordUpdateNotification($report, $child, $previousRisk, $previousStatus);

            return $report->fresh(['child', 'screenings', 'routines']);
        });
    }

    /**
     * @param  array<int, int|string>  $screeningIds
     * @return Collection<int, ReportScreening>
     */
    private function resolveChildScreenings(ReportChild $child, array $screeningIds): Collection
    {
        $ids = array_values(array_map('intval', $screeningIds));
        if ($ids === []) {
            return collect();
        }

        return ReportScreening::query()
            ->where('child_id', $child->id)
            ->whereIn('id', $ids)
            ->get();
    }

    /**
     * @param  array<int, int|string>  $routineIds
     * @return array<int, int>
     */
    private function resolveChildRoutineIds(ReportChild $child, array $routineIds): array
    {
        $ids = array_values(array_map('intval', $routineIds));
        if ($ids === []) {
            return [];
        }

        return ReportRoutine::query()
            ->where('child_id', $child->id)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->all();
    }

    /**
     * @param  Collection<int, ReportScreening>  $screenings
     * @return array{0: ?int, 1: string, 2: string}
     */
    private function deriveRiskMetadata(Collection $screenings, ?string $requestedRisk, ?string $requestedConfidence): array
    {
        $highestScreening = $screenings->sortByDesc('score')->first();
        $highestScore = $highestScreening?->score;
        $derivedConfidence = $highestScreening?->confidence_level ?? 'Moderate';

        $riskLevel = ($requestedRisk && $requestedRisk !== 'auto' && in_array($requestedRisk, Report::RISK_LEVELS, true))
            ? $requestedRisk
            : Report::riskLevelFromScore($highestScore);

        $confidenceLevel = ($requestedConfidence && in_array($requestedConfidence, Report::CONFIDENCE_LEVELS, true))
            ? $requestedConfidence
            : $derivedConfidence;

        return [$highestScore, $riskLevel, $confidenceLevel];
    }

    private function recordUpdateNotification(
        Report $report,
        ReportChild $child,
        string $previousRisk,
        string $previousStatus
    ): void {
        $escalated = $previousRisk === 'Low' && in_array($report->risk_level, ['Moderate', 'High'], true);

        $changeParts = [];
        if ($previousRisk !== $report->risk_level) {
            $changeParts[] = "risk tier updated from {$previousRisk} to {$report->risk_level}";
        }
        if ($previousStatus !== $report->status) {
            $changeParts[] = "status changed to {$report->status}";
        }
        if (! empty($report->reviewer_notes)) {
            $changeParts[] = 'professional/reviewer notes included';
        }

        $changeSummary = $changeParts !== []
            ? implode('; ', $changeParts).'. '
            : 'Report details, selected logs, or child situation notes were revised. ';

        $notification = new ReportNotification([
            'type' => $escalated ? 'pathway_escalated' : 'report_updated',
            'title' => $escalated
                ? "Pathway Escalated: {$report->title}"
                : "Report Updated: {$report->title}",
            'message' => "{$changeSummary}Active next step for {$child->full_name}: {$report->next_step_action}.",
            'is_read' => false,
        ]);
        $notification->report()->associate($report);
        $notification->child()->associate($child);
        $notification->save();
    }
}
