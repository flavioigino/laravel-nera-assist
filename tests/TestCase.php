<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['db']->connection();
        if (!$app->environment('testing') || $connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== 'assistente_testing') {
            throw new RuntimeException('Testes bloqueados: utilize exclusivamente o banco MySQL assistente_testing. Limpe o cache de configuracao.');
        }
        return $app;
    }
}
