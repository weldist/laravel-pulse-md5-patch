<?php

declare(strict_types=1);

namespace Weldist\Laravel\Pulse\Md5Patch\Storage;

use Laravel\Pulse\Storage\DatabaseStorage;

/**
 * Some MySQL servers have no usable MD5() SQL function — MySQL 9.6+ removed it
 * from the server core (it now lives in the optional Legacy Hashing component),
 * and several managed MySQL services additionally forbid md5() inside generated
 * column expressions. This storage forces key_hash to always be computed in PHP
 * via md5() instead of relying on a DB generated column.
 */
class PulseDatabaseStorage extends DatabaseStorage
{
    protected function requiresManualKeyHash(): bool
    {
        return true;
    }
}
