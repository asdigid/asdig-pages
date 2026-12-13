<form id="accounts" method="post" action="{{ route('xkar.user-dashboard.settings') }}" class="contact-form">
    @csrf
    <fieldset>
        <legend>Accounts</legend>
        <input type="hidden" name="user_dashboard_enabled" value="0">
        <label>
            <input type="checkbox" name="user_dashboard_enabled" value="1" @checked(old('user_dashboard_enabled', \App\Support\XkarUserDashboard::enabled()))>
            Enable User Dashboard
        </label>
        <p>When disabled, signed-in users open their profile from Account. If a profile page is unavailable, Account opens the website.</p>
        @error('user_dashboard_enabled') <p role="alert">{{ $message }}</p> @enderror
    </fieldset>
    <button type="submit" class="button">Save account settings</button>
</form>
