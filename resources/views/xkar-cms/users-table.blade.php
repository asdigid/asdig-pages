@php
    $rolesById = $roles->keyBy('id');
    $assignable = $roles->filter(fn ($role) => $actor['owner'] || $role->system_key !== 'administrator');
@endphp
<div data-users-table-content aria-busy="false">
    @include('xkar-cms.users-bulk-controls')
<div class="cms-table-scroll" style="overflow-x: auto">
<table class="cms-table" style="width: 100%; text-align: start">
    <thead><tr><th scope="col"><input type="checkbox" data-users-select-all aria-label="Select all manageable accounts on this page"></th><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    @forelse ($users as $user)
        @php
            $isOwner = (string) $user->id === $ownerId;
            $role = $rolesById->get($user->role_id);
            $manageable = !$isOwner && ($actor['owner'] || $role?->system_key !== 'administrator');
        @endphp
        <tr data-user-row @if ((string) $user->id === (string) auth()->id()) data-xkar-own-account @endif data-name="{{ $user->name }}" data-email="{{ $user->email }}" data-role="{{ $isOwner ? 'Owner' : ($role->name ?? 'User') }}">
            <td>
                @if ($manageable)
                    <input type="checkbox" name="user_ids[]" form="xkar-users-bulk" value="{{ $user->id }}"
                        data-can-delete="{{ (string) $user->id !== (string) auth()->id() ? '1' : '0' }}"
                        aria-label="Select {{ $user->name }}">
                @endif
            </td>
            <td><button type="button" data-user-open>{{ $user->name }}</button></td>
            <td>{{ $user->email }}</td>
            <td>
                @if ($isOwner)
                    Owner
                @elseif ($manageable)
                    <form method="post" action="{{ route('xkar.admin.users.role', $user->id) }}">
                        @csrf
                        @method('PATCH')
                        <select name="role_id" aria-label="Role for {{ $user->name }}">
                            <option value="">User</option>
                            @foreach ($assignable as $option)
                                <option value="{{ $option->id }}" @selected((string) $option->id === (string) $user->role_id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit">Save role</button>
                    </form>
                @else
                    {{ $role->name ?? 'User' }}
                @endif
            </td>
            <td>
                @if ($isOwner)
                    Protected
                @elseif ($manageable && (string) $user->id !== (string) auth()->id())
                    <details @if ($errors->getBag('userPassword'.$user->id)->any()) open @endif>
                        <summary>Reset password</summary>
                        @foreach ($errors->getBag('userPassword'.$user->id)->all() as $message)
                            <p role="alert">{{ $message }}</p>
                        @endforeach
                        <form class="contact-form" method="post" action="{{ route('xkar.admin.users.password', $user->id) }}">
                            @csrf
                            @method('PATCH')
                            <label for="reset-current-{{ $user->id }}">Your current password</label>
                            <input type="password" id="reset-current-{{ $user->id }}" name="current_password" autocomplete="current-password" required>
                            <label for="reset-new-{{ $user->id }}">New password for {{ $user->name }}</label>
                            <input type="password" id="reset-new-{{ $user->id }}" name="password" autocomplete="new-password" minlength="12" maxlength="64" required>
                            <label for="reset-confirm-{{ $user->id }}">Confirm new password</label>
                            <input type="password" id="reset-confirm-{{ $user->id }}" name="password_confirmation" autocomplete="new-password" required>
                            <button type="submit">Reset password</button>
                        </form>
                    </details>
                    <details>
                        <summary>Delete user</summary>
                        <form method="post" action="{{ route('xkar.admin.users.destroy', $user->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Confirm deletion</button>
                        </form>
                    </details>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="5">No accounts match the filter.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<nav data-users-pages class="cms-pagination" aria-label="User pages">
    @if ($users->previousPageUrl()) <a href="{{ $users->previousPageUrl() }}">Previous</a> @endif
    @if ($users->nextPageUrl()) <a href="{{ $users->nextPageUrl() }}">Next</a> @endif
</nav>
</div>
