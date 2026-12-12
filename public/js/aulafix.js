const botonMenu = document.getElementById('alternar-menu');

if (botonMenu) {
    botonMenu.hidden = false;
    document.getElementById('menu-lateral').classList.add('menu-desplegable');

    botonMenu.addEventListener('click', () => {
        const aberto = botonMenu.getAttribute('aria-expanded') === 'true';
        botonMenu.setAttribute('aria-expanded', String(!aberto));
        document.getElementById('menu-lateral').classList.toggle('menu-aberto', !aberto);
    });
}

const rolUsuario = document.getElementById('rol');
const campoEspecialidade = document.getElementById('campo-especialidade');

if (rolUsuario && campoEspecialidade) {
    const actualizarEspecialidade = () => {
        campoEspecialidade.hidden = rolUsuario.value !== 'TECNICO';
        campoEspecialidade.querySelector('input').disabled = campoEspecialidade.hidden;
    };

    actualizarEspecialidade();
    rolUsuario.addEventListener('change', actualizarEspecialidade);
}

const dialogo = document.getElementById('dialogo-asignacion');
const abrirAsignacion = document.getElementById('abrir-asignacion');

if (dialogo && abrirAsignacion && typeof dialogo.showModal === 'function') {
    const pecharAsignacion = dialogo.querySelector('[data-pechar]');
    dialogo.removeAttribute('open');
    abrirAsignacion.hidden = false;
    pecharAsignacion.hidden = false;
    abrirAsignacion.addEventListener('click', () => dialogo.showModal());
    pecharAsignacion.addEventListener('click', () => dialogo.close());
    dialogo.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') {
            evento.preventDefault();
            dialogo.close();
        }
    });
    dialogo.addEventListener('close', () => abrirAsignacion.focus());

    if (dialogo.hasAttribute('data-erros')) {
        dialogo.showModal();
    }
}
