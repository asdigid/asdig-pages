@extends('xkar-cms.workspace')
@section('title', 'Admissions Inbox')
@section('content')
@include('xkar-cms.education.tabs')
<h2>Admissions Inbox</h2>
@include('xkar-cms.workflow-feedback')
<nav class="xkar-menu-tabs" aria-label="Inquiry status">
    <a href="{{ route('xkar.education.inbox') }}" @if (!$status) aria-current="page" @endif>All inquiries</a>
    @foreach (\App\Support\XkarAdmissions::STATUSES as $key => $label)
        <a href="{{ route('xkar.education.inbox', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@forelse ($inquiries as $inquiry)
    <article class="card">
        <h3>{{ $inquiry->name }}</h3>
        <p><a href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a> · {{ \Illuminate\Support\Carbon::parse($inquiry->created_at)->format('d M Y, H:i') }}</p>
        <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $inquiry->message }}</p>
        <form class="contact-form" method="post" action="{{ route('xkar.education.inquiry.update', $inquiry->id) }}">
            @csrf
            @method('PATCH')
            <label for="inquiry-status-{{ $inquiry->id }}">Follow-up status</label>
            <select id="inquiry-status-{{ $inquiry->id }}" name="status">
                @foreach (\App\Support\XkarAdmissions::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($inquiry->status === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit">Save status</button>
        </form>
    </article>
@empty
    <p>No inquiries match this view.</p>
@endforelse
@include('xkar-cms.workflow-pagination', ['items' => $inquiries])
@endsection
