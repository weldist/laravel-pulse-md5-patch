<?php

declare(strict_types=1);

namespace Weldist\Laravel\Pulse\Md5Patch\Tests\Feature;

use ReflectionMethod;
use Weldist\Laravel\Pulse\Md5Patch\Storage\PulseDatabaseStorage;
use Weldist\Laravel\Pulse\Md5Patch\Tests\TestCase;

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
