@if (in_array($kind, ['pages', 'stories'], true))
    @if (!empty($entry->created_at))
        <p>Created <time datetime="{{ \Illuminate\Support\Carbon::parse($entry->created_at)->toAtomString() }}">{{ \Illuminate\Support\Carbon::parse($entry->created_at)->format('d M Y, H:i') }}</time></p>
    @endif
    <label for="published_at">Publication date and time</label>
    <input type="datetime-local" id="published_at" name="published_at"
        value="{{ old('published_at', empty($entry->published_at) ? '' : \Illuminate\Support\Carbon::parse($entry->published_at)->format('Y-m-d\TH:i')) }}">
    <p>Uses {{ config('app.timezone') }}. Leave blank to use the current time on first publication. The Status field controls when the entry goes live.</p>
@endif
