@extends('xkar-layout')

@section('content')
    @php
        $publishingSettings = \App\Support\XkarPublishing::settings();
        $publishingSections = \App\Support\XkarPublishing::sections($publishingSettings);
    @endphp
    @php
        $homepagePages = \Illuminate\Support\Facades\DB::table('xkar_cms_entries')
            ->where('kind', 'pages')
            ->whereIn('slug', ['about', 'services'])
            ->where('published', true)
            ->get(['slug', 'summary'])
            ->keyBy('slug');
        $aboutPage = $homepagePages->get('about');
        $servicesPage = $homepagePages->get('services');
    @endphp
    @foreach ($publishingSections as $publishingSection)
    @switch($publishingSection)
    @case('home')
    {{-- XKAR hero carousel --}}
@php
    $heroesPage = \Illuminate\Support\Facades\DB::table('xkar_cms_entries')
        ->where('kind', 'pages')->where('slug', 'heroes')->whereNull('parent_id')->where('published', true)->first();
    $heroSlides = $heroesPage
        ? \Illuminate\Support\Facades\DB::table('xkar_cms_entries')->where('kind', 'pages')
            ->where('parent_id', $heroesPage->id)->where('published', true)
            ->orderBy('display_order')->orderBy('id')->limit(3)->get()
        : collect();
@endphp
@if ($heroSlides->isNotEmpty())
    @include('xkar-cms.hero-carousel')
@else
<section class="hero" id="home">
        <div class="wrap split">
            <div>
                <h1>@if (filled($publishingSettings['headings']['home'] ?? null)){{ $publishingSettings['headings']['home'] }} @else Websites and software for everyday business @endif</h1>
                <p>XKAR builds websites, develops business applications, and creates tools to run them.</p>
                <div class="actions"><a class="button" href="#{{ $publishingSettings['hero_section'] ?? 'portfolio' }}">{{ $publishingSettings['hero_label'] ?? 'Explore our work' }}</a>@if(in_array('services', $publishingSections, true))<a class="button outline" href="#services">View services</a>@endif</div>
            </div>
            <div class="art" aria-hidden="true">
                <div class="window"><div class="dots">● ● ●</div><div class="screen"><div class="sidebar"></div><div class="tiles"><i></i><i></i><i></i><i></i></div></div></div>
            </div>
        </div>
    </section>
@endif
    @break
    @case('about')
    <section id="about">
        <div class="wrap split about"><h2>@if (filled($publishingSettings['headings']['about'] ?? null)){{ $publishingSettings['headings']['about'] }} @else About XKAR @endif</h2><div>
                @if ($aboutPage)
                    @if (filled($aboutPage->summary))
                        <p>{{ $aboutPage->summary }}</p>
                    @else
                        <p>We develop software for the work businesses do every day. Our projects span publishing, payments, and the infrastructure that keeps websites online.</p>
                    @endif
                    <a class="text-link" href="{{ url('/pages/'.$aboutPage->slug) }}">Read more about XKAR</a>
                @else
                    <p>We develop software for the work businesses do every day. Our projects span publishing, payments, and the infrastructure that keeps websites online.</p>
                @endif
            </div></div>
    </section>
    @break
    @case('services')
    <section id="services" class="tint">
        <div class="wrap">
            <h2>@if (filled($publishingSettings['headings']['services'] ?? null)){{ $publishingSettings['headings']['services'] }} @else Services @endif</h2>
            @if ($servicesPage)
                @if (filled($servicesPage->summary))
                    <p>{{ $servicesPage->summary }}</p>
                @endif
            @endif
            {{-- XKAR service child cards --}}
            @php
                $serviceParent = \Illuminate\Support\Facades\DB::table('xkar_cms_entries')->where('kind', 'pages')
                    ->where('slug', 'services')->whereNull('parent_id')->where('published', true)->first();
            @endphp
            @if ($serviceParent)
                @include('xkar-cms.entry-cards', ['cardKind' => 'pages', 'cardParent' => $serviceParent, 'homepageCards' => true])
                <a class="text-link" href="{{ url('/pages/'.$serviceParent->slug) }}">View all services</a>
            @endif
        </div>
    </section>
    @break
    @case('portfolio')
    <section id="portfolio">
        <div class="wrap">
            <h2>@if (filled($publishingSettings['headings']['portfolio'] ?? null)){{ $publishingSettings['headings']['portfolio'] }} @else Portfolio @endif</h2>
            @include('xkar-cms.entry-cards', ['cardKind' => 'portfolio', 'cardEmpty' => 'No published projects yet.', 'homepageCards' => true])
            <a class="text-link" href="{{ route('xkar.portfolio') }}">Explore the portfolio</a>
        </div>
    </section>
    @break
    @case('news')
    <section id="news" class="tint">
        <div class="wrap">
            <h2>@if (filled($publishingSettings['headings']['news'] ?? null)){{ $publishingSettings['headings']['news'] }} @else Stories @endif</h2>
            @if (\Illuminate\Support\Facades\DB::table('xkar_cms_entries')->where('kind', 'stories')->where('published', true)->exists())
                    @include('xkar-cms.cards', ['cmsKind' => 'stories', 'cmsLimit' => 3])
                @else
                    <div class="grid">
                <article><p class="category">Website</p><h3>XKAR launches its new homepage</h3><p>Explore our services, browse the first projects in our portfolio, and follow updates here.</p></article>
                <article><p class="category">Product</p><h3>Inside ASDIG Panel</h3><p>See how ASDIG Panel brings website hosting and server administration into one workspace.</p></article>
            </div>
                @endif
                <a class="text-link" href="{{ url('/stories') }}">View all stories</a>
        </div>
    </section>
    @break
    @case('contact')
    <section id="contact">
        <div class="wrap intro">
            <h2>@if (filled($publishingSettings['headings']['contact'] ?? null)){{ $publishingSettings['headings']['contact'] }} @else Contact XKAR @endif</h2>
            <div>
                <p>Have a website, business application, or hosting project in mind? Tell us what you want to build and share any requirements you already have.</p>
                @if (request()->routeIs('xkar.layout.frame'))
                    <p>Contact form available on the live site.</p>
                @else
                    @include('xkar-contact-form', ['homepageContact' => true])
                @endif
            </div>
        </div>
    </section>
    @break
    @endswitch
    @endforeach
<script src="/xkar-smooth-scroll-v1.js" defer></script>
@endsection
