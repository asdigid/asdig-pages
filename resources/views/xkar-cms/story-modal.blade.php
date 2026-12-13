@php $modalCategories = \Illuminate\Support\Facades\DB::table('xkar_story_categories')->orderBy('name')->get(); @endphp
<p><a href="{{ url('admin/stories').'?editor=1' }}" data-story-modal-open data-new-entry>New story</a></p>
<dialog class="xkar-story-modal" data-story-modal @if ($errors->getBag('storyModal')->any()) data-reopen @endif aria-labelledby="xkar-new-story-title">
    <div class="xkar-story-modal-header">
        <h2 id="xkar-new-story-title">New story</h2>
        <button type="button" data-story-modal-close>Close</button>
    </div>
    @if ($errors->getBag('storyModal')->any())
        <ul role="alert">@foreach ($errors->getBag('storyModal')->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    <form method="post" class="contact-form" action="{{ route('xkar.admin.story-modal') }}">
        @csrf
        <label for="modal-title">Title</label>
        <input id="modal-title" name="title" maxlength="160" value="{{ is_string(old('title')) ? old('title') : '' }}" required autofocus>
        <label for="modal-category">Category</label>
        <select id="modal-category" name="story_category_id">
            <option value="">Uncategorized</option>
            @foreach ($modalCategories as $category)
                <option value="{{ $category->id }}" @selected(old('story_category_id') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <label for="modal-tags">Tags, separated by commas</label>
        <input id="modal-tags" name="story_tags" maxlength="500" value="{{ is_string(old('story_tags')) ? old('story_tags') : '' }}">
        <label for="modal-summary">Summary</label>
        <textarea id="modal-summary" name="summary" rows="2" maxlength="500">{{ is_string(old('summary')) ? old('summary') : '' }}</textarea>
        <label for="modal-body">Content</label>
        <textarea id="modal-body" name="body" rows="6" maxlength="30000" required>{{ is_string(old('body')) ? old('body') : '' }}</textarea>
        <button class="button" type="submit">Save draft and open editor</button>
    </form>
</dialog>
