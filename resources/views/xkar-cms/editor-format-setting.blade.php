<label for="default_editor_format">Default content format</label>
<select id="default_editor_format" name="default_editor_format" aria-describedby="default-editor-format-help">
    @foreach (\App\Support\XkarEditorFormat::OPTIONS as $format => $label)
        <option value="{{ $format }}" @selected(old('default_editor_format', \App\Support\XkarEditorFormat::defaultForNew()) === $format)>{{ $label }}</option>
    @endforeach
</select>
<p id="default-editor-format-help">Applies when you create a page or story.</p>
