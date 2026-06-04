document.addEventListener('DOMContentLoaded', () => {
    $('#user_select').select2({
        placeholder: 'Escriba el nombre del usuario...',
        allowClear: true,
        ajax: {
            url: obtenerUsuarios,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    q: params.term
                };
            },
            processResults: function (data) {
                return {
                    results: data.body
                };
            },
            cache: true
        }
    });
});

$('#user_select').on('change', function () {
    const userId = $(this).val();
    if (!userId) {
        limpiarContenedor();
        return;
    }

    // [LOADER AL CARGAR] Mostrar spinner en el contenedor antes de lanzar el AJAX
    mostrarLoaderContenedor();

    $.ajax({
        url: cargarPermisos,
        type: 'GET',
        data: {user_id: userId},
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                renderizarMatriz(response.modulos, response.permisos, response.asignados);
            } else {
                limpiarContenedor();
            }
        },
        error: function (xhr) {
            console.error("Error cargando permisos", xhr);
            $('#permissions-container').html(`
                <div class="col-12 text-center py-5 text-danger">
                    <i class="ri-error-warning-line fs-1"></i>
                    <p class="mt-2">Error al cargar la matriz de permisos. Intente de nuevo.</p>
                </div>
            `);
        }
    });
});

// Función para el loader de carga inicial
function mostrarLoaderContenedor() {
    $('#permissions-container').html(`
        <div class="col-12 text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
            <p class="text-muted mt-3 fw-medium">Consultando privilegios en el sistema, por favor espere...</p>
        </div>
    `);
}

function renderizarMatriz(modulos, permisos, asignados) {
    const container = $('#permissions-container');
    container.empty();

    modulos.forEach(parent => {
        let cardHtml = `
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow-sm border">
                        <div class="card-header bg-light">
                            <h5 class="card-title mb-0 fw-bold text-primary">
                                <i class="ri-folder-user-line me-2"></i>${parent.name}
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Submódulo</th>
                                            <th class="text-center" style="width: 65%;">Permisos</th>
                                        </tr>
                                    </thead>
                                    <tbody>`;

        parent.children.forEach(child => {
            cardHtml += `
        <tr class="border-bottom">
            <td class="fw-medium text-dark">${child.name}</td>
            <td>
                <div class="d-flex flex-wrap gap-2 justify-content-start">`;

            permisos.forEach(per => {
                const switchId = `perm_${child.id}_${per.id}`;
                const llaveCombinacion = `${child.id}_${per.id}`;
                const checked = asignados.includes(llaveCombinacion) ? 'checked' : '';

                cardHtml += `
            <div class="form-check form-switch form-check-inline" title="${per.name}">
                <input class="form-check-input permission-switch" type="checkbox"
                       id="${switchId}"
                       data-modulo-id="${child.id}"
                       data-permiso-id="${per.id}"
                       ${checked}>
                <label class="form-check-label text-capitalize small text-muted" for="${switchId}">
                    ${per.name}
                </label>
            </div>`;
            });

            cardHtml += `
                </div>
            </td>
        </tr>`;
        });

        cardHtml += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>`;

        container.append(cardHtml);
    });
}

function limpiarContenedor() {
    $('#permissions-container').html(`
        <div class="col-12 text-center py-5">
            <p class="text-muted">Seleccione un usuario para visualizar sus permisos</p>
        </div>
    `);
}

// Manejador del evento guardar
$('#btnGuardarPermisos').on('click', function () {
    const userId = $('#user_select').val();

    if (!userId) {
        Swal.fire({
            icon: 'warning',
            title: 'Atención',
            text: 'Por favor, seleccione un usuario antes de guardar.'
        });
        return;
    }

    let permisosSeleccionados = [];

    $('.permission-switch:checked').each(function () {
        permisosSeleccionados.push({
            module_id: $(this).data('modulo-id'),
            permission_id: $(this).data('permiso-id')
        });
    });

    // [LOADER AL GUARDAR] Deshabilitar botón e inyectar el spinner dinámico de Bootstrap
    const btn = $(this);
    btn.prop('disabled', true).html(`
        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
        Guardando cambios...
    `);

    $.ajax({
        url: savePermissions,
        type: 'POST',
        data: {
            _token: csrf_token,
            user_id: userId,
            permisos: permisosSeleccionados
        },
        dataType: 'json',
        success: function (response) {
            if (response.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Éxito!',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                });
            }
        },
        error: function (xhr) {
            let mensaje = 'Ocurrió un error inesperado al guardar.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                mensaje = xhr.responseJSON.message;
            }
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: mensaje
            });
        },
        complete: function() {
            // Restablecer el botón con su icono original de Remixicon al finalizar la petición
            btn.prop('disabled', false).html('<i class="ri-save-line me-2"></i> Guardar Cambios');
        }
    });
});

document.getElementById('btnAll').addEventListener('click', function () {
    document.querySelectorAll('.permission-switch').forEach(function (e) {
        e.checked = true;
    });
});

document.getElementById('btnClear').addEventListener('click', function () {
    document.querySelectorAll('.permission-switch').forEach(function (e) {
        e.checked = false;
    });
});
