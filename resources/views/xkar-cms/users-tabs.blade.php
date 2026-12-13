<nav class="xkar-menu-tabs" data-workspace-tabs aria-label="Users sections">
    @if (\App\Support\XkarAccess::canSee(auth()->id(), 'users'))
        <a href="{{ route('xkar.admin.users') }}" @if (request()->routeIs('xkar.admin.users')) aria-current="page" @endif>Accounts</a>
    @endif
    <a href="{{ route('xkar.admin.profile.edit') }}" @if (request()->routeIs('xkar.admin.profile.edit')) aria-current="page" @endif>Profile</a>
</nav>
