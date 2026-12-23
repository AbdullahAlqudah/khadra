<?php

namespace Tests\Unit;

use App\Console\Commands\DeploymentReadiness;
use Tests\TestCase;

final class DeploymentReadinessTest extends TestCase
{
    private function closedPilotConfig(): array
    {
        $settings = [
            'app.env' => 'production', 'app.debug' => false,
            'app.url' => 'https://khadra-release.example.dev',
            'app.key' => 'base64:'.base64_encode(str_repeat('x', 32)),
            'cors.allowed_origins' => ['https://khadra-release.example.dev'],
            'cors.allowed_origins_patterns' => [], 'cors.supports_credentials' => true,
            'sanctum.stateful' => ['khadra-release.example.dev'],
            'session.secure' => true, 'session.http_only' => true,
            'session.encrypt' => true, 'session.same_site' => 'lax',
            'session.domain' => null, 'session.path' => '/',
            'database.default' => 'mysql', 'database.connections.mysql.database' => 'khadra_production',
            'database.connections.mysql.username' => 'khadra_app',
            'database.connections.mysql.password' => 'synthetic-test-password',
            'session.driver' => 'database', 'cache.default' => 'database',
            'queue.default' => 'database', 'queue.connections.database.retry_after' => 120,
            'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.dev',
            'mail.from.address' => 'info@example.dev',
            'filesystems.default' => 'local', 'filesystems.disks.local.driver' => 'local',
            'media.clamav_binary' => '/usr/bin/clamscan', 'khadra-ai.provider' => 'disabled',
        ];
        foreach ([
            'khadra-payments.sandbox.enabled', 'khadra-payments.stripe.enabled',
            'khadra-payments.orange_money.enabled', 'khadra-payments.cliq.enabled',
            'khadra-payments.bank_transfer.enabled', 'khadra-payments.wallet.enabled',
            'khadra-wallet.sandbox_enabled', 'khadra-wallet.live_enabled',
            'marketplace.sandbox_payments.enabled', 'payment_gateways.live_enabled',
            'khadra-ai.enabled', 'khadra-ai.images_enabled',
        ] as $flag) {
            $settings[$flag] = false;
        }
        return $settings;
    }

    public function test_closed_pilot_configuration_has_no_configuration_blockers(): void
    {
        $settings = $this->closedPilotConfig();
        $this->assertSame([], DeploymentReadiness::blockers(fn ($key) => $settings[$key] ?? null));
    }

    public function test_unsafe_configuration_fails_closed_without_disclosing_values(): void
    {
        $settings = $this->closedPilotConfig();
        $settings['app.debug'] = true;
        $settings['app.url'] = 'http://localhost:8000';
        $settings['app.key'] = 'base64:invalid-test-key';
        $settings['database.connections.mysql.username'] = 'root';
        $settings['queue.connections.database.retry_after'] = 60;
        $settings['khadra-ai.enabled'] = true;
        $settings['khadra-payments.stripe.enabled'] = true;
        $result = DeploymentReadiness::blockers(fn ($key) => $settings[$key] ?? null);
        foreach (['APP_DEBUG', 'HTTPS_APP_ORIGIN', 'CORS_ORIGIN', 'SANCTUM_ORIGIN', 'APP_KEY',
            'DATABASE_IDENTITY', 'QUEUE_PERSISTENCE_AND_TIMEOUT', 'CLOSED_PILOT:khadra-ai.enabled',
            'CLOSED_PILOT:khadra-payments.stripe.enabled'] as $blocker) {
            $this->assertContains($blocker, $result);
        }
        $this->assertStringNotContainsString('base64:invalid-test-key', json_encode($result));
    }

    public function test_command_reports_and_strict_fails_in_testing_environment(): void
    {
        $this->artisan('khadra:deployment-readiness')->assertExitCode(0);
        $this->artisan('khadra:deployment-readiness', ['--strict' => true])->assertExitCode(1);
    }
}
