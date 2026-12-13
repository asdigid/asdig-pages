@php
    $designChoice = \Illuminate\Support\Facades\DB::table('xkar_cms_settings')
        ->where('key', 'website_design')->value('value');
@endphp
@foreach (config('xkar-website-variants') as $designId => $design)
    @php
        $designActive = $designChoice === $designId;
        $designPreview = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'home', now()->addMinutes(30), ['xkar_design_preview' => $designId]
        );
    @endphp
    <article class="xkar-engineering-theme-card xkar-variant-card"
        data-xkar-variant="{{ $designId }}" data-xkar-variant-mode="{{ strtolower($design['mode']) }}">
        <button type="button" class="xkar-engineering-thumbnail xkar-variant-thumbnail-button"
            data-xkar-variant-open="xkar-preview-{{ $designId }}" aria-label="Preview {{ $design['name'] }}">
            <span class="xkar-engineering-thumbnail-header" aria-hidden="true"><strong>XKAR.</strong><span>Services · Stories</span></span>
            <span class="xkar-engineering-thumbnail-hero" aria-hidden="true">
                <strong>Websites and software for everyday business</strong>
                <span>Work with XKAR</span>
            </span>
        </button>
        <div class="xkar-engineering-theme-info">
            <h3>{{ $design['name'] }}</h3>
            <p>{{ $design['mode'] }}{{ $designActive ? ' · Active' : '' }}</p>
            <button type="button" data-xkar-variant-open="xkar-preview-{{ $designId }}">Preview</button>
        </div>
    </article>

    <dialog id="xkar-preview-{{ $designId }}" aria-labelledby="xkar-preview-title-{{ $designId }}" class="xkar-engineering-preview">
        <header>
            <h2 id="xkar-preview-title-{{ $designId }}">{{ $design['name'] }}</h2>
            <form id="xkar-design-preview-close-{{ $designId }}" method="dialog"><button type="submit">Close</button></form>
        </header>
        <iframe title="{{ $design['name'] }} homepage preview" sandbox="allow-same-origin" data-src="{{ $designPreview }}"></iframe>
        @unless ($designActive)
            <footer class="xkar-preview-footer">
                <button type="submit" form="xkar-design-preview-close-{{ $designId }}">Cancel</button>
                <form method="post" data-xkar-theme-apply="{{ $design['name'] }}" action="{{ route('xkar.website-design.settings') }}">
                    @csrf
                    <input type="hidden" name="website_design" value="{{ $designId }}">
                    <button type="submit" class="button">Apply theme</button>
                </form>
            </footer>
        @endunless
    </dialog>
@endforeach
