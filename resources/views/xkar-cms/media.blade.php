@extends('xkar-cms.workspace')
@section('title', 'Media Library')
@section('content')
<h1>Media Library</h1>
@include('xkar-cms.page-description', ['description' => 'Upload and organize images, check where they are used, and edit alt text.'])
<nav class="xkar-menu-tabs" aria-label="Media filters">
    @foreach (['active' => 'All images', 'missing-alt' => 'Missing alt text', 'archived' => 'Archived'] as $key => $label)
        @continue($key === 'archived' && !$isAdmin)
        <a href="{{ route('xkar.publishing.media', ['filter' => $key]) }}" @if ($filter === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@include('xkar-cms.thumbnail-bulk')
@if (session('saved')) <p role="status">{{ session('saved') }}</p> @endif
@if ($errors->any())
    <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
<form class="contact-form" method="post" enctype="multipart/form-data">
    @csrf
    <label for="image">Upload image</label>
    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" required>
    <label for="alt">Alt text</label><input id="alt" name="alt" maxlength="255">
    <button class="button">Upload</button>
</form>
<div class="dashboard-grid">
@forelse ($media as $image)
    @php $imageUrl = route('xkar.publishing.image', $image->path, false); @endphp
    <article class="card">
        <img src="{{ $imageUrl }}" alt="{{ $image->alt }}" loading="lazy" style="width:100%;height:9rem;object-fit:contain">
        <strong style="overflow-wrap:anywhere">{{ $image->name }}</strong>
        @if (blank($image->alt)) <p><strong>Missing alt text</strong></p> @endif
        <label>Image URL<input readonly value="{{ $imageUrl }}" style="width:100%"></label>
        @if ($isAdmin && !$image->archived_at)
            <form class="contact-form" method="post" action="{{ route('xkar.publishing.media.alt', $image->id) }}">
                @csrf
                <label for="alt-{{ $image->id }}">Alt text</label>
                <input id="alt-{{ $image->id }}" name="alt" maxlength="255" value="{{ $image->alt }}">
                <button type="submit">Save alt text</button>
            </form>
        @endif
        @php
            $references = $usage[$image->id] ?? [];
            $isLogo = $logoId === (int) $image->id;
        @endphp
        <details>
            <summary>Where used ({{ count($references) + (int) $isLogo }})</summary>
            <ul>
                @if ($isLogo) <li>Website logo</li> @endif
                @foreach ($references as $reference)
                    @php
                        $level = \App\Support\XkarAccess::level(auth()->id(), $reference->kind);
                        $canEdit = !$reference->deleted_at && ($level >= 3 || ($level >= 1 && !$reference->published
                            && ($level >= 2 || (int) $reference->created_by === (int) auth()->id())));
                    @endphp
                    <li>
                        @if ($canEdit)
                            <a href="{{ url("admin/$reference->kind/$reference->id") }}">{{ $reference->title }}</a>
                        @elseif ($isAdmin)
                            {{ $reference->title }} (in Trash)
                        @else
                            Content outside your access
                        @endif
                    </li>
                @endforeach
                @if (!$references && !$isLogo) <li>No current content references this image.</li> @endif
            </ul>
        </details>
        @if ($isAdmin && ($image->archived_at || (!$references && !$isLogo)))
            <form method="post" action="{{ route($image->archived_at ? 'xkar.publishing.media.restore' : 'xkar.publishing.media.archive', $image->id) }}">
                @csrf
                <button type="submit">{{ $image->archived_at ? 'Restore image' : 'Archive image' }}</button>
            </form>
        @endif
    </article>
@empty
    <p>No images match this filter.</p>
@endforelse
</div>
@if ($media->previousPageUrl()) <a href="{{ $media->previousPageUrl() }}">Previous</a> @endif
@if ($media->nextPageUrl()) <a href="{{ $media->nextPageUrl() }}">Next</a> @endif
@endsection
