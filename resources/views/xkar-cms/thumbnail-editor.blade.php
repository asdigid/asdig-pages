@php($currentCover = old('cover_path', $entry->cover_path ?? ''))
<div data-xkar-cover-editor data-upload-url="{{ url('admin/publishing/media') }}" data-generate-url="{{ route('xkar.publishing.thumbnail.generate') }}">
    <label for="cover_path">Thumbnail and cover image</label>
    <select id="cover_path" name="cover_path">
        <option value="">No image</option>
        @foreach ($coverOptions as $image)
            <option value="{{ $image->path }}" data-image-url="{{ route('xkar.publishing.image', $image->path) }}" @selected($currentCover === $image->path)>{{ $image->name }}</option>
        @endforeach
    </select>
    <img data-cover-preview alt="Selected thumbnail preview" @if ($currentCover) src="{{ route('xkar.publishing.image', $currentCover) }}" @else hidden @endif>
    <label for="xkar-cover-file">Upload to Media Library</label>
    <input type="file" id="xkar-cover-file" accept="image/jpeg,image/png,image/webp,image/gif">
    <button type="button" data-cover-upload>Upload and select</button>
    @if (in_array($kind, ['pages', 'stories'], true))
        <button type="button" data-cover-generate>Generate thumbnail</button>
    @endif
    <p role="status" data-cover-status></p>
</div>
