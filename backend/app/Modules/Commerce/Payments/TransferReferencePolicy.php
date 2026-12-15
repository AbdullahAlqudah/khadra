<?php

namespace App\Modules\Commerce\Payments;

use InvalidArgumentException;

final class TransferReferencePolicy
{
    public function normalize(string $reference): string
    {
        $reference = strtoupper(trim($reference));

        if (
            !preg_match(
                '/^[A-Z0-9][A-Z0-9._-]{5,99}$/D',
                $reference
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid transfer reference.'
            );
        }

        return $reference;
    }

    public function fingerprint(
        string $provider,
        string $reference,
        string $receivingAccountId
    ): string {
        if (!in_array($provider, [
            'cliq',
            'bank_transfer',
            'orange_money',
        ], true)) {
            throw new InvalidArgumentException(
                'Invalid transfer provider.'
            );
        }

        if (trim($receivingAccountId) === '') {
            throw new InvalidArgumentException(
                'Receiving account is required.'
            );
        }

        return hash('sha256', json_encode([
            $provider,
            $receivingAccountId,
            $this->normalize($reference),
        ], JSON_THROW_ON_ERROR));
    }
}