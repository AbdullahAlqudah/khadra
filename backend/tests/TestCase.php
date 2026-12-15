<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get(
            'database.default'
        );

        $database = $app['config']->get(
            "database.connections.{$connection}.database"
        );

        if (
            !$app->environment('testing')
            || $connection !== 'mysql'
            || $database !== 'khadra_testing_20261214_152927'
        ) {
            throw new RuntimeException(
                'Unsafe testing environment. '
                . 'KHADRA tests must use khadra_testing_20261214_152927.'
            );
        }

        return $app;
    }
}