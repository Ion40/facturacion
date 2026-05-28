let carritoCompra = [];

const FETCH_HEADERS = {
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrf_token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
};

$(document).ready(function () {
    // Inicializar Select2 Híbrido para Productos
    $('#id_producto_select').select2({
        placeholder: 'Busque producto o escriba una descripción nueva...',
        tags: true,
        allowClear: true,
        minimumResultsForSearch: 0, // Cambiado a 0 para que con AJAX aparezca siempre el buscador
        width: '100%',
        theme: 'bootstrap-5',
        ajax: {
            url: obtenerProductosSelect2,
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

        // Si el valor comienza con nuestro prefijo, mostramos el selector de categorías
        if (valor && valor.startsWith('NUEVO_PROD_')) {
            contenedorCat.classList.remove('d-none');
        } else {
            contenedorCat.classList.add('d-none');
            $('#id_categoria_select').val('').trigger('change');
        }
    });
});

function agregarProductoAlCarrito() {
    const select = document.getElementById('id_producto_select');
    const inputCantidad = document.getElementById('cantidad_input');
    const inputCosto = document.getElementById('costo_input'); // Nuevo
    const selectCategoria = document.getElementById('id_categoria_select');
    const selectUnidad = document.getElementById('id_unidad_medida_select');

    if (!validateField(select) || !validateField(inputCantidad, 1) || !validateField(inputCosto, 1)) return;

    const valorSelect = select.value;
    const cantidad = parseFloat(inputCantidad.value);
    const costoUnitario = parseFloat(inputCosto.value);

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
        codigo = 'PENDIENTE';
    } else {
        const dataSelect2 = $('#id_producto_select').select2('data')[0];
        if (!dataSelect2) return;

        idProducto = dataSelect2.id;
        descripcion = dataSelect2.text.toUpperCase();
        codigo = dataSelect2.codigo || 'S/C';
        nombreCategoria = dataSelect2.categoria ? dataSelect2.categoria.nombre_categoria.toUpperCase() : 'SIN CAT';
        nombreUnidad = dataSelect2.unidad ? dataSelect2.unidad.descripcion.toUpperCase() : 'SIN UM';
    }

    const subtotal = cantidad * costoUnitario;

    // Duplicados: Si ya existe, recalculamos cantidades y promediamos el costo o dejamos el último
    const existeIndex = carritoCompra.findIndex(item => esNuevo ? (item.descripcion === descripcion) : (item.id_producto === idProducto));

    if (existeIndex !== -1) {
        carritoCompra[existeIndex].cantidad += cantidad;
        carritoCompra[existeIndex].costo_unitario = costoUnitario; // Asume el último costo ingresado
        carritoCompra[existeIndex].subtotal = carritoCompra[existeIndex].cantidad * costoUnitario;
    } else {
        carritoCompra.push({
            id_producto: idProducto,
            id_categoria: idCategoria,
            id_unidad_medida: idUnidadMedida,
            nombre_categoria: nombreCategoria,
            nombre_unidad: nombreUnidad,
            codigo: codigo,
            descripcion: descripcion,
            cantidad: cantidad,
            costo_unitario: costoUnitario,
            subtotal: subtotal,
            es_nuevo: esNuevo
        });
    }

    // Resetear formulario interno
    inputCantidad.value = '';
    inputCosto.value = '';
    $('#id_producto_select').val('').trigger('change');
    $('#id_categoria_select').val('').trigger('change');
    $('#id_unidad_medida_select').val('').trigger('change');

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
    document.getElementById('contenedor_categoria_nueva').classList.add('d-none');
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
        text: `Se registrará el ingreso de mercadería y la creación de nuevos productos si aplica en ${metodoPago} .`,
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
                headers:FETCH_HEADERS,
                body: JSON.stringify(payload)
            })
                .then(response => {
                    if (!response.ok) throw new Error('Ocurrió un error al procesar el ingreso en el servidor.');
                    return response.json();
                })
                .then(data => {
                    if (data.code === 200) {
                        Swal.fire('¡Éxito!', data.body.message, 'success');
                        //const urlPrevisualizar = "{{ route('compras.previsualizarTicket', ':id') }}";
                        //reimprimirRegistroTermico(data.id_compra, urlPrevisualizar);
                        limpiarMóduloCompra();
                    } else {
                        Swal.fire('Error',data.body.message, 'error');
                    }
                })
                .catch(error => {
                    Swal.fire('Error de red', error.message, 'error');
                });
        }
    });
}
