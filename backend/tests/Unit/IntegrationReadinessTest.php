<?php

namespace Tests\Unit;

use App\Console\Commands\IntegrationReadiness;
use PHPUnit\Framework\TestCase;

final class IntegrationReadinessTest extends TestCase
{
    private function closed(): array
    {
        $values = ['khadra-ai.provider' => 'disabled'];
        foreach ([
            'khadra-ai.enabled', 'khadra-ai.images_enabled', 'khadra-payments.sandbox.enabled',
            'khadra-payments.stripe.enabled', 'khadra-payments.orange_money.enabled',
            'khadra-payments.cliq.enabled', 'khadra-payments.bank_transfer.enabled',
            'khadra-payments.wallet.enabled', 'khadra-wallet.live_enabled',
            'khadra-wallet.sandbox_enabled', 'marketplace.sandbox_payments.enabled', 'payment_gateways.live_enabled',
        ] as $flag) {
            $values[$flag] = false;
        }
        return $values;
    }

    private function provisioned(): array
    {
        return $this->closed() + [
            'khadra-ai.api_key' => 'test-openai-secret-12345',
            'khadra-ai.model' => 'vision-chat-model',
            'khadra-ai.gemini_api_key' => 'test-gemini-secret-67890',
            'khadra-ai.gemini_model' => 'gemini-model',
            'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.synthetic.dev',
            'mail.mailers.smtp.port' => 465, 'mail.mailers.smtp.scheme' => 'smtps',
            'mail.mailers.smtp.username' => 'mail-synthetic-account',
            'mail.mailers.smtp.password' => 'smtp-fixture-secret',
            'mail.from.address' => 'system@synthetic.dev',
            'khadra-payments.stripe.secret' => 'sk_test_syntheticKey123',
            'khadra-payments.stripe.webhook_secret' => 'whsec_syntheticKey123',
        ];
    }

    private function inspect(array $values): array
    {
        return IntegrationReadiness::report(static fn($key) => $values[$key] ?? null);
    }

    public function test_missing_credentials_are_pending_not_verified(): void
    {
        $report = $this->inspect($this->closed());
        self::assertFalse($report['configuration_prerequisites_met']);
        self::assertTrue($report['closed_pilot_flags_preserved']);
        self::assertContains('openai.credential_present', $report['missing_or_invalid']);
        self::assertContains('gemini.credential_present', $report['missing_or_invalid']);
        self::assertContains('smtp.password_present', $report['missing_or_invalid']);
        self::assertContains('stripe_test.test_secret_present', $report['missing_or_invalid']);
        self::assertFalse($report['active_provider_verified']);
    }

    public function test_provisioned_configuration_does_not_claim_live_verification_and_redacts_values(): void
    {
        $values = $this->provisioned();
        $report = $this->inspect($values);
        self::assertTrue($report['configuration_prerequisites_met']);
        self::assertSame([], $report['unsafe_flags']);
        self::assertFalse($report['active_provider_verified']);
        self::assertFalse($report['production_release_approved']);
        $encoded = json_encode($report, JSON_THROW_ON_ERROR);
        foreach (['khadra-ai.api_key', 'khadra-ai.gemini_api_key', 'mail.mailers.smtp.username',
            'mail.mailers.smtp.password', 'mail.from.address', 'khadra-payments.stripe.secret',
            'khadra-payments.stripe.webhook_secret'] as $key) {
            self::assertStringNotContainsString($values[$key], $encoded);
        }
    }

    public function test_live_key_flag_and_url_override_fail_closed(): void
    {
        $values = $this->provisioned();
        $values['khadra-payments.stripe.secret'] = 'sk_live_syntheticNeverUse';
        $values['khadra-ai.enabled'] = true;
        $values['khadra-wallet.live_enabled'] = true;
        $values['mail.mailers.smtp.url'] = 'smtps://synthetic:secret@smtp.synthetic.dev';
        $report = $this->inspect($values);
        self::assertFalse($report['configuration_prerequisites_met']);
        self::assertFalse($report['closed_pilot_flags_preserved']);
        self::assertContains('stripe_test_key_only', $report['unsafe_flags']);
        self::assertContains('khadra-wallet.live_enabled', $report['unsafe_flags']);
        self::assertContains('smtp.no_smtp_url_override', $report['missing_or_invalid']);
        self::assertStringNotContainsString('sk_live_syntheticNeverUse', json_encode($report));
    }

    public function test_invalid_models_and_unencrypted_smtp_are_not_ready(): void
    {
        $values = $this->provisioned();
        $values['khadra-ai.gemini_model'] = '../invalid';
        $values['mail.mailers.smtp.scheme'] = 'smtp';
        $values['mail.mailers.smtp.port'] = 25;
        $report = $this->inspect($values);
        self::assertContains('gemini.model_present', $report['missing_or_invalid']);
        self::assertContains('smtp.implicit_tls_465', $report['missing_or_invalid']);
    }
}
