<?php

namespace App\Modules\Commerce\Payments;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class StripeEventVerificationService
{
    public function __construct(
        private readonly StripePaymentClient $client
    ) {}

    public function verify(int $eventId): object
    {
        $event = DB::table('external_payment_events')
            ->where('id', $eventId)
            ->where('provider', 'stripe')
            ->first();

        if (!$event) {
            throw new RuntimeException(
                'Payment event not found.'
            );
        }

        if ($event->status === 'provider_verified') {
            return $event;
        }

        if (
            $event->status !== 'received'
            || $event->event_type !== 'payment_intent.succeeded'
        ) {
            throw new RuntimeException(
                'Payment event is not eligible.'
            );
        }

        $intent = $this->client->retrieve(
            $event->provider_object_id
        );

        if (
            ($intent['status'] ?? null) !== 'succeeded'
            || ($intent['livemode'] ?? null) !== (bool) $event->live_mode
            || !is_int($intent['amount'] ?? null)
            || !is_int($intent['amount_received'] ?? null)
            || $intent['amount_received'] <= 0
            || $intent['amount_received'] !== $intent['amount']
            || !is_string($intent['currency'] ?? null)
            || !preg_match('/^[a-z]{3}$/D', $intent['currency'])
            || !is_string($intent['metadata']['khadra_attempt'] ?? null)
            || !preg_match(
                '/^[0-9A-HJKMNP-TV-Z]{26}$/D',
                $intent['metadata']['khadra_attempt']
            )
        ) {
            throw new RuntimeException(
                'Provider payment verification failed.'
            );
        }

        return DB::transaction(function () use ($eventId) {
            $record = DB::table('external_payment_events')
                ->where('id', $eventId)
                ->lockForUpdate()
                ->first();

            if (!$record) {
                throw new RuntimeException(
                    'Payment event not found.'
                );
            }

            if ($record->status === 'provider_verified') {
                return $record;
            }

            if ($record->status !== 'received') {
                throw new RuntimeException(
                    'Payment event state changed.'
                );
            }

            DB::table('external_payment_events')
                ->where('id', $eventId)
                ->update([
                    'status' => 'provider_verified',
                    'verified_at' => now(),
                    'updated_at' => now(),
                ]);

            return DB::table('external_payment_events')
                ->where('id', $eventId)
                ->first();
        }, 3);
    }
}