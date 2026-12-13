@php $coverOptions = \App\Support\XkarMediaUsage::library()->orWhere('path', old('cover_path', $entry->cover_path ?? ''))->latest('id')->get(['path', 'name']); @endphp
<label for="body_format">Content format</label>
@php $formatValue = \App\Support\XkarEditorFormat::selected($kind, $entry); @endphp
<select id="body_format" name="body_format">
    <option value="plain" @selected($formatValue === 'plain')>Plain text</option>
    <option value="markdown" @selected($formatValue === 'markdown')>Markdown</option>
    @if (in_array($kind, ['pages', 'stories'], true))
        <option value="rich" @selected($formatValue === 'rich')>Rich text</option>
    @endif
</select>
@include('xkar-cms.editor-dates')
@include('xkar-cms.thumbnail-editor')
<label for="seo_title">SEO title</label>
<input id="seo_title" name="seo_title" maxlength="160" value="{{ old('seo_title', $entry->seo_title ?? '') }}">
<label for="seo_description">SEO description</label>
<input id="seo_description" name="seo_description" maxlength="160" value="{{ old('seo_description', $entry->seo_description ?? '') }}">
@include('xkar-cms.section-appearance-fields')
@if ($kind === 'stories')
    @include('xkar-cms.story-image-editor')
@endif
