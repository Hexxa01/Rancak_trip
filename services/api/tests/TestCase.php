<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['db']->connection();
        if (! $app->environment('testing') || $connection->getDriverName() !== 'pgsql'
            || $connection->getDatabaseName() !== 'rancak_trip_test'
            || $connection->selectOne('select current_database() as name')->name !== 'rancak_trip_test') {
            throw new \RuntimeException('Pengujian hanya boleh berjalan pada database rancak_trip_test dengan APP_ENV=testing.');
        }

        return $app;
    }
}
