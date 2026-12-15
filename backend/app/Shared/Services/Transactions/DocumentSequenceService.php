<?php

namespace App\Shared\Services\Transactions;

use App\Shared\Models\Transactions\DocumentSequence;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocumentSequenceService
{
    public function next(
        string $documentType,
        ?int $organizationId = null,
        string $periodKey = 'global',
        int $maxLength = 30
    ): string {
        return DB::transaction(function () use (
            $documentType,
            $organizationId,
            $periodKey,
            $maxLength
        ) {
            $sequence = DocumentSequence::query()
                ->where('document_type', $documentType)
                ->where('organization_id', $organizationId)
                ->where('period_key', $periodKey)
                ->where('is_active', true)
                ->lockForUpdate()
                ->sole();

            $current = (string) $sequence->last_number;

            if (
                !ctype_digit($current) ||
                strlen($current) > strlen((string) PHP_INT_MAX) ||
                (
                    strlen($current) === strlen((string) PHP_INT_MAX) &&
                    strcmp($current, (string) PHP_INT_MAX) >= 0
                )
            ) {
                throw new RuntimeException(
                    'Document sequence limit exceeded.'
                );
            }

            $nextNumber = (int) $current + 1;

            $documentNumber = $sequence->prefix . str_pad(
                (string) $nextNumber,
                (int) $sequence->padding,
                '0',
                STR_PAD_LEFT
            );

            if (strlen($documentNumber) > $maxLength) {
                throw new RuntimeException(
                    'Generated document number is too long.'
                );
            }

            $sequence->forceFill([
                'last_number' => (string) $nextNumber,
            ])->save();

            return $documentNumber;

        }, 3);
    }
}