let modalExplosionMateriales;

const FETCH_HEADERS = {
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': csrf_token,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
};

document.addEventListener('DOMContentLoaded', async () => {
    await initDataTable();
})

const initDataTable = () => {
    if ($.fn.DataTable.isDataTable('#tblListasPrecios')) {
        $('#tblListasPrecios').DataTable().destroy();
    }

    let tablaProyeccion = $("#tblListasPrecios").DataTable({
        processing: true,
        scrollCollapse: true,
        serverSide: false,
        paging: true,
        order: [[3, 'desc']],
        ajax: async function (data, callback, settings) {
            try {
                const response = await fetch(allPriceList, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf_token,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                });

                const jsonResponse = await response.json();
                const registros = jsonResponse.body || jsonResponse.data || [];

                callback({
                    draw: data.draw,
                    recordsTotal: registros.length,
                    recordsFiltered: registros.length,
                    data: registros,
                });

            } catch (error) {
                console.error("Error cargando listas de precios:", error);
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
                data: 'nombre_lista',
                name: 'nombre_lista',
                className: 'align-middle fw-bold text-body fs-14' // Estilo Velzon para texto principal
            },
            {
                data: 'usuario.nombre',
                name: 'usuario.nombre',
                className: 'align-middle text-muted fs-13',
                render: function (data, type, row) {
                    const nombreUser = (row.usuario && row.usuario.nombre) ? row.usuario.nombre : null;
                    return renderUsuario(nombreUser);
                }
            },
            {
                data: 'estado.nombre_estado',
                name: 'estado.nombre_estado',
                className: 'align-middle text-center',
                render: function (data, type, row) {
                    const estado = (row.estado && row.estado.nombre_estado) ? row.estado.nombre_estado : null;
                    return renderEstado(estado);
                }
            },
            {
                data: 'created_at',
                name: 'created_at',
                className: 'align-middle text-muted text-nowrap fs-13',
                render: function (data) {
                    return renderFecha(data);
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

/* --- RENDERS CON ESTILO VELZON --- */

const renderUsuario = (nombreUsuario) => {
    if (!nombreUsuario) {
        return `<span class="d-inline-flex align-items-center text-muted">
                    <i class="ri-user-shared-line me-1 fs-16 text-warning"></i> Sin asignar
                </span>`;
    }
    // Velzon usa mucho clases sutiles combinando texto mutado con iconos contrastantes
    return `<span class="d-inline-flex align-items-center fw-medium text-dark">
                <i class="ri-user-3-line me-1.5 text-secondary fs-16 me-2"></i> ${nombreUsuario}
            </span>`;
};

const renderEstado = (estado) => {
    if (!estado) {
        return `<span class="badge rounded-pill bg-dark-subtle text-dark px-2 py-1 fs-11">
            <i class="ri-question-line align-middle me-1"></i> Sin Estado
        </span>`;
    }

    // Normalizamos el texto a mayúsculas para evitar errores de comparación
    const estadoUpper = estado.toUpperCase();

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

const renderFecha = (fechaISO) => {
    if (!fechaISO) return `<span>—</span>`;

    try {
        const fecha = new Date(fechaISO);
        const dia = String(fecha.getDate()).padStart(2, '0');
        const mes = String(fecha.getMonth() + 1).padStart(2, '0');
        const anio = fecha.getFullYear();

        return `<span class="d-inline-flex align-items-center">
                    <i class="ri-calendar-todo-line me-1.5 text-primary fs-15 me-2"></i> ${dia}/${mes}/${anio}
                </span>`;
    } catch (e) {
        return `<span>${fechaISO}</span>`;
    }
};

const renderAcciones = (row) => {
    const idLista = row.id_lista;
    const estaInactivo = row.estado && row.estado.nombre_estado === 'INACTIVO';

    // DISEÑO MEJORADO: Botón claro con texto explícito "Opciones" + Flecha indicadora nativa de Velzon
    return `
    <div class="dropdown d-inline-block text-center w-100">
        <button class="btn btn-soft-secondary btn-sm dropdown-toggle d-inline-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="ri-settings-3-line me-1 fs-14"></i> Opciones
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 list-unstyled mb-0" style="min-width: 160px;">
            <li>
                <a class="dropdown-item d-flex align-items-center py-2 fs-13 ${estaInactivo ? 'disabled text-muted' : ''}" href="javascript:void(0);" onclick="editarLista(${idLista})">
                    <i class="ri-edit-circle-line me-2 primary fs-16 align-middle"></i> Editar Lista
                </a>
            </li>
            <li>
                <a class="dropdown-item d-flex align-items-center py-2 fs-13 ${estaInactivo ? 'disabled text-muted' : ''}" href="javascript:void(0);" onclick="agregarProductosLista('${idLista}')">
                    <i class="ri-add-circle-line me-2 text-success fs-16 align-middle"></i> Agregar productos
                </a>
            </li>
            <li><hr class="dropdown-divider border-light my-1"></li>
            <li>
                ${estaInactivo ? `
                    <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-success" href="javascript:void(0);" onclick="cambiarEstadoCategoria(${idLista}, 'alta')">
                        <i class="ri-checkbox-circle-line me-2 fs-16 align-middle"></i> Dar de Alta
                    </a>
                ` : `
                    <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-danger" href="javascript:void(0);" onclick="cambiarEstadoCategoria(${idLista}, 'baja')">
                        <i class="ri-delete-bin-line me-2 fs-16 align-middle"></i> Dar de Baja
                    </a>
                `}
            </li>
        </ul>
    </div>`;
};

document.getElementById("btnNewListaPrecio").addEventListener('click', (e) => {
    showNewListModal('Crear Nueva Lista de Precios','create');
})

function showNewListModal(modalTitle,operacion) {
    operacion = operacion || 'edit';
    document.getElementById("NewListModalLabel").innerText = `${modalTitle}`;

    let modal = document.getElementById("NewListModal");
    let nombreLista = document.getElementById("nombre_lista"),
        id_lista = document.getElementById("id_lista");

    if (operacion === "create") {
        nombreLista.value = null;
        id_lista.value = null;
    }

    if (!modalExplosionMateriales) {
        modalExplosionMateriales = new bootstrap.Modal(modal);
    }
    modalExplosionMateriales.show();
}

document.getElementById("btnGuardarLista").addEventListener('click', async (e) => {
    const fields = document.querySelectorAll("#formListaPrecio .validate");
    let id_lista = document.getElementById("id_lista");
    let isFormValid = true;
    let form_data = {};

    fields.forEach((element) => {
        // Ejecutamos validación y actualizamos el estado global del formulario
        if (element.offsetParent !== null) {
            if (!validateField(element)) {
                isFormValid = false;
            }

            form_data[element.id] = element.value;

        } else {
            //limpiar mensajes de errores si los hay
            element.classList.remove("is-invalid", "is-valid");
        }
    });

    if (isFormValid) {
        form_data.id_lista = id_lista.value ? id_lista.value : null;
        form_data.method = id_lista.value ? 'PUT' : 'POST';

        Swal.fire({
            title: 'Procesando...',
            showConfirmButton: false,
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            const res = await fetch(saveOrUpdate, {
                method: form_data.method,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf_token,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(form_data),
            });

            const result = await res.json();

            if (result.code === 200) {
                await Swal.fire({
                    icon: 'success',
                    text: result.body.message,
                    allowOutsideClick: false,
                });

            } else {
                let errorMsg = result.message;
                throw new Error(errorMsg);
            }

        }  catch(error) {
            Swal.fire({
                icon: 'error',
                title: 'Error en la operación',
                text: error.message,
                allowOutsideClick: false,
            });
        }
        finally {
            modalExplosionMateriales.hide();
            initDataTable();
        }
    }
});

async function editarLista(idLista) {
    Swal.fire({
        title: 'Procesando...',
        showConfirmButton: false,
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    try {
        const response = await fetch(allPriceList, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf_token,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id_lista: idLista
            })
        });

        const jsonResponse = await response.json();
        const registros = jsonResponse.body || [];

        if (jsonResponse.code === 200) {
            document.getElementById("nombre_lista").value = registros[0].nombre_lista || '';
            document.getElementById("id_lista").value = registros[0].id_lista || '';
            document.getElementById("id_estado").value = registros[0].id_estado || '';

            showNewListModal('Editar Lista de Precios');
        } else {
            throw new Error(jsonResponse.message || 'Error al obtener la lista de precios');
        }

    } catch (error) {
        console.error("Error cargando listas de precios:", error);
    } finally {
        Swal.close();
    }
}

/**
 * Redirige al usuario a la pantalla de asignación masiva de productos
 * inyectando el ID directamente en el segmento de la ruta de Laravel.
 *
 * @param {number} idLista - ID único de la lista de precios
 */
const agregarProductosLista = (idLista) => {
    const url = asignarProd.replace(':idListaPrecio', idLista);

    if (!idLista) {
        console.error("No se proporcionó un ID de lista válido.");
        return;
    }

    // Redirección limpia adaptada al parámetro de ruta de Laravel
    window.location.href = `${url}`;
};


async function cambiarEstadoCategoria(idLista, tipo) {
    const esBaja = tipo === 'baja';
    const titulo = esBaja ? '¿Dar de baja la lista de precio?' : '¿Dar de alta la lista de precios?';
    const texto = esBaja
        ? 'Los productos vinculados no se verán afectados, pero no se podrán asociar nuevos artículos a esta lista de precios.'
        : 'La lista de precios volverá a estar disponible para la creación de artículos en el inventario.';

    const confirmButtonColor = esBaja ? '#f06548' : '#0ab39c';

    const urlDestino = esBaja ? urlBaja.replace(':id', idLista) : urlAlta.replace(':id', idLista);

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
