<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/dashboard', function (Request $request) {
    if (\App\Support\XkarUserDashboard::isAdmin(auth()->user())) {
        return redirect(\App\Support\XkarUserDashboard::accountUrl());
    }
    if (!\App\Support\XkarUserDashboard::enabled()) {
        return redirect(\App\Support\XkarUserDashboard::memberFallback());
    }
    return response()->view('xkar-cms.website-dashboard')->header('Cache-Control', 'private, no-store');
})->middleware(['auth', 'verified'])->name('dashboard');
