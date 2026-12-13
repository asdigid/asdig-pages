<?php

use App\Support\XkarAccess;
use App\Support\XkarLayoutDraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin/publishing/layout')->group(function () {
    Route::get('/', function (Request $request) {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $device = $request->validate(['device' => 'nullable|in:desktop,mobile'])['device'] ?? 'desktop';
        $state = XkarLayoutDraft::saved();
        $version = XkarLayoutDraft::version($state);

        return response()->view('xkar-cms.layout-preview', compact('device', 'state', 'version'))
            ->header('Cache-Control', 'private, no-store');
    })->name('xkar.layout.preview');

    Route::get('frame', function (Request $request) {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $state = XkarLayoutDraft::saved();
        $version = $request->validate(['version' => 'required|string|size:64'])['version'];
        abort_unless(hash_equals(XkarLayoutDraft::version($state), $version), 409,
            'The draft changed. Reload the preview to see the current draft.');
        $request->attributes->set('xkar.layout.preview', $state['draft'] ?? []);

        return response()->view('xkar-home')->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow')->header('X-Frame-Options', 'SAMEORIGIN');
    })->name('xkar.layout.frame');

    Route::post('/', function (Request $request) {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $data = $request->validate(['action' => 'required|in:apply,restore', 'version' => 'required|string|size:64']);
        XkarLayoutDraft::promote($data['action'], $data['version']);

        return redirect()->route('xkar.layout.preview')->with('saved',
            $data['action'] === 'apply' ? 'Website layout published.' : 'Previous website layout restored.');
    })->name('xkar.layout.promote');
});
