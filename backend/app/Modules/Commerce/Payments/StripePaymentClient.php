<?php

namespace App\Modules\Commerce\Payments;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

final class StripePaymentClient
{
    private function client(): PendingRequest
    {
        if (!(new PaymentGatewayRegistry())->configured('stripe')) {
            throw new RuntimeException(
                'Stripe is not configured.'
            );
        }

        return Http::baseUrl('https://api.stripe.com/v1')
            ->withToken((string) config('khadra-payments.stripe.secret'))
            ->acceptJson()
            ->asForm()
            ->connectTimeout(5)
            ->timeout(20)
            ->withOptions(['allow_redirects' => false]);
    }

    public function createIntent(
        int $amount,
        string $currency,
        string $attemptPublicId
    ): array {
        (new PaymentAmountPolicy())->validate(
            $amount,
            $currency
        );

        if (!preg_match(
            '/^[0-9A-HJKMNP-TV-Z]{26}$/D',
            $attemptPublicId
        )) {
            throw new InvalidArgumentException(
                'Invalid payment attempt.'
            );
        }

        $response = $this->client()
            ->withHeaders([
                'Idempotency-Key' => 'khadra-payment-' . $attemptPublicId,
            ])
            ->post('/payment_intents', [
                'amount' => $amount,
                'currency' => strtolower($currency),
                'payment_method_types' => ['card'],
                'metadata' => [
                    'khadra_attempt' => $attemptPublicId,
                ],
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                'Stripe payment creation failed.'
            );
        }

        $intent = $response->json();

        if (
            !is_array($intent)
            || ($intent['object'] ?? null) !== 'payment_intent'
            || !is_string($intent['id'] ?? null)
            || !str_starts_with($intent['id'], 'pi_')
            || ($intent['amount'] ?? null) !== $amount
            || ($intent['currency'] ?? null) !== strtolower($currency)
            || ($intent['metadata']['khadra_attempt'] ?? null)
                !== $attemptPublicId
            || !is_string($intent['client_secret'] ?? null)
        ) {
            throw new RuntimeException(
                'Unexpected Stripe payment response.'
            );
        }

        return [
            'provider_id' => $intent['id'],
            'client_secret' => $intent['client_secret'],
            'status' => $intent['status'] ?? 'unknown',
        ];
    }

    public function retrieve(string $providerId): array
    {
        if (!preg_match(
            '/^pi_[A-Za-z0-9]{1,200}$/D',
            $providerId
        )) {
            throw new InvalidArgumentException(
                'Invalid Stripe payment identifier.'
            );
        }

        $response = $this->client()
            ->get('/payment_intents/' . $providerId);

        if (!$response->successful()) {
            throw new RuntimeException(
                'Stripe payment retrieval failed.'
            );
        }

        $intent = $response->json();

        if (
            !is_array($intent)
            || ($intent['object'] ?? null) !== 'payment_intent'
            || ($intent['id'] ?? null) !== $providerId
        ) {
            throw new RuntimeException(
                'Unexpected Stripe payment response.'
            );
        }

        return $intent;
    }
}