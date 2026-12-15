<?php

namespace App\Modules\Commerce\Payments;

final class TransferPresenter
{
    public function present(
        object $record,
        bool $administrative = false
    ): array {
        $result = [
            'public_id' => $record->public_id,
            'provider' => $record->provider,
            'amount_minor' => (string) $record->amount_minor,
            'currency' => $record->currency,
            'status' => $record->status,
            'submitted_at' => $record->submitted_at,
            'reviewed_at' => $record->reviewed_at,
            'reconciled_at' => $record->reconciled_at,
        ];

        if ($administrative) {
            $result['reference'] = $record->reference;
            $result['receiving_account_id'] =
                $record->receiving_account_id;
            $result['statement_reference'] =
                $record->statement_reference;
            $result['review_notes'] = $record->review_notes;
        }

        return $result;
    }
}