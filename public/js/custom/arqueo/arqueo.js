let cacheCajaTeorica = {
    monto_apertura: 0.00,
    ventas_efectivo: 0.00,
    entradas_manuales: 0.00,
    salidas_manuales: 0.00,
    informativo_tarjetas: 0.00,
    total_teorico: 0.00,
    // === NUEVAS PROPIEDADES EN CACHÉ ===
    compras_tarjeta: 0.00,
    compras_bolsillo: 0.00,
    ventas_transferencia: 0.00,
    id_caja_sesion: null,
    tipo_caja: null,
    fecha_apertura: null,
    puede_gestionar: false,
    estado: 'CERRADA'
};

let modalFinDiaInstancia = null;

document.addEventListener("DOMContentLoaded", function () {
    verificarEstadoCajaAlInicio();
    const modalEl = document.getElementById('modalFinDia');
    if (modalEl) {
        modalFinDiaInstancia = new bootstrap.Modal(modalEl);
    }
});

// Función para abrir el modal y consumir el endpoint
function abrirModalFinDia() {
    // Mostrar el modal
    modalFinDiaInstancia.show();

    // Resetear el estado visual por si se abre varias veces
    document.getElementById('ticket_loader').style.display = 'block';
    document.getElementById('ticket_contenido').style.display = 'none';
    document.getElementById('ticket_contenido').innerHTML = '';
    document.getElementById('btn_imprimir_ticket_fd').disabled = true;

    // Cambia la ruta por el nombre exacto que le pusiste en web.php
    const url = previsualizarFinDia;

    fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrf_token,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
    })
        .then(response => response.json())
        .then(res => {
            const htmlRender = res.ticket_html || res.html || (typeof res === 'string' ? res : null);

            if (htmlRender) {
                // Inyectar el HTML del ticket
                document.getElementById('ticket_contenido').innerHTML = htmlRender;

                // Ocultar loader, mostrar ticket y habilitar botón de imprimir
                document.getElementById('ticket_loader').style.display = 'none';
                document.getElementById('ticket_contenido').style.display = 'block';
                document.getElementById('btn_imprimir_ticket_fd').disabled = false;
            } else {
                throw new Error('El servidor no retornó un formato de impresión válido.');
            }
        })
        .catch(error => {
            modalFinDiaInstancia.hide();
            console.error("Error al procesar el ticket de Fin de Día:", error);
            Swal.fire({
                icon: 'error',
                title: 'Error de conexión',
                text: 'Ocurrió un problema al conectar con el servidor.'
            });
        });
}

// Función exclusiva para ejecutar la impresión
function imprimirTicketFinDia() {
    // Como ya agregamos en la vista de Blade las reglas @media print { visibility: hidden; }
    // a todo el cuerpo excepto al .print-container, basta con disparar el evento del navegador
    window.print();
}

function verificarEstadoCajaAlInicio() {
    fetch(urlObtenerEstadoCaja, {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': csrf_token,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
    })
        .then(response => response.json())
        .then(data => {
            if (data.activo === true) {
                cacheCajaTeorica = {
                    monto_apertura: parseFloat(data.monto_apertura),
                    ventas_efectivo: parseFloat(data.ventas_efectivo),
                    entradas_manuales: parseFloat(data.entradas_manuales || 0),
                    salidas_manuales: parseFloat(data.salidas_manuales || 0),
                    informativo_tarjetas: parseFloat(data.ventas_tarjeta || 0), // Vinculado con el backend
                    total_teorico: parseFloat(data.total_teorico),
                    // === MASTRICULACIÓN DE FLUJOS NUEVOS ===
                    compras_tarjeta: parseFloat(data.compras_tarjeta || 0),
                    compras_bolsillo: parseFloat(data.compras_bolsillo || 0),
                    ventas_transferencia: parseFloat(data.ventas_transferencia || 0),
                    id_caja_sesion: data.id_caja_sesion,
                    tipo_caja: data.tipo_caja || 'ACTUAL',
                    fecha_apertura: data.fecha_apertura || null,
                    puede_gestionar: data.puede_gestionar !== false,
                    estado: 'ABIERTA'
                };
                inyectarDatosTeoricosPantalla();
            } else {
                ajustarInterfazCajaCerrada();
            }
        })
        .catch(error => console.error("Error al recuperar estado de caja:", error));
}

function inyectarDatosTeoricosPantalla() {
    // 1. Inyección del flujo superior en el Balance del Sistema (Gaveta de Efectivo)
    document.getElementById('resumen_monto_apertura').innerText = `C$ ${cacheCajaTeorica.monto_apertura.toFixed(2)}`;
    document.getElementById('resumen_ventas_efectivo').innerText = `C$ ${cacheCajaTeorica.ventas_efectivo.toFixed(2)}`;
    document.getElementById('resumen_entradas_manuales').innerText = `C$ ${cacheCajaTeorica.entradas_manuales.toFixed(2)}`;
    document.getElementById('resumen_salidas_totales').innerText = `C$ ${cacheCajaTeorica.salidas_manuales.toFixed(2)}`;

    // 2. Total Teórico en Efectivo Esperado (Centro del panel - Moneda Líquida)
    document.getElementById('resumen_total_teorico').innerText = `C$ ${cacheCajaTeorica.total_teorico.toFixed(2)}`;

    // 3. Métodos de Pago Informativos Bancarios / Externos (Ventas y Egresos)
    const elementoTarjetas = document.getElementById('total_pagos_tarjeta');
    if (elementoTarjetas) {
        elementoTarjetas.innerText = `C$ ${cacheCajaTeorica.informativo_tarjetas.toFixed(2)}`;
    }

    const elementoTransferencias = document.getElementById('total_pagos_transferencia');
    if (elementoTransferencias) {
        elementoTransferencias.innerText = `C$ ${cacheCajaTeorica.ventas_transferencia.toFixed(2)}`;
    }

    // === INYECCIÓN DE COMPRAS DE AUDITORÍA (TARJETA Y BOLSILLO) ===
    const elementoComprasTarjeta = document.getElementById('total_compras_tarjeta');
    if (elementoComprasTarjeta) {
        elementoComprasTarjeta.innerText = `C$ ${cacheCajaTeorica.compras_tarjeta.toFixed(2)}`;
    }

    const elementoComprasBolsillo = document.getElementById('total_compras_bolsillo');
    if (elementoComprasBolsillo) {
        elementoComprasBolsillo.innerText = `C$ ${cacheCajaTeorica.compras_bolsillo.toFixed(2)}`;
    }

    // 4. Control de alertas y estados visuales
    const esAtrasada = cacheCajaTeorica.tipo_caja === 'ATRASADA';
    const puedeGestionar = cacheCajaTeorica.puede_gestionar;
    const alertBox = document.getElementById('alert_estado_caja');
    const badgeEstado = document.getElementById('badge_estado_texto');
    const infoEstado = document.getElementById('Sesion_caja_info');

    alertBox.className = esAtrasada
        ? "alert alert-warning border border-dashed border-warning d-flex align-items-center p-3 rounded-2 mb-3"
        : "alert alert-success border border-dashed border-success d-flex align-items-center p-3 rounded-2 mb-3";
    badgeEstado.className = esAtrasada
        ? "badge bg-warning-subtle text-warning badge-border text-uppercase ms-1 fs-10"
        : "badge bg-success-subtle text-success badge-border text-uppercase ms-1 fs-10";
    badgeEstado.innerText = esAtrasada ? "Caja pendiente de cierre" : "Caja Abierta y Operativa";
    infoEstado.innerText = esAtrasada
        ? `Aperturada el ${cacheCajaTeorica.fecha_apertura || 'una fecha anterior'}. Puede arquearse, previsualizarse y cerrarse.`
        : (puedeGestionar ? 'Aperturada hoy y disponible para operar.' : 'Aperturada hoy. Solo el propietario o un administrador puede cerrarla.');

    document.getElementById('btn_accion_rapida').style.display = 'none';
    document.getElementById('btn_procesar_cierre').classList.toggle('disabled', !puedeGestionar);
    document.getElementById('btn_previsualizar_cierre').classList.toggle('disabled', !puedeGestionar);

    // Desbloqueo de interactividad en la tabla de desglose
    document.querySelectorAll('.input-cantidad-dinero').forEach(input => input.disabled = !puedeGestionar);
    document.getElementById('tasa_cambio_usd').disabled = !puedeGestionar;
    document.getElementById('observaciones_cierre').disabled = !puedeGestionar;

    // Visibilidad del contenedor de movimientos manuales
    const cardMovimientos = document.getElementById('card_movimientos_caja');
    if (cardMovimientos) cardMovimientos.style.display = (!esAtrasada && puedeGestionar) ? 'block' : 'none';

    calcularArqueoFisico();
}

function ajustarInterfazCajaCerrada() {
    document.querySelectorAll('.input-cantidad-dinero').forEach(input => input.disabled = true);
    document.getElementById('tasa_cambio_usd').disabled = true;
    document.getElementById('observaciones_cierre').disabled = true;
    document.getElementById('btn_procesar_cierre').classList.add('disabled');
    document.getElementById('btn_previsualizar_cierre').classList.add('disabled');
    document.getElementById('btn_accion_rapida').style.display = 'block';

    const cardMovimientos = document.getElementById('card_movimientos_caja');
    if (cardMovimientos) cardMovimientos.style.display = 'none';
}

function abrirModalApertura() {
    const modal = new bootstrap.Modal(document.getElementById('modalAperturaCaja'));
    modal.show();
}

function ejecutarAperturaCaja() {
    const inputMonto = document.getElementById('monto_apertura_input');
    const monto = parseFloat(inputMonto.value);

    if (isNaN(monto) || monto < 0) {
        Swal.fire('Atención', 'Ingrese un monto válido de apertura.', 'warning');
        return;
    }

    fetch(urlGuardarApertura, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrf_token,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({monto_apertura: monto})
    })
        .then(response => response.json())
        .then(data => {
            if (data.res === true) {
                const modalEl = document.getElementById('modalAperturaCaja');
                const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modalInstance.hide();

                Swal.fire('¡Caja Aberta!', data.message, 'success').then(() => {
                    verificarEstadoCajaAlInicio();
                });
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        }).catch(err => Swal.fire('Error', 'No se pudo procesar la solicitud.', 'error'));
}

function calcularArqueoFisico() {
    let totalEfectivoContado = 0;
    const inputTasaCambio = document.getElementById('tasa_cambio_usd');
    const tasaCambio = parseFloat(inputTasaCambio?.value);
    const tasaCambioValida = Number.isFinite(tasaCambio) && tasaCambio > 0;

    // 1. Procesar filas de la tabla de Córdobas (NIO)
    const filasNIO = document.querySelectorAll('#tabla_desglose_efectivo tbody tr');
    filasNIO.forEach(fila => {
        const denominacion = parseFloat(fila.getAttribute('data-denominacion'));
        const inputCantidad = fila.querySelector('.input-cantidad-dinero');
        const labelSubtotal = fila.querySelector('.label-subtotal-dinero');

        let cantidad = parseInt(inputCantidad.value) || 0;
        if (cantidad < 0) cantidad = 0;

        const subtotalFila = cantidad * denominacion;
        totalEfectivoContado += subtotalFila;

        if (labelSubtotal) {
            labelSubtotal.innerText = `C$ ${subtotalFila.toFixed(2)}`;
            labelSubtotal.className = subtotalFila > 0 ? "text-end fw-bold text-dark fs-13 label-subtotal-dinero" : "text-end fw-bold text-muted fs-13 label-subtotal-dinero";
        }
    });

    // 2. Procesar filas de la tabla de Dólares (USD)
    const filasUSD = document.querySelectorAll('#tabla_desglose_dolares tbody tr');
    filasUSD.forEach(fila => {
        const denominacion = parseFloat(fila.getAttribute('data-denominacion'));
        const inputCantidad = fila.querySelector('.input-cantidad-dinero');
        const labelSubtotal = fila.querySelector('.label-subtotal-dinero');

        let cantidad = parseInt(inputCantidad.value) || 0;
        if (cantidad < 0) cantidad = 0;

        const subtotalUSD = cantidad * denominacion;
        const subtotalNIO = subtotalUSD * (tasaCambioValida ? tasaCambio : 0);
        totalEfectivoContado += subtotalNIO;

        if (labelSubtotal) {
            labelSubtotal.innerText = `C$ ${subtotalNIO.toFixed(2)}`;
            labelSubtotal.className = subtotalNIO > 0 ? "text-end fw-bold text-dark fs-13 label-subtotal-dinero" : "text-end fw-bold text-muted fs-13 label-subtotal-dinero";
        }
    });

    // 3. Renderizar el Neto Unificado General
    document.getElementById('label_total_efectivo_conteo').innerText = `C$ ${totalEfectivoContado.toFixed(2)}`;
    const infoConversionUsd = document.getElementById('info_conversion_usd');
    if (infoConversionUsd) {
        infoConversionUsd.innerText = tasaCambioValida
            ? `Incluye Dólares cambiados a C$ ${inputTasaCambio.value}`
            : 'Ingrese una tasa de cambio USD válida';
    }

    // 4. Lógica de balance y cálculo de diferencias teóricas
    if (cacheCajaTeorica.estado === 'ABIERTA') {
        const diferencia = totalEfectivoContado - cacheCajaTeorica.total_teorico;
        const contenedorResultado = document.getElementById('wrapper_resultado_arqueo');
        const h2Diferencia = document.getElementById('label_monto_diferencia');
        const badgeDiferencia = document.getElementById('badge_resultado_diferencia');

        h2Diferencia.innerText = `C$ ${Math.abs(diferencia).toFixed(2)}`;

        if (Math.abs(diferencia) < 0.01) {
            contenedorResultado.className = "alert alert-success-subtle border border-success border-dashed p-3 rounded-3 text-center mb-0";
            h2Diferencia.className = "fw-bold mb-1 fs-24 text-success";
            badgeDiferencia.className = "badge bg-success text-white text-uppercase fs-11 px-3 py-1 mt-1";
            badgeDiferencia.innerText = "Caja Cuadrada Perfecta";
        } else if (diferencia > 0) {
            contenedorResultado.className = "alert alert-info-subtle border border-info border-dashed p-3 rounded-3 text-center mb-0";
            h2Diferencia.className = "fw-bold mb-1 fs-24 text-info";
            badgeDiferencia.className = "badge bg-info text-white text-uppercase fs-11 px-3 py-1 mt-1";
            badgeDiferencia.innerText = `Sobrante de Dinero (+C$ ${diferencia.toFixed(2)})`;
        } else {
            contenedorResultado.className = "alert alert-danger-subtle border border-danger border-dashed p-3 rounded-3 text-center mb-0";
            h2Diferencia.className = "fw-bold mb-1 fs-24 text-danger";
            badgeDiferencia.className = "badge bg-danger text-white text-uppercase fs-11 px-3 py-1 mt-1";
            badgeDiferencia.innerText = `Faltante Crítico (-C$ ${Math.abs(diferencia).toFixed(2)})`;
        }
    }
}

function obtenerDesgloseMonetario() {
    const desgloseMonetario = [];
    const mapearFilas = (selector) => {
        document.querySelectorAll(selector).forEach(fila => {
            const denominacion = parseFloat(fila.getAttribute('data-denominacion'));
            const tipo = fila.getAttribute('data-tipo');
            const moneda = fila.getAttribute('data-moneda') || 'NIO';
            const cantidad = parseInt(fila.querySelector('.input-cantidad-dinero').value) || 0;

            if (cantidad > 0) {
                desgloseMonetario.push({denominacion, tipo, moneda, cantidad});
            }
        });
    };

    mapearFilas('#tabla_desglose_efectivo tbody tr');
    mapearFilas('#tabla_desglose_dolares tbody tr');

    return desgloseMonetario;
}

function procesarCierreCaja() {
    if (!cacheCajaTeorica.puede_gestionar) {
        Swal.fire('Acceso restringido', 'No tienes autorización para cerrar esta caja.', 'warning');
        return;
    }

    const desgloseMonetario = obtenerDesgloseMonetario();
    const inputTasaCambio = document.getElementById('tasa_cambio_usd');
    const tasaCambioUsd = parseFloat(inputTasaCambio.value);

    if (!Number.isFinite(tasaCambioUsd) || tasaCambioUsd <= 0) {
        Swal.fire('Atención', 'Ingrese una tasa de cambio USD válida mayor que cero.', 'warning');
        inputTasaCambio.focus();
        return;
    }

    const totalFisico = parseFloat(document.getElementById('label_total_efectivo_conteo').innerText.replace('C$ ', '').replace(/,/g, ''));
    const observaciones = document.getElementById('observaciones_cierre').value.trim();

    Swal.fire({
        title: '¿Confirmar Cierre de Caja?',
        text: "Esta acción bloqueará los movimientos del día y finalizará el turno actual.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, Cerrar Caja',
        cancelButtonText: 'Cancelar',
        customClass: {confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-light'},
        buttonsStyling: false
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(urlGuardarCierre, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf_token,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    id_caja_sesion: cacheCajaTeorica.id_caja_sesion,
                    total_fisico: totalFisico,
                    tasa_cambio_usd: tasaCambioUsd,
                    observaciones: observaciones,
                    desglose: desgloseMonetario
                })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.res === true) {
                        Swal.fire('¡Caja Cerrada!', data.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error al Cerrar', data.message, 'error');
                    }
                }).catch(err => Swal.fire('Error', 'No se pudo procesar el cierre.', 'error'));
        }
    });
}

function registrarMovimientoManual() {
    const tipoSelect = document.getElementById('movimiento_tipo');
    const montoInput = document.getElementById('movimiento_monto');
    const conceptoInput = document.getElementById('movimiento_concepto');

    const tipo = tipoSelect.value;
    const monto = parseFloat(montoInput.value);
    const concepto = conceptoInput.value.trim();

    if (isNaN(monto) || monto <= 0) {
        Swal.fire('Atención', 'Ingrese un monto válido mayor a 0.', 'warning');
        return;
    }

    if (concepto === "") {
        Swal.fire('Atención', 'Debe escribir un concepto para el movimiento.', 'warning');
        return;
    }

    fetch(urlGuardarMovimientoManual, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrf_token,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            tipo: tipo,
            monto: monto,
            concepto: concepto
        })
    })
        .then(response => response.json())
        .then(data => {
            if (data.res === true) {
                Swal.fire({
                    title: '¡Movimiento Registrado!',
                    text: data.message,
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false
                });

                montoInput.value = '';
                conceptoInput.value = '';
                tipoSelect.selectedIndex = 0;

                verificarEstadoCajaAlInicio();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(error => {
            console.error("Error al registrar movimiento:", error);
            Swal.fire('Error', 'No se pudo comunicar con el servidor.', 'error');
        });
}

function limpiarFormularioArqueo() {
    document.querySelectorAll('#tabla_desglose_efectivo .input-cantidad-dinero, #tabla_desglose_dolares .input-cantidad-dinero')
        .forEach(input => input.value = 0);
    calcularArqueoFisico();
}

function previsualizarCierreCaja() {
    if (!cacheCajaTeorica.puede_gestionar) {
        Swal.fire('Acceso restringido', 'No tienes autorización para consultar esta caja.', 'warning');
        return;
    }

    const inputTasaCambio = document.getElementById('tasa_cambio_usd');
    const tasaCambioUsd = parseFloat(inputTasaCambio.value);

    if (!Number.isFinite(tasaCambioUsd) || tasaCambioUsd <= 0) {
        Swal.fire('Atención', 'Ingrese una tasa de cambio USD válida mayor que cero.', 'warning');
        inputTasaCambio.focus();
        return;
    }

    Swal.fire({
        title: 'Generando Previsualización...',
        text: 'Consolidando balances y auditoría.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    const parametros = new URLSearchParams({
        id_caja_sesion: cacheCajaTeorica.id_caja_sesion,
        tasa_cambio_usd: tasaCambioUsd,
        total_fisico: document.getElementById('label_total_efectivo_conteo').innerText.replace('C$ ', '').replace(/,/g, ''),
        observaciones: document.getElementById('observaciones_cierre').value.trim(),
        desglose: JSON.stringify(obtenerDesgloseMonetario())
    });

    $.ajax({
        url: `${urlTicketCierre}?${parametros.toString()}`,
        method: 'GET',
        success: function(response) {
            Swal.close();
            if (response.status === 'success') {
                $('#contenedor_ticket_cierre').html(response.html);
                $('#modalPrevisualizarCierre').modal('show');
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: response.message });
            }
        },
        error: function(xhr) {
            Swal.close();
            let msg = xhr.responseJSON?.message || 'Error de conexión al cargar la vista previa.';
            Swal.fire({ icon: 'error', title: 'Fallo de Solicitud', text: msg });
        }
    });
}

function imprimirCierreDesdeModal() {
    const contenidoTicket = $('#contenedor_ticket_cierre').html();
    const divImpresion = $('<div id="zona-impresion-termica"></div>').html(contenidoTicket);

    $('body').append(divImpresion);
    window.print();
    $('#zona-impresion-termica').remove();
}
