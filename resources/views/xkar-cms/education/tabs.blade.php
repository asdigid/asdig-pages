<h1>Admissions</h1>
@include('xkar-cms.page-description', ['description' => 'Manage school admissions inquiries.'])
<nav class="xkar-menu-tabs" aria-label="Admissions sections">
    <a href="{{ route('xkar.education.inbox') }}" @if (request()->routeIs('xkar.education.inbox')) aria-current="page" @endif>Inbox</a>
    <a href="{{ route('xkar.education.settings') }}" @if (request()->routeIs('xkar.education.settings')) aria-current="page" @endif>Settings</a>
</nav>
