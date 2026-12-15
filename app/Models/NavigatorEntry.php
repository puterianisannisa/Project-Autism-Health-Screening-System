<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavigatorEntry extends Model
{
    protected $fillable = ['day', 'answers', 'note', 'concern'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'concern' => 'boolean', 'day' => 'integer'];
    }
}
