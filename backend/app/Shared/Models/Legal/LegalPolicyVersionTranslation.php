<?php

namespace App\Shared\Models\Legal;

use App\Shared\Models\BaseModel;
use App\Shared\Models\Reference\Language;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LegalPolicyVersionTranslation extends BaseModel
{
    protected $table = 'legal_policy_version_translations';

    protected $fillable = [
        'title',
        'content',
    ];

    public function legalPolicyVersion(): BelongsTo
    {
        return $this->belongsTo(
            LegalPolicyVersion::class
        );
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    public function hasContent(): bool
    {
        return is_string($this->title)
            && trim($this->title) !== ''
            && is_string($this->content)
            && trim($this->content) !== '';
    }

    public function calculateContentChecksum(): string
    {
        return hash(
            'sha256',
            json_encode(
                [
                    'title' => $this->title,
                    'content' => $this->content,
                ],
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            )
        );
    }

    public function hasValidChecksum(): bool
    {
        return $this->hasContent()
            && is_string($this->content_checksum)
            && strlen($this->content_checksum) === 64
            && hash_equals(
                $this->content_checksum,
                $this->calculateContentChecksum()
            );
    }

    public function isLanguageActive(): bool
    {
        return $this->language?->isActive()
            ?? false;
    }

    public function isValidTranslation(): bool
    {
        return $this->hasContent()
            && $this->hasValidChecksum()
            && $this->isLanguageActive();
    }
}