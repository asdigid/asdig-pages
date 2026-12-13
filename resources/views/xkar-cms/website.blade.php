@extends('xkar-cms.workspace')
@section('title', 'Homepage Settings')
@push('xkar-cms-head')
    <link data-xkar-page-style rel="stylesheet" href="/xkar-website-compact.css">
@endpush
@section('content')
<h1>Settings</h1>
@include('xkar-cms.page-description', ['description' => 'Configure site defaults, homepage sections, and publishing preferences.'])
@include('xkar-cms.settings-tabs', ['settingsTab' => 'homepage'])
<h2>Homepage Settings</h2>
@include('xkar-cms.page-description', ['description' => 'Set homepage section order, visibility, headings, and the primary link.'])
<p><a href="{{ route('xkar.layout.preview') }}">Preview and apply layout</a></p>
@if (session('saved')) <p role="status">{{ session('saved') }}</p> @endif
@if ($errors->any())
    <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
<form class="contact-form" method="post">
    @csrf
    <h3>Homepage sections</h3>
    <p>Lower numbers appear first. Blank headings use the existing text.</p>
    <div class="xkar-section-fields">
        @foreach (\App\Support\XkarPublishing::SECTIONS as $key => $label)
            <div class="xkar-section-row">
                <div>
                    <label for="heading-{{ $key }}">{{ $label }} heading</label>
                    <input id="heading-{{ $key }}" name="headings[{{ $key }}]" maxlength="160" value="{{ old('headings.'.$key, $settings['headings'][$key] ?? '') }}">
                </div>
                <div>
                    <label for="order-{{ $key }}">Order<span class="xkar-section-sr"> for {{ $label }}</span></label>
                    <input id="order-{{ $key }}" type="number" min="0" max="999" required name="order[{{ $key }}]" value="{{ old('order.'.$key, $settings['order'][$key] ?? ($loop->index * 10)) }}">
                </div>
                @if ($key !== 'home')
                    <label><input type="checkbox" name="hidden_sections[]" value="{{ $key }}"
                        @checked(in_array($key, old('hidden_sections', $settings['hidden_sections'] ?? []), true))> Hide {{ $label }}</label>
                @endif
            </div>
        @endforeach
    </div>
    <label for="hero-label">Primary homepage button label</label>
    <input id="hero-label" name="hero_label" maxlength="60" value="{{ old('hero_label', $settings['hero_label'] ?? '') }}" placeholder="Explore our work">
    <label for="hero-section">Primary button destination</label>
    <select id="hero-section" name="hero_section">
        @foreach (array_slice(\App\Support\XkarPublishing::SECTIONS, 1, null, true) as $key => $label)
            <option value="{{ $key }}" @selected(old('hero_section', $settings['hero_section'] ?? 'portfolio') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <h3>Additional menu pages</h3>
    <p>Selected pages appear in the public menu when they and any parent page are published.</p>
    @foreach ($pages as $page)
        <label><input type="checkbox" name="nav[]" value="{{ $page->id }}" @checked(in_array($page->id, old('nav', $settings['nav'] ?? [])))> {{ $page->title }}</label>
    @endforeach
    <button class="button">Save homepage draft</button>
</form>
@endsection
