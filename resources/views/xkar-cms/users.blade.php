@extends('xkar-cms.workspace')
@section('title', 'Users')
@section('content')
<h1>Users</h1>
@include('xkar-cms.page-description', ['description' => 'Manage accounts, assigned roles, and editorial access.'])
@include('xkar-cms.users-tabs')
<h2>Accounts</h2>

@if (session('saved')) <p role="status">{{ session('saved') }}</p> @endif
@if ($errors->any())
    <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
@php
    $rolesById = $roles->keyBy('id');
    $assignable = $roles->filter(fn ($role) => $actor['owner'] || $role->system_key !== 'administrator');
@endphp
<section data-xkar-users>
    @include('xkar-cms.users-accounts-controls')
    <div data-users-results>
        @include('xkar-cms.users-table')
        <div data-users-loader role="status" hidden>Loading accounts</div>
    </div>
</section>

<details class="cms-editor">
    <summary>Create user</summary>
    <form class="contact-form" method="post" action="{{ route('xkar.admin.users.store') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" name="name" value="{{ old('name') }}" maxlength="255" required>
        <label for="email">Email</label>
        <input id="email" name="email" value="{{ old('email') }}" type="email" maxlength="255" required>
        <label for="password">Initial password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="64" required>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <label for="new-user-role">Role</label>
        <select id="new-user-role" name="role_id">
            <option value="">User</option>
            @foreach ($assignable as $option)
                <option value="{{ $option->id }}" @selected((string) old('role_id') === (string) $option->id)>{{ $option->name }}</option>
            @endforeach
        </select>
        <button class="button" type="submit">Create user</button>
    </form>
</details>

@if ($actor['owner'])
    <h2>Custom roles</h2>
    <details class="cms-editor">
        <summary>Create role</summary>
        <form class="contact-form" method="post" action="{{ route('xkar.admin.roles.store') }}">
            @csrf
            @include('xkar-cms.role-fields', ['role' => null])
            <button class="button" type="submit">Create role</button>
        </form>
    </details>
    @foreach ($roles->whereNull('system_key') as $customRole)
        <details class="cms-editor">
            <summary>{{ $customRole->name }}</summary>
            <form class="contact-form" method="post" action="{{ route('xkar.admin.roles.update', $customRole->id) }}">
                @csrf
                @method('PATCH')
                @include('xkar-cms.role-fields', ['role' => $customRole])
                <button class="button" type="submit">Save permissions</button>
            </form>
        </details>
    @endforeach
@endif
@endsection
