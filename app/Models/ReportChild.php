<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportChild extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name',
        'mykid_num',
        'age_months',
        'gender',
        'guardian_relationship',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'age_months' => 'integer',
        ];
    }

    public function screenings(): HasMany
    {
        return $this->hasMany(ReportScreening::class, 'child_id');
    }

    public function routines(): HasMany
    {
        return $this->hasMany(ReportRoutine::class, 'child_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'child_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ReportNotification::class, 'child_id');
    }
}
