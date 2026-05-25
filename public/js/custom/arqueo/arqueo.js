// Variables globales de control local
let cacheCajaTeorica = {
    monto_apertura: 0.00,
    ventas_efectivo: 0.00,
    total_teorico: 0.00,
    id_caja_sesion: null,
    estado: 'CERRADA'
};

document.addEventListener("DOMContentLoaded", function () {
    verificarEstadoCajaAlInicio();
});

// 1. Consultar estado actual de la caja al servidor
function verificarEstadoCajaAlInicio() {
    fetch(urlObtenerEstadoCaja, {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
    })
        .then(response => response.json())
        .then(data => {
            if (data.activo === true) {
                cacheCajaTeorica = {
                    monto_apertura: parseFloat(data.monto_apertura),
                    ventas_efectivo: parseFloat(data.ventas_efectivo),
                    total_teorico: parseFloat(data.total_teorico),
                    id_caja_sesion: data.id_caja_sesion,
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
    document.getElementById('resumen_monto_apertura').innerText = `C$ ${cacheCajaTeorica.monto_apertura.toFixed(2)}`;
    document.getElementById('resumen_ventas_efectivo').innerText = `C$ ${cacheCajaTeorica.ventas_efectivo.toFixed(2)}`;
    document.getElementById('resumen_total_teorico').innerText = `C$ ${cacheCajaTeorica.total_teorico.toFixed(2)}`;

    // Cambiar alerta de estado
    const alertBox = document.getElementById('alert_estado_caja');
    alertBox.className = "alert alert-success border border-dashed border-success d-flex align-items-center p-3 rounded-2 mb-3";
    document.getElementById('badge_estado_texto').className = "badge bg-success-subtle text-success badge-border text-uppercase ms-1 fs-10";
    document.getElementById('badge_estado_texto').innerText = "Caja Abierta y Operativa";

    const txtAccion = alertBox.querySelector('.flex-grow-1 span:last-child');
    txtAccion.className = "ms-2 text-muted fs-12 d-block d-sm-inline text-success";
    txtAccion.innerText = "Registrando flujos de dinero en tiempo real.";

    document.getElementById('btn_accion_rapida').style.display = 'none';
    document.getElementById('btn_procesar_cierre').classList.remove('disabled');

    calcularArqueoFisico();
}

function ajustarInterfazCajaCerrada() {
    // Bloquear inputs si la caja no está abierta
    document.querySelectorAll('.input-cantidad-dinero').forEach(input => input.disabled = true);
    document.getElementById('observaciones_cierre').disabled = true;
}

// 2. Controladores del Modal de Apertura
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
        body: JSON.stringify({ monto_apertura: monto })
    })
        .then(response => response.json())
        .then(data => {
            if (data.res === true) {
                bootstrap.Modal.getInstance(document.getElementById('modalAperturaCaja')).hide();
                Swal.fire('¡Caja Abierta!', data.message, 'success');
                // Habilitar controles
                document.querySelectorAll('.input-cantidad-dinero').forEach(input => input.disabled = false);
                document.getElementById('observaciones_cierre').disabled = false;
                verificarEstadoCajaAlInicio();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        });
}

// 3. Cálculos Dinámicos Matemáticos en Caliente
function calcularArqueoFisico() {
    let totalEfectivoContado = 0;
    const filas = document.querySelectorAll('#tabla_desglose_efectivo tbody tr');

    filas.forEach(fila => {
        const denominacion = parseFloat(fila.getAttribute('data-denominacion'));
        const inputCantidad = fila.querySelector('.input-cantidad-dinero');
        const labelSubtotal = fila.querySelector('.label-subtotal-dinero');

        let cantidad = parseInt(inputCantidad.value);
        if (isNaN(cantidad) || cantidad < 0) cantidad = 0;

        const subtotalFila = cantidad * denominacion;
        totalEfectivoContado += subtotalFila;

        labelSubtotal.innerText = `C$ ${subtotalFila.toFixed(2)}`;
        if (subtotalFila > 0) {
            labelSubtotal.className = "text-end fw-bold text-dark fs-13 label-subtotal-dinero";
        } else {
            labelSubtotal.className = "text-end fw-bold text-muted fs-13 label-subtotal-dinero";
        }
    });

    document.getElementById('label_total_efectivo_conteo').innerText = `C$ ${totalEfectivoContado.toFixed(2)}`;

    // Calcular Diferencia contra el Teórico del Sistema
    if (cacheCajaTeorica.estado === 'ABIERTA') {
        const diferencia = totalEfectivoContado - cacheCajaTeorica.total_teorico;
        const contenedorResultado = document.getElementById('wrapper_resultado_arqueo');
        const h2Diferencia = document.getElementById('label_monto_diferencia');
        const badgeDiferencia = document.getElementById('badge_resultado_diferencia');

        h2Diferencia.innerText = `C$ ${Math.abs(diferencia).toFixed(2)}`;

        if (diferencia === 0) {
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

function limpiarFormularioArqueo() {
    document.querySelectorAll('.input-cantidad-dinero').forEach(input => input.value = 0);
    calcularArqueoFisico();
}

// 4. Procesar el Cierre Estructural
function procesarCierreCaja() {
    const desgloseMonetario = [];
    document.querySelectorAll('#tabla_desglose_efectivo tbody tr').forEach(fila => {
        const denominacion = parseFloat(fila.getAttribute('data-denominacion'));
        const tipo = fila.getAttribute('data-tipo');
        const cantidad = parseInt(fila.querySelector('.input-cantidad-dinero').value) || 0;

        if (cantidad > 0) {
            desgloseMonetario.push({ denominacion, tipo, cantidad });
        }
    });

    const totalFisico = parseFloat(document.getElementById('label_total_efectivo_conteo').innerText.replace('C$ ', ''));
    const observaciones = document.getElementById('observaciones_cierre').value.trim();

    Swal.fire({
        title: '¿Confirmar Cierre de Caja?',
        text: "Esta acción bloqueará los movimientos del día y emitirá el reporte z de arqueo final.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, Bloquear y Cerrar',
        cancelButtonText: 'Cancelar',
        customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-light' },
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
                    total_teorico: cacheCajaTeorica.total_teorico,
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
                });
        }
    });
}
