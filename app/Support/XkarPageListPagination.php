<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

final class XkarPageListPagination
{
    public static function paginate(Collection $groups, int $perPage, Request $request): Paginator
    {
        $batches = [];
        $batch = collect();

        foreach ($groups as $group) {
            if ($batch->isNotEmpty() && $batch->count() + $group->count() > $perPage) {
                $batches[] = $batch;
                $batch = collect();
            }

            $batch = $batch->concat($group);
        }
        if ($batch->isNotEmpty()) {
            $batches[] = $batch;
        }

        $current = min(Paginator::resolveCurrentPage(), max(1, count($batches)));
        $items = $batches[$current - 1] ?? collect();
        $paginator = new Paginator($items, max($perPage, $items->count()), $current, [
            'path' => $request->url(),
        ]);

        return $paginator->hasMorePagesWhen($current < count($batches))->withQueryString();
    }
}
