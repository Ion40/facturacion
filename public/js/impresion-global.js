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
function generarComandosEscPos(data) {
    // Comandos de control ESC/POS
    const C_INIT      = '\x1B\x40';       // Inicializar impresora
    const C_CENTER    = '\x1B\x61\x01';     // Alineación Central
    const C_LEFT      = '\x1B\x61\x00';       // Alineación Izquierda
    const C_RIGHT     = '\x1B\x61\x02';      // Alineación Derecha
    const C_BOLD_ON   = '\x1B\x45\x01';    // Negrita ON
    const C_BOLD_OFF  = '\x1B\x45\x00';   // Negrita OFF
    const C_CUT       = '\x1D\x56\x41\x03';    // Corte de papel completo

    const ANCHO_TOTAL = 40;
    let strings = [];

    const copias = data.empresa.copias || 1;
    const esAnulada = (data.factura.estado || '').toUpperCase() === 'ANULADA';

    // Bucle de Impresión por Copias (@for del Blade)
    for (let i = 1; i <= copias; i++) {
        strings.push(C_INIT);

        // --- ENCABEZADO ---
        strings.push(C_CENTER + C_BOLD_ON + data.empresa.empresa_nombre.toUpperCase() + '\n');
        strings.push(data.empresa.nombre.toUpperCase() + '\n' + C_BOLD_OFF);
        strings.push(data.empresa.direccion + '\n');
        if (data.empresa.telefono) {
            strings.push("TEL: " + data.empresa.telefono + '\n');
        }
        strings.push('\n');

        // --- LEYENDA COPIA O ORIGINAL ---
        let leyendaCopia = `*** ${i === 1 ? 'ORIGINAL' : 'COPIA'} ***`;
        strings.push(C_CENTER + C_BOLD_ON + leyendaCopia + '\n' + C_BOLD_OFF);
        strings.push("-".repeat(ANCHO_TOTAL) + "\n");

        // --- INFORMACIÓN DE LA FACTURA ---
        strings.push(C_LEFT);
        strings.push("FACTURA: ".padEnd(14, ' ') + data.factura.numero + '\n');
        strings.push("FECHA: ".padEnd(14, ' ') + data.factura.fecha + '\n');
        strings.push("CLIENTE: ".padEnd(14, ' ') + data.factura.cliente + '\n');
        strings.push("USUARIO: ".padEnd(14, ' ') + data.factura.facturador + '\n');

        // Procesamiento y unificación de Métodos de Pago del Blade
        let metodosUnicos = [...new Set(data.factura.pagos.map(p => {
            let m = p.metodo.toUpperCase();
            return m.includes('EFECTIVO') ? 'EFECTIVO' : m;
        }))].join(', ');

        strings.push("PAGO: ".padEnd(14, ' ') + metodosUnicos + '\n');

        // --- BANNER DE ANULACIÓN ---
        if (esAnulada) {
            strings.push('\n' + C_CENTER + C_BOLD_ON + "*** FACTURA ANULADA ***" + C_BOLD_OFF + '\n');
        }

        strings.push("-".repeat(ANCHO_TOTAL) + "\n");

        // --- CABECERA DE TABLA DE PRODUCTOS ---
        // Distribución: DESCRIPCIÓN(18) | CANT(6) | P.UNIT(7) | TOTAL(9) = 40 caractéres
        strings.push(C_LEFT + C_BOLD_ON);
        let cabecera = "DESCRIPCIÓN".padEnd(18, ' ') +
            "CANT".padStart(6, ' ') +
            "P.UNIT".padStart(8, ' ') +
            "TOTAL".padStart(8, ' ');
        strings.push(cabecera + '\n' + C_BOLD_OFF);
        strings.push("-".repeat(ANCHO_TOTAL) + "\n");

        // --- LISTADO DE PRODUCTOS ---
        data.items.forEach(item => {
            // Fila 1: Descripción corta (máximo 17 caracteres para no encimarse con la cantidad)
            let descCorta = item.descripcion.substring(0, 17).padEnd(18, ' ');
            let cant      = parseFloat(item.cantidad).toFixed(2).padStart(6, ' ');
            let precio    = parseFloat(item.precio).toFixed(2).padStart(8, ' ');
            let total     = parseFloat(item.total).toFixed(2).padStart(8, ' ');

            strings.push(descCorta + cant + precio + C_BOLD_ON + total + C_BOLD_OFF + '\n');

            // Fila 2: Código del producto (En la siguiente línea, idéntico al Blade)
            strings.push(`  Cod: ${item.codigo}\n`);

            // Si la descripción original era más larga, imprimimos el remanente abajo de forma elegante
            if (item.descripcion.length > 17) {
                strings.push(`  ${item.descripcion.substring(17, 38)}\n`);
            }
        });

        strings.push("-".repeat(ANCHO_TOTAL) + "\n");

        // --- DESGLOSE PAGOS MIXTOS (Si aplica) ---
        if (data.factura.pagos.length > 1) {
            strings.push(C_BOLD_ON + "DETALLE DE PAGOS MIXTOS:\n" + C_BOLD_OFF);
            strings.push("-".repeat(ANCHO_TOTAL) + "\n");

            data.factura.pagos.forEach(pago => {
                let metodoLabel = (pago.metodo.toUpperCase() + ":").padEnd(20, ' ');
                let montoLabel  = ("C$" + parseFloat(pago.monto).toFixed(2)).padStart(20, ' ');
                strings.push(metodoLabel + montoLabel + '\n');
            });
            strings.push("-".repeat(ANCHO_TOTAL) + "\n");
        }

        // --- TOTALES ---
        // "SUBTOTAL:" ocupa 9, el valor alineado al final ocupa 15 de espacio
        let subtotalVal = parseFloat(data.totales.subtotal).toFixed(2);
        strings.push(C_RIGHT + "SUBTOTAL: " + subtotalVal.padStart(15, ' ') + '\n');

        let totalVal    = "C$" + parseFloat(data.totales.total_pagar).toFixed(2);
        strings.push(C_BOLD_ON + "TOTAL: " + totalVal.padStart(18, ' ') + C_BOLD_OFF + '\n');

        strings.push("-".repeat(ANCHO_TOTAL) + "\n");

        // --- AUDITORÍA DE ÍTEMS ---
        strings.push(C_LEFT);
        strings.push("CANTIDAD DE ÍTEMS:".padEnd(25, ' ') + data.factura.total_items.toString().padStart(15, ' ') + '\n');
        strings.push("-".repeat(ANCHO_TOTAL) + "\n");

        // --- PIE DE PÁGINA ---
        strings.push(C_CENTER + C_BOLD_ON);
        if (esAnulada) {
            strings.push("MOVIMIENTO DE INVENTARIO REVERTIDO\n");
        } else {
            strings.push("¡GRACIAS POR SU COMPRA!\n");
        }
        strings.push("¡CALIDAD A SU MESA!\n\n\n\n");
        strings.push(C_BOLD_OFF);

        // Ejecutamos el corte físico de papel para esta copia
        strings.push(C_CUT);
    }

    return strings;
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
        //const nombreImpresora = await qz.printers.getDefault();
        const nombreImpresora = "Ticketera_Virtual";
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
