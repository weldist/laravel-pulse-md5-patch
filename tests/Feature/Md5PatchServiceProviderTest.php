<?php

declare(strict_types=1);

namespace Weldist\Laravel\Pulse\Md5Patch\Tests\Feature;

use Laravel\Pulse\Contracts\Storage;
use Weldist\Laravel\Pulse\Md5Patch\Storage\PulseDatabaseStorage;
use Weldist\Laravel\Pulse\Md5Patch\Tests\TestCase;

class Md5PatchServiceProviderTest extends TestCase
{
    public function test_it_binds_pulse_database_storage_to_the_storage_contract(): void
    {
        $this->assertInstanceOf(
            PulseDatabaseStorage::class,
            $this->app->make(Storage::class)
        );
    }
}
