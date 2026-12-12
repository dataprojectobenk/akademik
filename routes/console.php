<?php

use App\Models\PersonalAccessToken;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hapus otomatis token API yang kadaluarsa (> 1 hari) atau tidak digunakan selama >= 1 hari
Schedule::command('model:prune', [
    '--model' => [PersonalAccessToken::class],
])->hourly();
