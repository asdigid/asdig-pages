@php
    $storyImages = old('story_images_present')
        ? old('story_images', [])
        : \App\Support\XkarStoryImages::read($entry->story_images ?? null);
    $storyImages = is_array($storyImages) ? array_values($storyImages) : [];
    $storyImages = array_slice($storyImages, 0, \App\Support\XkarStoryImages::MAX_IMAGES);
    $imageLibrary = \App\Support\XkarMediaUsage::library()->orWhereIn('path', array_column($storyImages, 'path'))->latest('id')->get(['path', 'name']);
@endphp
<fieldset data-story-images-editor data-image-limit="{{ \App\Support\XkarStoryImages::MAX_IMAGES }}">
    <legend>Story images</legend>
    <input type="hidden" name="story_images_present" value="1">
    <p>Choose images from the Media Library. One image displays on its own. Multiple images display in a carousel.</p>
    <div data-story-image-list>
        @foreach ($storyImages ?: [[]] as $index => $image)
            @include('xkar-cms.story-image-row', ['image' => is_array($image) ? $image : [], 'index' => $index])
        @endforeach
    </div>
    <template data-story-image-template>
        @include('xkar-cms.story-image-row', ['image' => [], 'index' => 0])
    </template>
    <button type="button" data-story-image-add hidden>Add image</button>
</fieldset>
