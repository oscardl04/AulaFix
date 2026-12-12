<dl class="barras">
    @foreach ($etiquetas as $clave => $nome)
        @php($reconto = $valores->get($clave, 0))
        <div class="barra barra-{{ strtolower($clave) }}">
            <dt>{{ $nome }}</dt>
            <dd>
                <progress value="{{ $reconto }}" max="{{ max(1, $total) }}" aria-hidden="true"></progress>
                <strong>{{ $reconto }}</strong>
            </dd>
        </div>
    @endforeach
</dl>
