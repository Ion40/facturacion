document.addEventListener("DOMContentLoaded", function () {
    $('#select_lista_precio').select2({
        placeholder: 'Seleccione lista...',
        allowClear: true,
        minimumResultsForSearch: 0, // Con AJAX aparecerá siempre el buscador
        width: '100%',
        theme: 'bootstrap-5',
        ajax: {
            url: urlListaPrecio,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    term: params.term
                };
            },
            processResults: function (data) {
                return {
                    results: data.results
                };
            },
            cache: true
        }
    });

    $('#select_lista_precio').on('select2:select', function (e) {
        let idLista = e.params.data.id;
        cargarProductosDelCatalogo(idLista);
    });

    // ==========================================
    // ESCUCHA DEL BUSCADOR DE PRODUCTOS (POS)
    // ==========================================
    let delayTimer;
    $('#pos_search_input').on('keyup', function(e) {
        clearTimeout(delayTimer);
        let idLista = $('#select_lista_precio').val();
        let buscar = $(this).val().trim();

        if (!buscar) return;

        // Si el usuario o el lector presionan 'Enter', procesamos de inmediato sin esperar el delay
        if (e.key === 'Enter') {
            e.preventDefault();
            cargarProductosDelCatalogo(idLista, buscar, true);
            return;
        }

        // Búsqueda regular por tipeo manual
        delayTimer = setTimeout(function() {
            cargarProductosDelCatalogo(idLista, buscar, false);
        }, 300);
    });
});

let carritoVenta = [];

function cargarProductosDelCatalogo(idLista, buscar = '', esEscaneo = false) {
    const grid = $('#grid_productos_pos');

    grid.html(`
        <div class="col-12 text-center py-5 text-muted">
            <div class="spinner-border spinner-border text-primary mb-3" role="status" style="width: 2rem; height: 2rem;"></div>
            <p class="mb-0 fs-14 fw-medium text-secondary">Actualizando precios del catálogo...</p>
        </div>
    `);

    $.ajax({
        url: urlPrecioPorLista,
        method: 'GET',
        data: {
            id_lista: idLista,
            buscar: buscar
        },
        success: function(productos) {
            grid.empty();

            if (productos.length === 0) {
                grid.html(`
                    <div class="col-12 text-center py-5 text-muted">
                        <div class="avatar-md mx-auto mb-3">
                            <div class="avatar-title bg-soft-warning text-warning rounded-circle fs-24">
                                <i class="ri-search-line"></i>
                            </div>
                        </div>
                        <p class="mb-0 fs-14 fw-medium text-dark">No se encontraron resultados</p>
                        <p class="mb-0 fs-12 text-muted">Intenta con otro término o verifica la lista seleccionada.</p>
                    </div>
                `);
                return;
            }

            // INTERCEPCIÓN DEL LECTOR: Auto-agregar si es un código exacto
            if (buscar !== '' && (esEscaneo || productos.length === 1)) {
                const primerProd = productos[0];

                // Valida contra código autogenerado o contra el campo comercial 'codigo_barras'
                if (primerProd.codigo.toLowerCase() === buscar.toLowerCase() ||
                    (primerProd.codigo_barras && primerProd.codigo_barras.toLowerCase() === buscar.toLowerCase())) {

                    agregarProductoAlCarrito(
                        primerProd.id_producto,
                        primerProd.codigo,
                        primerProd.descripcion,
                        parseFloat(primerProd.costo_actual),
                        parseFloat(primerProd.margen_ganancia),
                        parseFloat(primerProd.stock_actual)
                    );

                    // Limpiar y enfocar el input para el siguiente artículo
                    $('#pos_search_input').val('').focus();

                    // Restaurar la vista del catálogo sin filtros
                    cargarProductosDelCatalogo(idLista, '');
                    return;
                }
            }

            productos.forEach(producto => {
                let stock = parseFloat(producto.stock_actual);
                let costo = parseFloat(producto.costo_actual);
                let margen = parseFloat(producto.margen_ganancia);

                let precioVentaCalculado = costo * (1 + (margen / 100));
                let esBajoStock = stock <= 5;

                let cardHtml = `
                    <div class="col">
                        <div class="card h-100 border border-dashed rounded-3 card-animate item-producto bg-white"
                             style="cursor: pointer; transition: all 0.2s ease-in-out;"
                             data-id="${producto.id_producto}"
                             data-codigo="${producto.codigo}"
                             data-descripcion="${producto.descripcion}"
                             data-costo="${costo}"
                             data-margen="${margen}"
                             data-stock="${stock}"
                             data-precio_venta="${precioVentaCalculado.toFixed(2)}">
                            <div class="card-body p-3 d-flex flex-column justify-content-between" style="min-width: 0;">
                                <div>
                                    <div class="d-flex flex-wrap gap-1 justify-content-between align-items-center mb-2">
                                        <span class="badge bg-light text-primary border border-primary-subtle fs-11 px-2 py-1 fw-semibold text-truncate" style="max-width: 110px;">
                                            <i class="ri-barcode-line align-middle me-1"></i>${producto.codigo}
                                        </span>
                                        <span class="badge ${esBajoStock ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success'} fs-11 px-2 py-1 text-truncate">
                                            ${esBajoStock ? '<i class="ri-alert-line me-1"></i>' : ''}Stock: ${stock % 1 === 0 ? parseInt(stock) : stock.toFixed(2)}
                                        </span>
                                    </div>
                                    <h6 class="fs-13 text-dark fw-bold line-clamp-2 mb-0 mt-1 style-description" title="${producto.descripcion}">
                                        ${producto.descripcion}
                                    </h6>
                                </div>

                                <div class="d-flex justify-content-between align-items-end mt-3 pt-2 border-top border-light gap-2">
                                    <div class="text-start" style="min-width: 0; flex-shrink: 1;">
                                        <small class="text-muted d-block text-uppercase tracking-wider text-truncate" style="font-size: 10px;">Margen</small>
                                        <span class="badge bg-info-subtle text-info fw-medium fs-12 text-truncate d-inline-block w-100">+${parseInt(margen)}% Ganancia</span>
                                    </div>
                                    <div class="text-end" style="flex-shrink: 0;">
                                        <small class="text-muted d-block text-uppercase tracking-wider" style="font-size: 10px;">P. Venta</small>
                                        <h5 class="text-success fw-bold fs-16 mb-0 text-nowrap">C$${precioVentaCalculado.toFixed(2)}</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                grid.append(cardHtml);
            });
        }
    });
}

// Evento de clic físico en el catálogo
$(document).on('click', '.item-producto', function() {
    let id_producto = $(this).data('id');
    let codigo = $(this).data('codigo');
    let descripcion = $(this).data('descripcion');
    let costo = parseFloat($(this).data('costo'));
    let margen = parseFloat($(this).data('margen'));
    let stockMax = parseFloat($(this).data('stock'));

    agregarProductoAlCarrito(id_producto, codigo, descripcion, costo, margen, stockMax);
});

// FUNCIÓN CENTRALIZADA PARA AGREGAR ITEMS AL CARRITO
function agregarProductoAlCarrito(id_producto, codigo, descripcion, costo, margen, stockMax) {
    let precio_venta = costo * (1 + (margen / 100));
    let productoExistente = carritoVenta.find(item => item.id_producto === id_producto);

    if (productoExistente) {
        if (productoExistente.cantidad + 1 > stockMax) {
            Swal.fire({
                icon: 'warning',
                title: 'Stock Insuficiente',
                text: `Solo quedan ${stockMax} unidades de este artículo.`,
                confirmButtonColor: '#3085d6'
            });
            return;
        }
        productoExistente.cantidad++;
    } else {
        if (stockMax <= 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Sin Existencias',
                text: 'El producto seleccionado no cuenta con inventario disponible.',
                confirmButtonColor: '#3085d6'
            });
            return;
        }
        carritoVenta.push({
            id_producto: id_producto,
            codigo: codigo,
            descripcion: descripcion,
            costo: costo,
            margen: margen,
            cantidad: 1,
            stock_max: stockMax,
            precio_venta: precio_venta
        });
    }

    renderizarTablaFactura();
}

$(document).on('input', '.input-cantidad-pos', function() {
    let id_producto = $(this).data('id');
    let nuevaCantidad = parseFloat($(this).val());
    let item = carritoVenta.find(prod => prod.id_producto === id_producto);

    if (item) {
        if (nuevaCantidad <= 0 || isNaN(nuevaCantidad)) {
            eliminarProductoDelCarrito(id_producto);
            return;
        }

        if (nuevaCantidad > item.stock_max) {
            Swal.fire({
                icon: 'warning',
                title: 'Límite de Stock',
                text: `No puedes cargar más de ${item.stock_max} unidades.`,
                confirmButtonColor: '#3085d6'
            });
            $(this).val(item.cantidad);
            return;
        }

        item.cantidad = nuevaCantidad;
        renderizarTablaFactura();
    }
});

$(document).on('click', '.btn-eliminar-item', function() {
    let id_producto = $(this).data('id');
    eliminarProductoDelCarrito(id_producto);
});

function eliminarProductoDelCarrito(id_producto) {
    carritoVenta = carritoVenta.filter(item => item.id_producto !== id_producto);
    renderizarTablaFactura();
}

function renderizarTablaFactura() {
    const tbody = $('#tbody_pos_detalle');
    tbody.empty();

    if (carritoVenta.length === 0) {
        tbody.html(`
            <tr id="fila_vacia_pos">
                <td colspan="4" class="text-center py-5 text-muted">
                    <div class="avatar-sm mx-auto mb-2" style="width: 30px; height: 30px;">
                        <div class="avatar-title bg-light text-muted rounded-circle fs-16">
                            <i class="ri-inbox-line"></i>
                        </div>
                    </div>
                    <span class="fs-12">No hay artículos cargados en la venta</span>
                </td>
            </tr>
        `);
        actualizarTotalesMonetarios(0);
        return;
    }

    let subtotalAcumulado = 0;

    carritoVenta.forEach(item => {
        let precioVentaItem = item.costo * (1 + (item.margen / 100));
        let totalFila = item.cantidad * precioVentaItem;
        subtotalAcumulado += totalFila;

        let filaHtml = `
            <tr class="align-middle">
                <td class="ps-2 py-1">
                    <div class="text-truncate" style="max-width: 220px; font-weight: 600; color: #212529; font-size: 12.5px;" title="${item.descripcion}">
                        ${item.descripcion}
                    </div>
                    <small class="text-muted" style="font-size: 10px; display: block; margin-top: -2px;">Cod: ${item.codigo}</small>
                </td>
                <td class="text-center py-1">
                    <input type="number"
                           class="form-control form-control-sm text-center input-cantidad-pos mx-auto fw-bold"
                           value="${item.cantidad}"
                           min="1"
                           max="${item.stock_max}"
                           data-id="${item.id_producto}"
                           style="width: 55px; height: 24px; padding: 0px 4px; font-size: 12px;">
                </td>
                <td class="text-end py-1 pe-2">
                    <span class="fw-bold text-dark fs-12">C$${totalFila.toFixed(2)}</span>
                    <small class="text-muted d-block" style="font-size: 10px; margin-top: -3px;">C$${precioVentaItem.toFixed(2)} u.</small>
                </td>
                <td class="text-center py-1 pe-2">
                    <button type="button" class="btn btn-link link-danger btn-sm p-0 m-0 btn-eliminar-item rounded-circle" data-id="${item.id_producto}" style="width: 24px; height: 24px;">
                        <i class="ri-delete-bin-5-line fs-13"></i>
                    </button>
                </td>
            </tr>
        `;
        tbody.append(filaHtml);
    });

    actualizarTotalesMonetarios(subtotalAcumulado);
}

function actualizarTotalesMonetarios(total) {
    let totalFormateado = `C$${parseFloat(total).toFixed(2)}`;
    $('#lbl_subtotal').text(totalFormateado);
    $('#lbl_total').text(totalFormateado);
}

$('#btn_cancelar_venta').on('click', function() {
    if(carritoVenta.length > 0) {
        carritoVenta = [];
        renderizarTablaFactura();
        $('#pos_cliente_input').val('Cliente Eventual');
    }
});

async function procesarCobroPOS() {
    if (typeof carritoVenta === 'undefined' || carritoVenta.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Carrito Vacío',
            text: 'Agrega al menos un producto para procesar el pago.',
            confirmButtonColor: '#3085d6'
        });
        return;
    }

    const idListaPrecio = $('#select_lista_precio').val();
    if (!idListaPrecio) {
        Swal.fire({
            icon: 'warning',
            title: 'Lista de Precios Requerida',
            text: 'Por favor, seleccione una lista de precios válida antes de cobrar.',
            confirmButtonColor: '#405189'
        });
        return;
    }

    const nombreCliente = $('#pos_cliente_input').val().trim() || 'Cliente Eventual';
    const metodoPago = document.querySelector('input[name="metodo_pago"]:checked').value;

    const productosPayload = carritoVenta.map(item => {
        let precio = parseFloat(item.precio_venta || item.precio) * parseFloat(item.cantidad);
        return {
            id_producto: item.id_producto,
            cantidad: parseFloat(item.cantidad),
            precio: precio
        };
    });

    Swal.fire({
        title: 'Procesando Factura...',
        text: 'Por favor espere mientras se registra la venta en el sistema.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    try {
        const response = await fetch(procesarVenta, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf_token,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id_lista_aplicada: parseInt(idListaPrecio),
                cliente: nombreCliente,
                metodo_pago: metodoPago,
                productos: productosPayload
            })
        });

        const resultado = await response.json();

        if (!response.ok || resultado.code !== 200) {
            throw new Error(resultado.message || 'Error desconocido en el servidor.');
        }

        Swal.fire({
            icon: 'success',
            title: '¡Venta Procesada!',
            text: `La factura ${resultado.body?.data?.no_factura || ''} ha sido registrada con éxito mediante ${metodoPago}.`,
            confirmButtonColor: '#0ab39c'
        });

        limpiarInterfazPOS();
        cargarProductosDelCatalogo(idListaPrecio);
        reimprimirRegistroTermico(resultado.body?.id_venta, previsualizarTicket);

    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Error de Facturación',
            text: error.message,
            confirmButtonColor: '#f06548'
        });
    }
}

function limpiarInterfazPOS() {
    carritoVenta = [];
    if (typeof renderizarTablaFactura === 'function') {
        renderizarTablaFactura();
    }
    $('#pos_cliente_input').val('Cliente Eventual');
    $('#pos_search_input').val('').focus();
}

document.getElementById('btn_procesar_pago').addEventListener('click', async function(e) {
    e.preventDefault();
    await procesarCobroPOS();
});

document.addEventListener('keydown', async (e) => {
    if (e.key === 'F10') {
        e.preventDefault();
        await procesarCobroPOS();
    }

    if (e.key === 'F2') {
        e.preventDefault();
        $('#pos_search_input').val('').focus();
    }
});
