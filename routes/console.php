<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// DITAMBAHKAN TAHAP 10: Jadwalkan pemeriksaan pengingat pemilik setiap hari pukul 07:00 WIB
\Illuminate\Support\Facades\Schedule::command('kos:pengingat')->dailyAt('07:00')->timezone('Asia/Jakarta');