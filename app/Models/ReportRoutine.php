<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ReportRoutine extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'title',
        'category',
        'scheduled_time',
        'log_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(ReportChild::class, 'child_id');
    }

    public function reports(): BelongsToMany
    {
        return $this->belongsToMany(Report::class, 'report_routine');
    }
}
