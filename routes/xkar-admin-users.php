<?php

use App\Support\XkarWebsiteThemes;

use App\Models\User;
use App\Support\XkarAccess;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

$manageUsers = static function (Request $request): array {
    $access = XkarAccess::context($request->user()->getAuthIdentifier());
    abort_unless($access['admin'], 403);

    return $access;
};

$changeRole = static function ($userId, ?int $roleId, array $actor): void {
    abort_if((string) $userId === XkarAccess::ownerId(), 403, 'The Owner role is protected.');
    $current = DB::table('xkar_cms_user_roles as membership')->join('xkar_cms_roles as role', 'role.id', '=', 'membership.role_id')
        ->where('membership.user_id', $userId)->value('role.system_key');
    $next = $roleId === null ? null : DB::table('xkar_cms_roles')->where('id', $roleId)->first(['system_key']);
    abort_if($roleId !== null && $next === null, 422);

    abort_if(!$actor['owner'] && ($current === 'administrator' || $next?->system_key === 'administrator'), 403);
    if ($roleId === null) {
        DB::table('xkar_cms_user_roles')->where('user_id', $userId)->delete();
    } else {
        DB::table('xkar_cms_user_roles')->upsert([['user_id' => $userId, 'role_id' => $roleId]], ['user_id'], ['role_id']);
    }
};

$deleteUser = static function (User $account, array $actor, $actorId): void {
    $id = $account->getKey();
    abort_if((string) $id === XkarAccess::ownerId(), 403, 'The Owner account is protected.');
    abort_if((string) $id === (string) $actorId, 403);
    abort_if(!$actor['owner'] && XkarAccess::context($id)['admin'], 403);
    $account->delete();
};

Route::middleware('auth')->prefix('admin')->group(function () use ($manageUsers, $changeRole, $deleteUser) {
    Route::get('appearance', function (Request $request) use ($manageUsers) {
        $manageUsers($request);

        return view('xkar-cms.appearance');
    })->name('xkar.admin.appearance');

    Route::post('appearance/website-theme', function (Request $request) use ($manageUsers) {
        $manageUsers($request);
        $data = $request->validate(['theme' => ['required', Rule::in(array_keys(XkarWebsiteThemes::THEMES))]]);
        DB::table('xkar_cms_settings')->upsert(
            [
                ['key' => 'website_design', 'value' => 'current'],
                ['key' => 'website_theme', 'value' => $data['theme']],
            ],
            ['key'],
            ['value'],
        );

        return redirect()->route('xkar.admin.appearance', [], 303)->with('saved', 'Website theme applied.');
    })->name('xkar.admin.appearance.website-theme');

    Route::get('appearance/preview/{theme}', function (Request $request, string $theme) use ($manageUsers) {
        $manageUsers($request);
        abort_unless(isset(XkarWebsiteThemes::THEMES[$theme]), 404);

        return response()->view('xkar-home', ['websiteThemePreview' => $theme])
            ->header('Cache-Control', 'private, no-store');
    })->name('xkar.admin.appearance.preview');

    Route::get('users', function (Request $request) use ($manageUsers) {
        $actor = $manageUsers($request);
        $ownerId = XkarAccess::ownerId();
        $roles = DB::table('xkar_cms_roles')->orderBy('name')->get();
        $queryText = $request->query('q');
        $roleFilter = $request->query('role');
        $filters = [
            'q' => is_string($queryText) ? mb_substr(trim($queryText), 0, 120) : '',
            'role' => is_string($roleFilter) ? $roleFilter : '',
        ];
        $query = User::query()->leftJoin('xkar_cms_user_roles as membership', 'membership.user_id', '=', 'users.id')
            ->select('users.id', 'users.name', 'users.email', 'membership.role_id');

        if ($filters['q'] !== '') {
            $search = '%'.$filters['q'].'%';
            $query->where(function ($query) use ($search) {
                $query->whereLike('users.name', $search)->orWhereLike('users.email', $search);
            });
        }
        if ($filters['role'] === 'owner') {
            $query->where('users.id', $ownerId);
        } elseif ($filters['role'] === 'user') {
            $query->whereNull('membership.role_id')->where('users.id', '!=', $ownerId);
        } elseif (ctype_digit($filters['role']) && $roles->contains(fn ($role) => (string) $role->id === $filters['role'])) {
            $query->where('membership.role_id', $filters['role'])->where('users.id', '!=', $ownerId);
        } else {
            $filters['role'] = '';
        }

        $users = $query->orderBy('users.name')->orderBy('users.id')->paginate(25)->appends(array_filter(
            $filters, static fn ($value) => $value !== '',
        ));

        return view($request->header('X-XKAR-Users-Table') === '1' ? 'xkar-cms.users-table' : 'xkar-cms.users',
            compact('actor', 'ownerId', 'roles', 'users', 'filters'));
    })->name('xkar.admin.users');

    $passwordRules = ['required', 'string', 'min:12', 'max:64', 'confirmed',
        static function ($attribute, $value, $fail) {
            if (is_string($value) && strlen($value) > 72) {
                $fail('The password must be at most 72 bytes.');
            }
        }];

    Route::post('users', function (Request $request) use ($manageUsers, $changeRole, $passwordRules) {
        $actor = $manageUsers($request);
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => $passwordRules,
            'role_id' => ['nullable', 'integer', 'exists:xkar_cms_roles,id'],
        ]);

        try {
            DB::transaction(function () use ($data, $actor, $changeRole) {
                $user = new User();
                $user->forceFill([
                    'name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']),
                ])->save();
                $changeRole($user->getKey(), isset($data['role_id']) ? (int) $data['role_id'] : null, $actor);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'This email is already in use.']);
        }

        return redirect()->route('xkar.admin.users')->with('saved', 'User created.');
    })->name('xkar.admin.users.store');

    Route::patch('users/{user}/password', function (Request $request, int $user) use ($manageUsers, $passwordRules) {
        $actor = $manageUsers($request);
        abort_if((string) $user === XkarAccess::ownerId()
            || (string) $user === (string) $request->user()->getAuthIdentifier(), 403);

        DB::transaction(function () use ($request, $user, $actor, $passwordRules) {
            $account = User::query()->lockForUpdate()->findOrFail($user);
            abort_if(!$actor['owner'] && XkarAccess::context($account->getKey())['admin'], 403);

            $data = $request->validateWithBag('userPassword'.$user, [
                'current_password' => ['required', 'current_password'],
                'password' => $passwordRules,
            ], [], ['current_password' => 'your password', 'password' => 'new password']);

            $account->forceFill([
                'password' => Hash::make($data['password']),
                'remember_token' => null,
            ])->save();
            \Illuminate\Support\Facades\Password::broker()->deleteToken($account);

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $account->getKey())->delete();
            }
        }, 3);

        return back()->with('saved', 'Password reset.');
    })->whereNumber('user')->middleware('throttle:10,1')->name('xkar.admin.users.password');

    Route::patch('users/{user}/role', function (Request $request, int $user) use ($manageUsers, $changeRole) {
        $actor = $manageUsers($request);
        $data = $request->validate(['role_id' => ['present', 'nullable', 'integer', 'exists:xkar_cms_roles,id']]);
        DB::transaction(function () use ($user, $data, $actor, $changeRole) {
            User::query()->lockForUpdate()->findOrFail($user);
            $changeRole($user, isset($data['role_id']) ? (int) $data['role_id'] : null, $actor);
        }, 3);

        return back()->with('saved', 'Role updated.');
    })->whereNumber('user')->name('xkar.admin.users.role');

    Route::delete('users/{user}', function (Request $request, int $user) use ($manageUsers, $deleteUser) {
        $actor = $manageUsers($request);
        DB::transaction(function () use ($request, $user, $actor, $deleteUser) {
            $account = User::query()->lockForUpdate()->findOrFail($user);
            $deleteUser($account, $actor, $request->user()->getAuthIdentifier());
        }, 3);

        return redirect()->route('xkar.admin.users')->with('saved', 'User deleted.');
    })->whereNumber('user')->name('xkar.admin.users.destroy');

    Route::post('users/bulk', function (Request $request) use ($manageUsers, $changeRole, $deleteUser) {
        $actor = $manageUsers($request);
        $data = $request->validate([
            'action' => ['required', Rule::in(['role', 'delete'])],
            'user_ids' => ['required', 'array', 'min:1', 'max:25'],
            'user_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'role_id' => ['present_if:action,role', 'nullable', 'integer', 'exists:xkar_cms_roles,id'],
            'confirm_delete' => ['accepted_if:action,delete'],
        ]);
        $actorId = $request->user()->getAuthIdentifier();
        $ids = array_map('intval', $data['user_ids']);
        sort($ids, SORT_NUMERIC);

        DB::transaction(function () use ($ids, $data, $actor, $actorId, $changeRole, $deleteUser) {
            $accounts = User::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            abort_unless($accounts->count() === count($ids), 409, 'An account no longer exists. Refresh the table and try again.');

            foreach ($accounts as $account) {
                if ($data['action'] === 'delete') {
                    $deleteUser($account, $actor, $actorId);
                } else {
                    $changeRole($account->getKey(), isset($data['role_id']) ? (int) $data['role_id'] : null, $actor);
                }
            }
        }, 3);

        $message = count($ids).($data['action'] === 'delete' ? ' accounts deleted.' : ' account roles updated.');

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->route('xkar.admin.users')->with('saved', $message);
    })->name('xkar.admin.users.bulk');

    Route::post('users/roles', function (Request $request) use ($manageUsers) {
        abort_unless($manageUsers($request)['owner'], 403);
        $data = $request->validate([
            'role_name' => ['required', 'string', 'max:80', 'not_regex:/^owner$/i', 'unique:xkar_cms_roles,name'],
            'permissions' => 'required|array:pages,stories,portfolio',
            'permissions.pages' => 'required|integer|between:0,3',
            'permissions.stories' => 'required|integer|between:0,3',
            'permissions.portfolio' => 'required|integer|between:0,3',
        ]);
        DB::table('xkar_cms_roles')->insert([
            'name' => $data['role_name'], 'permissions' => json_encode($data['permissions'], JSON_THROW_ON_ERROR),
        ]);

        return back()->with('saved', 'Role created.');
    })->name('xkar.admin.roles.store');

    Route::patch('users/roles/{role}', function (Request $request, int $role) use ($manageUsers) {
        abort_unless($manageUsers($request)['owner'], 403);
        $record = DB::table('xkar_cms_roles')->where('id', $role)->first();
        abort_if($record === null, 404);
        abort_if($record->system_key !== null, 403);
        $data = $request->validate([
            'role_name' => ['required', 'string', 'max:80', 'not_regex:/^owner$/i', Rule::unique('xkar_cms_roles', 'name')->ignore($role)],
            'permissions' => 'required|array:pages,stories,portfolio',
            'permissions.pages' => 'required|integer|between:0,3',
            'permissions.stories' => 'required|integer|between:0,3',
            'permissions.portfolio' => 'required|integer|between:0,3',
        ]);
        DB::table('xkar_cms_roles')->where('id', $role)->whereNull('system_key')->update([
            'name' => $data['role_name'], 'permissions' => json_encode($data['permissions'], JSON_THROW_ON_ERROR),
        ]);

        return back()->with('saved', 'Role updated.');
    })->whereNumber('role')->name('xkar.admin.roles.update');
});
