<?php

namespace App\Shared\Traits;

use App\Shared\Models\Media\MediaAttachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * @mixin Model
 */
trait HasMedia
{
    public function mediaAttachments(): MorphMany
    {
        return $this->morphMany(
            MediaAttachment::class,
            'attachable'
        );
    }

    public function orderedMediaAttachments(): MorphMany
    {
        return $this->mediaAttachments()
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function availableMediaAttachments(): MorphMany
    {
        return $this->orderedMediaAttachments()
            ->whereHas('mediaFile', function ($query) {
                $query
                    ->where('status', 'ready')
                    ->where('scan_status', 'clean')
                    ->whereNotNull('scanned_at');
            })
            ->with('mediaFile');
    }

    public function primaryMediaAttachment(): MorphOne
    {
        return $this->morphOne(
            MediaAttachment::class,
            'attachable'
        )
            ->where('collection', 'default')
            ->where('is_primary', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function mediaInCollection(
        string $collection
    ): MorphMany {
        return $this->orderedMediaAttachments()
            ->where('collection', $collection);
    }
}