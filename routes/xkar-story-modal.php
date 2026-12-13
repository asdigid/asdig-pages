<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::post('/admin/stories/new-draft', function (Request $request) use ($authorize) {
    $authorize($request);
    $data = $request->validateWithBag('storyModal', [
        'title' => 'required|string|max:160',
        'summary' => 'nullable|string|max:500',
        'body' => 'required|string|max:30000',
        'story_tags' => 'nullable|string|max:500',
        'story_category_id' => 'nullable|integer|exists:xkar_story_categories,id',
    ]);
    $base = rtrim(substr(Str::slug($data['title']), 0, 100), '-') ?: 'story';
    $slug = DB::table('xkar_cms_entries')->where('kind', 'stories')->where('slug', $base)->exists()
        ? $base.'-'.strtolower(Str::random(12)) : $base;
    try {
        $id = DB::table('xkar_cms_entries')->insertGetId($data + [
            'kind' => 'stories', 'slug' => $slug, 'body_format' => 'plain',
            'published' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
    } catch (\Illuminate\Database\UniqueConstraintViolationException $error) {
        return back(303)->withErrors(['title' => 'That permalink was just used. Please save again.'], 'storyModal')->withInput();
    }

    return redirect("/admin/stories/$id", 303)->with('saved', 'Story draft created.');
})->middleware('auth')->name('xkar.admin.story-modal');
