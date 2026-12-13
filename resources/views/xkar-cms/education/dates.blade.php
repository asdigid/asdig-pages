@foreach (['starts_at' => 'Starts', 'ends_at' => 'Ends'] as $field => $label)
    <label for="education-{{ $field }}">{{ $label }} ({{ config('app.timezone') }})</label>
    <input id="education-{{ $field }}" name="{{ $field }}" type="datetime-local" required
        value="{{ old($field, isset($record->$field) ? \Illuminate\Support\Carbon::parse($record->$field)->format('Y-m-d\TH:i') : '') }}">
@endforeach
