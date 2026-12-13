<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::post('/admin/dashboard/quick-draft', function (Request $request) use ($authorize) {
    $authorize($request);
    $data = $request->validate([
        'title' => 'required|string|max:160',
        'body' => 'required|string|max:30000',
    ]);
    $base = rtrim(substr(Str::slug($data['title']), 0, 100), '-') ?: 'story';
    $slug = $base;
    $stories = DB::table('xkar_cms_entries')->where('kind', 'stories');
    if ($stories->where('slug', $slug)->exists()) {
        $slug = $base.'-'.strtolower(Str::random(12));
    }

    try {
        $id = DB::table('xkar_cms_entries')->insertGetId($data + [
            'kind' => 'stories', 'slug' => $slug, 'published' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
        return back()->withInput()->withErrors(['title' => 'A story with this permalink was created at the same time. Please save again.']);
    }

    return redirect('/admin/stories/'.$id)->with('saved', 'Story draft saved.');
})->middleware('auth')->name('xkar.admin.quick-draft');
