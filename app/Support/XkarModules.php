<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class XkarModules
{
    public const LABELS = ['education' => 'Education', 'store' => 'Store'];

    public static function enabled(): array
    {
        $settings = DB::table('xkar_cms_settings')
            ->whereIn('key', ['module_education', 'module_store'])
            ->pluck('value', 'key');

        return array_filter(self::LABELS, fn (string $module) => (string) $settings->get('module_'.$module) === '1', ARRAY_FILTER_USE_KEY);
    }
}
