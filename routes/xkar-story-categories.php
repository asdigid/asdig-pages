<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::middleware('auth')->prefix('admin/stories/categories')->group(function () use ($authorize) {
    Route::get('/', function (Request $request) use ($authorize) {
        $authorize($request);
        $categories = DB::table('xkar_story_categories')->orderBy('name')->paginate(25);

        return view('xkar-cms.story-categories', compact('categories'));
    })->name('xkar.admin.story-categories');
    Route::post('/{id?}', function (Request $request, ?int $id = null) use ($authorize) {
        $authorize($request);
        $categories = DB::table('xkar_story_categories');
        abort_if($id !== null && !(clone $categories)->where('id', $id)->exists(), 404);
        $unique = Rule::unique('xkar_story_categories', 'name');
        if ($id !== null) {
            $unique->ignore($id);
        }
        $data = $request->validate(['name' => ['required', 'string', 'max:100', $unique]]);
        if ($id === null) {
            $categories->insert($data);
        } else {
            $categories->where('id', $id)->update($data);
        }

        return redirect()->route('xkar.admin.story-categories')->with('saved', 'Category saved.');
    })->whereNumber('id')->name('xkar.admin.story-categories.save');
});
