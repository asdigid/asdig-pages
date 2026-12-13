<form class="contact-form xkar-inquiry-form" method="post" action="{{ route('xkar.contact.submit') }}">
            @csrf
            @if (!empty($homepageContact))
                <input type="hidden" name="xkar-cms-contact-origin" value="home">
            @endif
            @if (session('xkar_contact_sent'))
                <p class="notice" role="status">Thank you. Your inquiry has been received.</p>
            @endif
            @if ($errors->getBag('xkarContact')->any())
                <ul class="notice" role="alert">
                    @foreach ($errors->getBag('xkarContact')->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <div class="xkar-contact-identity">
                <div>
                    <label for="name">Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100" required>
                </div>
                <div>
                    <label for="email">Email</label>
                    <input id="email" name="email" value="{{ old('email') }}" type="email" autocomplete="email" maxlength="254" required>
                </div>
            </div>
            <label for="subject">Subject</label>
            <input id="subject" name="subject" value="{{ old('subject') }}" maxlength="160" required>
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="6" maxlength="3000" required>{{ old('message') }}</textarea>
            <button class="button" type="submit">Send inquiry</button>
        </form>
