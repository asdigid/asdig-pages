@if ($section === 'programs')
    <label for="education-type">Program type</label>
    <select id="education-type" name="category" required>
        @foreach (\App\Support\XkarEducation::PROGRAM_TYPES as $key => $label)
            <option value="{{ $key }}" @selected(old('category', $entry->category ?? '') === $key)>{{ $label }}</option>
        @endforeach
    </select>
@endif
@if (in_array($section, ['programs', 'directory'], true))
    <label for="education-group">{{ $section === 'directory' ? 'Role or department' : 'Faculty or department' }}</label>
    <input id="education-group" name="group_name" maxlength="120" value="{{ old('group_name', $entry->group_name ?? '') }}" @required($section === 'directory')>
@endif
@if ($section === 'calendar')
    @include('xkar-cms.education.dates', ['record' => $entry])
    <label for="education-location">Location</label>
    <input id="education-location" name="location" maxlength="160" value="{{ old('location', $entry->location ?? '') }}">
@endif
