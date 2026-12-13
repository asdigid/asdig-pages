<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin sign-in | XKAR</title>
    <style>
        :root { color-scheme: light; font: 100% system-ui, sans-serif; color: #14263b; background: #f3f6fa }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 1rem; box-sizing: border-box }
        main { width: min(100%, 25rem); background: #fff; border: 1px solid #d9e2ef; border-radius: 1rem; padding: clamp(1.25rem, 5vw, 2rem); box-sizing: border-box }
        h1 { font-size: 1.5rem; margin: 1.25rem 0 .625rem }
        p, ul { line-height: 1.5 }
        form { display: grid; gap: .625rem; margin-block: 1.25rem }
        input, button { font: inherit }
        input { color: inherit; border: 1px solid #9cacc1; border-radius: .5rem; padding: .7rem }
        button { border: 0; border-radius: .5rem; background: #164cc1; color: #fff; padding: .75rem; margin-top: .5rem; cursor: pointer }
        a { color: #164cc1; text-underline-offset: .15em }
        [role=alert] { color: #92242e }
    </style>
</head>
<body>
<main>
    <a href="{{ url('/') }}"><img src="{{ asset('xkar-logo-light.svg') }}" alt="XKAR home" width="122" height="35"></a>
    <h1>Admin sign-in</h1>
    @if ($forbidden ?? false)
        <p role="alert">This account does not have CMS access.</p>
    @endif
    @if ($errors->any())
        <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @unless ($signedIn ?? false)
        @php($username = config('fortify.username', 'email'))
        <form method="post" action="{{ route('xkar.admin.login.store') }}" data-admin-login-session="/account/login-session">
            <p id="admin-login-session-error" role="alert" hidden>Could not refresh the sign-in session. Try signing in again.</p>
            @csrf
            <label for="username">{{ $username === 'email' ? 'Email' : 'Username' }}</label>
            <input id="username" name="{{ $username }}" type="{{ $username === 'email' ? 'email' : 'text' }}" value="{{ old($username) }}" autocomplete="username" required>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="submit">Sign in</button>
        </form>
        @if (Route::has('password.request'))
            <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
        @endif
    @else
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Sign out</button>
        </form>
    @endunless
    <p><a href="{{ route('login') }}">User sign-in</a></p>
</main>
<script src="/xkar-admin-login-session.js?v=1" defer></script>
</body>
</html>
