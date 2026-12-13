<h1>{{ $storeSection }}</h1>
@if (count(config('xkar-store-navigation')[$storeSection]) > 1)
    <nav class="xkar-menu-tabs" aria-label="{{ $storeSection }} sections">
        @foreach (config('xkar-store-navigation')[$storeSection] as $tab => $tabLabel)
            <a href="{{ route('xkar.store.'.$tab) }}"
                @if ($tab === $storeTab) aria-current="page" @endif>{{ $tabLabel }}</a>
        @endforeach
    </nav>
    @if ($storeSection === 'Reports' && $storeTab === 'reports')
        <h2>Sales report</h2>
    @else
        <h2>{{ $storePanelTitle ?? config('xkar-store-navigation')[$storeSection][$storeTab] }}</h2>
    @endif
@endif
