@extends('xkar-cms.workspace')
@section('title', $label)
@section('content')
<h1>{{ $label }}</h1>
@include('xkar-cms.page-description', ['description' => $module === 'education'
    ? 'School admissions is the first Education feature in development.'
    : 'The product catalog is the first Store feature in development.'])
<a href="{{ route('xkar.modules.settings') }}">Module settings</a>
@endsection
