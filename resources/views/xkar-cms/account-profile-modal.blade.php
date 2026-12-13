<dialog id="xkar-account-profile-modal" aria-labelledby="xkar-account-profile-title"
    data-profile-url="{{ route('xkar.admin.profile.edit') }}">
    <div class="xkar-account-profile-heading">
        <h2 id="xkar-account-profile-title">Profile</h2>
        <form method="dialog"><button type="submit" data-profile-close autofocus>Close</button></form>
    </div>
    <nav class="xkar-menu-tabs" aria-label="Profile sections">
        <button type="button" data-profile-tab="details">Profile details</button>
        <button type="button" data-profile-tab="password">Change password</button>
        <button type="button" data-profile-tab="role">Role &amp; responsibilities</button>
    </nav>
    <p role="status" data-profile-status></p>
    <div data-profile-content></div>
    <p><a href="{{ route('xkar.admin.profile.edit') }}">Open full Profile page</a></p>
</dialog>
