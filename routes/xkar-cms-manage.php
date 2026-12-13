<?php

use App\Support\XkarPublishing;
use App\Support\XkarWorkflow;
use Illuminate\Support\Facades\Route;
// Included from the existing CMS route file.
Route::post('/admin/pages/reorder', function (\Illuminate\Http\Request $request) use ($authorize) {
    $authorize($request);

    $data = $request->validate([
        'id' => 'required|integer|min:1',
        'target' => 'required|integer|min:1|different:id',
        'position' => 'required|in:before,after,inside',
    ]);

    \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
        $query = XkarWorkflow::entries()->where('kind', 'pages');
        $pages = (clone $query)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $moved = $pages->get((int) $data['id']);
        $target = $pages->get((int) $data['target']);
        abort_unless($moved && $target, 404);

        $parent = $data['position'] === 'inside' ? $target->id : $target->parent_id;
        if ($parent !== null && (
            (int) $parent === (int) $moved->id ||
            !$pages->has((int) $parent) ||
            $pages->get((int) $parent)->parent_id !== null ||
            $pages->contains(fn ($page) => (int) $page->parent_id === (int) $moved->id)
        )) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'position' => 'Only top-level pages can have children. Move this page to the top level first, or choose a top-level parent.',
            ]);
        }

        $siblings = $pages->filter(fn ($page) => (int) $page->id !== (int) $moved->id
            && (string) $page->parent_id === (string) $parent)
            ->sortBy([['display_order', 'asc'], ['id', 'asc']])->values();
        $index = $siblings->count();
        if ($data['position'] !== 'inside') {
            $index = $siblings->search(fn ($page) => (int) $page->id === (int) $target->id);
            abort_if($index === false, 422);
            $index += $data['position'] === 'after' ? 1 : 0;
        }
        $siblings->splice($index, 0, [$moved]);

        foreach ($siblings as $index => $page) {
            $order = ($index + 1) * 10;
            if ((string) $page->parent_id !== (string) $parent || (int) $page->display_order !== $order) {
                $changes = ['parent_id' => $parent, 'display_order' => $order];
                XkarPublishing::preservePaths($page, (object) ($changes + (array) $page));
                (clone $query)->where('id', $page->id)->update($changes);
            }
        }
    }, 3);

    return response()->json(['message' => 'Page order saved.']);
})->middleware('auth')->name('xkar.admin.pages.reorder');
