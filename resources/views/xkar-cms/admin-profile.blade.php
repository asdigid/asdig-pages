@extends('xkar-cms.workspace')

@section('title', 'Users / Profile')
@section('content')
<section><div class="wrap">
    <h1>Users</h1>
    @include('xkar-cms.page-description', ['description' => 'Manage accounts, assigned roles, and editorial access.'])
    @include('xkar-cms.users-tabs')
    @php($showRole = request()->query('tab') === 'role')
    <nav class="xkar-menu-tabs" data-workspace-tabs aria-label="Profile sections">
        <a href="{{ route('xkar.admin.profile.edit') }}" @if (!$showRole) aria-current="page" @endif>Profile details</a>
        <a href="{{ route('xkar.admin.profile.edit', ['tab' => 'role']) }}" @if ($showRole) aria-current="page" @endif>Role &amp; responsibilities</a>
    </nav>
    @if (session('saved'))
        <p role="status">{{ session('saved') }}</p>
    @endif
    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if ($showRole)
    <section aria-labelledby="profile-responsibilities">
        <h2 id="profile-responsibilities">Role and responsibilities</h2>
        @include('xkar-cms.page-description', ['description' => 'Review your assigned role and what it allows you to do.'])
        <p><strong>Role</strong> {{ $roleName }}</p>
        <h3>You can</h3>
        <ul>
            <li>Update your profile and change your password.</li>
            <li>View and upload items in the Media Library.</li>
            @if ($access['admin'])
                <li>Manage eligible user accounts and website settings.</li>
            @endif
            @if ($access['owner'])
                <li>Create and edit custom editorial roles.</li>
            @endif
        </ul>
        <dl>
            @foreach ($responsibilities as $section => $permission)
                <dt>{{ $section }}</dt>
                <dd>
                    <strong>{{ $permission['level'] }}</strong>
                    @if ($permission['description']) <span>{{ $permission['description'] }}</span> @endif
                </dd>
            @endforeach
        </dl>
    </section>

    @else
    <h2>Profile details</h2>
    @include('xkar-cms.page-description', ['description' => 'Update your name, email address, or password.'])
    <form class="contact-form" method="post" action="{{ route('xkar.admin.profile.update') }}">
        @csrf
        @method('PATCH')

        <label for="profile-name">Name</label>
        <input id="profile-name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="255" required>

        <label for="profile-email">Email</label>
        <input id="profile-email" type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" maxlength="255" required>

        <label for="profile-role">Role</label>
        <input id="profile-role" type="text" value="{{ $roleName }}" readonly>

        <div class="xkar-profile-password-actions">
            <button type="submit">Save profile</button>
            <button type="submit" form="profile-password-open-form" data-profile-password-open>Change password</button>
        </div>
    </form>
    <form id="profile-password-open-form" method="get" action="{{ route('xkar.admin.profile.edit') }}">
        <input type="hidden" name="change_password" value="1">
    </form>

    <dialog class="xkar-profile-password" id="profile-password-dialog" aria-labelledby="profile-password-title"
        @if (request()->boolean('change_password') || $errors->adminPassword->any()) open data-profile-password-auto @endif>
        <h2 id="profile-password-title">Change password</h2>
        @if ($errors->adminPassword->any())
            <ul role="alert">
                @foreach ($errors->adminPassword->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form class="contact-form" method="post" action="{{ route('xkar.admin.profile.password.update') }}">
            @csrf
            @method('PUT')

            <label for="profile-current-password">Current password</label>
            <input id="profile-current-password" name="current_password" type="password" autocomplete="current-password" required autofocus>

            <label for="profile-new-password">New password</label>
            <input id="profile-new-password" name="password" type="password" autocomplete="new-password" required>

            <label for="profile-confirm-password">Confirm new password</label>
            <input id="profile-confirm-password" name="password_confirmation" type="password" autocomplete="new-password" required>

            <div class="xkar-profile-password-actions">
                <button type="button" data-profile-password-generate hidden>Generate password</button>
                <button type="button" data-profile-password-show aria-controls="profile-current-password profile-new-password profile-confirm-password" hidden>Show passwords</button>
            </div>
            <p data-profile-password-status role="status" hidden></p>

            <div class="xkar-profile-password-actions">
                <button type="submit">Change password</button>
                <a data-profile-password-close href="{{ route('xkar.admin.profile.edit') }}">Cancel</a>
            </div>
        </form>
    </dialog>
    @endif
</div></section>
@endsection
