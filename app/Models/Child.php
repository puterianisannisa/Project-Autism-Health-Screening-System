<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Child extends Model
{
    protected $table = 'children';

    protected $guarded = ['id'];

    protected $casts = ['birth_date' => 'date'];

    public function document()
    {
        return $this->hasOne(BppokuDocument::class);
    }

    public function ageInMonths(): int
    {
        return (int) $this->birth_date->diffInMonths(now());
    }

    public function ageLabel(?\DateTimeInterface $at = null): string
    {
        $age = $this->birth_date->diff($at ?? today());
        if ($age->invert) {
            return 'Age unavailable';
        }
        $years = $age->y.' '.($age->y === 1 ? 'year' : 'years');
        $months = $age->m.' '.($age->m === 1 ? 'month' : 'months');

        return $age->y === 0 ? $months : ($age->m === 0 ? $years : $years.' '.$months);
    }

    /** @return list<string> */
    public function privatePaths(): array
    {
        $documents = DB::table('report_files')->join('family_reports', 'family_reports.id', '=', 'report_files.family_report_id')->where('child_id', $this->id)->pluck('path');
        $samples = NavigatorCase::where('child_id', $this->id)->get()->flatMap(fn (NavigatorCase $case) => collect($case->requests ?? [])->pluck('sample')->filter()->values());

        return $documents->concat($samples)->all();
    }
}
