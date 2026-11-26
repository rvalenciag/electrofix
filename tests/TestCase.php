<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $database = $app['db']->connection();

        if (! $app->environment('testing')
            || $database->getDriverName() !== 'pgsql'
            || $database->getDatabaseName() !== 'electrofix_test') {
            throw new RuntimeException('Configuración de pruebas inesperada; ejecución cancelada.');
        }

        $identity = $database->selectOne(
            'SELECT current_database() AS database, current_user AS username, '
            .'inet_server_addr()::text AS server, inet_server_port() AS port'
        );

        if ($identity->database !== 'electrofix_test'
            || $identity->username !== 'electrofix'
            || $identity->server !== '127.0.0.1/32'
            || $identity->port !== 5432) {
            throw new RuntimeException('Conexión de pruebas inesperada; ejecución cancelada.');
        }

        return $app;
    }
}
