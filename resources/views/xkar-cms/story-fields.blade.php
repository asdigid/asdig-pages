@php
    $storyCategories = \Illuminate\Support\Facades\DB::table('xkar_story_categories')->orderBy('name')->get();
@endphp
<label for="story_category_id">Category</label>
<select id="story_category_id" name="story_category_id">
    <option value="">Uncategorized</option>
    @foreach ($storyCategories as $category)
        <option value="{{ $category->id }}" @selected((string) old('story_category_id', $entry->story_category_id ?? '') === (string) $category->id)>{{ $category->name }}</option>
    @endforeach
</select>
<label for="featured">Featured</label>
<select id="featured" name="featured">
    <option value="0" @selected(!(bool) old('featured', $entry->featured ?? false))>No</option>
    <option value="1" @selected((bool) old('featured', $entry->featured ?? false))>Yes</option>
</select>
<label for="story_tags">Tags, separated by commas</label>
<input id="story_tags" name="story_tags" maxlength="500" value="{{ old('story_tags', $entry->story_tags ?? '') }}">
