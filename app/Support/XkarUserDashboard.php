<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

final class XkarUserDashboard
{
    public static function enabled(): bool
    {
        return (DB::table('xkar_cms_settings')->where('key', 'user_dashboard_enabled')->value('value') ?? '1') === '1';
    }

    public static function isAdmin(Authenticatable $user): bool
    {
        $admin = DB::table('xkar_cms_settings')->where('key', 'admin_user_id')->value('value');
        return $admin !== null && (string) $user->getAuthIdentifier() === (string) $admin;
    }

    public static function memberFallback(): string
    {
        return Route::has('profile.edit') ? route('profile.edit') : url('/');
    }

    public static function accountUrl(): string
    {
        $user = auth()->user();
        if (!$user) {
            return route('login');
        }
        if (self::isAdmin($user)) {
            return Route::has('xkar.admin.dashboard') ? route('xkar.admin.dashboard') : url('/admin');
        }
        return self::enabled() ? route('dashboard') : self::memberFallback();
    }
}
