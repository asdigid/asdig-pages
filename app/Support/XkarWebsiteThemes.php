<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class XkarWebsiteThemes
{
    public const DEFAULT = 'linen-blue';

    public const THEMES = [
        'linen-blue' => ['name' => 'Linen Blue', 'mode' => 'light'],
        'sage-studio' => ['name' => 'Sage Studio', 'mode' => 'light'],
        'midnight-indigo' => ['name' => 'Midnight Indigo', 'mode' => 'dark'],
        'carbon-amber' => ['name' => 'Carbon Amber', 'mode' => 'dark'],
    ];

    public static function active(): string
    {
        $theme = DB::table('xkar_cms_settings')->where('key', 'website_theme')->value('value');

        return isset(self::THEMES[$theme]) ? $theme : self::DEFAULT;
    }
}
