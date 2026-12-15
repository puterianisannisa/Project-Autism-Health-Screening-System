<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
