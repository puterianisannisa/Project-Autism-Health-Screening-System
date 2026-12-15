<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BppokuDocument extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['form_data' => 'array'];
}
