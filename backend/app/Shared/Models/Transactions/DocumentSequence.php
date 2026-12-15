<?php

namespace App\Shared\Models\Transactions;

use App\Modules\Organizations\Models\Organization;
use App\Shared\Models\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentSequence extends BaseModel
{
    protected $table = 'document_sequences';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'last_number' => 'string',
            'padding' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function organization(): BelongsTo
    {
        return $this->belongsTo(
            Organization::class
        )->withTrashed();
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(
        Builder $query
    ): Builder {
        return $query->where('is_active', true);
    }

    public function scopeForDocumentType(
        Builder $query,
        string $documentType
    ): Builder {
        return $query->where(
            'document_type',
            $documentType
        );
    }

    public function scopeForOrganization(
        Builder $query,
        int $organizationId
    ): Builder {
        return $query->where(
            'organization_id',
            $organizationId
        );
    }

    public function scopeGlobal(
        Builder $query
    ): Builder {
        return $query->whereNull('organization_id');
    }

    public function scopeForPeriod(
        Builder $query,
        string $periodKey
    ): Builder {
        return $query->where(
            'period_key',
            $periodKey
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Sequence Helpers
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isGlobalSequence(): bool
    {
        return $this->organization_id === null;
    }

    public function isOrganizationSequence(): bool
    {
        return $this->organization_id !== null;
    }

    public function hasValidPadding(): bool
    {
        return $this->padding !== null
            && $this->padding >= 1
            && $this->padding <= 20;
    }

    public function hasValidLastNumber(): bool
    {
        $number = $this->last_number;

        if (
            !is_string($number)
            || preg_match(
                '/^(0|[1-9]\d*)$/D',
                $number
            ) !== 1
        ) {
            return false;
        }

        $maximum = (string) (PHP_INT_MAX - 1);

        if (strlen($number) !== strlen($maximum)) {
            return strlen($number) < strlen($maximum);
        }

        return strcmp($number, $maximum) <= 0;
    }

    public function hasValidConfiguration(): bool
    {
        return is_string($this->sequence_key)
            && trim($this->sequence_key) !== ''
            && is_string($this->document_type)
            && trim($this->document_type) !== ''
            && is_string($this->period_key)
            && trim($this->period_key) !== ''
            && is_string($this->prefix)
            && $this->hasValidPadding()
            && $this->hasValidLastNumber();
    }

    public function canGenerateNumber(): bool
    {
        return $this->isActive()
            && $this->hasValidConfiguration()
            && (
                $this->isGlobalSequence()
                || (
                    $this->organization !== null
                    && !$this->organization->trashed()
                    && $this->organization->isActive()
                )
            );
    }

    public function formatNumber(int $number): string
    {
        if ($number < 1 || !$this->hasValidPadding()) {
            throw new \InvalidArgumentException(
                'Invalid document sequence number.'
            );
        }

        return $this->prefix . str_pad(
            (string) $number,
            $this->padding,
            '0',
            STR_PAD_LEFT
        );
    }

    public function previewNextNumber(): string
    {
        if (!$this->canGenerateNumber()) {
            throw new \LogicException(
                'Document sequence is not operational.'
            );
        }

        $nextNumber = (int) $this->last_number + 1;

        return $this->formatNumber($nextNumber);
    }
}
