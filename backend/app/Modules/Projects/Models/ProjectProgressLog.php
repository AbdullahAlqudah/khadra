<?php

namespace App\Modules\Projects\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ProjectProgressLog extends Model
{
    protected $table = 'project_progress_logs';

    protected $guarded = ['*'];

    
}