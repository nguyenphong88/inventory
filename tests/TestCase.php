<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        if (is_file(__DIR__.'/../bootstrap/cache/config.php')) {
            throw new RuntimeException('Tests cannot run while Laravel configuration is cached.');
        }

        $environment = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? getenv('APP_ENV');
        $database = (string) ($_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? getenv('DB_DATABASE'));

        if ($environment !== 'testing') {
            throw new RuntimeException('APP_ENV must be testing.');
        }

        if ($database === '' || ! str_ends_with($database, '_testing')) {
            throw new RuntimeException('Tests may only use a database ending in _testing.');
        }

        return parent::createApplication();
    }
}
