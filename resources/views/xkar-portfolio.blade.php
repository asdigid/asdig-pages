@extends('xkar-layout')

@section('title', 'Portfolio')
@section('content')
<section class="tint">
    <div class="wrap">
        <h1>Portfolio</h1>
        <p>Explore the applications and tools we’re building at XKAR.</p>
        @include('xkar-cms.entry-cards', ['cardKind' => 'portfolio', 'cardEmpty' => 'No published projects yet.'])
    </div>
</section>

@endsection
