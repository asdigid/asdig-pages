<div class="xkar-story-image-row" data-story-image-row>
    <label class="xkar-story-image-picker">
        <span>Image</span>
        <select name="story_images[{{ $index }}][path]" data-image-field="path">
            <option value="">Choose an image</option>
            @foreach ($imageLibrary as $asset)
                <option value="{{ $asset->path }}" @selected(($image['path'] ?? '') === $asset->path)>{{ $asset->name }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Alt text</span>
        <input name="story_images[{{ $index }}][alt]" data-image-field="alt" maxlength="255"
            value="{{ is_string($image['alt'] ?? null) ? $image['alt'] : '' }}" placeholder="Use Media Library alt text">
    </label>
    <label>
        <span>Caption</span>
        <input name="story_images[{{ $index }}][caption]" data-image-field="caption" maxlength="500"
            value="{{ is_string($image['caption'] ?? null) ? $image['caption'] : '' }}">
    </label>
    <div class="xkar-story-image-buttons" data-story-image-buttons hidden>
        <button type="button" data-story-image-action="up">Move up</button>
        <button type="button" data-story-image-action="down">Move down</button>
        <button type="button" data-story-image-action="remove">Remove</button>
    </div>
</div>
