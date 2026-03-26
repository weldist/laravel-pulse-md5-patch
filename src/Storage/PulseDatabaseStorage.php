<?php

declare(strict_types=1);

namespace Weldist\Laravel\Pulse\OracleDriver\Storage;

use Laravel\Pulse\Storage\DatabaseStorage;

/**
 * Oracle Cloud Infrastructure (OCI) MySQL does not support md5() inside
 * generated column expressions. This storage forces key_hash to always be
 * computed in PHP via md5() instead of relying on a DB generated column.
 */
class PulseDatabaseStorage extends DatabaseStorage
{
    protected function requiresManualKeyHash(): bool
    {
        return true;
    }
}
