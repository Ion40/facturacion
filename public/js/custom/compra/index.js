let carritoCompra = [];

const FETCH_HEADERS = {
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrf_token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
};

// Palabras clave de unidades de medida que SOLO aceptan números enteros
const UNIDADES_ENTERAS = ['UNIDAD', 'UNIDADES', 'PIEZA', 'CAJA', 'PAQUETE', 'UND', 'PZ', 'PZA'];

$(document).ready(function () {
    // Inicializar Select2 Híbrido para Productos
    $('#id_producto_select').select2({
        placeholder: 'Busque producto o escriba una descripción nueva...',
        tags: true,
        allowClear: true,
        minimumResultsForSearch: 0,
        width: '100%',
        theme: 'bootstrap-5',
        ajax: {
            url: obtenerProductosSelect2,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return { term: params.term };
            },
            processResults: function (data) {
                return { results: data.results };
            },
            cache: true
        },
        createTag: function (params) {
            let term = $.trim(params.term);
            if (term === '') return null;
            return {
                id: 'NUEVO_PROD_' + term,
                text: term + ' (Crear producto nuevo)',
                newTag: true
            }
        }
    });

    // Inicializar Select2 estándar para el selector de Categorías
    $('#id_categoria_select').select2({
        theme: 'bootstrap-5',
        placeholder: '-- Seleccione una categoría --'
    });

    $("#id_unidad_medida_select").select2({
        theme: 'bootstrap-5',
        placeholder: '-- Seleccione una um --'
    });

    // Evento para escuchar cambios en el selector de productos
    $('#id_producto_select').on('change', function () {
        const valor = $(this).val();
        const contenedorCat = document.getElementById('contenedor_categoria_nueva');

        if (valor && valor.startsWith('NUEVO_PROD_')) {
            contenedorCat.classList.remove('d-none');
            // Por defecto permitimos decimales hasta que elija una U.M. específica
            establecerAtributosCantidad('0.01', '0.00');
        } else {
            contenedorCat.classList.add('d-none');
            // Limpiar inputs dinámicos de producto nuevo
            document.getElementById('codigo_barra_nuevo_input').value = '';
            $('#id_categoria_select').val('').trigger('change');
            $('#id_unidad_medida_select').val('').trigger('change');

            // Evaluar la unidad de medida del producto seleccionado existente
            const dataSelect2 = $(this).select2('data')[0];
            if (dataSelect2) {
                const textoUnidad = dataSelect2.unidad ? (dataSelect2.unidad.descripcion || '') : '';
                evaluarYConfigurarUnidad(textoUnidad);
            } else {
                establecerAtributosCantidad('0.01', '0.00');
            }
        }
    });

    // Evento para escuchar cambios en la U.M. cuando el producto es NUEVO
    $('#id_unidad_medida_select').on('change', function () {
        const textoUnidad = $(this).find('option:selected').text();
        evaluarYConfigurarUnidad(textoUnidad);
    });
});

/**
 * Evalúa si la descripción de la unidad exige enteros o permite decimales
 */
function evaluarYConfigurarUnidad(textoUnidad) {
    if (!textoUnidad) return;
    const uUpper = textoUnidad.toUpperCase().trim();
    const esEntero = UNIDADES_ENTERAS.some(u => uUpper.includes(u));

    if (esEntero) {
        establecerAtributosCantidad('1', '0');
        const inputCantidad = document.getElementById('cantidad_input');
        if (inputCantidad.value) {
            inputCantidad.value = Math.round(parseFloat(inputCantidad.value));
        }
    } else {
        establecerAtributosCantidad('0.01', '0.00');
    }
}

/**
 * Modifica el paso y placeholder del input de cantidades
 */
function establecerAtributosCantidad(step, placeholder) {
    const input = document.getElementById('cantidad_input');
    if (input) {
        input.setAttribute('step', step);
        input.placeholder = placeholder;
    }
}

function agregarProductoAlCarrito() {
    const select = document.getElementById('id_producto_select');
    const inputCantidad = document.getElementById('cantidad_input');
    const inputCosto = document.getElementById('costo_input');
    const selectCategoria = document.getElementById('id_categoria_select');
    const selectUnidad = document.getElementById('id_unidad_medida_select');
    const inputCodigoBarra = document.getElementById('codigo_barra_nuevo_input');

    if (!validateField(select) || !validateField(inputCantidad, 1) || !validateField(inputCosto, 1)) return;

    const valorSelect = select.value;
    const cantidad = parseFloat(inputCantidad.value);
    const costoUnitario = parseFloat(inputCosto.value);

    // CONTROL FRONTEND: Validar si el step es 1 (Entero) y tiene punto decimal activo
    const stepActual = inputCantidad.getAttribute('step');
    if (stepActual === '1' && cantidad % 1 !== 0) {
        Swal.fire('Cantidad Inválida', 'La unidad de medida de este producto no acepta fracciones o decimales.', 'warning');
        return;
    }

    if (cantidad <= 0 || costoUnitario < 0) {
        Swal.fire('Valores Incorrectos', 'La cantidad y el costo deben ser mayores a cero.', 'warning');
        return;
    }

    let idProducto = null;
    let idCategoria = null;
    let idUnidadMedida = null;
    let nombreCategoria = 'N/A';
    let nombreUnidad = 'N/A';
    let codigo = '';
    let codigoBarra = null;
    let descripcion = '';
    let esNuevo = false;

    if (valorSelect.startsWith('NUEVO_PROD_')) {
        esNuevo = true;
        if (!validateField(selectCategoria) || !validateField(selectUnidad)) {
            Swal.fire('Campos Obligatorios', 'Para registrar un producto nuevo asigne Categoría y U.M.', 'warning');
            return;
        }
        idCategoria = selectCategoria.value;
        nombreCategoria = selectCategoria.options[selectCategoria.selectedIndex].text.toUpperCase();
        idUnidadMedida = selectUnidad.value;
        nombreUnidad = selectUnidad.options[selectUnidad.selectedIndex].text.toUpperCase();
        descripcion = valorSelect.replace('NUEVO_PROD_', '').toUpperCase();

        codigoBarra = inputCodigoBarra.value.trim().toUpperCase() || null;
        codigo = codigoBarra || 'PENDIENTE';
    } else {
        const dataSelect2 = $('#id_producto_select').select2('data')[0];
        if (!dataSelect2) return;

        idProducto = dataSelect2.id;
        descripcion = dataSelect2.text.toUpperCase();
        codigo = dataSelect2.codigo || 'S/C';
        codigoBarra = dataSelect2.codigo_barra || null;

        idCategoria = dataSelect2.id_categoria || (dataSelect2.categoria ? dataSelect2.categoria.id_categoria : null);
        nombreCategoria = dataSelect2.categoria ? (dataSelect2.categoria.nombre_categoria || 'SIN CAT').toUpperCase() : 'SIN CAT';

        idUnidadMedida = dataSelect2.id_unidad || (dataSelect2.unidad ? dataSelect2.unidad.id_unidad : null);
        nombreUnidad = dataSelect2.unidad ? (dataSelect2.unidad.descripcion || 'SIN UM').toUpperCase() : 'SIN UM';
    }

    const subtotal = cantidad * costoUnitario;
    const existeIndex = carritoCompra.findIndex(item => esNuevo ? (item.descripcion === descripcion) : (item.id_producto === idProducto));

    if (existeIndex !== -1) {
        carritoCompra[existeIndex].cantidad += cantidad;
        carritoCompra[existeIndex].costo_unitario = costoUnitario;
        carritoCompra[existeIndex].subtotal = carritoCompra[existeIndex].cantidad * costoUnitario;
        if (esNuevo) {
            carritoCompra[existeIndex].codigo_barra = codigoBarra;
            carritoCompra[existeIndex].codigo = codigo;
        }
    } else {
        carritoCompra.push({
            id_producto: idProducto,
            id_categoria: idCategoria,
            id_unidad_medida: idUnidadMedida,
            nombre_categoria: nombreCategoria,
            nombre_unidad: nombreUnidad,
            codigo: codigo,
            codigo_barra: codigoBarra,
            descripcion: descripcion,
            cantidad: cantidad,
            costo_unitario: costoUnitario,
            subtotal: subtotal,
            es_nuevo: esNuevo
        });
    }

    // Resetear formulario interno de inserción
    inputCantidad.value = '';
    inputCosto.value = '';
    inputCodigoBarra.value = '';
    $('#id_producto_select').val('').trigger('change');
    $('#id_categoria_select').val('').trigger('change');
    $('#id_unidad_medida_select').val('').trigger('change');

    // Restablecer atributos del input de cantidad por defecto
    establecerAtributosCantidad('0.01', '0.00');

    renderizarTablaDetalle();
}

function renderizarTablaDetalle() {
    const tbody = document.getElementById('tbody_items_compra');
    tbody.innerHTML = '';
    let totalAcumulado = 0;

    if (carritoCompra.length === 0) {
        tbody.innerHTML = `
            <tr id="tr_placeholder_vacio">
                <td colspan="7" class="text-center text-muted py-5">
                    <i class="ri-shopping-cart-2-line d-block fs-24 mb-1"></i> No hay productos cargados
                </td>
            </tr>`;
        document.getElementById('span_conteo_items').innerText = '0';
        document.getElementById('total_compra_final').value = '0.00';
        return;
    }

    carritoCompra.forEach((item, index) => {
        totalAcumulado += item.subtotal;
        const tr = document.createElement('tr');
        const badgeCategoria = `<span class="badge ${item.es_nuevo ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary'} fs-10 text-uppercase">${item.nombre_categoria}</span>`;
        const codProducto = `<span class="badge ${item.es_nuevo ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary'} fs-10 text-uppercase">${item.codigo}</span>`;

        tr.innerHTML = `
            <td class="fw-medium text-muted fs-12">${codProducto}</td>
            <td class="text-uppercase text-dark fs-12">${item.descripcion} <br><small class="text-muted">${item.nombre_unidad}</small></td>
            <td>${badgeCategoria}</td>
            <td class="text-end fs-12">${item.cantidad.toFixed(2)}</td>
            <td class="text-end fs-12">$ ${item.costo_unitario.toFixed(2)}</td>
            <td class="text-end fw-bold fs-12">$ ${item.subtotal.toFixed(2)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-ghost-danger rounded-circle p-1" onclick="removerItemCarrito(${index})">
                    <i class="ri-delete-bin-5-line fs-14"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById('span_conteo_items').innerText = carritoCompra.length;
    document.getElementById('total_compra_final').value = totalAcumulado.toFixed(2);
}

function removerItemCarrito(index) {
    carritoCompra.splice(index, 1);
    renderizarTablaDetalle();
}

function limpiarMóduloCompra() {
    carritoCompra = [];
    renderizarTablaDetalle();
    document.getElementById('codigo_factura_input').value = '';
    document.getElementById('proveedor_input').value = '';
    document.getElementById('codigo_barra_nuevo_input').value = '';
    document.getElementById('contenedor_categoria_nueva').classList.add('d-none');
    establecerAtributosCantidad('0.01', '0.00');
}

function guardarCompraSistema() {
    if (carritoCompra.length === 0) {
        Swal.fire('Atención', 'Debe agregar al menos un producto a la tabla de compras.', 'warning');
        return;
    }

    const inputProveedor = document.getElementById('proveedor_input');
    const codigo_factura_input = document.getElementById('codigo_factura_input');
    const inputTotal = document.getElementById('total_compra_final');

    if (!validateField(inputProveedor)) return;
    if (!validateField(codigo_factura_input)) return;
    if (!validateField(inputTotal)) return;

    const metodoPago = document.querySelector('input[name="metodo_pago"]:checked').value;

    const payload = {
        codigo_factura: codigo_factura_input.value.trim(),
        proveedor_nombre: inputProveedor.value.trim(),
        total_compra: parseFloat(inputTotal.value),
        metodo_pago: metodoPago,
        productos: carritoCompra
    };

    Swal.fire({
        title: '¿Confirmar Entrada?',
        text: `Se registrará el ingreso de mercadería y la creación de nuevos productos si aplica en método: ${metodoPago}.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonClass: 'btn btn-sm btn-primary text-uppercase px-3 me-2',
        cancelButtonClass: 'btn btn-sm btn-light text-uppercase border px-3',
        buttonsStyling: true,
        confirmButtonText: 'Sí, procesar',
        cancelButtonText: 'Cancelar',
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Registro de compras...',
                html: 'Procesando la información, por favor espere.',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            fetch(guardarCompra, {
                method: 'POST',
                headers: FETCH_HEADERS,
                body: JSON.stringify(payload)
            })
                .then(response => {
                    if (!response.ok) throw new Error('Ocurrió un error al procesar el ingreso en el servidor.');
                    return response.json();
                })
                .then(data => {
                    if (data.status === 'success' || data.code === 200) {
                        Swal.fire('¡Éxito!', data.message || data.body?.message || 'Compra procesada correctamente', 'success');
                        limpiarMóduloCompra();
                    } else {
                        Swal.fire('Error', data.message || data.body?.message || 'Error desconocido', 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error de red', error.message, 'error');
                });
        }
    });
}
