<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');

        $config = $app['config']->get(
            "database.connections.{$connection}"
        );

        if (
            !$app->environment('testing')
            || $connection !== 'mysql'
            || ($config['database'] ?? null) !== 'khadra_testing_wamp_20261216_141205'
            || ($config['host'] ?? null) !== '127.0.0.1'
            || (string) ($config['port'] ?? '') !== '3307'
            || !empty($config['url'])
        ) {
            throw new RuntimeException(
                'Unsafe KHADRA testing environment.'
            );
        }

        $actual = $app['db']->connection()->selectOne(
            'SELECT DATABASE() AS db, @@port AS port'
        );

        if (
            $actual->db !== 'khadra_testing_wamp_20261216_141205'
            || (string) $actual->port !== '3307'
        ) {
            throw new RuntimeException(
                'Unsafe physical database connection.'
            );
        }

        return $app;
    }
}