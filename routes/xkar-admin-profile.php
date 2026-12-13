<?php

use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Support\XkarAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

$authorizeProfile = static function (Request $request): void {
    abort_unless(XkarAccess::landing($request->user()->getAuthIdentifier()) !== null, 403);
};

Route::middleware('auth')->prefix('admin/users')->group(function () use ($authorizeProfile) {
    Route::get('profile', static function (Request $request) use ($authorizeProfile) {
        $authorizeProfile($request);
        $user = $request->user();
        $id = $user->getAuthIdentifier();
        $access = XkarAccess::context($id);
        $roleName = $access['owner'] ? 'Owner' : (DB::table('xkar_cms_user_roles as membership')
            ->join('xkar_cms_roles as role', 'role.id', '=', 'membership.role_id')
            ->where('membership.user_id', $id)->value('role.name') ?? 'User');

        $responsibilities = [];
        foreach (XkarAccess::SECTIONS as $section => $label) {
            $level = XkarAccess::level($id, $section);
            $responsibilities[$label] = [
                'level' => XkarAccess::LEVELS[$level] ?? XkarAccess::LEVELS[0],
                'description' => match ($level) {
                    1 => 'Create drafts and work on your own unpublished items.',
                    2 => 'Create drafts and work on any unpublished item.',
                    3 => 'Work on drafts and published items, publish content, and run bulk actions.',
                    default => null,
                },
            ];
        }

        return view('xkar-cms.admin-profile', compact('user', 'access', 'roleName', 'responsibilities'));
    })->name('xkar.admin.profile.edit');

    Route::patch('profile', static function (Request $request) use ($authorizeProfile) {
        $authorizeProfile($request);

        app()->call([app(ProfileController::class), 'update']);

        return to_route('xkar.admin.profile.edit')->with('saved', 'Profile saved.');
    })->name('xkar.admin.profile.update');

    Route::put('profile/password', static function (Request $request) use ($authorizeProfile) {
        $authorizeProfile($request);

        try {
            app()->call([app(PasswordController::class), 'update']);
        } catch (ValidationException $exception) {
            throw $exception->errorBag('adminPassword')->redirectTo(route('xkar.admin.profile.edit', [
                'change_password' => 1,
            ]));
        }

        return to_route('xkar.admin.profile.edit')->with('saved', 'Password changed.');
    })->name('xkar.admin.profile.password.update');
});
