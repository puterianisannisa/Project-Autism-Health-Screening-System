<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScreeningSession extends Model
{
    protected $table = 'screening_sessions';

    protected $primaryKey = 'screening_id';

    protected $fillable = [
        'child_id', 'screening_date',
        'completion_status',
        'total_score',
        'risk_level',
    ];

    protected function casts(): array
    {
        return [
            'screening_date' => 'date',
            'total_score' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'screening_id';
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ScreeningResponse::class, 'screening_id', 'screening_id'); // Define the relationship with ScreeningResponse model
    }
}
