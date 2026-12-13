@php($hiddenHomepageSections = \App\Support\XkarPublishing::settings()['hidden_sections'] ?? [])
<nav id="xkar-bottom-nav" aria-label="Mobile navigation">
    @foreach ([
        'home' => ['Home', 'M3 10l9-7 9 7v10h-6v-6H9v6H3z'],
        'services' => ['Services', 'M4 4h6v6H4z M14 4h6v6h-6z M4 14h6v6H4z M14 14h6v6h-6z'],
        'portfolio' => ['Portfolio', 'M3 7h18v13H3z M8 7V4h8v3 M3 12h18 M10 12v2h4v-2'],
        'news' => ['Stories', 'M5 4h14v16H5z M8 8h8 M8 12h8 M8 16h5'],
        'contact' => ['Contact', 'M3 5h18v14H3z M3 6l9 7 9-7'],
    ] as $section => [$label, $icon])
        @continue(in_array($section, $hiddenHomepageSections, true))
        <a href="{{ request()->routeIs('home', 'xkar.layout.frame') ? '#'.$section : url('/').'#'.$section }}" data-section="{{ $section }}">
            <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
            <span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
