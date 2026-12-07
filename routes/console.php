<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('clinic:about', function () {
    $this->info('Dental Clinic REST API');
})->purpose('Display the clinic API name.');
