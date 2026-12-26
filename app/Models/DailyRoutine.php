<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyRoutine extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'child_id',
        'duration_minutes', 'schedule_from', 'title',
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

    public function startsLater(): bool
    {
        return $this->schedule_from !== null && $this->schedule_from > today()->toDateString();
    }

    public function dueToday(): bool
    {
        $day = strtolower(now()->format('D'));

        return $this->is_active && ! $this->startsLater() && match ($this->repeat_type) {
            'weekdays' => now()->isWeekday(),'custom' => in_array($day, $this->repeat_days ?? [], true),default => true
        };
    }

    public function getIsCompletedAttribute(mixed $value): bool
    {
        return (bool) $value && $this->completed_at?->isToday();
    }
}
