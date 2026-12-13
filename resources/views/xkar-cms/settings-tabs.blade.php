<nav class="xkar-menu-tabs" data-workspace-tabs aria-label="Settings sections">
    <a href="{{ url('/admin/settings') }}" @if ($settingsTab === 'general') aria-current="page" @endif>General Settings</a>
    <a href="{{ route('xkar.publishing.website') }}" @if ($settingsTab === 'homepage') aria-current="page" @endif>Homepage</a>
    @if (\App\Support\XkarAccess::context(auth()->id())['admin'])
        <a href="{{ route('xkar.workflow.redirects') }}" @if ($settingsTab === 'redirects') aria-current="page" @endif>URL Redirects</a>
        <a href="{{ route('xkar.modules.settings') }}" @if ($settingsTab === 'modules') aria-current="page" @endif>Modules</a>
    @endif
</nav>
