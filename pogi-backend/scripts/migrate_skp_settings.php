<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$migration = require __DIR__ . '/../database/migrations/2026_11_30_000001_create_skp_regulation_settings_table.php';
$migration->up();

echo "Migration executed successfully!\n";
$row = Illuminate\Support\Facades\DB::table('skp_regulation_settings')->first();
print_r($row);
