{{-- XKAR page section appearance --}}
@php
    $sectionAppearance = $entry->kind === 'pages' ? (json_decode($entry->section_appearance ?? '{}', true) ?? []) : [];
    $sectionWidth = $sectionAppearance['width'] ?? 'contained';
    $sectionContentWidth = $sectionAppearance['content_width'] ?? ($sectionWidth === 'full-content' ? 'fluid' : 'fixed');
    $sectionColor = $sectionAppearance['color'] ?? '';
    $sectionImage = empty($sectionAppearance['image']) ? null : \Illuminate\Support\Facades\DB::table('xkar_cms_media')->where('id', $sectionAppearance['image'])->value('path');
    $sectionBackdrop = $sectionImage || preg_match('/\A#[0-9a-f]{6}\z/i', $sectionColor);
    $sectionInlineStyle = preg_match('/\A#[0-9a-f]{6}\z/i', $sectionColor) ? '--xkar-section-color:'.$sectionColor : '';
    $sectionOverlay = max(0, min(90, (int) ($sectionAppearance['overlay'] ?? 35))) / 100;
    $sectionHeight = ($sectionAppearance['height_mode'] ?? '') === 'fixed'
        ? max(180, min(1600, (int) ($sectionAppearance['height'] ?? 480))) : null;
    $sectionBleed = in_array($sectionWidth, ['full-background', 'full-content'], true);
@endphp
@if ($sectionAppearance)
    @push('xkar-public-head')
        <link rel="stylesheet" href="/xkar-section-appearance.css?v=2">
    @endpush
@endif
<section @if ($sectionBleed) class="xkar-section-wide @if($sectionBackdrop) xkar-section-backdrop @endif" style="{{ $sectionInlineStyle }}" @endif>
    @if ($sectionBleed && $sectionImage)
        @include('xkar-cms.section-appearance-background')
    @endif
    <article class="{{ $sectionBleed && $sectionContentWidth === 'fluid' ? 'xkar-section-fluid' : 'wrap' }}{{ !$sectionBleed && $sectionBackdrop ? ' xkar-section-backdrop' : '' }}{{ $sectionHeight ? ' xkar-section-fixed' : '' }}"
        @if ($sectionHeight) tabindex="0" aria-label="{{ $entry->title }}" @endif
        @if ($sectionHeight || (!$sectionBleed && $sectionBackdrop))
            style="{{ !$sectionBleed && $sectionBackdrop ? $sectionInlineStyle : '' }}{{ $sectionHeight ? ';--xkar-section-height:'.$sectionHeight.'px' : '' }}"
        @endif>
        @if (!$sectionBleed && $sectionImage)
            @include('xkar-cms.section-appearance-background')
        @endif
