<?php

namespace App\Modules\Commerce\Payments;

use InvalidArgumentException;

final class StripeEventPolicy
{
    public function normalize(array $event): array
    {
        $id = $event['id'] ?? null;
        $type = $event['type'] ?? null;
        $live = $event['livemode'] ?? null;
        $object = $event['data']['object'] ?? null;

        if (
            !is_string($id)
            || !preg_match('/^evt_[A-Za-z0-9_]{1,180}$/D', $id)
            || !is_string($type)
            || !preg_match('/^[a-z0-9_.]{1,100}$/D', $type)
            || !is_bool($live)
            || !is_array($object)
        ) {
            throw new InvalidArgumentException(
                'Invalid Stripe event.'
            );
        }

        $objectId = $object['id'] ?? null;

        if (
            $objectId !== null
            && (
                !is_string($objectId)
                || !preg_match(
                    '/^[A-Za-z0-9_]{1,191}$/D',
                    $objectId
                )
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid Stripe object identifier.'
            );
        }

        $supported = $type === 'payment_intent.succeeded';

        if (
            $supported
            && (
                ($object['object'] ?? null) !== 'payment_intent'
                || !is_string($objectId)
                || !preg_match('/^pi_[A-Za-z0-9]{1,180}$/D', $objectId)
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid payment intent event.'
            );
        }

        return [
            'provider' => 'stripe',
            'provider_event_id' => $id,
            'event_type' => $type,
            'provider_object_id' => $objectId,
            'live_mode' => $live,
            'status' => $supported ? 'received' : 'ignored',
        ];
    }
}