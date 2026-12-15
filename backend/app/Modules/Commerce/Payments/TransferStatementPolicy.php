<?php

namespace App\Modules\Commerce\Payments;

final class TransferStatementPolicy
{
    public function matches(
        array $expected,
        array $statement
    ): bool {
        foreach ([
            'provider',
            'receiving_account_id',
            'reference',
            'currency',
        ] as $field) {
            if (
                !is_string($expected[$field] ?? null)
                || !is_string($statement[$field] ?? null)
                || trim($expected[$field]) === ''
            ) {
                return false;
            }
        }

        if (
            !in_array($expected['provider'], [
                'cliq',
                'orange_money',
                'bank_transfer',
            ], true)
            || $expected['provider'] !== $statement['provider']
            || $expected['receiving_account_id']
                !== $statement['receiving_account_id']
            || ($statement['direction'] ?? null) !== 'credit'
            || ($statement['status'] ?? null) !== 'booked'
            || !is_int($expected['amount_minor'] ?? null)
            || !is_int($statement['amount_minor'] ?? null)
            || !is_string($statement['statement_reference'] ?? null)
            || trim($statement['statement_reference']) === ''
            || strlen($statement['statement_reference']) > 191
        ) {
            return false;
        }

        try {
            $references = new TransferReferencePolicy();

            if (
                $references->normalize($expected['reference'])
                !== $references->normalize($statement['reference'])
            ) {
                return false;
            }
        } catch (\InvalidArgumentException) {
            return false;
        }

        return (new PaymentAmountPolicy())->matches(
            $expected['amount_minor'],
            $expected['currency'],
            $statement['amount_minor'],
            $statement['currency']
        );
    }
}