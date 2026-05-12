<?php

declare(strict_types=1);

namespace Weldist\Laravel\Pulse\Md5Patch\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Contracts\Storage;
use Laravel\Pulse\Entry;
use Laravel\Pulse\Value;
use Weldist\Laravel\Pulse\Md5Patch\Tests\TestCase;

class PulseStorageMysqlTest extends TestCase
{
    public function test_migration_creates_a_plain_non_generated_key_hash_column(): void
    {
        foreach (['pulse_values', 'pulse_entries', 'pulse_aggregates'] as $table) {
            $column = DB::selectOne(
                'select lower(column_type) as column_type, upper(extra) as extra
                   from information_schema.columns
                  where table_schema = database() and table_name = ? and column_name = ?',
                [$table, 'key_hash']
            );

            $this->assertNotNull($column, "key_hash column missing on {$table}");
            $this->assertSame('char(32)', $column->column_type, "{$table}.key_hash should be char(32)");
            $this->assertStringNotContainsString(
                'GENERATED',
                (string) $column->extra,
                "{$table}.key_hash must not be a generated column (it must not depend on a server-side md5())"
            );
        }
    }

    public function test_value_is_persisted_with_php_computed_key_hash(): void
    {
        $storage = $this->app->make(Storage::class);

        $storage->store(collect([
            new Value(
                timestamp: now()->timestamp,
                type: 'system',
                key: 'host-01',
                value: '{"cpu":42}',
            ),
        ]));

        $row = DB::table('pulse_values')->where('type', 'system')->first();

        $this->assertNotNull($row);
        $this->assertSame('host-01', $row->key);
        $this->assertSame(md5('host-01'), $row->key_hash);
    }

    public function test_entry_is_persisted_with_php_computed_key_hash(): void
    {
        $storage = $this->app->make(Storage::class);

        $storage->store(collect([
            (new Entry(
                timestamp: now()->timestamp,
                type: 'slow_query',
                key: 'select * from users',
                value: 1234,
            ))->count(),
        ]));

        $row = DB::table('pulse_entries')->where('type', 'slow_query')->first();

        $this->assertNotNull($row);
        $this->assertSame('select * from users', $row->key);
        $this->assertSame(md5('select * from users'), $row->key_hash);

        // The count() aggregation must have written an aggregate row too,
        // with the same PHP-computed hash on its key_hash column.
        $aggregate = DB::table('pulse_aggregates')
            ->where('type', 'slow_query')
            ->where('aggregate', 'count')
            ->first();

        $this->assertNotNull($aggregate);
        $this->assertSame(md5('select * from users'), $aggregate->key_hash);
    }
}
