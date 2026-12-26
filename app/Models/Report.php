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

    public const CLINICAL_DISCLAIMER = 'This report summarizes preliminary M-CHAT-R screening and daily routine records. It is not a clinical diagnosis of autism. Consult a pediatrician or KKM clinic for a formal evaluation.';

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
            'High' => 'Clinical / NGO Referral',
            'Moderate' => 'Follow-Up Consultation',
            default => 'Rescreening & Observation',
        };
    }

    public static function nextStepGuidanceForRisk(string $riskLevel): string
    {
        return match ($riskLevel) {
            'High' => 'Several answers suggest a higher likelihood of autism. This is not a diagnosis. Contact your child’s doctor promptly for a developmental evaluation and early intervention referral. You can take this report with you.',
            'Moderate' => 'Some answers need a closer look. Ask a healthcare professional to review those questions with you in an M-CHAT-R Follow-Up interview. You don’t need to finish a journal first.',
            default => 'Your answers suggest a low likelihood of autism. If you’re unsure, the optional 14-day journal can help you collect everyday examples. You can speak to your child’s doctor about concerns at any time.',
        };
    }

    public static function navigatorPathwayForRisk(string $riskLevel): string
    {
        return $riskLevel === 'Low'
            ? 'Low Risk — Observation & Rescreening'
            : 'Moderate / High Risk — Clinic & NGO Referral';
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
