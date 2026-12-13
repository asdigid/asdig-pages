@if (request()->routeIs('xkar.admin.dashboard') && session('xkar_admin_login_confirmed'))
    <dialog id="xkar-admin-login-confirmation" class="xkar-login-confirmation" aria-labelledby="xkar-admin-login-title">
        <form method="dialog">
            <h2 id="xkar-admin-login-title">Signed in</h2>
            <p>You’re signed in to the admin workspace.</p>
            <button type="submit" autofocus>Continue to dashboard</button>
        </form>
    </dialog>
    <link rel="stylesheet" href="{{ asset('xkar-admin-login-modal.css') }}">
    <script src="{{ asset('xkar-admin-login-modal.js') }}" defer></script>
@endif
