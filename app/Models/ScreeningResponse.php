<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreeningResponse extends Model
{
    protected $table = 'screening_responses';
    protected $primaryKey = 'response_id';

    protected $fillable = [
        'screening_id',
        'q_no',
        'answer',
    ];

    protected function casts(): array
    {
        return [
            'answer' => 'boolean',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ScreeningSession::class,'screening_id','screening_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(MChatRQuestion::class,'q_no','q_no');
    }
    
}
