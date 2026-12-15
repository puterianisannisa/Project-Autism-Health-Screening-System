<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MChatRQuestion extends Model
{
    protected $table = 'm_chat_r_questions';
    protected $primaryKey = 'q_no';
    public $incrementing =false;//qno willnot auto incrementing
    protected $keyType ='int';

    protected $fillable = [
        'q_no',
        'q_text',
        'scoring_rule',
        'domain_category',
    ];

    public function responses(): HasMany
    {
        return $this->hasMany(ScreeningResponse::class,'q_no','q_no');// Define the relationship with ScreeningResponse model
    }

    public function isRiskyAnswer(bool $answer):bool
    {
        return $this->scoring_rule === 'reverse' ? $answer : !$answer;
    }
}
