<div class="tarxeta baleiro">
    <p><strong>{{ $tituloBaleiro }}</strong></p>
    <p class="subtitulo">{{ $axudaBaleiro }}</p>
    @isset($rutaLimpar)
        <a href="{{ route($rutaLimpar) }}">Limpar filtros</a>
    @endisset
</div>
