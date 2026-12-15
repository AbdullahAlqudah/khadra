<?php

namespace App\Modules\Commerce\Payments;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class StripeEventInbox
{
    public function __construct(
        private readonly StripeWebhookVerifier $verifier,
        private readonly StripeEventPolicy $policy
    ) {}

    public function ingest(
        string $payload,
        string $signature
    ): object {
        if (!(new PaymentGatewayRegistry())->configured('stripe')) {
            throw new ServiceUnavailableHttpException(
                null,
                'Stripe is unavailable.'
            );
        }

        $event = $this->verifier->verify(
            $payload,
            $signature,
            (string) config('khadra-payments.stripe.webhook_secret')
        );

        try {
            $data = $this->policy->normalize($event);
        } catch (\InvalidArgumentException) {
            throw new BadRequestHttpException(
                'Invalid Stripe event.'
            );
        }

        $secret = (string) config('khadra-payments.stripe.secret');

        if (
            !str_starts_with($secret, 'sk_test_')
            && !str_starts_with($secret, 'sk_live_')
        ) {
            throw new ServiceUnavailableHttpException(
                null,
                'Stripe account mode is unavailable.'
            );
        }

        $expectedLive = str_starts_with($secret, 'sk_live_');

        if ($data['live_mode'] !== $expectedLive) {
            throw new BadRequestHttpException(
                'Stripe account mode mismatch.'
            );
        }

        $digest = hash('sha256', $payload);

        return DB::transaction(function () use ($data, $digest) {
            $table = DB::table('external_payment_events');

            $table->upsert([
                array_merge($data, [
                    'public_id' => (string) Str::ulid(),
                    'payload_digest' => $digest,
                    'received_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]),
            ], [
                'provider',
                'live_mode',
                'provider_event_id',
            ], ['provider']);

            $record = DB::table('external_payment_events')
                ->where('provider', $data['provider'])
                ->where('live_mode', $data['live_mode'])
                ->where('provider_event_id', $data['provider_event_id'])
                ->lockForUpdate()
                ->first();

            if (
                !$record
                || !hash_equals($record->payload_digest, $digest)
            ) {
                throw new BadRequestHttpException(
                    'Conflicting payment event.'
                );
            }

            return $record;
        }, 3);
    }
}