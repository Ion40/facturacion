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
                className: 'text-center pe-3',
                orderable: false,
                render: function (data, type, row) {
                    return `
                        <div class="d-flex gap-1 justify-content-center">
                            <button class="btn btn-sm btn-soft-primary btn-icon waves-effect waves-light"
                                    onclick="abrirModalDetalle(${row.id_venta})"
                                    title="Ver Detalles">
                                <i class="ri-eye-line fs-14"></i>
                            </button>
                        </div>
                    `;
                }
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

function actualizarCardsMetricas(metrics) {
    if (!metrics) return;

    let totalFacturado = parseFloat(metrics.total_facturado) || 0;
    let totalAnulado = parseFloat(metrics.total_anulado) || 0;

    $('#metric_total_facturado').text('C$' + totalFacturado.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#metric_count_facturadas').text((metrics.count_facturadas || 0) + ' Facturas');

    $('#metric_total_anulado').text('C$' + totalAnulado.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#metric_count_anuladas').text((metrics.count_anuladas || 0) + ' Anuladas');
}
