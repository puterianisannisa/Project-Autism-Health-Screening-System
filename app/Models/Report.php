<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    use HasFactory;

    public const CLINICAL_DISCLAIMER = 'Important Disclaimer: This report summarizes preliminary M-CHAT-R screening responses and parent-recorded daily routine logs for early support planning only. It is NOT a formal clinical diagnosis of Autism Spectrum Disorder (ASD). Please consult a qualified pediatrician, developmental specialist, or Ministry of Health (KKM) clinic for formal evaluation.';

    public const RISK_LEVELS = ['Low', 'Moderate', 'High'];

    public const CONFIDENCE_LEVELS = ['High', 'Moderate', 'Low'];

    public const STATUSES = ['Draft', 'Finalized', 'Shared with Professional'];

    protected $fillable = [
        'user_id',
        'child_id',
        'child_name',
        'child_mykid',
        'child_age_months',
        'title',
        'report_date',
        'selected_screening_ids',
        'selected_routine_ids',
        'screening_snapshots',
        'routine_snapshots',
        'risk_score',
        'risk_level',
        'confidence_level',
        'next_step_action',
        'child_situation_notes',
        'reviewer_notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'selected_screening_ids' => 'array',
            'selected_routine_ids' => 'array',
            'screening_snapshots' => 'array',
            'routine_snapshots' => 'array',
            'risk_score' => 'integer',
            'child_age_months' => 'integer',
        ];
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ReportNotification::class);
    }

    public static function riskLevelFromScore(?int $score): string
    {
        if ($score === null || $score <= 2) {
            return 'Low';
        }

        if ($score <= 7) {
            return 'Moderate';
        }

        return 'High';
    }

    public static function nextStepActionForRisk(string $riskLevel): string
    {
        return match ($riskLevel) {
            'High' => 'Professional Documentation & Urgent Clinical/NGO Referral',
            'Moderate' => 'Professional Documentation & Follow-Up Consultation',
            default => 'Rescreening & Continuous Observation',
        };
    }

    public static function nextStepGuidanceForRisk(string $riskLevel): string
    {
        return match ($riskLevel) {
            'High' => 'Prompt developmental evaluation and early intervention support are recommended. Share this report and observation media with a verified NGO or KKM/specialist clinic via the Smart Next-Step Navigator.',
            'Moderate' => 'A structured M-CHAT-R Follow-Up interview and professional review are recommended. Prepare documentation and connect with a verified clinic or NGO through the Smart Next-Step Navigator.',
            default => 'Continue everyday developmental observation check-ins and schedule a follow-up M-CHAT-R rescreening. Escalate immediately if new concerns emerge.',
        };
    }

    public static function navigatorPathwayForRisk(string $riskLevel): string
    {
        return $riskLevel === 'Low'
            ? 'Low Risk Pathway — Continuous Observation & Rescreening'
            : 'Moderate / High Risk Pathway — NGO/Clinic Directory & Consented Report Sharing';
    }

    public function routineCompletionRate(): ?int
    {
        $logs = $this->routine_snapshots ?? [];
        if (count($logs) === 0) {
            return null;
        }

        $done = collect($logs)->where('status', 'Done')->count();

        return (int) round(($done / count($logs)) * 100);
    }
}
