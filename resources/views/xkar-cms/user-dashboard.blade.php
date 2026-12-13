@extends('xkar-layout')
@section('title', 'Dashboard')
@section('content')
<section><div class="wrap">
    <h1>Your dashboard</h1>
    <p>Welcome, {{ auth()->user()->name }}.</p>
    <div class="grid">
        @if (\Illuminate\Support\Facades\Route::has('profile.edit'))
            <article><h2><a href="{{ route('profile.edit') }}">Account settings</a></h2><p>Manage your profile and password.</p></article>
        @endif
        <article><h2><a href="{{ route('home') }}">Visit XKAR</a></h2><p>Browse stories, services, and projects.</p></article>
    </div>
    <form method="post" action="{{ route('logout') }}" class="actions">
        @csrf
        <button class="button" type="submit">Sign out</button>
    </form>
</div></section>
@endsection
