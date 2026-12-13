<form data-users-filter method="get" action="{{ route('xkar.admin.users') }}">
    <label for="users-query">Search name or email</label>
    <input id="users-query" name="q" type="search" maxlength="120" value="{{ $filters['q'] ?? '' }}">
    <label for="users-role">Role</label>
    <select id="users-role" name="role">
        <option value="">All roles</option>
        <option value="owner" @selected(($filters['role'] ?? '') === 'owner')>Owner</option>
        <option value="user" @selected(($filters['role'] ?? '') === 'user')>User</option>
        @foreach ($roles as $option)
            <option value="{{ $option->id }}" @selected((string) ($filters['role'] ?? '') === (string) $option->id)>{{ $option->name }}</option>
        @endforeach
    </select>
    <button type="submit">Filter</button>
    <button type="button" data-users-clear>Clear</button>
</form>
<p data-users-feedback role="status" aria-live="polite" hidden></p>
<dialog data-users-details aria-labelledby="users-details-title">
    <h2 id="users-details-title">Account details</h2>
    <dl>
        <dt>Name</dt><dd data-user-detail="name"></dd>
        <dt>Email</dt><dd data-user-detail="email"></dd>
        <dt>Role</dt><dd data-user-detail="role"></dd>
    </dl>
    <form method="dialog"><button type="submit">Close</button></form>
</dialog>
