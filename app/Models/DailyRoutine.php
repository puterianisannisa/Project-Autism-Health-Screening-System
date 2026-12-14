<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyRoutine extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'child_id',
        'title',
        'category',
        'scheduled_time',
        'repeat_type',
        'repeat_days',
        'notes',
        'is_active',
        'is_completed',
        'completed_at',
        'notify_before_enabled',
        'notify_before_minutes',
        'before_notified_at',
        'notify_overdue_enabled',
        'overdue_after_minutes',
        'overdue_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'repeat_days' => 'array',
            'is_active' => 'boolean',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'notify_before_enabled' => 'boolean',
            'before_notified_at' => 'datetime',
            'notify_overdue_enabled' => 'boolean',
            'overdue_notified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}