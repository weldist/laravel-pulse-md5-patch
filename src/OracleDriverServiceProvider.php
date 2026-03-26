<?php

declare(strict_types=1);

namespace Weldist\Laravel\Pulse\OracleDriver;

use Illuminate\Support\ServiceProvider;
use Laravel\Pulse\Contracts\Storage;
use Weldist\Laravel\Pulse\OracleDriver\Storage\PulseDatabaseStorage;

class OracleDriverServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Override Pulse's default DatabaseStorage binding.
        // Runs in boot() so it always fires after PulseServiceProvider::register().
        $this->app->bind(Storage::class, PulseDatabaseStorage::class);

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'pulse-oracle-driver-migrations');
    }
}
