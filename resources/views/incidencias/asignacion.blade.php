<dialog id="dialogo-asignacion" class="tarxeta dialogo" aria-labelledby="titulo-asignacion" open
    @if (old('formulario_asignacion') && $errors->any()) data-erros @endif>
    <h2 id="titulo-asignacion">Asignar técnicos</h2>
    <p class="subtitulo">Incidencia {{ $codigo }}</p>

    @if (old('formulario_asignacion') && $errors->any())
        @include('catalogo.avisos')
    @endif

    <form class="formulario" method="post" action="{{ route('incidencias.asignar', $incidencia) }}">
        @csrf
        <input type="hidden" name="formulario_asignacion" value="1">
        <fieldset class="opcions-tecnicos">
            <legend>Técnicos dispoñibles</legend>
            @foreach ($tecnicosDisponibles as $usuario)
                <label>
                    <input name="tecnicos[]" type="checkbox" value="{{ $usuario->id_usuario }}"
                        @checked(in_array($usuario->id_usuario, (array) old('tecnicos', [])))>
                    <span>{{ $usuario->nome }} {{ $usuario->apelidos }} <span class="axuda">{{ $usuario->email }}</span></span>
                </label>
            @endforeach
        </fieldset>
        <p class="axuda">Podes seleccionar varias persoas. A asignación quedará rexistrada no historial.</p>
        <div class="accions formulario-accions">
            <button type="button" class="secundario" data-pechar hidden>Cancelar</button>
            <button type="submit">Confirmar</button>
        </div>
    </form>
</dialog>
