@extends('xkar-layout')
@section('title', 'Your dashboard')

@section('content')
<section class="xkar-member-dashboard" aria-labelledby="xkar-member-heading">
    <div class="wrap">
        <h1 id="xkar-member-heading">Your dashboard</h1>
        <p>Welcome, {{ auth()->user()->name }}.</p>
        <div class="grid">
            @if (\Illuminate\Support\Facades\Route::has('profile.edit'))
                <article>
                    <h2><a href="{{ route('profile.edit') }}">Account settings</a></h2>
                    <p>Manage your profile and password.</p>
                </article>
            @endif
            <article>
                <h2><a href="{{ route('home') }}">Browse the website</a></h2>
                <p>Explore services, projects, and stories.</p>
            </article>
        </div>
        <form method="post" action="{{ route('logout') }}" class="actions">
            @csrf
            <button class="button" type="submit">Sign out</button>
        </form>
    </div>
</section>
@endsection
