<?php

namespace App\Modules\Finance\Payments;

use App\Modules\Finance\Payments\Contracts\PaymentGateway;
use LogicException;

final class PaymentGatewayRegistry
{
    private array $adapters = [];

    public function register(PaymentGateway $gateway): void
    {
        $code = $gateway->code();

        if (!array_key_exists(
            $code,
            config('payment_gateways.providers', [])
        )) {
            throw new LogicException(
                'Unknown payment gateway.'
            );
        }

        if (isset($this->adapters[$code])) {
            throw new LogicException(
                'Gateway already registered.'
            );
        }

        $this->adapters[$code] = $gateway;
    }

    public function ready(string $code): bool
    {
        $provider = config(
            "payment_gateways.providers.{$code}"
        );

        return is_array($provider)
            && config('payment_gateways.live_enabled') === true
            && ($provider['enabled'] ?? false) === true
            && ($provider['adapter_ready'] ?? false) === true
            && isset($this->adapters[$code]);
    }

    public function resolve(string $code): PaymentGateway
    {
        if (!$this->ready($code)) {
            throw new LogicException(
                'Payment gateway is unavailable.'
            );
        }

        return $this->adapters[$code];
    }

    public function readiness(): array
    {
        $result = [];

        foreach (
            config('payment_gateways.providers', [])
            as $code => $provider
        ) {
            $result[] = [
                'code' => $code,
                'label' => $provider['label'] ?? $code,
                'configured_enabled' =>
                    ($provider['enabled'] ?? false) === true,
                'adapter_registered' =>
                    isset($this->adapters[$code]),
                'available' => $this->ready($code),
            ];
        }

        return $result;
    }
}