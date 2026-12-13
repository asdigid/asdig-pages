<section id="admissions-inquiry" aria-labelledby="admissions-inquiry-title">
    <h2 id="admissions-inquiry-title">Ask about admissions</h2>
    @if (session('admission_received'))
        <p role="status">Your inquiry was sent. The admissions team can reply by email.</p>
    @endif
    @include('xkar-cms.workflow-feedback')
    <form class="contact-form" method="post" action="{{ \App\Support\XkarAdmissions::formTarget($entry->id) }}">
        @csrf
        <label for="admissions-name">Your name</label>
        <input id="admissions-name" name="name" autocomplete="name" value="{{ old('name') }}" maxlength="120" required>
        <label for="admissions-email">Your email</label>
        <input id="admissions-email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" maxlength="254" required>
        <label for="admissions-message">Your question</label>
        <textarea id="admissions-message" name="message" rows="5" maxlength="2000" required>{{ old('message') }}</textarea>
        <div hidden><input name="website" tabindex="-1" autocomplete="off"></div>
        <p>Please leave out student records, identity numbers, and documents.</p>
        <button type="submit">Send inquiry</button>
    </form>
</section>
