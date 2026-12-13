@php
    $activeSort = request('sort') ?? ($kind !== 'pages' ? 'updated' : null);
    $activeDirection = request('sort') ? request('direction', 'asc') : 'desc';
    $isActive = $activeSort === $sortKey;
    $nextDirection = $isActive && $activeDirection === 'asc' ? 'desc' : 'asc';
    $sortQuery = array_merge(request()->except(['page']), ['sort' => $sortKey, 'direction' => $nextDirection]);
    $sortUrl = url()->current().'?'.http_build_query($sortQuery);
@endphp
<th scope="col" @if ($isActive) aria-sort="{{ $activeDirection === 'desc' ? 'descending' : 'ascending' }}" @endif>
    <a class="xkar-sort-header" data-content-sort="{{ $sortKey }}" href="{{ $sortUrl }}">
        {{ $sortLabel }}
        <span aria-hidden="true">{{ $isActive ? ($activeDirection === 'desc' ? '↓' : '↑') : '↕' }}</span>
    </a>
</th>
