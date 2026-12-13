<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview | {{ $entry->title }}</title>
    <style>
        body { margin: 0; background: #e9edf3; color: #19283d; font: 1rem system-ui, sans-serif; }
        fieldset { border: 0; margin: 0; padding: .75rem 1rem; }
        label { margin-inline-end: 1rem; }
        iframe { display: block; box-sizing: border-box; width: 100%; height: 85dvh; margin-inline: auto; border: 1px solid #b0bad0; background: white; }
        fieldset:has(#xkar-preview-mobile:checked) + iframe { width: min(390px, 100%); }
    </style>
</head>
<body>
    <fieldset>
        <legend>Preview width</legend>
        <label><input type="radio" name="viewport" checked> Desktop</label>
        <label><input type="radio" name="viewport" id="xkar-preview-mobile"> Mobile</label>
    </fieldset>
    <iframe title="Page preview" sandbox srcdoc="{{ view('xkar-cms.entry', ['entry' => $entry, 'preview' => $preview])->render() }}"></iframe>
</body>
</html>
