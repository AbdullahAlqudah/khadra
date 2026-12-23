<?php

namespace App\Modules\ArtificialIntelligence\Models;

use Illuminate\Database\Eloquent\Model;

class AiDiagnosisAttempt extends Model
{
    protected $table = 'ai_diagnosis_attempts';
    public $timestamps = false;
    protected $guarded = ['*'];
}
