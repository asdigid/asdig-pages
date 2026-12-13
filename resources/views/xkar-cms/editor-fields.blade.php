@if ($kind === 'pages')
    @php
        $canHaveParent = !$entry || !\App\Support\XkarWorkflow::entries()->where('parent_id', $entry->id)->exists();
        $parentQuery = \Illuminate\Support\Facades\DB::table('xkar_cms_entries')
            ->where('kind', 'pages')->whereNull('parent_id')->where('id', '!=', $entry->id ?? 0);
        \App\Support\XkarAccess::restrictParentOptions(
            $parentQuery,
            \App\Support\XkarAccess::level(auth()->id(), $kind),
            auth()->id(),
            $entry->parent_id ?? null,
        );
        $parentOptions = $canHaveParent ? $parentQuery->orderBy('title')->get(['id', 'title']) : collect();
    @endphp
    <label for="parent_id">Parent page</label>
    <select id="parent_id" name="parent_id">
        <option value="">Top-level page</option>
        @foreach ($parentOptions as $option)
            <option value="{{ $option->id }}" @selected((string) old('parent_id', $entry->parent_id ?? '') === (string) $option->id)>{{ $option->title }}</option>
        @endforeach
    </select>
@endif
@if (in_array($kind, ['pages', 'portfolio'], true))
    <label for="display_order">Display order</label>
    <input id="display_order" name="display_order" type="number" min="0" max="1000000" value="{{ old('display_order', $entry->display_order ?? 100) }}">
@endif
@if ($kind === 'portfolio')
    <label for="project_url">Project URL</label>
    <input id="project_url" name="project_url" type="url" maxlength="2048" value="{{ old('project_url', $entry->project_url ?? '') }}">
    <label for="screenshot_url">Screenshot URL</label>
    <input id="screenshot_url" name="screenshot_url" type="url" maxlength="2048" value="{{ old('screenshot_url', $entry->screenshot_url ?? '') }}">
@endif
