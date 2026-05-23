/**
 * Abre el modal único de impresión e inyecta cualquier formato térmico del sistema
 * @param {string|number} idRegistro - ID de la Factura, Venta o Compra
 * @param {string} urlConComodin - URL completa generada por Blade que contiene el marcador ':id'
 */
window.reimprimirRegistroTermico = function (idRegistro, urlConComodin) {
    const modalInstance = document.getElementById("modal_impresion_factura");

    if (!modalInstance) {
        console.error("Error Crítico: El componente modal 'modal_impresion_factura' no está presente en esta vista.");
        return;
    }

    const modal = new bootstrap.Modal(modalInstance);

    // Reemplazamos el marcador ':id' de la ruta Blade por el ID real del registro
    const urlFinal = urlConComodin.replace(':id', idRegistro);

    // Estado visual de carga inicial
    document.getElementById('contenedor_ticket_renderizado').innerHTML = `
        <div class="text-center text-muted py-5 font-mono fs-12">
            <div class="spinner-border text-primary spinner-border-sm mb-2" role="status"></div>
            <br> Recuperando formato de impresión...
        </div>`;

    modal.show();

    const token = typeof header !== 'undefined' ? header['X-CSRF-TOKEN'] :
        (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');

    // Obtener token CSRF del meta tag del layout de Velzon

    fetch(urlFinal, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
        .then(response => {
            if (!response.ok) throw new Error('No se pudo procesar la solicitud en el servidor.');
            return response.json();
        })
        .then(res => {
            const htmlRender = res.ticket_html || res.html || (typeof res === 'string' ? res : null);

            if (htmlRender) {
                document.getElementById('contenedor_ticket_renderizado').innerHTML = htmlRender;
            } else {
                throw new Error('El servidor no retornó un formato de impresión válido.');
            }
        })
        .catch(error => {
            console.error(error);
            document.getElementById('contenedor_ticket_renderizado').innerHTML = `
            <div class="alert alert-danger text-center mx-2 my-4 fs-12">
                <i class="ri-error-warning-line d-block fs-18 mb-1"></i> ${error.message}
            </div>`;
        });
};

window.ejecutarImpresionFisica = function () {
    window.print();
};
