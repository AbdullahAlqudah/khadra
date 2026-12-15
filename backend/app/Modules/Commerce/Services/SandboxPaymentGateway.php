<?php

namespace App\Modules\Commerce\Services;

class SandboxPaymentGateway
{
    public function enabled(): bool
    {
        return app()->environment(['local', 'testing'])
            && config('marketplace.sandbox_payments.enabled') === true
            && strlen($this->secret()) >= 32;
    }

    public function accepts(string $body, ?string $timestamp, ?string $signature): bool
    {
        return is_string($timestamp) && preg_match('/\A[0-9]{10}\z/', $timestamp)
            && abs(now()->timestamp - (int) $timestamp) <= 300
            && is_string($signature)
            && hash_equals($this->sign($body, $timestamp), $signature);
    }

    private function secret(): string
    {
        return (string) config('marketplace.sandbox_payments.webhook_secret');
    }

    public function sign(string $body, string $timestamp): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $this->secret());
    }
}
