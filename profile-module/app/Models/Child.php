<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Child extends Model
{
    protected $table = 'children';

    protected $fillable = ['user_id', 'child_name', 'birth_date', 'gender'];

    protected $casts = ['birth_date' => 'date'];

    public function ageInMonths(): int
    {
        return (int) $this->birth_date->diffInMonths(now());
    }
}
