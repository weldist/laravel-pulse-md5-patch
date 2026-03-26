<?php

declare(strict_types=1);

namespace Weldist\Laravel\Pulse\OracleDriver\Tests\Feature;

use Laravel\Pulse\Contracts\Storage;
use Weldist\Laravel\Pulse\OracleDriver\Storage\PulseDatabaseStorage;
use Weldist\Laravel\Pulse\OracleDriver\Tests\TestCase;

class OracleDriverServiceProviderTest extends TestCase
{
    public function test_it_binds_pulse_database_storage_to_the_storage_contract(): void
    {
        $this->assertInstanceOf(
            PulseDatabaseStorage::class,
            $this->app->make(Storage::class)
        );
    }
}
