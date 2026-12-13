<?php

use App\Http\Controllers\SetupController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectToSetup;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // The wizard is available before database-backed sessions exist.
            Route::get('/setup', [SetupController::class, 'show'])->name('setup.show');
            Route::post('/setup', [SetupController::class, 'install'])->name('setup.install');
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trimStrings(except: ['db_password']);
        $middleware->web(prepend: [RedirectToSetup::class], append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
