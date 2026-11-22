<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    // Menampilkan kutipan bawaan Laravel melalui output command Artisan.
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
