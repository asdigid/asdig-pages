@php
    $heroAppearance = json_decode($heroesPage->section_appearance ?? '{}', true) ?? [];
    $heroWidth = $heroAppearance['width'] ?? 'full-background';
    $heroContentWidth = $heroAppearance['content_width'] ?? ($heroWidth === 'full-content' ? 'fluid' : 'fixed');
    $heroColor = $heroAppearance['color'] ?? '';
    $heroColor = preg_match('/\A#[0-9a-f]{6}\z/i', $heroColor) ? $heroColor : '';
    $sectionImage = empty($heroAppearance['image']) ? null : \Illuminate\Support\Facades\DB::table('xkar_cms_media')->where('id', $heroAppearance['image'])->value('path');
    $sectionOverlay = max(0, min(90, (int) ($heroAppearance['overlay'] ?? 35))) / 100;
@endphp
@push('xkar-public-head')
    <link rel="stylesheet" href="/xkar-section-appearance.css?v=2">
    <link rel="stylesheet" href="/xkar-hero-background.css?v=1">
@endpush
<section class="hero xkar-hero-backdrop{{ $heroWidth === 'contained' ? ' xkar-hero-contained' : '' }}{{ $sectionImage ? ' xkar-hero-has-image' : '' }}"
    id="home" aria-label="Featured pages" @if ($heroColor) style="--xkar-section-color:{{ $heroColor }}" @endif>
    @if ($sectionImage)
        @include('xkar-cms.section-appearance-background')
    @endif
    <div class="wrap xkar-hero-content--{{ $heroContentWidth === 'fluid' ? 'fluid' : 'fixed' }}">
        @include('xkar-cms.child-page-layout', ['layoutParent' => $heroesPage, 'layoutEntries' => $heroSlides, 'layoutHero' => true])
    </div>
</section>
