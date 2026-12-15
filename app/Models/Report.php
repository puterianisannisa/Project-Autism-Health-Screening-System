<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    use HasFactory;

    public const CLINICAL_DISCLAIMER = 'Important Disclaimer: This report summarizes preliminary M-CHAT-R screening responses and parent-recorded daily routine logs for early support planning only. It is NOT a formal clinical diagnosis of Autism Spectrum Disorder (ASD). Please consult a qualified pediatrician, developmental specialist, or Ministry of Health (KKM) clinic for formal evaluation.';

    public const RISK_LEVELS = ['Low', 'Moderate', 'High'];

    public const CONFIDENCE_LEVELS = ['High', 'Moderate', 'Low'];

    public const STATUSES = ['Draft', 'Finalized', 'Shared with Professional'];

    protected $fillable = [
        'title',
        'report_date',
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
            'risk_score' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(ReportChild::class, 'child_id');
    }

    public function screenings(): BelongsToMany
    {
        return $this->belongsToMany(ReportScreening::class, 'report_screening');
    }

    public function routines(): BelongsToMany
    {
        return $this->belongsToMany(ReportRoutine::class, 'report_routine');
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
        $routines = $this->routines;
        if ($routines->isEmpty()) {
            return null;
        }

        $done = $routines->where('status', 'Done')->count();

        return (int) round(($done / $routines->count()) * 100);
    }
}
