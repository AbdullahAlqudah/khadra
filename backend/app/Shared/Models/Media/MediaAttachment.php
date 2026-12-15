<?php

namespace App\Shared\Models\Media;

use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MediaAttachment extends BaseModel
{
    protected $table = 'media_attachments';

    protected $fillable = [
        'title_ar',
        'title_en',
        'alt_text_ar',
        'alt_text_en',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    public function mediaFile(): BelongsTo
    {
        return $this->belongsTo(
            MediaFile::class
        );
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isPrimary(): bool
    {
        return (bool) $this->is_primary;
    }

    public function belongsToCollection(
        string $collection
    ): bool {
        return $this->collection === $collection;
    }
}