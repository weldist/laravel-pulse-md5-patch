<?php

declare(strict_types=1);

namespace Weldist\Laravel\Pulse\OracleDriver\Tests\Feature;

use ReflectionMethod;
use Weldist\Laravel\Pulse\OracleDriver\Storage\PulseDatabaseStorage;
use Weldist\Laravel\Pulse\OracleDriver\Tests\TestCase;

class PulseDatabaseStorageTest extends TestCase
{
    public function test_it_requires_manual_key_hash(): void
    {
        $storage = $this->app->make(PulseDatabaseStorage::class);

        $method = new ReflectionMethod($storage, 'requiresManualKeyHash');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($storage));
    }
}
