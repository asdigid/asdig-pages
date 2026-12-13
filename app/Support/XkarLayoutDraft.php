<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class XkarLayoutDraft
{
    private const KEY = 'website_layout_workflow';
    private const SETTINGS = ['public_menu', 'publishing_home'];

    public static function saved(): array
    {
        return self::decode(DB::table('xkar_cms_settings')->where('key', self::KEY)->value('value'));
    }

    public static function settings(string $key): array
    {
        return request()->attributes->get('xkar.layout.preview', [])[$key]
            ?? self::decode(DB::table('xkar_cms_settings')->where('key', $key)->value('value'));
    }

    public static function draft(string $key): array
    {
        return self::saved()['draft'][$key] ?? self::settings($key);
    }

    public static function save(string $key, array $settings): void
    {
        self::edit(function (array $state) use ($key, $settings) {
            $state['draft'][$key] = $settings;

            return $state;
        });
    }

    public static function promote(string $action, string $version): void
    {
        self::edit(function (array $state) use ($action, $version) {
            if (!hash_equals(self::version($state), $version)) {
                throw ValidationException::withMessages(['layout' => 'The layout draft changed. Reload and review the latest version.']);
            }

            $target = $action === 'apply' ? ($state['draft'] ?? []) : ($state['previous'] ?? []);
            if ($target === []) {
                throw ValidationException::withMessages(['layout' => 'There is no layout version for this action.']);
            }

            $previous = [];
            foreach (self::SETTINGS as $key) {
                $previous[$key] = self::settings($key);
                self::write($key, $target[$key] ?? $previous[$key]);
            }
            $state['previous'] = $previous;
            if ($action === 'apply') {
                unset($state['draft']);
            }

            return $state;
        });
    }

    public static function version(array $state): string
    {
        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }

    private static function edit(callable $update): void
    {
        DB::transaction(function () use ($update) {
            DB::table('xkar_cms_settings')->insertOrIgnore(['key' => self::KEY, 'value' => '{}']);
            $row = DB::table('xkar_cms_settings')->where('key', self::KEY)->lockForUpdate()->first();
            self::write(self::KEY, $update(self::decode($row->value)));
        }, 3);
    }

    private static function write(string $key, array $settings): void
    {
        DB::table('xkar_cms_settings')->upsert([
            ['key' => $key, 'value' => json_encode($settings, JSON_THROW_ON_ERROR)],
        ], ['key'], ['value']);
    }

    private static function decode(?string $value): array
    {
        return json_decode($value ?? '{}', true) ?: [];
    }
}
