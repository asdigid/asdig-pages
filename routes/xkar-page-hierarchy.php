<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/pages/{parent}/{child}', function (string $parent, string $child) {
    $pages = DB::table('xkar_cms_entries')->where('kind', 'pages')->where('published', true);
    $parentPage = (clone $pages)->whereNull('parent_id')->where('slug', $parent)->first();
    if ($parentPage === null) { return \App\Support\XkarPublishing::redirect("/pages/$parent/$child"); }
    $entry = $pages->where('parent_id', $parentPage->id)->where('slug', $child)->first();
    if ($entry === null) { return \App\Support\XkarPublishing::redirect("/pages/$parent/$child"); }

    return view('xkar-cms.entry', compact('entry', 'parentPage'));
})->where(['parent' => '[a-z0-9]+(?:-[a-z0-9]+)*', 'child' => '[a-z0-9]+(?:-[a-z0-9]+)*'])
    ->name('xkar.pages.child');
