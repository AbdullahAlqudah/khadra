<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

/**
 * Configuration-only provisioning report. Never makes provider requests, reads
 * business data, changes feature flags, or returns credentials.
 */
final class IntegrationReadiness extends Command
{
    protected $signature = 'khadra:integration-readiness {--strict : Fail on missing prerequisites or unsafe flags}';
    protected $description = 'Report AI, email and Stripe test provisioning prerequisites without exposing credentials';

    public function handle(): int
    {
        $report = self::report(fn (string $key) => Config::get($key));
        $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        return $this->option('strict') && !$report['configuration_prerequisites_met']
            ? self::FAILURE : self::SUCCESS;
    }

    private static function provided(mixed $value): bool
    {
        return is_string($value) && trim($value) !== ''
            && !preg_match('/(?:change.?me|replace.?me|your[_ -]|placeholder|example|^<|^\[)/i', trim($value));
    }

    private static function model(mixed $value): bool
    {
        return self::provided($value) && preg_match('/\A[A-Za-z0-9][A-Za-z0-9._:-]{0,99}\z/D', $value) === 1;
    }

    public static function report(callable $get): array
    {
        $secret = $get('khadra-payments.stripe.secret');
        $webhook = $get('khadra-payments.stripe.webhook_secret');
        $stripeTest = self::provided($secret) && preg_match('/\Ask_test_[A-Za-z0-9_]+\z/D', $secret) === 1;
        $stripeWebhook = self::provided($webhook) && preg_match('/\Awhsec_[A-Za-z0-9_]+\z/D', $webhook) === 1;

        $host = $get('mail.mailers.smtp.host');
        $port = (int) $get('mail.mailers.smtp.port');
        $scheme = $get('mail.mailers.smtp.scheme');
        $smtpAddress = is_string($host) && self::provided($host)
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            && str_contains($host, '.') && !filter_var($host, FILTER_VALIDATE_IP)
            && !preg_match('/(?:^|\.)(?:localhost|local|test|invalid|example)$/i', $host);

        // This is an intentionally conservative provisioning template for
        // authenticated SMTP over implicit TLS, not a transport connectivity test.
        $mail = [
            'smtp_selected' => $get('mail.default') === 'smtp',
            'smtp_host_present' => $smtpAddress,
            'implicit_tls_465' => $scheme === 'smtps' && $port === 465,
            'username_present' => self::provided($get('mail.mailers.smtp.username')),
            'password_present' => self::provided($get('mail.mailers.smtp.password')),
            'sender_present' => is_string($get('mail.from.address'))
                && filter_var($get('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false
                && self::provided($get('mail.from.address')),
            'no_smtp_url_override' => !filled($get('mail.mailers.smtp.url')),
        ];
        $openai = [
            'credential_present' => self::provided($get('khadra-ai.api_key')),
            'model_present' => self::model($get('khadra-ai.model')),
        ];
        $gemini = [
            'credential_present' => self::provided($get('khadra-ai.gemini_api_key')),
            'model_present' => self::model($get('khadra-ai.gemini_model'))
                && preg_match('/\A[A-Za-z0-9._-]+\z/D', (string) $get('khadra-ai.gemini_model')) === 1,
        ];
        $stripe = [
            'test_secret_present' => $stripeTest,
            'webhook_secret_present' => $stripeWebhook,
            'live_or_unrecognized_secret_rejected' => !filled($secret) || $stripeTest,
        ];
        $unsafe = [];
        foreach ([
            'khadra-ai.enabled', 'khadra-ai.images_enabled',
            'khadra-payments.sandbox.enabled', 'khadra-payments.stripe.enabled',
            'khadra-payments.orange_money.enabled', 'khadra-payments.cliq.enabled',
            'khadra-payments.bank_transfer.enabled', 'khadra-payments.wallet.enabled',
            'khadra-wallet.live_enabled', 'khadra-wallet.sandbox_enabled',
            'marketplace.sandbox_payments.enabled', 'payment_gateways.live_enabled',
        ] as $flag) {
            if ($get($flag) !== false) {
                $unsafe[] = $flag;
            }
        }
        if ($get('khadra-ai.provider') !== 'disabled') {
            $unsafe[] = 'khadra-ai.provider';
        }
        if (!$stripe['live_or_unrecognized_secret_rejected']) {
            $unsafe[] = 'stripe_test_key_only';
        }

        $checks = ['openai' => $openai, 'gemini' => $gemini, 'smtp' => $mail, 'stripe_test' => $stripe];
        $pending = [];
        foreach ($checks as $service => $requirements) {
            foreach ($requirements as $name => $met) {
                if (!$met) {
                    $pending[] = $service.'.'.$name;
                }
            }
        }

        return [
            'configuration_prerequisites_met' => $pending === [] && $unsafe === [],
            'closed_pilot_flags_preserved' => $unsafe === [],
            'checks' => $checks,
            'missing_or_invalid' => $pending,
            'unsafe_flags' => $unsafe,
            'active_provider_verified' => false,
            'external_checks_pending' => [
                'openai_chat_and_vision', 'gemini_chat_and_vision', 'smtp_delivery_and_user_link',
                'stripe_test_checkout_webhook_and_refund', 'approved_merchant_onboarding',
                'live_financial_posting_approval',
            ],
            'production_release_approved' => false,
        ];
    }
}
