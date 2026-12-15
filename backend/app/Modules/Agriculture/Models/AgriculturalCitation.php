<?php

namespace App\Modules\Agriculture\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AgriculturalCitation extends Model
{
    protected $table = 'agricultural_citations';

    protected $fillable = [
        'scientific_source_id',
        'page_reference',
        'notes',
    ];

    protected function casts(): array
    {
        return [

        ];
    }


    public function source(): BelongsTo
    {
        return $this->belongsTo(ScientificSource::class, 'scientific_source_id');
    }


}