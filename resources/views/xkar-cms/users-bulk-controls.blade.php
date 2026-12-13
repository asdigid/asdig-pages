<form id="xkar-users-bulk" data-users-bulk action="{{ route('xkar.admin.users.bulk') }}" method="post">
    @csrf
    <span data-users-count aria-live="polite">0 selected</span>
    <label for="users-bulk-role">New role</label>
    <select id="users-bulk-role" name="role_id">
        <option value="">User</option>
        @foreach ($assignable as $option)
            <option value="{{ $option->id }}">{{ $option->name }}</option>
        @endforeach
    </select>
    <button type="submit" name="action" value="role" disabled>Change role</button>
    <button type="submit" name="action" value="delete" disabled>Delete selected</button>
</form>
