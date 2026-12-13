@extends('xkar-cms.workspace')
@section('title', 'Modules')
@section('content')
<h1>Settings</h1>
@include('xkar-cms.page-description', ['description' => 'Configure site defaults, homepage sections, and publishing preferences.'])
@include('xkar-cms.settings-tabs', ['settingsTab' => 'modules'])
<h2>Modules</h2>
@include('xkar-cms.page-description', ['description' => 'Choose which modules appear in the admin sidebar.'])
@include('xkar-cms.workflow-feedback')

<div class="dashboard-grid">
    @foreach (\App\Support\XkarModules::LABELS as $module => $label)
        @php
            $enabled = isset($enabledModules[$module]);
        @endphp
        <section class="card">
            <h3>{{ $label }}</h3>
            <p>{{ $enabled ? 'Enabled' : 'Disabled' }}</p>
            <form method="post" action="{{ route('xkar.modules.update', $module) }}">
                @csrf
                <button type="submit" name="enabled" value="{{ $enabled ? '0' : '1' }}">{{ $enabled ? 'Disable' : 'Enable' }} {{ $label }}</button>
            </form>
            @if ($enabled)
                <p><a href="{{ route('xkar.modules.workspace', $module) }}">Open {{ $label }}</a></p>
            @endif
        </section>
    @endforeach
</div>
@endsection
