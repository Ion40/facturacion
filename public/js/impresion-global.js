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

                // === NUEVO: Almacenamos el payload completo por si contiene datos para comandos directos ===
                window.datosImpresionActual = res.ticketData || res;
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

/**
 * Traduce el payload JSON de la venta a comandos ESC/POS nativos
 * Replicando exactamente la lógica de negocio de la vista Blade.
 */
const BASE64_LOGO = ""; // Tu logo aquí

function generarComandosEscPos(data) {
    // Comandos de control ESC/POS
    const C_INIT      = '\x1B\x40';
    const C_CENTER    = '\x1B\x61\x01';
    const C_LEFT      = '\x1B\x61\x00';
    const C_RIGHT     = '\x1B\x61\x02';
    const C_BOLD_ON   = '\x1B\x45\x01';
    const C_BOLD_OFF  = '\x1B\x45\x00';
    const C_CUT       = '\x1D\x56\x41\x03';

    const ANCHO_TOTAL = 40;
    let colaImpresion = [];

    // 1. Helper para texto crudo (sin formato para evitar interferencias)
    const raw = (txt) => ({ type: 'raw', data: txt });

    // 2. Helper para imagen: ESPECIFICAMOS QUE EL FORMATO ES BASE64 EXPLÍCITAMENTE
    /*const img = (base64) => ({
        type: 'pixel',
        format: 'base64',
        data: base64.replace(/^data:image\/(png|jpg|jpeg);base64,/, ""),
        options: {
            language: 'escpos',
            dotDensity: 'double',

        }
    });*/

    const copias = data.empresa.copias || 1;
    const esAnulada = (data.factura.estado || '').toUpperCase() === 'ANULADA';

    for (let i = 1; i <= copias; i++) {

        // A. Inyectar imagen al inicio del bloque de esta copia
        /*if (BASE64_LOGO && BASE64_LOGO.length > 100) {
            colaImpresion.push(img(BASE64_LOGO));
        }*/

        // 2. Inyectar Inicialización como objeto raw
        colaImpresion.push(raw(C_INIT));

        // --- ENCABEZADO ---
        colaImpresion.push(raw(C_CENTER + C_BOLD_ON + data.empresa.empresa_nombre.toUpperCase() + '\n'));
        colaImpresion.push(raw(data.empresa.nombre.toUpperCase() + '\n' + C_BOLD_OFF));
        colaImpresion.push(raw("Cuidad sandino zona 11,De la iglesia\n cristo viene 1 cuadra al Norte.\n"));
        if (data.empresa.telefono) {
            colaImpresion.push(raw("TEL: " + data.empresa.telefono + '\n\n'));
        }

        // --- LEYENDA COPIA O ORIGINAL ---
        let leyenda = `*** ${i === 1 ? 'ORIGINAL' : 'COPIA'} ***\n`;
        colaImpresion.push(raw(C_CENTER + C_BOLD_ON + leyenda + C_BOLD_OFF + "-".repeat(ANCHO_TOTAL) + "\n"));

        // --- INFORMACIÓN DE LA FACTURA ---
        colaImpresion.push(raw(C_LEFT));
        colaImpresion.push(raw("FACTURA: ".padEnd(14, ' ') + data.factura.numero + '\n'));
        colaImpresion.push(raw("FECHA: ".padEnd(14, ' ') + data.factura.fecha + '\n'));
        colaImpresion.push(raw("CLIENTE: ".padEnd(14, ' ') + data.factura.cliente + '\n'));
        colaImpresion.push(raw("USUARIO: ".padEnd(14, ' ') + data.factura.facturador + '\n'));

        // Métodos de Pago
        let metodos = [...new Set(data.factura.pagos.map(p => p.metodo.toUpperCase().includes('EFECTIVO') ? 'EFECTIVO' : p.metodo.toUpperCase()))].join(', ');
        colaImpresion.push(raw("PAGO: ".padEnd(14, ' ') + metodos + '\n'));

        if (esAnulada) colaImpresion.push(raw('\n' + C_CENTER + C_BOLD_ON + "*** FACTURA ANULADA ***" + C_BOLD_OFF + '\n'));
        colaImpresion.push(raw("-".repeat(ANCHO_TOTAL) + "\n"));

        // 4. Tabla de Productos
        let cabecera = "DESCRIPCION".padEnd(18, ' ') + "CANT".padStart(6, ' ') + "P.UNIT".padStart(8, ' ') + "TOTAL".padStart(8, ' ');
        colaImpresion.push(raw(C_LEFT + C_BOLD_ON + cabecera + '\n' + C_BOLD_OFF + "-".repeat(ANCHO_TOTAL) + "\n"));

        data.items.forEach(item => {
            let descCorta = item.descripcion.substring(0, 17).padEnd(18, ' ');
            let cant      = parseFloat(item.cantidad).toFixed(2).padStart(6, ' ');
            let precio    = parseFloat(item.precio).toFixed(2).padStart(8, ' ');
            let total     = parseFloat(item.total).toFixed(2).padStart(8, ' ');

            colaImpresion.push(raw(descCorta + cant + precio + C_BOLD_ON + total + C_BOLD_OFF + '\n'));
            colaImpresion.push(raw("  Cod: " + item.codigo + '\n'));
            if (item.descripcion.length > 17) {
                colaImpresion.push(raw("  " + item.descripcion.substring(17, 38) + '\n'));
            }
        });
        colaImpresion.push(raw("-".repeat(ANCHO_TOTAL) + "\n"));

        // 5. Desglose Pagos Mixtos
        if (data.factura.pagos.length > 1) {
            colaImpresion.push(raw(C_BOLD_ON + "DETALLE DE PAGOS MIXTOS:\n" + C_BOLD_OFF + "-".repeat(ANCHO_TOTAL) + "\n"));
            data.factura.pagos.forEach(pago => {
                let mLabel = (pago.metodo.toUpperCase() + ":").padEnd(20, ' ');
                let mVal   = ("C$" + parseFloat(pago.monto).toFixed(2)).padStart(20, ' ');
                colaImpresion.push(raw(mLabel + mVal + '\n'));
            });
            colaImpresion.push(raw("-".repeat(ANCHO_TOTAL) + "\n"));
        }

        // 6. Totales
        colaImpresion.push(raw(C_RIGHT + "SUBTOTAL: " + parseFloat(data.totales.subtotal).toFixed(2).padStart(15, ' ') + '\n'));
        colaImpresion.push(raw(C_BOLD_ON + "TOTAL: " + ("C$" + parseFloat(data.totales.total_pagar).toFixed(2)).padStart(18, ' ') + C_BOLD_OFF + '\n'));
        colaImpresion.push(raw("-".repeat(ANCHO_TOTAL) + "\n"));

        // 7. Auditoría y Pie (Exactamente como lo tenías)
        colaImpresion.push(raw("CANTIDAD DE ITEMS:".padEnd(25, ' ') + data.factura.total_items.toString().padStart(15, ' ') + '\n'));
        colaImpresion.push(raw("-".repeat(ANCHO_TOTAL) + "\n"));
        colaImpresion.push(raw(C_CENTER + C_BOLD_ON + (esAnulada ? "MOVIMIENTO DE INVENTARIO REVERTIDO" : "¡GRACIAS POR SU COMPRA!") + "\n"));
        colaImpresion.push(raw("¡CALIDAD A SU MESA!\n\n\n\n" + C_BOLD_OFF + C_CUT));
    }

    return colaImpresion;
}


window.datosImpresionActual = null;

/**
 * Intenta realizar la impresión física mediante comandos o caídas de soporte QZ Tray.
 * Si el software no está respondiendo en la máquina local, ofrece el modal de instalación.
 */
window.ejecutarImpresionFisica = async function () {
    // 1. Validar si el objeto de la librería externa existe en la vista
    if (typeof qz === 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Librería Ausente',
            text: 'El script de control de hardware (qz-tray.js) no se ha cargado en esta página.',
            confirmButtonColor: '#212529'
        });
        return;
    }

    // === ASIGNACIÓN COMPATIBLE CON TU VERSIÓN DE LIBRERÍA ===
    try {
        qz.api.setSha256Ports([8181]);
        qz.api.setWebSocketPorts([8182]);
    } catch(e) {
        console.log("Configuración de puertos alternativa activa");
    }

    // 2. Verificar estado de la conexión con el cliente de fondo local
    if (!qz.websocket.isActive()) {
        try {
            Swal.fire({
                title: 'Conectando a hardware...',
                text: 'Estableciendo comunicación con la impresora térmica.',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            // Intenta levantar el túnel WebSocket local
            await qz.websocket.connect();
            Swal.close(); // Cierra el loader si conecta exitosamente

        } catch (err) {
            // === INTERCEPCIÓN DE FALLO DE SOFTWARE: Ofrecer descarga ===
            Swal.fire({
                icon: 'warning',
                title: 'QZ Tray no detectado',
                html: `
                    <p class="fs-14 text-muted">El software de impresión directa no se encuentra ejecutándose en esta computadora o no está instalado.</p>
                    <div class="alert alert-info border-0 bg-info-subtle text-info text-start p-2 fs-12 mb-0" role="alert">
                        <i class="ri-information-line me-1 align-middle"></i>
                        <strong>Paso rápido:</strong> Asegúrate de que el software esté abierto. (Aunque veas el icono blanco/gris, verifica que no esté cerrado).
                    </div>`,
                showCancelButton: true,
                confirmButtonColor: '#0ab39c', // Verde Velzon
                cancelButtonColor: '#212529', // Oscuro general
                confirmButtonText: '<i class="ri-download-cloud-line me-1 align-middle"></i> Descargar QZ Tray',
                cancelButtonText: 'Cancelar',
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    window.open('https://qz.io/download/', '_blank');
                }
            });
            return;
        }
    }

    // 3. Proceso de Impresión física si el software local responde correctamente
    try {
        Swal.fire({
            title: 'Imprimiendo...',
            text: 'Enviando cola de impresión al dispositivo térmico.',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        // Captura la impresora por defecto asignada en el SO del cliente
        const nombreImpresora = await qz.printers.getDefault();
        //const nombreImpresora = "Ticketera_Virtual";
        const config = qz.configs.create(nombreImpresora);

        let comandos = ["\x1B\x40", "Impresión de prueba exitosa.\n\n\n", "\x1D\x56\x41\x03"];
        console.log("Comandos a enviar:", comandos.join(""));

        // Dentro de window.ejecutarImpresionFisica:
        if (typeof generarComandosEscPos === 'function' && window.datosImpresionActual) {
            comandos = generarComandosEscPos(window.datosImpresionActual);
        }

    // Estos console.log imprimirán en la pestaña Consola (F12) la simulación exacta de tus 40 columnas
        console.log("--- INICIO DE TICKET SIMULADO ---");
        console.log(comandos.map(c => typeof c === 'string' ? c : '').join(""));
        console.log("--- FIN DE TICKET SIMULADO ---");

        await qz.print(config, comandos);

        Swal.fire({
            icon: 'success',
            title: '¡Impresión Exitosa!',
            text: 'El ticket se procesó correctamente.',
            timer: 2000,
            showConfirmButton: false
        });

    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Fallo en dispositivo',
            text: 'No se pudo completar la impresión: ' + error.message,
            confirmButtonColor: '#f06548'
        });
    }
};
