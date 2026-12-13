@guest
<dialog class="xkar-account-dialog" id="xkar-account-login" aria-labelledby="xkar-account-login-title">
    <button type="button" data-xkar-account-dismiss aria-label="Close sign-in dialog">×</button>
    <h2 id="xkar-account-login-title">Sign in</h2>
    <form data-xkar-account-login data-session-url="{{ route('xkar.account.login-session', [], false) }}" method="post" action="{{ route('login') }}">
        @csrf
        <label for="xkar-account-email">Email</label>
        <input id="xkar-account-email" name="email" type="email" autocomplete="username" required autofocus>
        <label for="xkar-account-password">Password</label>
        <input id="xkar-account-password" name="password" type="password" autocomplete="current-password" required>
        <label><input name="remember" type="checkbox" value="1"> Remember me</label>
        <p data-xkar-login-error role="alert" hidden></p>
        <div class="actions">
            <button type="submit" class="button">Sign in</button>
        </div>
    </form>
    <div data-xkar-login-success hidden>
        <p id="xkar-login-success-description">You can open your account or continue browsing this page.</p>
        <div class="actions">
            <a class="button" data-xkar-login-destination href="#">Go to my account</a>
            <button type="button" data-xkar-login-stay>Stay on this page</button>
        </div>
    </div>
</dialog>
@endguest
