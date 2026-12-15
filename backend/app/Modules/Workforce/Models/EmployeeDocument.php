<?php

namespace App\Modules\Workforce\Models;

use App\Shared\Models\BaseModel;
use App\Shared\Models\Media\MediaFile;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDocument extends BaseModel
{
    protected $table = 'employee_documents';

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function mediaFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->lt(today());
    }

    public function hasValidDates(): bool
    {
        if (
            $this->issued_at !== null
            && $this->issued_at->gt(today())
        ) {
            return false;
        }

        return $this->issued_at === null
            || $this->expires_at === null
            || $this->expires_at->gte($this->issued_at);
    }

    public function hasAvailableFile(): bool
    {
        return $this->mediaFile?->isAvailable()
            ?? false;
    }

    public function hasPrivateFile(): bool
    {
        return $this->mediaFile?->isPrivate()
            ?? false;
    }

    public function isValidDocument(): bool
    {
        return $this->isActive()
            && !$this->isExpired()
            && $this->hasValidDates()
            && $this->hasAvailableFile()
            && $this->hasPrivateFile();
    }
}