<?php

namespace App\Modules\Commerce\Payments;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class StripeWebhookVerifier
{
    public function verify(
        string $payload,
        string $header,
        string $secret,
        ?int $now = null
    ): array {
        if (
            $secret === ''
            || $payload === ''
            || strlen($payload) > 1048576
            || strlen($header) > 8192
        ) {
            throw new BadRequestHttpException(
                'Invalid webhook request.'
            );
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            $pair = explode('=', trim($part), 2);

            if (count($pair) !== 2) {
                continue;
            }

            [$key, $value] = $pair;

            if ($key === 't') {
                if (
                    $timestamp !== null
                    || !preg_match('/^[0-9]{1,12}$/D', $value)
                ) {
                    throw new BadRequestHttpException(
                        'Invalid webhook timestamp.'
                    );
                }

                $timestamp = (int) $value;
            }

            if (
                $key === 'v1'
                && preg_match('/^[a-f0-9]{64}$/D', $value)
            ) {
                $signatures[] = $value;
            }
        }

        $now ??= time();

        if (
            $timestamp === null
            || abs($now - $timestamp) > 300
            || $signatures === []
        ) {
            throw new BadRequestHttpException(
                'Expired or invalid webhook.'
            );
        }

        $expected = hash_hmac(
            'sha256',
            $timestamp . '.' . $payload,
            $secret
        );

        $valid = false;

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                $valid = true;
            }
        }

        if (!$valid) {
            throw new BadRequestHttpException(
                'Invalid webhook signature.'
            );
        }

        try {
            $event = json_decode(
                $payload,
                true,
                64,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            throw new BadRequestHttpException(
                'Invalid webhook payload.'
            );
        }

        if (
            !is_array($event)
            || !is_string($event['id'] ?? null)
            || !str_starts_with($event['id'], 'evt_')
            || strlen($event['id']) > 255
            || !is_string($event['type'] ?? null)
            || !is_bool($event['livemode'] ?? null)
            || !is_array($event['data']['object'] ?? null)
        ) {
            throw new BadRequestHttpException(
                'Invalid webhook event.'
            );
        }

        return $event;
    }
}