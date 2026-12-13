<?php

require __DIR__.'/xkar-admin-profile.php';

require __DIR__.'/xkar-login-routes.php';

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

require __DIR__.'/xkar-home.php';

require __DIR__.'/xkar-cms.php';

\Illuminate\Support\Facades\Route::get('/dashboard', function () {
    /* XKAR user dashboard gate */
    if (\App\Support\XkarUserDashboard::isAdmin(auth()->user())) {
        return redirect(\App\Support\XkarUserDashboard::accountUrl());
    }
    if (!\App\Support\XkarUserDashboard::enabled()) {
        return redirect(\App\Support\XkarUserDashboard::memberFallback());
    }
    return response()->view('xkar-cms.website-dashboard')->header('Cache-Control', 'private, no-store');
})
    ->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/xkar-user-workspace.php';

require __DIR__.'/xkar-admin-users.php';

\Illuminate\Support\Facades\Route::get('/account/login-session', static function () {
    return response()->json([
        'token' => csrf_token(),
        'authenticated' => auth()->check(),
        'redirect' => auth()->check() ? \App\Support\XkarUserDashboard::accountUrl() : null,
    ])
        ->header('Cache-Control', 'private, no-store, max-age=0');
})->middleware('throttle:60,1')->name('xkar.account.login-session');
