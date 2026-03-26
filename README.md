# weldist/laravel-pulse-oracle-driver

[![Tests](https://github.com/weldist/laravel-pulse-oracle-driver/actions/workflows/tests.yml/badge.svg)](https://github.com/weldist/laravel-pulse-oracle-driver/actions/workflows/tests.yml)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-blue)](https://www.php.net)
[![Laravel Pulse](https://img.shields.io/badge/Pulse-1.x-purple)](https://pulse.laravel.com)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE.md)

A compatibility layer that makes [Laravel Pulse](https://pulse.laravel.com) run on **Oracle Cloud Infrastructure (OCI) MySQL**.

> A [weld.ist](https://weld.ist) project.
>
> Unofficial. Not affiliated with Laravel.

## The Problem

Laravel Pulse's default migration defines the `key_hash` column on every `pulse_*` table as a **generated** column:

```php
$table->char('key_hash', 16)->storedAs('unhex(md5(`key`))');
```

OCI MySQL (HeatWave / MySQL Database Service) rejects this at migration time:

```
ERROR 3758 (HY000): Expression of generated column 'key_hash' contains a disallowed function: md5.
```

`md5()` — like a handful of other non-deterministic / restricted functions — is not allowed inside generated column expressions on OCI MySQL. The default migration therefore never runs, and even if you hand-patch the schema, Pulse's `DatabaseStorage` keeps assuming the database computes the hash for it.

- **Migration fails outright:** `php artisan migrate` dies on the first `pulse_*` table.
- **Storage layer assumes a generated column:** `DatabaseStorage` only writes `key`, expecting the DB to derive `key_hash`. Drop the generated-column expression and the hash is silently `NULL` → unique constraints and upserts break.
- **Patching by hand is brittle:** every Pulse upgrade re-publishes the original migration and you re-fight the same error.

## The Solution

This package swaps both halves of the assumption:

- **Migration** — ships a replacement for Pulse's default in which `key_hash` is a plain, non-generated column (`char(32)` on MySQL/MariaDB, `uuid` on PostgreSQL, `string` on SQLite).
- **Storage** — binds a `PulseDatabaseStorage` that extends Pulse's `DatabaseStorage` and only flips one switch: `requiresManualKeyHash()` returns `true`, so the `md5()` of `key` is computed in PHP and written alongside it.

```
Pulse default:   INSERT (key)            → DB derives key_hash via unhex(md5(key))   ✗ on OCI
This package:    INSERT (key, key_hash)  → key_hash = md5(key) computed in PHP       ✓
```

Nothing else in Pulse changes — dashboards, recorders, aggregation, trimming all behave exactly as before.

## Requirements

- PHP `^8.1`
- `laravel/pulse ^1.0`

## Installation

```bash
composer require weldist/laravel-pulse-oracle-driver
```

The service provider is auto-discovered — no manual registration.

## Setup

Publish this package's migration and run it **instead of** Pulse's own:

```bash
php artisan vendor:publish --tag=pulse-oracle-driver-migrations
php artisan migrate
```

> **Do not** publish or run `php artisan vendor:publish --tag=pulse-migrations`. The two migrations create the same tables and cannot coexist. If you previously ran Pulse's migration, drop the `pulse_values`, `pulse_entries`, and `pulse_aggregates` tables before migrating this one.

That's it.

## How It Works

| | Default Pulse | This package |
|---|---|---|
| `key_hash` column (MySQL/MariaDB) | `char(16) charset binary` — generated via `unhex(md5(key))` | `char(32)` — populated by PHP `md5()` |
| `key_hash` column (PostgreSQL) | `uuid` — generated via `md5("key")::uuid` | `uuid` — `md5("key")::uuid` (unchanged) |
| `key_hash` column (SQLite) | `string` | `string` |
| Storage class | `DatabaseStorage` | `PulseDatabaseStorage` (extends `DatabaseStorage`) |
| `key_hash` source | database expression | PHP `md5()` (`requiresManualKeyHash() === true`) |
| Storage binding | `PulseServiceProvider::register()` | overridden in `boot()`, always wins |

### Why bind in `boot()` instead of `register()`?

`PulseServiceProvider` binds `Storage::class → DatabaseStorage::class` inside its `register()` method. Re-binding in `boot()` — which always runs after every provider's `register()` — guarantees the override takes effect regardless of provider load order.

### Why a plain `char(32)` instead of fixing the generated expression?

OCI MySQL forbids `md5()` in generated column expressions, full stop — there is no expression variant that works. Storing the 32-char hex output of PHP's `md5()` directly side-steps database-level computation entirely. (`char(16) BINARY` would also work for raw bytes, but `char(32)` keeps the value human-readable and matches what `requiresManualKeyHash()` emits.)

### Minimal override

`PulseDatabaseStorage` overrides exactly one method — `requiresManualKeyHash()`. Every other line of Pulse's storage logic is inherited untouched, so upgrades to `laravel/pulse` carry over with no extra work.

## Testing

The suite runs against a **real MySQL** server — the bug this package fixes only exists on MySQL, so SQLite would prove nothing. `docker compose` brings up a `mysql:8.4` container alongside the PHP container automatically; you don't need a local MySQL.

```bash
# Build first (once per PHP version)
DOCKER_BUILDKIT=0 docker compose --profile php81 build

# Run tests (each profile starts its own MySQL)
docker compose --profile php81 up --abort-on-container-exit --exit-code-from php81   # PHP 8.1
docker compose --profile php82 up --abort-on-container-exit --exit-code-from php82   # PHP 8.2
docker compose --profile php83 up --abort-on-container-exit --exit-code-from php83   # PHP 8.3
docker compose --profile php84 up --abort-on-container-exit --exit-code-from php84   # PHP 8.4
docker compose --profile php85 up --abort-on-container-exit --exit-code-from php85   # PHP 8.5

# Run a single test class or method
docker compose --profile php81 run --rm php81 vendor/bin/phpunit --filter PulseStorageMysqlTest
docker compose --profile php81 run --rm php81 vendor/bin/phpunit --filter test_value_is_persisted_with_php_computed_key_hash
```

Running `vendor/bin/phpunit` directly (outside Docker) works too — point it at a MySQL instance via `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (defaults: `127.0.0.1:3306`, db/user/pass all `testing`).

CI runs PHP 8.1–8.5 via `.github/workflows/tests.yml`.

## License

This package is open-sourced software licensed under the [MIT license](https://opensource.org/license/MIT).
