<?php

use App\Infrastructure\BusinessDatabase\BusinessDatabaseHealthCheck;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('library:health', function (BusinessDatabaseHealthCheck $health) {
    $result = $health->report();
    $this->line(json_encode($result, JSON_THROW_ON_ERROR));

    return $result['available'] ? 0 : 1;
})->purpose('Check the isolated business connection without reading business records');
