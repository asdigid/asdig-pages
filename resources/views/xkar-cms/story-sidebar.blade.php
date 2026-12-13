@foreach ([
    'tags' => ['story_tags_visible', '1', 'Tags'],
    'comments' => ['story_comments_enabled', '0', 'Comments'],
] as $tool => [$setting, $default, $label])
    @if ((\Illuminate\Support\Facades\DB::table('xkar_cms_settings')->where('key', $setting)->value('value') ?? $default) === '1')
        <a class="xkar-nav-child" href="{{ route('xkar.admin.story-tools', $tool) }}"
            @if (request()->routeIs('xkar.admin.story-tools') && request()->route('tool') === $tool) aria-current="page" @endif>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path d="{{ $tool === 'tags' ? 'M3 4h8l9 9-7 7-10-10z M7 8h1' : 'M4 4h16v12H9l-5 4z M8 9h8 M8 12h5' }}"/>
            </svg>
            <span>{{ $label }}</span>
        </a>
    @endif
@endforeach
