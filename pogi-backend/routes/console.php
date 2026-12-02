<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Monthly Cutoff Snapshot setiap akhir bulan pukul 23:59 WIB (Keputusan Meeting Poin 7)
Schedule::command('pogi:monthly-cutoff')
    ->lastDayOfMonth('23:59')
    ->timezone('Asia/Jakarta');

// Pengingat otomatis H-7 & H-2 sebelum akhir bulan pukul 08:00 WIB
Schedule::command('pogi:wa-reminder --trigger=H-7')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->when(fn () => \Carbon\Carbon::now('Asia/Jakarta')->day === \Carbon\Carbon::now('Asia/Jakarta')->endOfMonth()->subDays(7)->day);

Schedule::command('pogi:wa-reminder --trigger=H-2')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->when(fn () => \Carbon\Carbon::now('Asia/Jakarta')->day === \Carbon\Carbon::now('Asia/Jakarta')->endOfMonth()->subDays(2)->day);

// RULES.md Bab 4: Worker pemroses antrean WA maksimal 15 pesan/menit
Schedule::command('pogi:wa-process-queue --limit=15')
    ->everyMinute()
    ->withoutOverlapping();
