/* Conserva el tema seleccionado antes de que cargue el layout completo. */
(function () {
    'use strict';

    const storageKey = 'facturacion.theme';
    const temasValidos = ['light', 'dark'];

    const esTemaValido = (tema) => temasValidos.includes(tema);

    const leerTemaGuardado = () => {
        try {
            const temaLocal = localStorage.getItem(storageKey);

            if (esTemaValido(temaLocal)) {
                return temaLocal;
            }

            const temaSesion = sessionStorage.getItem('data-bs-theme');

            return esTemaValido(temaSesion) ? temaSesion : null;
        } catch (error) {
            return null;
        }
    };

    const guardarTema = (tema) => {
        if (!esTemaValido(tema)) {
            return;
        }

        try {
            localStorage.setItem(storageKey, tema);
            sessionStorage.setItem('data-bs-theme', tema);
        } catch (error) {
            // Algunos navegadores pueden bloquear el almacenamiento; el tema
            // seguirá funcionando durante la sesión actual.
        }
    };

    const temaGuardado = leerTemaGuardado();

    if (temaGuardado) {
        document.documentElement.setAttribute('data-bs-theme', temaGuardado);
        guardarTema(temaGuardado);
    }

    let temaActual = document.documentElement.getAttribute('data-bs-theme');

    const observarCambiosDeTema = () => {
        if (!window.MutationObserver) {
            return;
        }

        const observador = new MutationObserver(() => {
            const tema = document.documentElement.getAttribute('data-bs-theme');

            if (esTemaValido(tema) && tema !== temaActual) {
                temaActual = tema;
                guardarTema(tema);
            }
        });

        observador.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-bs-theme']
        });
    };

    observarCambiosDeTema();
})();
