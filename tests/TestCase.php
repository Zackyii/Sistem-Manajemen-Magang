<?php

namespace Tests;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $forced = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'SESSION_DRIVER' => 'array',
            'CACHE_STORE' => 'array',
            'QUEUE_CONNECTION' => 'sync',
        ];

        foreach ($forced as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        return parent::createApplication();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $connection = config('database.default');
        $dbName = (string) config("database.connections.{$connection}.database");
        if ($connection !== 'sqlite' && ! str_ends_with($dbName, '_test')) {
            throw new \RuntimeException(
                "Unsafe test database detected: [{$connection}:{$dbName}]. Tests must run against SQLite :memory: or a *_test database."
            );
        }

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }
}
