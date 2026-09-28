// SE REMUEVE LA CONSTANTE ESTÁTICA Y SE DEJA EL CARRITO GLOBAL
let carritoVenta = [];

/**
 * Calcula el precio de venta usando margen sobre el precio final:
 * precio = costo / (1 - margen / 100)
 */
function calcularPrecioVenta(costo, margen) {
    const costoNumerico = parseFloat(costo) || 0;
    const margenNumerico = parseFloat(margen) || 0;
    const divisor = 1 - (margenNumerico / 100);

    return divisor > 0 ? Number((costoNumerico / divisor).toFixed(2)) : 0;
}

/**
 * Función centralizada para obtener la tasa de cambio viva del DOM
 */
function getTasaCambio() {
    const inputTasa = document.getElementById('tasa_cambio_input');
    return inputTasa ? (parseFloat(inputTasa.value) || 36.60) : 36.60;
}

document.addEventListener("DOMContentLoaded", function () {
    // ==========================================
    // CONFIGURACIÓN DE SELECT2 (LISTA DE PRECIOS)
    // ==========================================
    $('#select_lista_precio').select2({
        placeholder: 'Seleccione lista...',
        allowClear: true,
        minimumResultsForSearch: 0,
        width: '100%',
        theme: 'bootstrap-5',
        ajax: {
            url: urlListaPrecio,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return { term: params.term };
            },
            processResults: function (data) {
                return { results: data.results };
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

        if (e.key === 'Enter') {
            e.preventDefault();
            cargarProductosDelCatalogo(idLista, buscar, true);
            return;
        }

        delayTimer = setTimeout(function() {
            cargarProductosDelCatalogo(idLista, buscar, false);
        }, 300);
    });

    // ==========================================
    // ESCUCHA REACTIVA PARA EL INPUT DE TASA DE CAMBIO
    // ==========================================
    const inputTasaElement = document.getElementById('tasa_cambio_input');
    if (inputTasaElement) {
        inputTasaElement.addEventListener('input', function() {
            let tasaActual = getTasaCambio();
            const badgeDinamico = document.getElementById('tasa_badge_dinamico');

            // Actualiza el badge pequeño que está sobre el input de dólares
            if (badgeDinamico) {
                badgeDinamico.innerText = tasaActual.toFixed(2);
            }

            // Disparar recálculo de vuelto/saldo pendiente con la nueva tasa
            calcularDiferenciasYCambio();
        });
    }

    // ==========================================
    // MANEJO DE MODALIDADES DE PAGO COMPLEJAS
    // ==========================================
    const selectorCaso = document.getElementById('input_caso_pago');
    if (selectorCaso) {
        selectorCaso.addEventListener('change', alternarEstructuraCasoPago);
    }

    // Oyente reactivo en tiempo real para cambios en montos de dinero
    $(document).on('input', '.input-cobro-val', calcularDiferenciasYCambio);

    // Botones rápidos de "Pago Exacto" individuales por campo
    $(document).on('click', '.btn-pago-exacto-clic', function() {
        const targetId = $(this).data('target');
        const inputTarget = document.getElementById(targetId);
        if (!inputTarget) return;

        let totalFactura = parseFloat($('#lbl_subtotal').text().replace(/[^0-9.-]/g, '')) || 0;
        if (totalFactura === 0) return;

        // Limpiar los demás inputs del contenedor para evitar colisiones mixtas
        $('.input-cobro-val').not(inputTarget).val('');

        if (targetId === 'monto_usd') {
            let totalEnUSD = totalFactura / getTasaCambio(); // Uso de tasa dinámica
            inputTarget.value = totalEnUSD.toFixed(2);
        } else {
            inputTarget.value = totalFactura.toFixed(2);
        }

        calcularDiferenciasYCambio();
    });

    // Inicializar el estado de los inputs cobro según la opción por defecto
    alternarEstructuraCasoPago();
});

// ==========================================
// RENDERIZADO Y CONTROL DEL CATÁLOGO
// ==========================================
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
        data: { id_lista: idLista, buscar: buscar },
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
                    </div>
                `);
                return;
            }

            if (buscar !== '' && (esEscaneo || productos.length === 1)) {
                const primerProd = productos[0];
                if (primerProd.codigo.toLowerCase() === buscar.toLowerCase() ||
                    (primerProd.codigo_barras && primerProd.codigo_barras.toLowerCase() === buscar.toLowerCase())) {

                    agregarProductoAlCarrito(
                        primerProd.id_producto, primerProd.codigo, primerProd.descripcion,
                        parseFloat(primerProd.costo_actual), parseFloat(primerProd.margen_ganancia), parseFloat(primerProd.stock_actual)
                    );

                    $('#pos_search_input').val('').focus();
                    cargarProductosDelCatalogo(idLista, '');
                    return;
                }
            }

            productos.forEach(producto => {
                let stock = parseFloat(producto.stock_actual);
                let costo = parseFloat(producto.costo_actual);
                let margen = parseFloat(producto.margen_ganancia);
                let precioVentaCalculado = calcularPrecioVenta(costo, margen);
                let sinStock = stock <= 0;

                let stockFormateado = stock % 1 === 0 ? parseInt(stock) : stock.toFixed(2);
                let categoria = producto.categoria || 'Sin categoría';
                let cardHtml = `
                    <div class="producto-item-col">
                        <div class="item-producto" role="button" tabindex="0"
                             aria-label="Agregar ${producto.descripcion} al detalle de la venta"
                             data-id="${producto.id_producto}" data-codigo="${producto.codigo}"
                             data-descripcion="${producto.descripcion}" data-costo="${costo}"
                             data-margen="${margen}" data-stock="${stock}">
                            <div class="producto-fila">
                                <span class="producto-imagen-generica" aria-hidden="true">
                                    <i class="ri-box-3-line fs-18"></i>
                                </span>
                                <div class="producto-info">
                                    <span class="producto-nombre" title="${producto.descripcion}">${producto.descripcion}</span>
                                    <span class="producto-codigo"><i class="ri-barcode-line me-1"></i>${producto.codigo}</span>
                                </div>
                                <span class="producto-categoria" title="${categoria}">${categoria}</span>
                                <span class="producto-precio">C$${precioVentaCalculado.toFixed(2)}</span>
                                <span class="producto-stock ${sinStock ? 'sin-stock' : ''}" title="Stock disponible">
                                    <span class="producto-stock-dot"></span>Stock: ${stockFormateado}
                                </span>
                                <button type="button" class="producto-add" tabindex="-1" aria-hidden="true">
                                    <i class="ri-add-line"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                grid.append(cardHtml);
            });
        }
    });
}

$(document).on('click', '.item-producto', function() {
    agregarProductoAlCarrito(
        $(this).data('id'), $(this).data('codigo'), $(this).data('descripcion'),
        parseFloat($(this).data('costo')), parseFloat($(this).data('margen')), parseFloat($(this).data('stock'))
    );
});

// ==========================================
// GESTIÓN INTERNA DEL CARRITO DE COMPRAS
// ==========================================
function agregarProductoAlCarrito(id_producto, codigo, descripcion, costo, margen, stockMax) {
    let precio_venta = calcularPrecioVenta(costo, margen);
    let productoExistente = carritoVenta.find(item => item.id_producto === id_producto);

    if (productoExistente) {
        if (productoExistente.cantidad + 1 > stockMax) {
            Swal.fire({ icon: 'warning', title: 'Stock Insuficiente', text: `Solo quedan ${stockMax} unidades.`, confirmButtonColor: '#3085d6' });
            return;
        }
        productoExistente.cantidad++;
    } else {
        if (stockMax <= 0) {
            Swal.fire({ icon: 'warning', title: 'Sin Existencias', text: 'El producto no cuenta con inventario disponible.', confirmButtonColor: '#3085d6' });
            return;
        }
        carritoVenta.push({
            id_producto: id_producto, codigo: codigo, descripcion: descripcion,
            costo: costo, margen: margen, cantidad: 1, stock_max: stockMax, precio_venta: precio_venta
        });
    }
    renderizarTablaFactura();
}

$(document).on('input', '.input-cantidad-pos', function() {
    let id_producto = $(this).data('id');
    let valorRaw = $(this).val();

    if (valorRaw === '' || valorRaw.endsWith('.')) {
        return;
    }

    let nuevaCantidad = parseFloat(valorRaw);
    let item = carritoVenta.find(prod => prod.id_producto === id_producto);

    if (item) {
        if (nuevaCantidad <= 0 || isNaN(nuevaCantidad)) {
            eliminarProductoDelCarrito(id_producto);
            return;
        }
        if (nuevaCantidad > item.stock_max) {
            Swal.fire({ icon: 'warning', title: 'Límite de Stock', text: `No puedes cargar más de ${item.stock_max} unidades.`, confirmButtonColor: '#3085d6' });
            $(this).val(item.cantidad);
            return;
        }

        item.cantidad = nuevaCantidad;

        let precioVentaItem = calcularPrecioVenta(item.costo, item.margen);
        let totalFila = item.cantidad * precioVentaItem;
        $(this).closest('tr').find('.fw-bold.text-dark.fs-12').text(`C$${totalFila.toFixed(2)}`);

        let subtotalAcumulado = 0;
        carritoVenta.forEach(prod => {
            subtotalAcumulado += prod.cantidad * calcularPrecioVenta(prod.costo, prod.margen);
        });
        actualizarTotalesMonetarios(subtotalAcumulado);
    }
});

$(document).on('blur', '.input-cantidad-pos', function() {
    let valorRaw = $(this).val();
    if (valorRaw === '' || isNaN(parseFloat(valorRaw)) || parseFloat(valorRaw) <= 0) {
        eliminarProductoDelCarrito($(this).data('id'));
    } else {
        renderizarTablaFactura();
    }
});

$(document).on('click', '.btn-eliminar-item', function() {
    eliminarProductoDelCarrito($(this).data('id'));
});

$(document).on('click', '.btn-cantidad-pos', function() {
    const id_producto = $(this).data('id');
    const delta = parseFloat($(this).data('delta'));
    const item = carritoVenta.find(prod => prod.id_producto === id_producto);

    if (!item || isNaN(delta)) return;

    const nuevaCantidad = item.cantidad + delta;

    if (nuevaCantidad > item.stock_max) {
        Swal.fire({
            icon: 'warning',
            title: 'Límite de Stock',
            text: `No puedes cargar más de ${item.stock_max} unidades.`,
            confirmButtonColor: '#3085d6'
        });
        return;
    }

    // El botón menos mantiene al menos una unidad; para quitar el artículo
    // se conserva el botón de eliminar de la fila.
    if (nuevaCantidad < 1) return;

    item.cantidad = nuevaCantidad;
    renderizarTablaFactura();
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
                    <span class="fs-12">No hay artículos cargados en la venta</span>
                </td>
            </tr>
        `);
        actualizarTotalesMonetarios(0);
        return;
    }

    let subtotalAcumulado = 0;
    carritoVenta.forEach(item => {
        let precioVentaItem = calcularPrecioVenta(item.costo, item.margen);
        let totalFila = item.cantidad * precioVentaItem;
        subtotalAcumulado += totalFila;

        let filaHtml = `
            <tr class="align-middle">
                <td class="ps-2 py-1">
                    <div class="text-truncate" style="max-width: 220px; font-weight: 600;" title="${item.descripcion}">${item.descripcion}</div>
                    <small class="text-muted" style="font-size: 10px;">Cod: ${item.codigo}</small>
                </td>
                <td class="text-center py-1">
                    <div class="cantidad-control mx-auto" aria-label="Cantidad de ${item.descripcion}">
                        <button type="button" class="cantidad-btn btn-cantidad-pos" data-id="${item.id_producto}" data-delta="-1" aria-label="Disminuir cantidad" ${item.cantidad <= 1 ? 'disabled' : ''}>
                            <i class="ri-subtract-line"></i>
                        </button>
                        <input type="number" class="form-control form-control-sm text-center input-cantidad-pos fw-bold" value="${item.cantidad}" data-id="${item.id_producto}" min="1" max="${item.stock_max}" step="any" aria-label="Cantidad">
                        <button type="button" class="cantidad-btn btn-cantidad-pos" data-id="${item.id_producto}" data-delta="1" aria-label="Aumentar cantidad" ${item.cantidad >= item.stock_max ? 'disabled' : ''}>
                            <i class="ri-add-line"></i>
                        </button>
                    </div>
                </td>
                <td class="text-end py-1 pe-2">
                    <span class="fw-bold text-dark fs-12">C$${totalFila.toFixed(2)}</span>
                </td>
                <td class="text-center py-1 pe-2">
                    <button type="button" class="btn btn-link link-danger btn-sm p-0 btn-eliminar-item" data-id="${item.id_producto}"><i class="ri-delete-bin-5-line"></i></button>
                </td>
            </tr>
        `;
        tbody.append(filaHtml);
    });

    actualizarTotalesMonetarios(subtotalAcumulado);
}

function actualizarTotalesMonetarios(total) {
    let totalFormateado = `C$ ${parseFloat(total).toFixed(2)}`;
    $('#lbl_subtotal').text(totalFormateado);

    alternarEstructuraCasoPago();
}

// ==========================================
// REACCIONES DINÁMICAS DE ENTRADA Y CÁLCULO
// ==========================================
function alternarEstructuraCasoPago() {
    const caso = document.getElementById('input_caso_pago').value;

    $('.model-input-group').addClass('d-none');
    $('.input-cobro-val').val('');
    $('#group_input_nio, #group_input_usd, #group_input_card').removeClass('col-12 col-6');

    let totalVenta = parseFloat($('#lbl_subtotal').text().replace(/[^0-9.-]/g, '')) || 0;

    // Sincroniza dinámicamente el badge de la tasa en la vista al cambiar de pestaña
    const badgeDinamico = document.getElementById('tasa_badge_dinamico');
    if (badgeDinamico) {
        badgeDinamico.innerText = getTasaCambio().toFixed(2);
    }

    switch (caso) {
        case 'CASE_NIO':
            $('#group_input_nio').removeClass('d-none').addClass('col-12');
            break;
        case 'CASE_USD':
            $('#group_input_usd').removeClass('d-none').addClass('col-12');
            break;
        case 'CASE_CARD':
            $('#group_input_card').removeClass('d-none').addClass('col-12');
            if (totalVenta > 0) {
                document.getElementById('monto_card').value = totalVenta.toFixed(2);
            }
            break;
        case 'MIX_NIO_USD':
            $('#group_input_nio').removeClass('d-none').addClass('col-6');
            $('#group_input_usd').removeClass('d-none').addClass('col-6');
            break;
        case 'MIX_NIO_CARD':
            $('#group_input_nio').removeClass('d-none').addClass('col-6');
            $('#group_input_card').removeClass('d-none').addClass('col-6');
            break;
        case 'MIX_USD_CARD':
            $('#group_input_usd').removeClass('d-none').addClass('col-6');
            $('#group_input_card').removeClass('d-none').addClass('col-6');
            break;
    }

    calcularDiferenciasYCambio();
}

function calcularDiferenciasYCambio() {
    let totalFacturaNIO = parseFloat($('#lbl_subtotal').text().replace(/[^0-9.-]/g, '')) || 0;

    let ingresadoNIO = parseFloat(document.getElementById('monto_nio').value) || 0;
    let ingresadoUSD = parseFloat(document.getElementById('monto_usd').value) || 0;
    let ingresadoCARD = parseFloat(document.getElementById('monto_card').value) || 0;

    // Conversión centralizada usando la tasa de cambio dinámica leída del input superior
    let totalAbonadoNIO = ingresadoNIO + (ingresadoUSD * getTasaCambio()) + ingresadoCARD;
    document.getElementById('lbl_total_abonado').innerText = `C$ ${totalAbonadoNIO.toFixed(2)}`;

    let diferencia = totalFacturaNIO - totalAbonadoNIO;

    const titleStatus = document.getElementById('lbl_estado_titulo');
    const h3Total = document.getElementById('lbl_total');
    const btnCobrar = document.getElementById('btn_procesar_pago');

    if (totalFacturaNIO === 0) {
        titleStatus.innerText = "Saldo Pendiente";
        h3Total.innerText = "C$ 0.00";
        btnCobrar.classList.add('disabled');
        return;
    }

    if (diferencia > 0.01) {
        titleStatus.className = "text-primary fw-bold fs-11 tracking-wide text-uppercase d-block mb-1";
        titleStatus.innerText = "Saldo Pendiente";
        h3Total.innerText = `C$ ${diferencia.toFixed(2)}`;
        h3Total.className = "text-primary fw-black fs-15 lh-1 mb-0";
        btnCobrar.classList.add('disabled');
    } else if (Math.abs(diferencia) <= 0.01) {
        titleStatus.className = "text-success fw-bold fs-11 tracking-wide text-uppercase d-block mb-1";
        titleStatus.innerText = "Monto Total Cubierto";
        h3Total.innerText = "C$ 0.00";
        h3Total.className = "text-success fw-black fs-15 lh-1 mb-0";
        btnCobrar.classList.remove('disabled');
    } else {
        let vuelto = Math.abs(diferencia);
        titleStatus.className = "text-info fw-bold fs-11 tracking-wide text-uppercase d-block mb-1";
        titleStatus.innerText = "Cambio a Entregar (Córdobas)";
        h3Total.innerText = `C$ ${vuelto.toFixed(2)}`;
        h3Total.className = "text-info fw-black fs-15 lh-1 mb-0";
        btnCobrar.classList.remove('disabled');
    }
}

// ==========================================
// DISPARADORES FINALES Y PROCESAMIENTO
// ==========================================
$('#btn_cancelar_venta').on('click', function() {
    if(carritoVenta.length > 0) {
        limpiarInterfazPOS();
    }
});

async function procesarCobroPOS() {
    if (typeof carritoVenta === 'undefined' || carritoVenta.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Carrito Vacío', text: 'Agrega productos.', confirmButtonColor: '#3085d6' });
        return;
    }

    const idListaPrecio = $('#select_lista_precio').val();
    if (!idListaPrecio) {
        Swal.fire({ icon: 'warning', title: 'Falta Lista de Precios', text: 'Por favor, seleccione una lista.', confirmButtonColor: '#405189' });
        return;
    }

    const nombreCliente = $('#pos_cliente_input').val().trim() || 'Cliente Eventual';
    const casoSeleccionado = document.getElementById('input_caso_pago').value;

    // Captura de la tasa activa exacta utilizada para el cierre de esta venta
    const tasaActivaVenta = getTasaCambio();

    let nio = parseFloat(document.getElementById('monto_nio').value) || 0;
    let usd = parseFloat(document.getElementById('monto_usd').value) || 0;
    let card = parseFloat(document.getElementById('monto_card').value) || 0;
    const totalVentaNIO = parseFloat($('#lbl_subtotal').text().replace(/[^0-9.-]/g, '')) || 0;
    const totalRecibidoNIO = nio + (usd * tasaActivaVenta) + card;
    const cambioEntregar = Math.max(0, totalRecibidoNIO - totalVentaNIO);

    // Desglose de abonos utilizando la tasa activa dinámica
    const abonosPayload = [];
    if (nio > 0) abonosPayload.push({ tipo: 'EFECTIVO_COR', monto_original: nio, equivalente_nio: nio });
    if (usd > 0) abonosPayload.push({ tipo: 'EFECTIVO_USD', monto_original: usd, equivalente_nio: (usd * tasaActivaVenta) });
    if (card > 0) abonosPayload.push({ tipo: 'TARJETA', monto_original: card, equivalente_nio: card });

    let metodoDominante = 'EFECTIVO';
    if (casoSeleccionado === 'CASE_CARD') metodoDominante = 'TARJETA';
    if (casoSeleccionado.startsWith('MIX_')) metodoDominante = 'MIXTO';

    const productosPayload = carritoVenta.map(item => {
        let precio = parseFloat(item.precio_venta) * parseFloat(item.cantidad);
        return {
            id_producto: item.id_producto,
            cantidad: parseFloat(item.cantidad),
            precio: item.precio_venta
        };
    });

    Swal.fire({ title: 'Procesando Factura...', text: 'Registrando venta multi-moneda...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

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
                metodo_pago: metodoDominante,
                tasa_cambio: tasaActivaVenta, // Se envía la tasa utilizada al backend
                abonos_desglose: abonosPayload,
                productos: productosPayload
            })
        });

        const resultado = await response.json();

        if (!response.ok || resultado.code !== 200) {
            throw new Error(resultado.message || 'Error en el servidor.');
        }

        const noFactura = resultado.body?.data?.no_factura || '';
        const detalleCambio = cambioEntregar > 0.01
            ? `
                <div class="mt-3 p-3 rounded-3 border border-info-subtle bg-info-subtle">
                    <div class="text-info fw-bold text-uppercase fs-11 mb-1">Cambio a entregar</div>
                    <div class="text-info fw-black" style="font-size: 2rem; line-height: 1;">C$ ${cambioEntregar.toFixed(2)}</div>
                </div>`
            : `
                <div class="mt-3 p-3 rounded-3 border border-success-subtle bg-success-subtle text-success fw-semibold">
                    Pago exacto. No hay cambio que entregar.
                </div>`;

        Swal.fire({
            icon: 'success',
            title: '¡Venta Procesada!',
            html: `
                <div>La factura <strong>${noFactura}</strong> ha sido registrada con éxito.</div>
                ${detalleCambio}
            `,
            confirmButtonColor: '#0ab39c',
            confirmButtonText: 'Cerrar',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showCloseButton: false
        });

        limpiarInterfazPOS();
        cargarProductosDelCatalogo(idListaPrecio);
        reimprimirRegistroTermico(resultado.body?.id_venta, previsualizarTicket);

    } catch (error) {
        Swal.fire({ icon: 'error', title: 'Error de Facturación', text: error.message, confirmButtonColor: '#f06548' });
    }
}

function limpiarInterfazPOS() {
    carritoVenta = [];
    renderizarTablaFactura();
    $('#pos_cliente_input').val('Cliente Eventual');
    document.getElementById('input_caso_pago').selectedIndex = 0;
    alternarEstructuraCasoPago();
    $('#pos_search_input').val('').focus();
    // Nota: Mantenemos el valor de la tasa de cambio intacto para no obligar al cajero a digitarlo en cada venta.
}

document.getElementById('btn_procesar_pago').addEventListener('click', async function(e) {
    e.preventDefault();
    if (!this.classList.contains('disabled')) {
        await procesarCobroPOS();
    }
});

document.addEventListener('keydown', async (e) => {
    if (e.key === 'F10') {
        if (!document.getElementById('btn_procesar_pago').classList.contains('disabled')) {
            e.preventDefault();
            await procesarCobroPOS();
        }
    }
    if (e.key === 'F2') {
        e.preventDefault();
        $('#pos_search_input').val('').focus();
    }
});
