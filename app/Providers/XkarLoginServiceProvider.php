<?php

namespace App\Providers;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

final class XkarLoginServiceProvider extends ServiceProvider
{
    public static function isCmsAdmin($user): bool
    {
        if ($user === null) {
            return false;
        }

        $adminId = DB::table('xkar_cms_settings')->where('key', 'admin_user_id')->value('value');

        return $adminId !== null && (string) $user->getAuthIdentifier() === (string) $adminId;
    }

    public function boot(): void
    {
        Authenticate::redirectUsing(static function (Request $request): string {
            return $request->is('admin', 'admin/*')
                ? route('xkar.admin.login')
                : route('login');
        });
    }
}
