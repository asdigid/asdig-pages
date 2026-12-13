<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

final class XkarAdmissions
{
    public const STATUSES = [
        'new' => 'New',
        'following_up' => 'Following up',
        'closed' => 'Closed',
    ];

    public const PAGE_SETTING = 'education_admissions_page';

    public static function pages()
    {
        return XkarWorkflow::entries()->where('kind', 'pages')->where('published', true)->whereNull('parent_id');
    }

    public static function pageId(): int
    {
        return (int) DB::table('xkar_cms_settings')->where('key', self::PAGE_SETTING)->value('value');
    }

    public static function formTarget(int $pageId): string
    {
        return URL::temporarySignedRoute('xkar.education.submit', now()->addHours(2), ['page' => $pageId]);
    }
}
