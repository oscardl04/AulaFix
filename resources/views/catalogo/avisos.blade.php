@if (session('estado'))
    <p class="aviso" role="status">{{ session('estado') }}</p>
@endif

@if ($errors->any())
    <ul class="aviso erro" role="alert">
        @foreach ($errors->all() as $erro)
            <li>{{ $erro }}</li>
        @endforeach
    </ul>
@endif
