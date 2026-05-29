let modalUnidadMedida;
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
    if ($.fn.DataTable.isDataTable('#tblUnidadesMedida')) {
        $('#tblUnidadesMedida').DataTable().destroy();
    }

    $("#tblUnidadesMedida").DataTable({
        processing: true,
        scrollCollapse: true,
        serverSide: false,
        paging: true,
        order: [[1, 'asc']], // Ordena por descripción alfabéticamente
        ajax: async function (data, callback, settings) {
            try {
                // 'listar' es la constante inyectada en tu Blade
                const response = await fetch(listar, {
                    method: 'POST', // Cambiado a GET según el estándar de lectura
                    headers: FETCH_HEADERS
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
                console.error("Error cargando unidades de medida:", error);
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
                data: 'descripcion',
                name: 'descripcion',
                className: 'align-middle fw-bold text-body fs-14'
            },
            {
                data: 'estado',
                name: 'estado',
                className: 'align-middle text-center',
                render: function (data) {
                    return renderEstado(data);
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

const renderEstado = (estado) => {
    const estadoUpper = estado ? estado.toUpperCase() : 'ACTIVO';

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
    const idUnidad = row.id_unidad;
    const estaInactivo = row.estado && row.estado.toUpperCase() === 'INACTIVO';

    return `
    <div class="dropdown d-inline-block text-center w-100">
        <button class="btn btn-soft-secondary btn-sm dropdown-toggle d-inline-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="ri-settings-3-line me-1 fs-14"></i> Opciones
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 list-unstyled mb-0" style="min-width: 160px;">
            <li>
                <a class="dropdown-item d-flex align-items-center py-2 fs-13" href="javascript:void(0);" onclick="editarUnidad(${idUnidad}, '${row.descripcion}', '${row.estado || 'ACTIVO'}')">
                    <i class="ri-edit-circle-line me-2 text-primary fs-16 align-middle"></i> Editar Unidad
                </a>
            </li>
            <li><hr class="dropdown-divider border-light my-1"></li>
            <li>
                ${estaInactivo ? `
                    <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-success" href="javascript:void(0);" onclick="cambiarEstadoUnidad(${idUnidad}, 'alta')">
                        <i class="ri-checkbox-circle-line me-2 fs-16 align-middle"></i> Dar de Alta
                    </a>
                ` : `
                    <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-danger" href="javascript:void(0);" onclick="cambiarEstadoUnidad(${idUnidad}, 'baja')">
                        <i class="ri-delete-bin-line me-2 fs-16 align-middle"></i> Dar de Baja
                    </a>
                `}
            </li>
        </ul>
    </div>`;
};

/* --- CONTROL DE INICIALIZACIÓN DE EVENTOS --- */

const initEventos = () => {
    // Botón disparador del Modal para crear
    document.getElementById("btnNewUnidad").addEventListener('click', () => {
        showUnidadModal('Crear Nueva Unidad de Medida', 'create');
    });

    // Guardado y Actualización
    document.getElementById("btnGuardarUnidad").addEventListener('click', async () => {
        const fields = document.querySelectorAll("#formUnidadMedida .validate");
        let id_unidad = document.getElementById("id_unidad");
        let isFormValid = true;
        let form_data = {};

        fields.forEach((element) => {
            if (element.offsetParent !== null) {
                if (!validateField(element)) {
                    isFormValid = false;
                }
                form_data[element.name] = element.value; // Se usa el atributo 'name' para el payload
            } else {
                element.classList.remove("is-invalid", "is-valid");
            }
        });

        if (isFormValid) {
            const esEditar = id_unidad.value ? true : false;

            // Determina la URL y método según si existe ID o no
            const endpoint = esEditar ? actualizarUM : guardarUM;
            esEditar ? form_data.id_unidad = id_unidad.value : null;
            const metodo = esEditar ? 'PUT' : 'POST';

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
                    if (modalUnidadMedida) modalUnidadMedida.hide();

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

function showUnidadModal(modalTitle, operacion) {
    document.getElementById("UnidadModalLabel").innerText = modalTitle;

    let modalElement = document.getElementById("UnidadModal");
    let descripcionInput = document.getElementById("descripcion"),
        idUnidadInput = document.getElementById("id_unidad"),
        contenedorEstado = document.getElementById("contenedor_estado");

    // Limpieza de estados visuales previos de validación
    descripcionInput.classList.remove("is-invalid", "is-valid");
    const existingFeedback = descripcionInput.parentElement.querySelector(".invalid-tooltip");
    if (existingFeedback) existingFeedback.remove();

    if (operacion === "create") {
        descripcionInput.value = null;
        idUnidadInput.value = null;
        contenedorEstado.classList.add("d-none"); // Ocultamos estado al crear
    } else {
        contenedorEstado.classList.remove("d-none"); // Mostramos estado al editar
    }

    if (!modalUnidadMedida) {
        modalUnidadMedida = new bootstrap.Modal(modalElement);
    }
    modalUnidadMedida.show();
}

function editarUnidad(idUnidad, descripcion, estado) {
    document.getElementById("id_unidad").value = idUnidad;
    document.getElementById("descripcion").value = descripcion;
    document.getElementById("estado").value = estado.toUpperCase();

    showUnidadModal('Editar Unidad de Medida', 'edit');
}

/**
 * Gestiona el cambio de estado (Alta o Baja lógica) de la Unidad
 */
async function cambiarEstadoUnidad(idUnidad, tipo) {
    const esBaja = tipo === 'baja';
    const titulo = esBaja ? '¿Dar de baja la unidad?' : '¿Dar de alta la unidad?';
    const texto = esBaja
        ? 'La unidad no estará disponible para nuevos productos.'
        : 'La unidad volverá a estar disponible en el sistema.';

    const confirmButtonColor = esBaja ? '#f06548' : '#0ab39c';

    // Configuración dinámica de las rutas de estado basadas en tus convenciones de Laravel
    const urlSegment = esBaja ? 'baja' : 'alta';
    const urlDestino = `unidades-medida/${urlSegment}/${idUnidad}`;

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
                method: 'PATCH', // PATCH es ideal para actualizaciones parciales como estados
                headers: FETCH_HEADERS
            });

            const result = await response.json();

            if (result.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Estatus Actualizado',
                    text: result.message
                });
            } else {
                throw new Error(result.message || 'No se pudo cambiar el estado.');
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
