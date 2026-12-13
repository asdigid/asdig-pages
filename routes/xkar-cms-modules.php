<?php

use App\Support\XkarAccess;
use App\Support\XkarModules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('settings/modules', function (Request $request) {
        abort_unless(XkarAccess::canSee($request->user()->id, 'settings'), 403);

        return view('xkar-cms.module-settings', ['enabledModules' => XkarModules::enabled()]);
    })->name('xkar.modules.settings');

    Route::post('settings/modules/{module}', function (Request $request, string $module) {
        abort_unless(XkarAccess::canSee($request->user()->id, 'settings'), 403);
        $data = $request->validate(['enabled' => 'required|boolean']);
        DB::table('xkar_cms_settings')->upsert([
            ['key' => 'module_'.$module, 'value' => $data['enabled'] ? '1' : '0'],
        ], ['key'], ['value']);

        return redirect()->route('xkar.modules.settings', [], 303)->with('saved',
            XkarModules::LABELS[$module].($data['enabled'] ? ' enabled.' : ' disabled.'));
    })->whereIn('module', array_keys(XkarModules::LABELS))->name('xkar.modules.update');

    Route::get('modules/{module}', function (Request $request, string $module) {
        abort_unless(XkarAccess::canSee($request->user()->id, 'settings'), 403);
        abort_unless(isset(XkarModules::enabled()[$module]), 404);

        if ($module === 'education') {
            return redirect()->route('xkar.education.inbox');
        }

        return redirect()->route('xkar.store.products');
    })->whereIn('module', array_keys(XkarModules::LABELS))->name('xkar.modules.workspace');
});

require __DIR__.'/xkar-cms-education.php';

require __DIR__.'/xkar-cms-store.php';
