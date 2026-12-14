<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Memoizes Schema::hasColumn() per request and caches across requests in production
 * to avoid repeated information_schema round-trips on remote/serverless DBs.
 */
class SchemaColumnCache
{
    /** @var array<string, bool> */
    private static array $memo = [];

    public static function has(string $table, string $column): bool
    {
        $key = "{$table}.{$column}";
        if (array_key_exists($key, self::$memo)) {
            return self::$memo[$key];
        }

        if (app()->environment('testing')) {
            return self::$memo[$key] = Schema::hasColumn($table, $column);
        }

        try {
            $exists = (bool) Cache::remember("pogi.schema.col.{$key}", 3600, function () use ($table, $column) {
                return Schema::hasColumn($table, $column);
            });
            return self::$memo[$key] = $exists;
        } catch (\Throwable $e) {
            return self::$memo[$key] = Schema::hasColumn($table, $column);
        }
    }

    public static function flushMemo(): void
    {
        self::$memo = [];
    }
}
