<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

final class DeploymentReadiness extends Command
{
    protected $signature = 'khadra:deployment-readiness {--strict : Fail when configuration blockers exist}';
    protected $description = 'Report closed-pilot production configuration blockers without exposing values or contacting external services';

    public function handle(): int
    {
        $blockers = self::blockers(fn (string $key) => Config::get($key));
        $this->line(json_encode([
            'configuration_ready' => $blockers === [],
            'blockers' => $blockers,
            'external_signoff_pending' => [
                'tls_and_document_root', 'database_grants_and_restore',
                'queue_and_scheduler', 'mail_and_media_scanner',
                'private_storage_restore', 'browser_uat',
                'scientific_content_review', 'stakeholder_approval',
            ],
            'production_release_approved' => false,
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        return $this->option('strict') && $blockers !== [] ? self::FAILURE : self::SUCCESS;
    }

    public static function blockers(callable $get): array
    {
        $checks = [];
        $require = static function (bool $ok, string $code) use (&$checks): void {
            if (!$ok) {
                $checks[] = $code;
            }
        };

        $require($get('app.env') === 'production', 'APP_ENV');
        $require($get('app.debug') === false, 'APP_DEBUG');
        $url = (string) $get('app.url');
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $origin = 'https://'.$host.(isset($parts['port']) ? ':'.$parts['port'] : '');
        $validOrigin = ($parts['scheme'] ?? null) === 'https'
            && $host !== '' && str_contains($host, '.')
            && !filter_var($host, FILTER_VALIDATE_IP)
            && !preg_match('/(?:^|\.)(?:localhost|local|test|invalid|example|example\.com|example\.net|example\.org)$/i', $host)
            && $url === $origin;
        $require($validOrigin, 'HTTPS_APP_ORIGIN');
        $require($validOrigin && $get('cors.allowed_origins') === [$origin]
            && $get('cors.allowed_origins_patterns') === []
            && $get('cors.supports_credentials') === true, 'CORS_ORIGIN');
        $require($validOrigin && $get('sanctum.stateful') === [substr($origin, 8)], 'SANCTUM_ORIGIN');

        $key = (string) $get('app.key');
        $decoded = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
        $require(is_string($decoded) && strlen($decoded) === 32 && trim($decoded) !== '', 'APP_KEY');
        $require($get('session.secure') === true && $get('session.http_only') === true
            && $get('session.encrypt') === true && in_array($get('session.same_site'), ['lax', 'strict'], true)
            && in_array($get('session.domain'), [null, ''], true)
            && $get('session.path') === '/', 'SESSION_COOKIE_POLICY');

        $driver = $get('database.default');
        $require(in_array($driver, ['mysql', 'mariadb'], true), 'DATABASE_DRIVER');
        $database = (string) $get("database.connections.{$driver}.database");
        $username = (string) $get("database.connections.{$driver}.username");
        $require($database !== '' && !preg_match('/testing|recovered|^mysql$|^information_schema$|^performance_schema$|^sys$/i', $database)
            && $username !== '' && !in_array(strtolower($username), ['root', 'admin'], true)
            && filled($get("database.connections.{$driver}.password"))
            && !$get("database.connections.{$driver}.url"), 'DATABASE_IDENTITY');
        $require(in_array($get('session.driver'), ['database', 'redis'], true), 'SESSION_PERSISTENCE');
        $require(in_array($get('cache.default'), ['database', 'redis'], true), 'CACHE_PERSISTENCE');
        $queue = $get('queue.default');
        $require(in_array($queue, ['database', 'redis'], true)
            && (int) $get("queue.connections.{$queue}.retry_after") > 60, 'QUEUE_PERSISTENCE_AND_TIMEOUT');
        $require($get('mail.default') === 'smtp' && filled($get('mail.mailers.smtp.host'))
            && filled($get('mail.from.address')), 'MAIL_CONFIGURATION');
        $require($get('filesystems.default') === 'local' && $get('filesystems.disks.local.driver') === 'local', 'PRIVATE_STORAGE_DRIVER');
        $require(filled($get('media.clamav_binary')), 'MEDIA_SCANNER_CONFIGURATION');

        $disabledFlags = [
            'khadra-payments.sandbox.enabled', 'khadra-payments.stripe.enabled',
            'khadra-payments.orange_money.enabled', 'khadra-payments.cliq.enabled',
            'khadra-payments.bank_transfer.enabled', 'khadra-payments.wallet.enabled',
            'khadra-wallet.sandbox_enabled', 'khadra-wallet.live_enabled',
            'marketplace.sandbox_payments.enabled', 'payment_gateways.live_enabled',
            'khadra-ai.enabled', 'khadra-ai.images_enabled',
        ];
        foreach ($disabledFlags as $flag) {
            $require($get($flag) === false, 'CLOSED_PILOT:'.$flag);
        }
        $require($get('khadra-ai.provider') === 'disabled', 'CLOSED_PILOT:ai_provider');

        return $checks;
    }
}
