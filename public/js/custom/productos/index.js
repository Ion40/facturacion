// Centralización de cabeceras comunes para evitar código duplicado
const FETCH_HEADERS = {
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrf_token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
};

document.addEventListener("DOMContentLoaded", function () {
    initSelects();
    initDataTable();
    initFiltrosCategorias();
});

const initSelects = () => {
    $('#id_estado').select2({
        placeholder: "Seleccione un estado...",
        allowClear: true,
        dropdownParent: $("#NewProductoModal"),
        ajax: {
            url: urlEstados,
            dataType: 'json',
            delay: 250,
            type: "POST",
            headers: FETCH_HEADERS,
            data: (params) => ({
                search: params.term,
                categoria: 'general'
            }),
            processResults: (response) => ({
                results: response.body
            }),
            cache: true
        }
    });

    $("#id_categoria, #id_unidad").select2({
        dropdownParent: $("#NewProductoModal"),
        minimumResultsForSearch: 5
    });
};

const initDataTable = (idCategoria = null) => {
    if ($.fn.DataTable.isDataTable("#tblProductos")) {
        $("#tblProductos").DataTable().destroy();
    }

    $("#tblProductos").DataTable({
        processing: true,
        scrollCollapse: true,
        serverSide: false,
        paging: true,
        order: [[0, 'desc']],
        ajax: async function (data, callback) {
            try {
                const response = await fetch(obtenerProductos, {
                    method: 'POST',
                    headers: FETCH_HEADERS
                });

                const jsonResponse = await response.json();
                let registros = jsonResponse.body || jsonResponse.data || [];

                if (idCategoria && idCategoria !== 'todos') {
                    registros = registros.filter(reg =>
                        reg.id_categoria == idCategoria ||
                        (reg.categoria && reg.categoria.id_categoria == idCategoria)
                    );
                }

                callback({
                    draw: data.draw,
                    recordsTotal: registros.length,
                    recordsFiltered: registros.length,
                    data: registros,
                });

            } catch (error) {
                console.error("Error cargando productos:", error);
                callback({ draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
            }
        },
        language: language_datatable,
        searching: true,
        columns: [
            {
                data: "codigo",
                name: "codigo",
                className: "align-middle fw-semibold text-primary",
                render: (data, type, row) => renderCodigo(row.codigo)
            },
            {
                data: "descripcion",
                name: "descripcion",
                className: "align-middle fw-medium text-dark text-wrap"
            },
            {
                data: "categoria.nombre_categoria",
                name: "categoria.nombre_categoria",
                className: "align-middle",
                render: (data, type, row) => row.categoria
                    ? `<span class="badge bg-light text-dark border"><i class="ri-folder-2-line align-middle text-muted me-1"></i> ${row.categoria.nombre_categoria}</span>`
                    : `<span class="text-muted fs-12">-</span>`
            },
            {
                data: "costo_actual",
                name: "costo_actual",
                className: "align-middle text-end fw-semibold text-primary-gradient",
                render: (data) => {
                    const costo = parseFloat(data || 0);
                    return `C$ ${costo.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
                }
            },
            {
                data: "stock_actual",
                name: "stock_actual",
                className: "align-middle text-center fw-bold",
                render: (data) => {
                    const stock = parseFloat(data || 0);
                    const bgClass = stock <= 0 ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-info';
                    return `<span class="badge ${bgClass} px-2 py-1 fs-12 rounded">${stock.toFixed(2)}</span>`;
                }
            },
            {
                data: "unidad.descripcion",
                name: "unidad.descripcion",
                className: "align-middle text-center fs-13"
            },
            {
                data: 'estado.nombre_estado',
                name: 'estado.nombre_estado',
                className: 'align-middle text-center',
                render: (data, type, row) => renderEstado(row.estado?.nombre_estado)
            },
            {
                data: null,
                name: 'acciones',
                className: 'align-middle text-center',
                orderable: false,
                searchable: false,
                render: (data, type, row) => renderAcciones(row)
            }
        ]
    });
};

const initFiltrosCategorias = () => {
    $(document).on('click', '.tab-filtro-categoria', function () {
        initDataTable($(this).attr('data-categoria-id'));
    });
};

const renderEstado = (estado) => {
    if (!estado) {
        return `<span class="badge rounded-pill bg-dark-subtle text-dark px-2 py-1 fs-11">
            <i class="ri-question-line align-middle me-1"></i> Sin Estado
        </span>`;
    }

    return estado.toUpperCase() === 'ACTIVO'
        ? `<span class="badge rounded-pill bg-success-subtle text-success px-2 py-1 fs-11 fw-medium">
            <i class="ri-checkbox-circle-fill align-middle me-1 fs-12"></i> ACTIVO
           </span>`
        : `<span class="badge rounded-pill bg-danger-subtle text-danger px-2 py-1 fs-11 fw-medium">
            <i class="ri-close-circle-fill align-middle me-1 fs-12"></i> INACTIVO
           </span>`;
};

const renderAcciones = (row) => {
    const idProducto = row.id_producto;
    const estaInactivo = row.estado?.nombre_estado?.toUpperCase() === 'INACTIVO';

    // Opcion de edición condicional: solo se muestra si el producto NO está inactivo
    const opcionEditarHtml = !estaInactivo
        ? `<li>
            <a class="dropdown-item d-flex align-items-center py-2 fs-13" href="javascript:void(0);" onclick="editarProducto(${idProducto})">
                <i class="ri-edit-2-line me-2 text-primary fs-15 align-middle"></i> Editar Producto
            </a>
           </li>`
        : ''; // Si está inactivo, no dibuja nada

    // Condicional dinámico para la acción de estado
    const accionEstadoHtml = estaInactivo
        ? `<li>
            <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-success" href="javascript:void(0);" onclick="cambiarEstadoProducto(${idProducto}, 'ACTIVO')">
                <i class="ri-refresh-line me-2 fs-15 align-middle"></i> Reactivar Producto
            </a>
           </li>`
        : `<li>
            <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-danger" href="javascript:void(0);" onclick="cambiarEstadoProducto(${idProducto}, 'INACTIVO')">
                <i class="ri-git-repository-private-line me-2 fs-15 align-middle"></i> Deshabilitar
            </a>
           </li>`;

    return `
    <div class="dropdown d-inline-block text-center w-100">
        <button class="btn btn-soft-secondary btn-sm dropdown-toggle d-inline-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="ri-equalizer-line me-1 fs-13"></i> Gestión
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 list-unstyled mb-0" style="min-width: 170px;">
            <li>
                <a class="dropdown-item d-flex align-items-center py-2 fs-13" href="javascript:void(0);" onclick="verKardexMovimientos(${idProducto})">
                    <i class="ri-history-line me-2 text-info fs-15 align-middle"></i> Historial / Kárdex
                </a>
            </li>
            ${opcionEditarHtml}
            <li><hr class="dropdown-divider border-light my-1"></li>
            ${accionEstadoHtml}
        </ul>
    </div>`;
};

const renderCodigo = (codigo) => {
    if (!codigo) return `<span class="text-muted">-</span>`;
    return `<span class="d-inline-flex align-items-center text-primary bg-primary-subtle px-2 py-0.5 rounded-2 fs-12">
                <i class="ri-barcode-line me-1 text-primary fs-13"></i> ${codigo}
            </span>`;
};

let NewProductoModal = null;
let KardexMovimientosModal = null;

function showNewProductoModal() {
    const modal = document.getElementById("NewProductoModal");

    if (!NewProductoModal) {
        NewProductoModal = new bootstrap.Modal(modal);

        modal.addEventListener('hidden.bs.modal', function () {
            document.getElementById("formProducto").reset();
            $("#id_categoria, #id_unidad, #id_estado").val('').trigger('change');
            document.getElementById("id_producto").value = "";
            document.getElementById("stock_actual").disabled = false;

            const containerEstado = document.getElementById("container_estado");
            if (containerEstado) containerEstado.classList.remove("d-none");
            document.getElementById("id_estado").classList.add("validate");
        });
    }
    NewProductoModal.show();
}

document.getElementById("btnNewProducto").addEventListener("click", () => {
    const containerEstado = document.getElementById("container_estado");
    if (containerEstado) containerEstado.classList.remove("d-none");
    document.getElementById("id_estado").classList.add("validate");

    showNewProductoModal();
    document.querySelector("#NewProductoModal .modal-title").innerHTML = `
        <i class="ri-add-box-fill align-middle me-1 text-primary"></i> Registrar Producto
    `;
});

$("#id_categoria").on("change", function () {
    const id_categoria = this.value;
    const inputCodigo = document.getElementById("codigo");

    if (!id_categoria) {
        inputCodigo.value = "";
        return;
    }

    inputCodigo.value = "Generando...";

    fetch(previsualizarCodigo, {
        method: "POST",
        headers: FETCH_HEADERS,
        body: JSON.stringify({ id_categoria })
    })
        .then(response => response.json())
        .then(response => {
            inputCodigo.value = response.code === 200 ? response.body.codigo : "Error al generar";
        })
        .catch(error => {
            console.error("Error:", error);
            inputCodigo.value = "Error de conexión";
        });
});

document.getElementById("btnGuardarProducto").addEventListener("click", async () => {
    const fields = document.querySelectorAll("#formProducto .validate");
    const id_producto = document.getElementById("id_producto");
    let isFormValid = true;
    const form_data = {};

    fields.forEach((element) => {
        if (element.offsetParent !== null) {
            if (!validateField(element)) {
                isFormValid = false;
            }
            form_data[element.id] = element.value;
        } else {
            element.classList.remove("is-invalid", "is-valid");
        }
    });

    if (isFormValid) {
        form_data.id_producto = id_producto.value || null;
        form_data.method = id_producto.value ? 'PUT' : 'POST';

        Swal.fire({
            title: 'Guardando registro',
            html: 'Por favor espere mientras procesamos el inventario...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const res = await fetch(saveOrUpdateProd, {
                method: 'POST',
                headers: FETCH_HEADERS,
                body: JSON.stringify(form_data),
            });

            const result = await res.json();

            if (result.code === 200) {
                if (NewProductoModal) NewProductoModal.hide();

                await Swal.fire({
                    icon: 'success',
                    title: '¡Operación Exitosa!',
                    text: result.body.message,
                    customClass: { confirmButton: 'btn btn-primary w-xs' },
                    buttonsStyling: false
                });
            } else {
                throw new Error(result.message || "Error interno del servidor");
            }

        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Error en la operación',
                text: error.message,
                customClass: { confirmButton: 'btn btn-danger w-xs' },
                buttonsStyling: false
            });
        } finally {
            const activeTabCat = $('.tab-filtro-categoria.active').attr('data-categoria-id') || 'todos';
            initDataTable(activeTabCat);
        }
    }
});

async function editarProducto(id_producto) {
    if (!id_producto) return;

    Swal.fire({
        title: 'Cargando información...',
        html: 'Espere un momento mientras recuperamos los datos del producto.',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    try {
        const response = await fetch(obtenerProductos, {
            method: 'POST',
            headers: FETCH_HEADERS,
            body: JSON.stringify({ id_producto })
        });

        const jsonResponse = await response.json();
        const registros = jsonResponse.body || [];

        if (jsonResponse.code === 200 && registros.length > 0) {
            const prod = registros[0];
            document.getElementById("formProducto").reset();
            document.getElementById("id_producto").value = prod.id_producto;
            document.getElementById("codigo").value = prod.codigo;
            document.getElementById("descripcion").value = prod.descripcion;

            $("#id_categoria").val(prod.id_categoria).trigger('change.select2');
            $("#id_unidad").val(prod.id_unidad).trigger('change.select2');

            document.getElementById("costo_actual").value = parseFloat(prod.costo_actual).toFixed(2);
            document.getElementById("stock_actual").value = parseFloat(prod.stock_actual).toFixed(2);
            document.getElementById("stock_actual").disabled = true;

            const containerEstado = document.getElementById("container_estado");
            if (containerEstado) containerEstado.classList.add("d-none");
            document.getElementById("id_estado").classList.remove("validate");

            showNewProductoModal();

            document.querySelector("#NewProductoModal .modal-title").innerHTML = `
                <i class="ri-edit-2-line align-middle me-1 text-primary"></i> Editar Producto: <span class="text-primary">${prod.codigo}</span>
            `;
        } else {
            throw new Error(jsonResponse.message || 'Error al obtener la lista de productos.');
        }

    } catch (error) {
        console.error("Error al editar producto:", error);
        Swal.fire({
            icon: 'error',
            title: 'Error de lectura',
            text: error.message || 'Ocurrió un problema al conectar con el servidor.',
            customClass: { confirmButton: 'btn btn-danger w-xs' },
            buttonsStyling: false
        });
    } finally {
        Swal.close();
    }
}

/**
 * Cambia el estado de un producto (ej. Deshabilitar a INACTIVO)
 * con confirmación visual moderna de SweetAlert2.
 *
 * @param {number} idProducto - ID del producto a modificar
 * @param {string} nuevoEstado - El estado destino (ej. 'INACTIVO')
 */
async function cambiarEstadoProducto(idProducto, nuevoEstado) {
    if (!idProducto) return;

    // Configuración dinámica del texto de confirmación según el estado deseado
    const esInactivo = nuevoEstado.toUpperCase() === 'INACTIVO';
    const swalTitle = esInactivo ? '¿Deseas deshabilitar este producto?' : '¿Deseas activar este producto?';
    const swalText = esInactivo
        ? 'El producto ya no estará disponible para facturación ni movimientos de inventario.'
        : 'El producto volverá a estar disponible en el sistema.';
    const confirmButtonClass = esInactivo ? 'btn btn-danger w-xs me-2' : 'btn btn-success w-xs me-2';

    // 1. Mensaje de Confirmación previo a la acción de cambio
    const confirmacion = await Swal.fire({
        title: swalTitle,
        text: swalText,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, confirmar',
        cancelButtonText: 'Cancelar',
        customClass: {
            confirmButton: confirmButtonClass,
            cancelButton: 'btn btn-light w-xs'
        },
        buttonsStyling: false
    });

    // Si el usuario cancela la acción, salimos de la función sin hacer nada
    if (!confirmacion.isConfirmed) return;

    // 2. Pantalla de carga mientras se ejecuta el proceso en el servidor
    Swal.fire({
        title: 'Actualizando estado...',
        html: 'Por favor espere mientras procesamos la solicitud.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    try {
        // Asegúrate de tener definida esta variable urlCambiarEstado en tu entorno global
        // enviando el ID del producto y el nuevo estado deseado
        const response = await fetch(cambiarEstado, {
            method: 'POST',
            headers: FETCH_HEADERS,
            body: JSON.stringify({
                id_producto: idProducto,
                estado: nuevoEstado.toUpperCase()
            })
        });

        const result = await response.json();

        if (result.code === 200) {
            // 3. Notificación de Éxito
            await Swal.fire({
                icon: 'success',
                title: '¡Proceso Completado!',
                text: result.body?.message || 'El estado del producto ha sido actualizado correctamente.',
                customClass: { confirmButton: 'btn btn-primary w-xs' },
                buttonsStyling: false
            });
        } else {
            throw new Error(result.message || 'No se pudo cambiar el estado del producto.');
        }

    } catch (error) {
        console.error("Error al cambiar estado del producto:", error);
        // 4. Notificación en caso de Error
        Swal.fire({
            icon: 'error',
            title: 'Error de operación',
            text: error.message || 'Ocurrió un problema al conectar con el servidor.',
            customClass: { confirmButton: 'btn btn-danger w-xs' },
            buttonsStyling: false
        });
    } finally {
        // 5. Recargar la tabla manteniendo activa la categoría en la que se encontraba el usuario
        const activeTabCat = $('.tab-filtro-categoria.active').attr('data-categoria-id') || 'todos';
        initDataTable(activeTabCat);
    }
}



/**
 * Abre el modal de Kárdex cargando dinámicamente el listado de movimientos
 * @param {number} idProducto - ID único del producto a auditar
 */
async function verKardexMovimientos(idProducto) {
    if (!idProducto) return;

    // 1. Mostrar pantalla de carga integrada
    Swal.fire({
        title: 'Cargando historial...',
        html: 'Buscando movimientos del producto en el kárdex.',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    try {
        // Petición POST al endpoint del controlador usando los HEADERS globales optimizados
        const response = await fetch(obtenerKardex, {
            method: 'POST',
            headers: FETCH_HEADERS,
            body: JSON.stringify({ id_producto: idProducto })
        });

        const jsonResponse = await response.json();

        if (jsonResponse.code === 200 || jsonResponse.body) {
            const data = jsonResponse.body || {};
            const producto = data.producto || {};
            const movimientos = data.movimientos || [];

            // 2. Poblar la cabecera informativa del producto en el modal
            document.getElementById("kardex_prod_codigo").innerText = producto.codigo || '-';
            document.getElementById("kardex_prod_desc").innerText = producto.descripcion || '-';

            const stock = parseFloat(producto.stock_actual || 0);
            document.getElementById("kardex_prod_stock").innerText = stock.toFixed(2);

            // Obtener el contenedor físico de la Card de stock
            const cardStock = document.getElementById("kardex_card_stock");
            const badgeStock = cardStock.querySelector(".avatar-sm span");

            if (stock <= 0) {
                // Alerta visual de Quiebre de Stock (Rojo)
                cardStock.className = "card card-animate border-0 bg-danger-subtle shadow-sm h-100 mb-0";
                document.getElementById("kardex_prod_stock").className = "fw-bold text-danger fs-20 mb-0";
                badgeStock.className = "avatar-title bg-danger text-white rounded-circle fs-18 shadow";
            } else {
                // Stock Óptimo (Verde)
                cardStock.className = "card card-animate border-0 bg-success-subtle shadow-sm h-100 mb-0";
                document.getElementById("kardex_prod_stock").className = "fw-bold text-success fs-20 mb-0";
                badgeStock.className = "avatar-title bg-success text-white rounded-circle fs-18 shadow";
            }

            // 3. Inicializar u optimizar la Datatable del Kárdex
            if ($.fn.DataTable.isDataTable("#tblKardexMovimientos")) {
                $("#tblKardexMovimientos").DataTable().destroy();
            }

            $("#tblKardexMovimientos").DataTable({
                data: movimientos, // <--- CORREGIDO: Pasamos la variable local con el array de movimientos
                processing: true,
                searching: false,
                lengthChange: false,
                pageLength: 10,
                order: [[0, 'desc']], // Mostrar el movimiento más reciente primero
                language: language_datatable,
                // ... Dentro de la inicialización $("#tblKardexMovimientos").DataTable({ ...
                columns: [
                    {
                        data: "fecha",
                        className: "text-center align-middle text-muted fs-12"
                    },
                    {
                        data: "tipo_movimiento",
                        className: "align-middle",
                        render: (data) => {
                            const tipo = (data || '').toUpperCase();
                            if (tipo === 'ENTRADA' || tipo === 'COMPRA') {
                                return `<span class="badge bg-success-subtle text-success fs-11"><i class="ri-arrow-left-down-line align-middle"></i> ${tipo}</span>`;
                            } else if (tipo === 'SALIDA' || tipo === 'VENTA') {
                                return `<span class="badge bg-danger-subtle text-danger fs-11"><i class="ri-arrow-right-up-line align-middle"></i> ${tipo}</span>`;
                            }
                            return `<span class="badge bg-warning-subtle text-warning fs-11">${tipo}</span>`;
                        }
                    },
                    {
                        data: "documento_referencia",
                        className: "align-middle fw-medium text-wrap"
                    },
                    {
                        data: "entrada",
                        className: "text-end align-middle fw-semibold text-success",
                        render: (data) => {
                            const val = parseFloat(data || 0);
                            return val > 0 ? val.toFixed(2) : '<span class="text-muted opacity-50">-</span>';
                        }
                    },
                    {
                        data: "salida",
                        className: "text-end align-middle fw-semibold text-danger",
                        render: (data) => {
                            const val = parseFloat(data || 0);
                            return val > 0 ? val.toFixed(2) : '<span class="text-muted opacity-50">-</span>';
                        }
                    },
                    {
                        data: "costo_unitario",
                        className: "text-end align-middle",
                        render: (data) => `C$ ${parseFloat(data || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
                    },
                    {
                        data: "stock_resultado",
                        className: "text-end align-middle fw-bold bg-primary-subtle text-primary rounded px-2",
                        render: (data) => parseFloat(data || 0).toFixed(2)
                    },
                    {
                        data: "usuario_registra",
                        className: "align-middle text-muted fs-13"
                    }
                ]
            });

            // 4. Levantar el Modal de Bootstrap
            Swal.close();
            const modalEl = document.getElementById("KardexMovimientosModal");
            if (!KardexMovimientosModal) {
                KardexMovimientosModal = new bootstrap.Modal(modalEl);
            }
            KardexMovimientosModal.show();

        } else {
            throw new Error(jsonResponse.message || "No se pudo recuperar el historial.");
        }

    } catch (error) {
        console.error("Error cargando Kárdex:", error);
        Swal.fire({
            icon: 'error',
            title: 'Error de lectura',
            text: error.message || 'Ocurrió un problema al conectar con el servidor.',
            customClass: { confirmButton: 'btn btn-danger w-xs' },
            buttonsStyling: false
        });
    }
}
