<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ReportScreening extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'screening_date',
        'score',
        'risk_level',
        'confidence_level',
        'completion_status',
        'summary',
    ];

    protected function casts(): array
    {
        return [
            'screening_date' => 'date',
            'score' => 'integer',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(ReportChild::class, 'child_id');
    }

    public function reports(): BelongsToMany
    {
        return $this->belongsToMany(Report::class, 'report_screening');
    }
}
