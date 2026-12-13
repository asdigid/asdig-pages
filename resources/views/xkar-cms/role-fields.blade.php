<label>
    Role name
    <input name="role_name" maxlength="80" value="{{ $role->name ?? '' }}" required>
</label>
@php
    $permissions = json_decode($role->permissions ?? '{}', true);
@endphp
@foreach (\App\Support\XkarAccess::SECTIONS as $section => $label)
    <label>
        {{ $label }}
        <select name="permissions[{{ $section }}]">
            @foreach (\App\Support\XkarAccess::LEVELS as $value => $level)
                <option value="{{ $value }}" @selected((int) ($permissions[$section] ?? 0) === $value)>{{ $level }}</option>
            @endforeach
        </select>
    </label>
@endforeach
