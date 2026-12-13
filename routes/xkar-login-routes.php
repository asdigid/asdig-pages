<?php

use App\Http\Requests\Auth\LoginRequest;
use App\Providers\XkarLoginServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('admin/login', static function (Request $request) {
    if ($request->user() === null) {
        return response()->view('xkar-cms.admin-login');
    }

    return XkarLoginServiceProvider::isCmsAdmin($request->user())
        ? redirect()->route('xkar.admin.dashboard')
        : response()->view('xkar-cms.admin-login', ['forbidden' => true, 'signedIn' => true], 403);
})->name('xkar.admin.login');

Route::post('admin/login', static function (LoginRequest $request) {
    if ($request->user() !== null) {
        return redirect()->route('xkar.admin.login');
    }

    $request->authenticate();

    if (!XkarLoginServiceProvider::isCmsAdmin($request->user())) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->view('xkar-cms.admin-login', ['forbidden' => true], 403);
    }

    $request->session()->regenerate();
    $request->session()->forget('url.intended');

    return redirect()->route('xkar.admin.dashboard');
})->name('xkar.admin.login.store');
