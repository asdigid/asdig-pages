<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('xkar:publish-due', function () {
    try {
        $count = \App\Support\XkarWorkflow::publishDue();
        $count += \App\Support\XkarLiveUpdates::publishDue();
    } catch (Throwable $error) {
        \App\Support\XkarEditorialActivity::schedulerResult(false);
        throw $error;
    }
    \App\Support\XkarEditorialActivity::schedulerResult(true, $count);
    $this->info("Published {$count} scheduled entries.");
})->purpose('Publish due CMS drafts');

\Illuminate\Support\Facades\Schedule::command('xkar:publish-due')->everyMinute();
