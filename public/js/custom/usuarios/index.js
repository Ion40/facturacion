let modalUsuario;
let operacionUsuario = 'create';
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
    if ($.fn.DataTable.isDataTable('#tblUsuarios')) {
        $('#tblUsuarios').DataTable().destroy();
    }

    $("#tblUsuarios").DataTable({
        processing: true,
        scrollCollapse: true,
        serverSide: false,
        paging: true,
        order: [[0, 'asc']], // Ordena alfabéticamente por Nombre
        ajax: async function (data, callback, settings) {
            try {
                // urlListarUsuarios inyectada en tu Blade
                const response = await fetch(urlListarUsuarios, {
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
                console.error("Error cargando usuarios:", error);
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
                data: 'nombre',
                name: 'nombre',
                className: 'align-middle fw-bold text-body fs-14'
            },
            {
                data: 'login_user',
                name: 'login_user',
                className: 'align-middle text-muted fw-semibold fs-13'
            },
            {
                data: 'rol',
                name: 'rol.nombre_rol',
                className: 'align-middle fs-13',
                render: function (data) {
                    return data ? `<span class="badge bg-light text-primary border border-primary-subtle">${data.nombre_rol}</span>` : '—';
                }
            },
            {
                data: 'estado',
                name: 'estado.nombre_estado',
                className: 'align-middle text-center',
                render: function (data) {
                    // Accedemos al nombre_estado dentro del objeto Estado mapeado por Eloquent
                    const nombreEstado = data ? data.nombre_estado : 'ACTIVO';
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
    const idUsuario = row.id_usuario;
    const estaInactivo = row.estado && row.estado.nombre_estado.toUpperCase() === 'INACTIVO';

    // Escapamos cadenas para evitar problemas sintácticos en el HTML inline
    const nombreEscapado = encodeURIComponent(row.nombre || '');
    const loginEscapado = encodeURIComponent(row.login_user || '');

    return `
    <div class="dropdown d-inline-block text-center w-100">
        <button class="btn btn-soft-secondary btn-sm dropdown-toggle d-inline-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="ri-settings-3-line me-1 fs-14"></i> Opciones
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 list-unstyled mb-0" style="min-width: 160px;">
            <li>
                <a class="dropdown-item d-flex align-items-center py-2 fs-13" href="javascript:void(0);"
                   onclick="editarUsuario(${idUsuario}, '${nombreEscapado}', '${loginEscapado}', ${row.id_rol}, ${row.id_estado}, ${row.require_password_change})">
                    <i class="ri-edit-circle-line me-2 text-primary fs-16 align-middle"></i> Editar Usuario
                </a>
            </li>
            <li><hr class="dropdown-divider border-light my-1"></li>
            <li>
                ${estaInactivo ? `
                    <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-success" href="javascript:void(0);" onclick="cambiarEstadoUsuario(${idUsuario}, 'alta')">
                        <i class="ri-checkbox-circle-line me-2 fs-16 align-middle"></i> Activar Cuenta
                    </a>
                ` : `
                    <a class="dropdown-item d-flex align-items-center py-2 fs-13 text-danger" href="javascript:void(0);" onclick="cambiarEstadoUsuario(${idUsuario}, 'baja')">
                        <i class="ri-delete-bin-line me-2 fs-16 align-middle"></i> Deshabilitar
                    </a>
                `}
            </li>
        </ul>
    </div>`;
};

/* --- CONTROL DE INICIALIZACIÓN DE EVENTOS --- */

const initEventos = () => {
    // Botón para abrir modal en modo creación
    document.getElementById("btnNewUsuario").addEventListener('click', () => {
        showUsuarioModal('Crear Nuevo Usuario', 'create');
    });

    // Permite crear un rol sin abandonar el formulario de usuario.
    document.getElementById("btnNuevoRol").addEventListener('click', () => {
        prepararRolModal();
    });

    document.getElementById("btnGuardarRol").addEventListener('click', guardarRol);

    // Al cancelar/cerrar una edición, el siguiente formulario siempre inicia como creación.
    document.getElementById("UsuarioModal").addEventListener('hidden.bs.modal', () => {
        operacionUsuario = 'create';
        document.getElementById("id_usuario").value = "";
    });

    // Guardado y Actualización asíncrona
    document.getElementById("btnGuardarUsuario").addEventListener('click', async () => {
        const fields = document.querySelectorAll("#formUsuario .validate");
        let id_usuario = document.getElementById("id_usuario");
        let isFormValid = true;
        let form_data = {};

        // Recolectamos e inspeccionamos inputs validados obligatorios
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

        // Captura de elementos opcionales y condicionales
        form_data.require_password_change = document.getElementById("require_password_change").checked ? 1 : 0;

        const esEditar = operacionUsuario === 'edit' && Boolean(id_usuario.value);
        if (esEditar) {
            form_data.id_estado = document.getElementById("id_estado").value;
            form_data.id_usuario = id_usuario.value;
            // Si está editando e ingresó datos en el input de clave, se añade al payload
            const pwdValue = document.getElementById("password").value;
            if (pwdValue.trim() !== "") {
                form_data.password = pwdValue;
            }
        }

        if (isFormValid) {
            // Ajustamos URLs bajo el patrón RESTful configurado en tu controlador
            const endpoint = esEditar ? urlActualizarUsuario : urlGuardarUsuario;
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
                    if (modalUsuario) modalUsuario.hide();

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

function prepararRolModal() {
    const modalElement = document.getElementById('RolModal');
    const nombreInput = document.getElementById('nombre_rol');
    const descripcionInput = document.getElementById('descripcion_rol');

    nombreInput.value = '';
    descripcionInput.value = '';
    nombreInput.classList.remove('is-invalid', 'is-valid');
    descripcionInput.classList.remove('is-invalid', 'is-valid');

    // Bootstrap recomienda que los modales sean hijos directos de body.
    // Esto evita que RolModal quede oculto detrás de UsuarioModal.
    if (modalElement.parentElement !== document.body) {
        document.body.appendChild(modalElement);
    }

    modalElement.addEventListener('shown.bs.modal', () => nombreInput.focus(), {once: true});
}

async function guardarRol() {
    const nombreInput = document.getElementById('nombre_rol');
    const descripcionInput = document.getElementById('descripcion_rol');
    const btnGuardarRol = document.getElementById('btnGuardarRol');

    if (!validateField(nombreInput)) {
        nombreInput.focus();
        return;
    }

    Swal.fire({
        title: 'Procesando...',
        showConfirmButton: false,
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });
    btnGuardarRol.disabled = true;

    try {
        const response = await fetch(urlGuardarRol, {
            method: 'POST',
            headers: FETCH_HEADERS,
            body: JSON.stringify({
                nombre_rol: nombreInput.value,
                descripcion: descripcionInput.value,
            }),
        });

        const responseText = await response.text();
        let result;

        try {
            result = JSON.parse(responseText);
        } catch (parseError) {
            throw new Error(`El servidor respondió con un error HTTP ${response.status}.`);
        }

        if (!response.ok || (result.status !== 'success' && result.code !== 200)) {
            throw new Error(result.message || 'No se pudo crear el rol.');
        }

        const rol = result.data;
        const rolSelect = document.getElementById('id_rol');
        const opcion = new Option(rol.nombre_rol, rol.id_rol, true, true);
        rolSelect.add(opcion);
        rolSelect.dispatchEvent(new Event('change', { bubbles: true }));

        const modalRol = bootstrap.Modal.getInstance(document.getElementById('RolModal'));
        if (modalRol) modalRol.hide();
        await Swal.fire({
            icon: 'success',
            title: 'Rol creado',
            text: result.message,
        });
    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Error al crear el rol',
            text: error.message,
        });
    } finally {
        btnGuardarRol.disabled = false;
    }
}

/* --- FUNCIONES CONTROLADORAS DE MODAL Y FLUJOS --- */

function showUsuarioModal(modalTitle, operacion) {
    operacionUsuario = operacion;
    document.getElementById("UsuarioModalLabel").innerText = modalTitle;

    let modalElement = document.getElementById("UsuarioModal");
    let nombreInput = document.getElementById("nombre"),
        loginInput = document.getElementById("login_user"),
        rolSelect = document.getElementById("id_rol"),
        passwordInput = document.getElementById("password"),
        chkRequireChange = document.getElementById("require_password_change"),
        contenedorEstado = document.getElementById("contenedor_estado"),
        reqPwdLabel = document.getElementById("req_pwd"),
        helpPwdText = document.getElementById("help_pwd");

    // Limpieza de clases e invalidaciones previas
    nombreInput.classList.remove("is-invalid", "is-valid");
    loginInput.classList.remove("is-invalid", "is-valid");
    rolSelect.classList.remove("is-invalid", "is-valid");
    passwordInput.classList.remove("is-invalid", "is-valid");

    if (operacion === "create") {
        // Evita reutilizar el ID de una edición cancelada y enviar el formulario a update.
        document.getElementById("id_usuario").value = "";
        nombreInput.value = null;
        loginInput.value = null;
        rolSelect.value = "";
        passwordInput.value = null;
        chkRequireChange.checked = true;
        contenedorEstado.classList.add("d-none");

        // Al crear, la contraseña es mandatoria
        passwordInput.classList.add("validate");
        if (reqPwdLabel) reqPwdLabel.classList.remove("d-none");
        if (helpPwdText) helpPwdText.innerText = "Asigne una clave segura para el primer acceso.";
    } else {
        contenedorEstado.classList.remove("d-none");

        // Al editar, la contraseña es opcional
        passwordInput.value = null;
        passwordInput.classList.remove("validate");
        if (reqPwdLabel) reqPwdLabel.classList.add("d-none");
        if (helpPwdText) helpPwdText.innerText = "Deje este campo en blanco si no desea cambiar la contraseña actual.";
    }

    if (!modalUsuario) {
        modalUsuario = new bootstrap.Modal(modalElement);
    }
    modalUsuario.show();
}

function editarUsuario(idUsuario, nombreEscapado, loginEscapado, idRol, idEstado, requireChange) {
    document.getElementById("id_usuario").value = idUsuario;
    document.getElementById("nombre").value = decodeURIComponent(nombreEscapado);
    document.getElementById("login_user").value = decodeURIComponent(loginEscapado);
    document.getElementById("id_rol").value = idRol;
    document.getElementById("id_estado").value = idEstado;
    document.getElementById("require_password_change").checked = Boolean(requireChange);

    showUsuarioModal('Editar Usuario del Sistema', 'edit');
}

/**
 * Gestiona el cambio de estado (Alta o Baja lógica) de la cuenta de usuario
 */
async function cambiarEstadoUsuario(idUsuario, tipo) {
    const esBaja = tipo === 'baja';
    const titulo = esBaja ? '¿Deshabilitar cuenta de usuario?' : '¿Activar cuenta de usuario?';
    const texto = esBaja
        ? 'El usuario perderá de inmediato el acceso al sistema y no podrá facturar ni abrir cajas.'
        : 'La cuenta se reactivará otorgándole nuevamente acceso con sus credenciales habituales.';

    const confirmButtonColor = esBaja ? '#f06548' : '#0ab39c';
    const urlDestino = esBaja ? urlBaja.replace(':id', idUsuario) : urlAlta.replace(':id', idUsuario);

    const confirmacion = await Swal.fire({
        title: titulo,
        text: texto,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: confirmButtonColor,
        cancelButtonColor: '#212529',
        confirmButtonText: esBaja ? 'Sí, deshabilitar' : 'Sí, activar',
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
                    title: 'Estatus Modificado',
                    text: result.message
                });
            } else {
                throw new Error(result.message || 'No se pudo cambiar el estado del usuario.');
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'Error de Red / Servidor',
                text: error.message
            });
        } finally {
            initDataTable();
        }
    }
}
