<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class XkarAccess
{
    public const SECTIONS = ['pages' => 'Pages', 'stories' => 'Stories', 'portfolio' => 'Portfolio'];
    public const LEVELS = [0 => 'No access', 1 => 'Author', 2 => 'Editor', 3 => 'Publisher'];

    public static function ownerId(): string
    {
        return (string) DB::table('xkar_cms_owner_guard')->oldest('user_id')->value('user_id');
    }

    public static function context($id): array
    {
        $key = 'xkar.access.'.(string) $id;
        $attributes = request()->attributes;
        if ($attributes->has($key)) {
            return $attributes->get($key);
        }

        $context = ['owner' => false, 'admin' => false, 'levels' => []];
        if ($id !== null) {
            $context['owner'] = self::ownerId() === (string) $id;
            $role = DB::table('xkar_cms_user_roles as memberships')
                ->join('xkar_cms_roles as roles', 'roles.id', '=', 'memberships.role_id')
                ->where('memberships.user_id', $id)->first(['roles.system_key', 'roles.permissions']);
            $context['admin'] = $context['owner'] || $role?->system_key === 'administrator';
            $context['levels'] = json_decode($role?->permissions ?? '{}', true, flags: JSON_THROW_ON_ERROR);
        }

        $attributes->set($key, $context);

        return $context;
    }

    public static function level($id, string $kind): int
    {
        if (!isset(self::SECTIONS[$kind])) {
            return 0;
        }
        $context = self::context($id);

        return $context['admin'] ? 3 : (int) ($context['levels'][$kind] ?? 0);
    }

    public static function landing($id): ?string
    {
        if (self::context($id)['admin']) {
            return 'admin/dashboard';
        }
        foreach (array_keys(self::SECTIONS) as $kind) {
            if (self::level($id, $kind) > 0) {
                return 'admin/'.$kind;
            }
        }

        return null;
    }

    public static function canSee($id, string $section): bool
    {
        if (isset(self::SECTIONS[$section])) {
            return self::level($id, $section) > 0;
        }
        if ($section === 'publishing/media') {
            return self::landing($id) !== null;
        }

        return self::context($id)['admin'];
    }

    public static function authorize(Request $request): void
    {
        $id = $request->user()?->getAuthIdentifier();
        abort_if($id === null, 403);
        if (self::context($id)['admin']) {
            return;
        }

        $path = '/'.$request->path();
        if (preg_match('~^/admin/(pages|stories|portfolio)(?:/[0-9]+(?:/preview)?)?$~D', $path, $match)) {
            abort_unless(self::level($id, $match[1]) > 0, 403);
            return;
        }
        $bulkKind = $path === '/admin/pages/reorder' ? 'pages' : null;
        if (preg_match('~^/admin/(pages|stories|portfolio)/bulk$~D', $path, $match)) {
            $bulkKind = $match[1];
        }
        if ($bulkKind !== null) {
            abort_unless(self::level($id, $bulkKind) >= 3, 403);
            return;
        }
        if ($path === '/admin/publishing/media' && self::landing($id) !== null
            && ($request->isMethod('GET') || $request->isMethod('POST'))) {
            return;
        }

        abort(403);
    }

    public static function restrictEntries($query, int $level, $id): void
    {
        if ($level < 3) {
            $query->where('published', false);
        }
        if ($level === 1) {
            $query->where('created_by', $id);
        }
    }

    public static function restrictParentOptions($query, int $level, $id, $existingParent = null): void
    {
        if ($level === 1) {
            $query->where(function ($options) use ($id, $existingParent) {
                $options->where('published', true)->orWhere('created_by', $id);
                if ($existingParent !== null) {
                    $options->orWhere('id', $existingParent);
                }
            });
        }
    }

    public static function authorizeEntry(?object $entry, int $level, $id): void
    {
        abort_unless($entry && $level > 0, 404);
        if ($level < 3) {
            abort_if((bool) $entry->published, 403);
        }
        if ($level === 1) {
            abort_unless((string) $entry->created_by === (string) $id, 403);
        }
    }
}
