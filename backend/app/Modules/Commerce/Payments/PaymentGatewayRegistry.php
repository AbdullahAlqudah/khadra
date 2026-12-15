<?php

namespace App\Modules\Commerce\Payments;

use App\Modules\Commerce\Services\SandboxPaymentGateway;
use Illuminate\Validation\ValidationException;

final class PaymentGatewayRegistry
{
    public const PROVIDERS = [
        'sandbox',
        'stripe',
        'orange_money',
        'cliq',
        'bank_transfer',
        'wallet',
    ];

    public function configured(string $provider): bool
    {
        if ($provider === 'sandbox') {
            return app(SandboxPaymentGateway::class)->enabled();
        }

        if (!in_array($provider, self::PROVIDERS, true)) {
            return false;
        }

        if (config("khadra-payments.{$provider}.enabled") !== true) {
            return false;
        }

        if ($provider === 'stripe') {
            return filled(config('khadra-payments.stripe.secret'))
                && filled(config('khadra-payments.stripe.webhook_secret'));
        }

        return false;
    }

    public function enabled(string $provider): bool
    {
        // Live checkout is not exposed until capture,
        // refunds and reconciliation are integrated.
        return $provider === 'sandbox'
            && $this->configured($provider);
    }

    public function assertEnabled(string $provider): void
    {
        if (!$this->enabled($provider)) {
            throw ValidationException::withMessages([
                'provider' => 'Payment provider is unavailable.',
            ]);
        }
    }

    public function available(): array
    {
        return array_values(array_filter(
            self::PROVIDERS,
            fn (string $provider) => $this->enabled($provider)
        ));
    }
}