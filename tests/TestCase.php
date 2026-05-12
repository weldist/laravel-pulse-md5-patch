<?php

declare(strict_types=1);

namespace Weldist\Laravel\Pulse\Md5Patch\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pulse\PulseServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Weldist\Laravel\Pulse\Md5Patch\Md5PatchServiceProvider;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * The schema and storage behaviour this package changes only matter on
     * MySQL, so the suite runs against a real MySQL server (see
     * docker-compose.yml). Connection details come from env, defaulting to a
     * local MySQL on 127.0.0.1.
     *
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'mysql');
        $app['config']->set('database.connections.mysql', [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'testing'),
            'username' => env('DB_USERNAME', 'testing'),
            'password' => env('DB_PASSWORD', 'testing'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ]);
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PulseServiceProvider::class,
            Md5PatchServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
