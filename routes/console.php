<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

// Example console command kept from Laravel scaffold for CLI sanity checks.
Artisan::command('inspire', function () {
    // Prints a random quote to verify artisan command wiring is functioning.
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
