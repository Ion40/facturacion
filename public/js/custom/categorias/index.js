let modalCategoria;
const FETCH_HEADERS = {
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrf_token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
};

document.addEventListener('DOMContentLoaded', async () => {
    await initDataTable();
    initEventos();
});

const initDataTable = () => {
    if ($.fn.DataTable.isDataTable('#tblCategorias')) {
        $('#tblCategorias').DataTable().destroy();
    }

    $("#tblCategorias").DataTable({
        processing: true,
        scrollCollapse: true,
        serverSide: false,
        paging: true,
        order: [[1, 'asc']],
        ajax: async function (data, callback, settings) {
            try {
                const response = await fetch(urlListarCategorias, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const jsonResponse = await response.json();
                const registros = jsonResponse.body || [];

                callback({
                    draw: data.draw,
                    recordsTotal: registros.length,
                    recordsFiltered: registros.length,
                    data: registros,
                });

            } catch (error) {
                console.error("Error cargando categorías:", error);
                callback({
                    draw: data.draw,
                    recordsTotal: 0,
                    recordsFiltered: 0,
                    data: [],
                });
            }
        },
        columns: [
            {
                data: 'siglas',
                name: 'siglas',
                className: 'align-middle fw-semibold text-muted fs-13',
                render: function (data) {
                    return data ? data : `<span class="text-light-emphasis">—</span>`;
                }
            },
            {
                data: 'nombre_categoria',
                name: 'nombre_categoria',
                className: 'align-middle fw-bold text-body fs-14'
            },
            {
                data: 'descripcion',
                name: 'descripcion',
                className: 'align-middle text-muted fs-13',
                render: function (data) {
                    return data ? data : `<span class="text-light-emphasis">Sin descripción</span>`;
                }
            },
            {
                // Mapeamos el campo hacia la relación anidada de Eloquent
                data: 'estado',
                name: 'estado.nombre_estado',
                className: 'align-middle text-center',
                render: function (data, type, row) {
                    // Extraemos el nombre del estado de manera segura
                    const nombreEstado = row.estado ? row.estado.nombre_estado : 'ACTIVO';
                    return renderEstado(nombreEstado);
                }
            },
            {
                data: null,
                name: 'acciones',
                className: 'align-middle text-center',
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    return renderAcciones(row);
                }
            }
        ],
        language: language_datatable,
        searching: true
    });
};

/* --- RENDERS --- */

const renderEstado = (nombreEstado) => {
    const estadoUpper = nombreEstado ? nombreEstado.toUpperCase() : 'ACTIVO';

    if (estadoUpper === 'ACTIVO') {
        return `<span class="badge rounded-pill bg-success-subtle text-success px-2 py-1 fs-11">
            <i class="ri-check-double-line align-middle me-1 fs-13"></i> ACTIVO
        </span>`;
    } else {
        return `<span class="badge rounded-pill bg-danger-subtle text-danger px-2 py-1 fs-11">
            <i class="ri-prohibited-line align-middle me-1 fs-13"></i> INACTIVO
        </span>`;
    }
};

const renderAcciones = (row) => {
    const idCategoria = row.id_categoria;
    // Lectura segura del string desde el objeto estado relacional
    const nombreEstado = row.estado ? row.estado.nombre_estado : 'ACTIVO';
    const estaInactivo = nombreEstado.toUpperCase() === 'INACTIVO';

    const nombreEscapado = encodeURIComponent(row.nombre_categoria || '');
    const siglasEscapadas = encodeURIComponent(row.siglas || '');
    const descEscapada = encodeURIComponent(row.descripcion || '');

    return `
    <div class="dropdown d-inline-block text-center w-100">
        <button class="btn btn-soft-secondary btn-sm dropdown-toggle d-inline-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="ri-settings-3-line me-1 fs-14"></i> Opciones
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 list-unstyled mb-0" style="min-width: 160px;">
            <li>
                <a class="dropdown-item d-flex align-items-center py-2 fs-13" href="javascript:void(0);"
                   onclick="editarCategoria(${idCategoria}, '${nombreEscapado}', '${siglasEscapadas}', '${descEscapada}', '${nombreEstado}')">
                    <i class="ri-edit-circle-line me-2 text-primary fs-16 align-middle"></i> Editar Categoría
                </a>
            </li>
            <li><hr class="dropdown-divider border-light my-1"></li>
            <li>
                ${estaInactivo ? `
                    <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-success" href="javascript:void(0);" onclick="cambiarEstadoCategoria(${idCategoria}, 'alta')">
                        <i class="ri-checkbox-circle-line me-2 fs-16 align-middle"></i> Dar de Alta
                    </a>
                ` : `
                    <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-danger" href="javascript:void(0);" onclick="cambiarEstadoCategoria(${idCategoria}, 'baja')">
                        <i class="ri-delete-bin-line me-2 fs-16 align-middle"></i> Dar de Baja
                    </a>
                `}
            </li>
        </ul>
    </div>`;
};

/* --- CONTROL DE INICIALIZACIÓN DE EVENTOS --- */

const initEventos = () => {
    document.getElementById("btnNewCategoria").addEventListener('click', () => {
        showCategoriaModal('Crear Nueva Categoría', 'create');
    });

    document.getElementById("btnGuardarCategoria").addEventListener('click', async () => {
        const fields = document.querySelectorAll("#formCategoria .validate");
        let id_categoria = document.getElementById("id_categoria");
        let isFormValid = true;
        let form_data = {};

        fields.forEach((element) => {
            if (element.offsetParent !== null) {
                if (!validateField(element)) {
                    isFormValid = false;
                }
                form_data[element.name] = element.value;
            } else {
                element.classList.remove("is-invalid", "is-valid");
            }
        });

        form_data.siglas = document.getElementById("siglas").value;
        form_data.descripcion = document.getElementById("descripcion").value;

        // Si el contenedor de estado está visible, enviamos el estado seleccionado (Para edición)
        const contenedorEstado = document.getElementById("contenedor_estado");
        if (!contenedorEstado.classList.contains("d-none")) {
            form_data.estado = document.getElementById("estado").value;
        }

        if (isFormValid) {
            const esEditar = id_categoria.value ? true : false;
            const endpoint = esEditar ? urlActualizarCategoria : urlGuardarCategoria;
            const metodo = esEditar ? 'PUT' : 'POST';

            if (esEditar) {
                form_data.id_categoria = id_categoria.value;
            }

            Swal.fire({
                title: 'Procesando...',
                showConfirmButton: false,
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            try {
                const res = await fetch(endpoint, {
                    method: metodo,
                    headers: FETCH_HEADERS,
                    body: JSON.stringify(form_data),
                });

                const result = await res.json();

                if (result.status === 'success' || result.code === 200) {
                    if (modalCategoria) modalCategoria.hide();

                    await Swal.fire({
                        icon: 'success',
                        title: '¡Operación Exitosa!',
                        text: result.message,
                        allowOutsideClick: false,
                    });
                } else {
                    throw new Error(result.message || 'Ocurrió un error inesperado.');
                }

            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error en la operación',
                    text: error.message,
                    allowOutsideClick: false,
                });
            } finally {
                initDataTable();
            }
        }
    });
};

/* --- FUNCIONES CONTROLADORAS DE MODAL Y FLUJOS --- */

function showCategoriaModal(modalTitle, operacion) {
    document.getElementById("CategoriaModalLabel").innerText = modalTitle;

    let modalElement = document.getElementById("CategoriaModal");
    let nombreInput = document.getElementById("nombre_categoria"),
        siglasInput = document.getElementById("siglas"),
        descripcionInput = document.getElementById("descripcion"),
        idCategoriaInput = document.getElementById("id_categoria"),
        contenedorEstado = document.getElementById("contenedor_estado");

    nombreInput.classList.remove("is-invalid", "is-valid");
    const existingFeedback = nombreInput.parentElement.querySelector(".invalid-tooltip");
    if (existingFeedback) existingFeedback.remove();

    if (operacion === "create") {
        nombreInput.value = null;
        siglasInput.value = null;
        descripcionInput.value = null;
        idCategoriaInput.value = null;
        contenedorEstado.classList.add("d-none");
    } else {
        contenedorEstado.classList.remove("d-none");
    }

    if (!modalCategoria) {
        modalCategoria = new bootstrap.Modal(modalElement);
    }
    modalCategoria.show();
}

function editarCategoria(idCategoria, nombreEscapado, siglasEscapada, descEscapada, estado) {
    document.getElementById("id_categoria").value = idCategoria;
    document.getElementById("nombre_categoria").value = decodeURIComponent(nombreEscapado);
    document.getElementById("siglas").value = decodeURIComponent(siglasEscapada) !== 'null' ? decodeURIComponent(siglasEscapada) : '';
    document.getElementById("descripcion").value = decodeURIComponent(descEscapada) !== 'null' ? decodeURIComponent(descEscapada) : '';

    // Mapeamos el string directamente al select (ACTIVO / INACTIVO)
    document.getElementById("estado").value = estado.toUpperCase();

    showCategoriaModal('Editar Categoría', 'edit');
}

async function cambiarEstadoCategoria(idCategoria, tipo) {
    const esBaja = tipo === 'baja';
    const titulo = esBaja ? '¿Dar de baja la categoría?' : '¿Dar de alta la categoría?';
    const texto = esBaja
        ? 'Los productos vinculados no se verán afectados, pero no se podrán asociar nuevos artículos a esta categoría.'
        : 'La categoría volverá a estar disponible para la creación de artículos en el inventario.';

    const confirmButtonColor = esBaja ? '#f06548' : '#0ab39c';

    const urlDestino = esBaja ? urlBaja.replace(':id', idCategoria) : urlAlta.replace(':id', idCategoria);

    const confirmacion = await Swal.fire({
        title: titulo,
        text: texto,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: confirmButtonColor,
        cancelButtonColor: '#212529',
        confirmButtonText: esBaja ? 'Sí, desactivar' : 'Sí, activar',
        cancelButtonText: 'Cancelar'
    });

    if (confirmacion.isConfirmed) {
        Swal.fire({
            title: 'Procesando...',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            const response = await fetch(urlDestino, {
                method: 'PUT',
                headers: FETCH_HEADERS
            });

            const result = await response.json();

            if (result.status === 'success' || result.code === 200) {
                Swal.fire({
                    icon: 'success',
                    title: 'Estatus Actualizado',
                    text: result.message
                });
            } else {
                throw new Error(result.message || 'No se pudo cambiar el estado de la categoría.');
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo completar',
                text: error.message
            });
        } finally {
            initDataTable();
        }
    }
}
