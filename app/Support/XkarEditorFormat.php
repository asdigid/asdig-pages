<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class XkarEditorFormat
{
    public const SETTING = 'default_editor_format';
    public const OPTIONS = [
        'rich' => 'Rich text',
        'markdown' => 'Markdown',
        'plain' => 'Plain text',
    ];

    public static function defaultForNew(): string
    {
        $stored = DB::table('xkar_cms_settings')->where('key', self::SETTING)->value('value');

        return is_string($stored) && isset(self::OPTIONS[$stored]) ? $stored : 'rich';
    }

    public static function selected(string $kind, ?object $entry): string
    {
        $saved = $entry !== null
            ? ($entry->body_format ?? 'plain')
            : (in_array($kind, ['pages', 'stories'], true) ? self::defaultForNew() : 'markdown');

        $selected = old('body_format', $saved);

        return is_string($selected) && isset(self::OPTIONS[$selected]) ? $selected : $saved;
    }
}
