@if (session('saved'))
    <p role="status">{{ session('saved') }}</p>
@endif
@if ($errors->any())
    <ul role="alert">
        @foreach ($errors->all() as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
