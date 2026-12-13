@extends('xkar-layout')

@section('title', 'Contact')

@section('content')
<section class="tint">
    <div class="wrap">
        <h1>Contact XKAR</h1>
        <p>Tell us about your website, application, or hosting project.</p>
        @include('xkar-contact-form')
    </div>
</section>
@endsection
