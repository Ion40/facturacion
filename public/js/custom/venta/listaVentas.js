let tablaVentas;

const FETCH_HEADERS = {
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrf_token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
};

document.addEventListener('DOMContentLoaded', (event) => {
    flatpickr("#filter_rango_fecha", {
        mode: "range",
        dateFormat: "d-m-Y",
        locale: {
            ...flatpickr.l10ns.es,
            rangeSeparator: " al "
        },
        defaultDate: [
            new Date().toISOString().slice(0, 10),
            new Date().toISOString().slice(0, 10)
        ],
        maxDate: "today",
        onClose: function(selectedDates, dateStr, instance) {
            // Recargar cuando el usuario complete la selección del rango (ambas fechas)
            if (selectedDates.length === 2) {
                tablaVentas.ajax.reload();
            }
        }
    });

    initTablaVentas();
});

// Corrección y delegación de pestañas por Estado
document.querySelectorAll('.tab-filtro-estado').forEach((element) => {
    element.addEventListener('click', (event) => {
        event.preventDefault();

        // 1. Quitar 'active' de todas las pestañas
        document.querySelectorAll('.tab-filtro-estado').forEach(tab => tab.classList.remove('active'));

        // 2. Añadir 'active' directamente al elemento contenedor escuchado
        element.classList.add('active');

        // 3. Recargar el DataTable (ahora enviará el nuevo estado seleccionado)
        tablaVentas.ajax.reload();
    });
});

// Manejador del buscador personalizado
document.getElementById('search_venta_input').addEventListener('input', (e) => {
    tablaVentas.search(e.target.value).draw();
});

function initTablaVentas() {
    tablaVentas = $('#tabla_historial_ventas').DataTable({
        destroy: true,
        processing: true,
        responsive: true,
        autoWidth: false,
        order: [[2, 'desc']],
        // Cambiado a función síncrona estándar para evitar el error "n.abort is not a function"
        ajax: function (data, callback, settings) {

            // Definimos la lógica asíncrona dentro de una subfunción aislada
            const ejecutarCarga = async () => {
                try {
                    // 1. Recuperar el ID del estado desde la pestaña que está activa actualmente
                    const activeTab = document.querySelector('.tab-filtro-estado.active');
                    const idEstado = activeTab ? activeTab.getAttribute('data-estado') : '';

                    // 2. Recuperar el rango de fechas de Flatpickr
                    const fechaInput = document.getElementById('filter_rango_fecha').value;

                    // 3. Recuperar el valor actual del buscador input personalizado
                    const buscadorTermino = document.getElementById('search_venta_input').value;

                    // 4. Construir los parámetros dinámicos de la URL para Laravel
                    const params = new URLSearchParams({
                        id_estado: idEstado || '',
                        rango_fechas: fechaInput || '',
                        buscar: buscadorTermino || ''
                    });

                    // Inyectamos las variables limpias en la URL del fetch
                    const response = await fetch(`${mostrarVentas}?${params.toString()}`, {
                        method: 'GET',
                        headers: FETCH_HEADERS
                    });

                    const jsonResponse = await response.json();

                    // Normalización segura de la respuesta de tu backend
                    let registros = [];
                    if (jsonResponse.body && jsonResponse.body.listaVentas) {
                        registros = jsonResponse.body.listaVentas;
                    } else if (jsonResponse.data) {
                        registros = jsonResponse.data;
                    }

                    // Renderizar las métricas recalculadas dinámicamente
                    actualizarCardsMetricas(jsonResponse.body?.metricas || jsonResponse.metrics || {});

                    callback({
                        draw: data.draw,
                        recordsTotal: registros.length,
                        recordsFiltered: registros.length,
                        data: registros,
                    });

                } catch (error) {
                    console.error("Error cargando el historial de ventas:", error);
                    callback({draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: []});
                }
            };

            // Invocar la ejecución asíncrona de manera segura
            ejecutarCarga();
        },
        columns: [
            {
                data: 'no_factura',
                name: "no_factura",
                className: "align-middle fw-semibold text-primary",
                render: (data, type, row) => renderCodigo(row.no_factura)
            },
            {
                data: 'cliente',
                name: 'cliente',
                render: (data, type, row) => renderCliente(row.cliente)
            },
            {
                data: 'created_at',
                render: function (data) {
                    if (!data) return '--';
                    let fecha = new Date(data);
                    return fecha.toLocaleString('es-ES', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: true
                    });
                }
            },
            {
                data: 'lista_precio',
                render: function (data) {
                    return data
                        ?
                        `<span class="d-inline-flex align-items-center fw-medium text-dark">
                            <i class="ri-price-tag-fill me-1 text-warning fs-13 align-middle"></i> ${data.nombre_lista}
                        </span>`
                        : '<span class="text-muted">Ninguna</span>';
                }
            },
            {
                data: 'estado',
                className: 'text-center',
                render: function (data, type, row) {
                    if (!data) return '';
                    let badgeClass = 'bg-light text-dark';
                    if (data.nombre_estado === 'FACTURADA') badgeClass = 'bg-success-subtle text-success';
                    if (data.nombre_estado === 'ANULADA') badgeClass = 'bg-danger-subtle text-danger';

                    return `<span class="badge ${badgeClass} fs-11 rounded-pill fw-semibold">${data.nombre_estado}</span>`;
                }
            },
            {
                data: 'total_venta',
                className: 'text-end pe-3',
                render: function (data) {
                    let monto = parseFloat(data) || 0;
                    return `<strong class="text-dark">C$${monto.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>`;
                }
            },
            {
                data: null,
                className: 'text-center',
                orderable: false,
                render: (data, type, row) => renderAcciones(row)
            }
        ],
        dom: 'rt<"d-none">p',
        pageLength: 10,
        language: language_datatable
    });
}

const renderCodigo = (codigo) => {
    if (!codigo) return `<span class="text-muted">-</span>`;
    return `<span class="d-inline-flex align-items-center text-primary bg-primary-subtle px-2 py-0.5 rounded-2 fs-12">
                <i class="ri-barcode-line me-1 text-primary fs-13 align-middle"></i> ${codigo}
            </span>`;
};

const renderCliente = (nombreCliente) => {
    if (!nombreCliente) {
        return `<span class="d-inline-flex align-items-center text-muted">
                    <i class="ri-user-shared-line me-1 fs-16 text-warning align-middle"></i> Sin asignar
                </span>`;
    }
    // Velzon usa mucho clases sutiles combinando texto mutado con iconos contrastantes
    return `<span class="d-inline-flex align-items-center fw-medium text-dark">
                <i class="ri-user-star-fill me-1.5 text-secondary fs-16 me-2 align-middle"></i> ${nombreCliente}
            </span>`;
};

const renderAcciones = (row) => {
    const esAnulada = row.estado?.nombre_estado === 'ANULADA';

    return `
        <div class="dropdown d-inline-block">
            <button class="btn btn-soft-secondary btn-sm dropdown-toggle d-inline-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="ri-equalizer-line me-1 fs-13"></i> Gestión
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <!-- Ver Detalles -->
                <li>
                    <a class="dropdown-item" href="javascript:void(0);" onclick="abrirModalDetalle(${row.id_venta})">
                        <i class="ri-eye-line align-bottom me-2 text-muted fs-16"></i> Ver Detalles
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="javascript:void(0);" onclick="imprimir(${row.id_venta})">
                        <i class="ri-printer-line align-bottom me-2 text-muted fs-16"></i> Reimprimir Factura
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item text-danger ${esAnulada ? 'disabled text-muted' : ''}"
                       href="javascript:void(0);"
                       onclick="${esAnulada ? '' : `anularFactura(${row.id_venta})`}">
                        <i class="ri-close-circle-line align-bottom me-2 ${esAnulada ? 'text-muted' : 'text-danger'} fs-16"></i> Anular Factura
                    </a>
                </li>
            </ul>
        </div>
    `;
};

function actualizarCardsMetricas(metrics) {
    if (!metrics) return;

    let totalFacturado = parseFloat(metrics.total_facturado) || 0;
    let totalAnulado = parseFloat(metrics.total_anulado) || 0;

    $('#metric_total_facturado').text('C$' + totalFacturado.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#metric_count_facturadas').text((metrics.count_facturadas || 0) + ' Facturas');

    $('#metric_total_anulado').text('C$' + totalAnulado.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#metric_count_anuladas').text((metrics.count_anuladas || 0) + ' Anuladas');
}


/**
 * Abre el modal y carga los detalles de la venta desde el servidor
 * @param {Number} idVenta
 */
async function abrirModalDetalle(idVenta) {
    try {
        const url = detalleVentas.replace(':id', idVenta);
        // En Velzon/Bootstrap 5, obtenemos la instancia del modal mediante el componente Blade
        const modalElement = document.getElementById('modal_detalle_factura');
        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalElement);

        // Limpiar contenedor antes de inyectar datos nuevos (Feedback visual)
        document.getElementById('tbody_modal_detalles').innerHTML = `
            <tr>
                <td colspan="4" class="text-center py-3">
                    <div class="spinner-border text-primary spinner-border-sm" role="status"></div> Cargando detalles...
                </td>
            </tr>`;

        const response = await fetch(url, {
            method: 'GET',
            headers: FETCH_HEADERS
        });

        if (!response.ok) throw new Error('Error al obtener los detalles de la venta.');

        const json = await response.json();
        const venta = json.body;

        // --- CONTROL VISUAL DE ANULACIÓN (Velzon Premium Style) ---
        const esAnulada = venta.estado && venta.estado.nombre_estado === 'ANULADA';
        const contenedorAlerta = document.getElementById('modal_alerta_anulada');
        const cardInfo = document.getElementById('card_info_factura');
        const avatarInfo = document.getElementById('avatar_info_factura');
        const rowTotal = document.getElementById('row_total_liquidacion');
        const labelTotal = document.getElementById('label_total_liquidacion');
        const btnAnular = document.getElementById('btn_anular_factura');

        if (esAnulada) {
            // Inyectar banner estilizado de alerta
            contenedorAlerta.innerHTML = `
                <div class="alert alert-danger alert-solid alert-label-icon label-arrow fade show shadow-sm mb-4" role="alert">
                    <i class="ri-error-warning-fill label-icon align-middle fs-16 me-2"></i>
                    <strong class="text-uppercase">Documento Invalidado:</strong> Esta factura fue marcada como <strong>ANULADA</strong>. Los movimientos de inventario asociados han sido revertidos.
                </div>
            `;
            // Esconder botón por completo si ya fue anulada
            btnAnular.classList.add('d-none');

            // Mutar componentes superiores a peligro (Rojo)
            cardInfo.className = "card border-start border-start-width-3 border-danger card-animate shadow-sm h-100 mb-0";
            avatarInfo.className = "avatar-title bg-danger-subtle text-danger rounded-2 fs-3 shadow-sm";

            // Cambiar bloque de liquidación inferior
            rowTotal.className = "table-active bg-danger-subtle rounded-2";
            labelTotal.className = "text-danger fw-bold py-2.5 ps-3 fs-12 text-uppercase tracking-wider";
            document.getElementById('det_total').className = "text-end text-danger fw-black fs-18 pe-3";
        } else {
            // Limpiar banners anteriores
            contenedorAlerta.innerHTML = '';
            btnAnular.classList.remove('d-none');

            // Restaurar a sus colores estándar de operación (Azul/Primary)
            cardInfo.className = "card border-start border-start-width-3 border-primary card-animate shadow-sm h-100 mb-0";
            avatarInfo.className = "avatar-title bg-primary-subtle text-primary rounded-2 fs-3 shadow-sm";

            rowTotal.className = "table-active bg-primary-subtle rounded-2";
            labelTotal.className = "text-primary fw-bold py-2.5 ps-3 fs-12 text-uppercase tracking-wider";
            document.getElementById('det_total').className = "text-end text-primary fw-black fs-18 pe-3";

            // Asignar el evento dinámico de anulación solo si está activa
            btnAnular.onclick = () => anularFactura(venta.id_venta, modalInstance);
        }
        // -----------------------------------------------------------

        // 1. Mapear datos en las Cards superiores
        document.getElementById('modal_titulo_factura').textContent = renderCodigo(venta.no_factura).replace(/<[^>]*>/g, ''); // Texto plano
        document.getElementById('det_cliente').textContent = venta.cliente || 'Sin asignar';
        document.getElementById('det_usuario').textContent = venta.usuario?.name || venta.usuario?.username || 'Sistema';

        // Formatear Fecha
        let fecha = new Date(venta.created_at);
        document.getElementById('det_fecha').textContent = fecha.toLocaleString('es-ES', {
            day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true
        });

        // 2. Renderizar filas de los artículos
        const tbody = document.getElementById('tbody_modal_detalles');
        tbody.innerHTML = '';

        if (!venta.detalles || venta.detalles.length === 0) {
            tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-2">No se encontraron artículos.</td></tr>`;
        } else {
            venta.detalles.forEach(item => {
                let precio = parseFloat(item.precio_aplicado) || 0;
                let subtotal = parseFloat(item.cantidad) * parseFloat(item.precio_aplicado) || 0;
                let cantidad = parseFloat(item.cantidad) || 0;

                tbody.innerHTML += `
                    <tr>
                        <td class="ps-3">
                            <span class="fw-medium text-dark">${item.producto?.descripcion || 'Producto Desconocido'}</span>
                            <small class="text-muted d-block">${item.producto?.codigo || ''}</small>
                        </td>
                        <td class="text-center fw-semibold">${cantidad}</td>
                        <td class="text-end">C$${precio.toLocaleString('en-US', { minimumFractionDigits: 2 })}</td>
                        <td class="text-end fw-bold text-dark">C$${subtotal.toLocaleString('en-US', { minimumFractionDigits: 2 })}</td>
                    </tr>
                `;
            });
        }

        // 3. Total Liquidado
        let total = parseFloat(venta.total_venta) || 0;
        document.getElementById('det_total').textContent = `C$${total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

        // 4. Configurar el set final de atributos para acciones
        btnAnular.setAttribute('data-id', venta.id_venta);
        document.getElementById('btn_reimprimir_ticket').onclick = () => reimprimirFactura(venta.id_venta);

        // Mostrar el modal
        modalInstance.show();

    } catch (error) {
        console.error(error);
        Swal.fire({
            icon: 'error',
            title: '¡Error!',
            text: 'No se pudo cargar la información de la venta.',
            confirmButtonClass: 'btn btn-primary w-xs mt-2',
            buttonsStyling: false
        });
    }
}

/**
 * Gestiona la solicitud de anulación de la venta mediante SweetAlert2
 * @param {Number} idVenta
 * @param {Object|null} modalInstance Instancia opcional de Bootstrap Modal para cerrarlo tras anular
 */
function anularFactura(idVenta, modalInstance = null) {
    Swal.fire({
        title: '¿Estás seguro de anular esta venta?',
        text: "Esta acción devolverá las existencias al inventario de forma automática y no se puede deshacer.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#f06548', // btn-danger de Velzon
        cancelButtonColor: '#212529',  // btn-dark
        confirmButtonText: 'Sí, anular venta',
        cancelButtonText: 'Cancelar',
        showLoaderOnConfirm: true,
        preConfirm: async () => {
            try {
                const url = anularVenta.replace(':id', idVenta);
                const response = await fetch(url, {
                    method: 'POST',
                    headers: FETCH_HEADERS
                });

                const result = await response.json();
                if (!response.ok) throw new Error(result.message || 'Error al procesar la anulación.');
                return result;
            } catch (error) {
                Swal.showValidationMessage(`Petición fallida: ${error.message}`);
            }
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: '¡Anulada!',
                text: result.value.message || 'La venta ha sido anulada con éxito.',
                icon: 'success',
                confirmButtonClass: 'btn btn-primary w-xs mt-2',
                buttonsStyling: true
            });

            // Cerrar modal si estaba abierto
            if (modalInstance) modalInstance.hide();

            // Recargar el DataTable para reflejar el cambio de estado y métricas
            if (tablaVentas) tablaVentas.ajax.reload();
        }
    });
}

function imprimir(idVenta) {
    reimprimirRegistroTermico(idVenta, previsualizarTicket)
}
