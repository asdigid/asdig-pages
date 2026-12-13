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

\Illuminate\Support\Facades\Artisan::command('pages:setup-owner', function (): int {
    $validator = \Illuminate\Support\Facades\Validator::make([
        'name' => $this->ask('Name'),
        'email' => $this->ask('Email'),
        'password' => $this->secret('Password'),
        'password_confirmation' => $this->secret('Confirm password'),
    ], [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:254'],
        'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::min(12)],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    $input = $validator->validated();
    if (strlen($input['password']) > 72 || str_contains($input['password'], "\0")) {
        $this->error('Use a password of at most 72 bytes without null characters.');

        return 1;
    }

    $connection = \Illuminate\Support\Facades\DB::connection();
    if (!$connection->getSchemaBuilder()->hasTable('xkar_cms_owner_guard')) {
        $this->error('Run php artisan migrate --force first.');

        return 1;
    }

    try {
        $connection->transaction(fn () => \App\Installation\FirstOwner::create($connection, $input));
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    $this->info('First owner created. Sign in at /admin/login.');

    return 0;
})->purpose('Create the first ASDIG Pages administrator on a fresh database');
