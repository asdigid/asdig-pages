@extends('xkar-cms.workspace')
@section('title', 'Publishing Checks')
@section('content')
<h1>Publishing checks for {{ $entry->title }}</h1>
@include('xkar-cms.page-description', ['description' => 'Check the saved entry for publishing issues and preview its search and social appearance.'])
<p><a href="{{ url("admin/$entry->kind/$entry->id") }}">Back to editor</a></p>

<section class="card" aria-labelledby="publishing-warnings">
    <h2 id="publishing-warnings">Checks</h2>
    @if ($warnings)
        <ul>
            @foreach ($warnings as $warning)
                <li>{{ $warning }}</li>
            @endforeach
        </ul>
    @else
        <p>No issues found in the saved content.</p>
    @endif
</section>
@php
    $previewTitle = $entry->seo_title ?: $entry->title;
    $previewDescription = $entry->seo_description ?: ($entry->summary
        ?: (\Illuminate\Support\Facades\DB::table('xkar_cms_settings')->where('key', 'site_description')->value('value')
            ?: 'XKAR builds websites, business applications, and hosting tools.'));
@endphp
<div class="dashboard-grid">
    <section class="card" aria-labelledby="search-preview">
        <h2 id="search-preview">Search result preview</h2>
        <p>{{ $path ? url($path) : 'URL unavailable until the parent is published' }}</p>
        <strong>{{ $previewTitle }} | XKAR</strong>
        <p>{{ $previewDescription }}</p>
    </section>
    <section class="card" aria-labelledby="social-preview">
        <h2 id="social-preview">Social card preview</h2>
        @if ($entry->cover_path && \Illuminate\Support\Facades\DB::table('xkar_cms_media')->where('path', $entry->cover_path)->exists())
            <img src="{{ route('xkar.publishing.image', $entry->cover_path) }}" alt="" style="width:100%;max-height:14rem;object-fit:cover">
        @endif
        <p>{{ parse_url(url('/'), PHP_URL_HOST) }}</p>
        <strong>{{ $previewTitle }}</strong>
        <p>{{ $previewDescription }}</p>
    </section>
</div>
@endsection
