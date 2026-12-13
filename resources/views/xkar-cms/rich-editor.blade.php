@php
    $bodyValue = old('body', $entry->body ?? '');
    $formatValue = \App\Support\XkarEditorFormat::selected($kind, $entry);
    $initialVisual = \App\Support\XkarRichText::clean(\App\Support\XkarPublishing::render((object) [
        'body' => $bodyValue, 'body_format' => $formatValue,
    ]));
    if ($formatValue === 'plain') {
        $initialVisual = '<div>'.nl2br(e($bodyValue), false).'</div>';
    }
    $commands = [
        ['bold', 'Bold', 'M6 4h7a4 4 0 0 1 0 8H6zm0 8h8a4 4 0 0 1 0 8H6z'],
        ['italic', 'Italic', 'M10 4h8M6 20h8m1-16L9 20'],
        ['underline', 'Underline', 'M6 4v7a6 6 0 0 0 12 0V4M4 21h16'],
        ['heading', 'Heading', 'M5 4v16M19 4v16M5 12h14'],
        ['insertUnorderedList', 'Bulleted list', 'M8 5h13M8 12h13M8 19h13M3 5h.01M3 12h.01M3 19h.01'],
        ['insertOrderedList', 'Numbered list', 'M10 5h11M10 12h11M10 19h11M3 4l2-1v5M3 12a2 2 0 0 1 4 0l-4 4h4'],
        ['link', 'Insert link', 'M10 13a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-2 2 M14 11a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l2-2'],
        ['image', 'Insert cover image', 'M3 4h18v16H3z M3 17l5-5 4 4 4-6 5 7 M9 8h.01'],
        ['undo', 'Undo', 'M8 5l-5 5 5 5M3 10h11a5 5 0 0 1 0 10'],
        ['redo', 'Redo', 'M16 5l5 5-5 5m5-5H10a5 5 0 0 0 0 10'],
    ];
@endphp
<div data-rich-editor hidden data-original-format="{{ $formatValue }}">
    <div class="xkar-rich-toolbar" role="group" aria-label="Visual formatting">
        @foreach ($commands as [$command, $label, $path])
            <button type="button" data-rich-command="{{ $command }}" title="{{ $label }}" aria-label="{{ $label }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
            </button>
        @endforeach
    </div>
    <div id="xkar-rich-content" data-rich-content contenteditable="true" role="textbox" aria-label="Content" aria-multiline="true">{!! $initialVisual !!}</div>
</div>
