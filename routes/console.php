<?php

use Illuminate\\Support\\Facades\\Artisan;

Artisan::command('robot:status', function () {
    $this->info('Robot Lambe Kumis is ready.');
})->purpose('Check Robot Lambe Kumis application status.');
