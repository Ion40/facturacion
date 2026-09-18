<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Usuarios"
                  breadcrumb_action="Control de Accesos"/>

    <section>
        <div class="col-12 col-xxl-12">
            <div class="alert alert-info alert-dismissible alert-additional fade show mb-4" role="alert">
                <div class="alert-body">
                    <div class="d-flex">
                        <div class="flex-shrink-0 me-3">
                            <i class="ri-user-shield-line fs-22 align-middle text-info"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h5 class="alert-heading fw-bold mb-1 text-info text-uppercase fs-13">Gestión de Seguridad y Usuarios</h5>
                            <p class="mb-0 fs-13 text-dark">Administre las credenciales de acceso para el personal del sistema. Al asignar un rol, controlará los módulos permitidos (ej: Ventas o Administración) y el comportamiento en los cierres de caja.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <header class="card-header border-bottom px-4 py-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 id="main-heading" class="h4 mb-1 fw-bold text-primary">
                                <i class="ri-user-settings-line me-2 align-middle"></i> Usuarios del Sistema
                            </h1>
                            <p class="text-muted mb-0 fs-13">Cree, edite y controle el estado operativo de las cuentas de usuario.</p>
                        </div>
                        <div class="flex-shrink-0" id="accionesUsuarios">
                            <button type="button" id="btnNewUsuario" class="btn btn-soft-primary shadow-none fw-medium fs-13 px-3 py-2">
                                <i class="ri-user-add-line align-middle fs-15 me-1"></i> Crear Usuario
                            </button>
                        </div>
                    </div>
                </header>
                <div class="card-body px-4 bg-light-subtle">
                    <ul class="nav nav-tabs nav-tabs-custom mb-4" id="usuariosTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-medium" id="usuarios-tab" data-bs-toggle="tab"
                                    data-bs-target="#usuarios-pane" type="button" role="tab"
                                    aria-controls="usuarios-pane" aria-selected="true">
                                <i class="ri-user-line me-1 align-middle"></i> Usuarios
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-medium" id="roles-tab" data-bs-toggle="tab"
                                    data-bs-target="#roles-pane" type="button" role="tab"
                                    aria-controls="roles-pane" aria-selected="false">
                                <i class="ri-shield-user-line me-1 align-middle"></i> Roles
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="usuariosTabsContent">
                        <div class="tab-pane fade show active" id="usuarios-pane" role="tabpanel"
                             aria-labelledby="usuarios-tab" tabindex="0">
                            <div class="table-responsive p-3 bg-white rounded border shadow-sm">
                                <table class="table table-striped table-nowrap align-middle" id="tblUsuarios">
                                    <thead class="table-light text-muted">
                                    <tr>
                                        <th scope="col" style="width: 35%;">Nombre Completo</th>
                                        <th scope="col" style="width: 20%;">Nombre de Usuario (Login)</th>
                                        <th scope="col" style="width: 15%;">Rol Asignado</th>
                                        <th scope="col" style="width: 15%;">Estado</th>
                                        <th scope="col" style="width: 15%;" class="text-center">Opciones</th>
                                    </tr>
                                    </thead>
                                    <tbody class="list form-check-all"></tbody>
                                </table>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="roles-pane" role="tabpanel"
                             aria-labelledby="roles-tab" tabindex="0">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h2 class="h6 mb-1 fw-bold text-primary">Roles del Sistema</h2>
                                    <p class="text-muted mb-0 fs-13">Edite la información de los roles y controle su disponibilidad. Los roles con usuarios asignados no pueden darse de baja.</p>
                                </div>
                                <button type="button" id="btnNewRol" class="btn btn-soft-primary shadow-none fw-medium fs-13 px-3 py-2">
                                    <i class="ri-shield-user-line align-middle fs-15 me-1"></i> Crear Rol
                                </button>
                            </div>

                            <div class="table-responsive p-3 bg-white rounded border shadow-sm">
                                <table class="table table-striped table-nowrap align-middle" id="tblRoles">
                                    <thead class="table-light text-muted">
                                    <tr>
                                        <th scope="col" style="width: 25%;">Nombre del Rol</th>
                                        <th scope="col" style="width: 35%;">Descripción</th>
                                        <th scope="col" style="width: 15%;">Usuarios Asignados</th>
                                        <th scope="col" style="width: 10%;">Estado</th>
                                        <th scope="col" style="width: 15%;" class="text-center">Opciones</th>
                                    </tr>
                                    </thead>
                                    <tbody class="list form-check-all"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <x-modal id="UsuarioModal" title="Crear Nuevo Usuario" size="lg">
        <div class="row">
            <div class="col-12">
                <div class="row g-3" id="formUsuario">

                    <div class="col-md-12">
                        <div class="mb-1">
                            <label for="nombre" class="form-label fw-bold text-dark fs-13 mb-1">
                                Nombre Completo <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-user-line"></i>
                                </span>
                                <input type="hidden" name="id_usuario" id="id_usuario">
                                <input type="text"
                                       class="form-control validate text-uppercase"
                                       id="nombre"
                                       name="nombre"
                                       placeholder="Ej: JUAN CARLOS PÉREZ"
                                       data-valid="El nombre completo"
                                       required>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-1">
                            <label for="login_user" class="form-label fw-bold text-dark fs-13 mb-1">
                                Nombre de Usuario (Login) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-account-circle-line"></i>
                                </span>
                                <input type="text"
                                       class="form-control validate"
                                       id="login_user"
                                       name="login_user"
                                       placeholder="Ej: jperez"
                                       data-valid="El login de usuario"
                                       required>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-1">
                            <label for="id_rol" class="form-label fw-bold text-dark fs-13 mb-1">
                                Rol del Sistema <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-secure-payment-line"></i>
                                </span>
                                <select class="form-select fw-medium validate" id="id_rol" name="id_rol" data-valid="El rol del sistema" required>
                                    <option value="" selected disabled>Seleccione un rol...</option>
                                    @foreach($roles as $rol)
                                        <option value="{{ $rol->id_rol }}">{{ $rol->nombre_rol }}</option>
                                    @endforeach
                                </select>
                                <button type="button"
                                        class="btn btn-soft-primary"
                                        id="btnNuevoRol"
                                        data-bs-toggle="modal"
                                        data-bs-target="#RolModal"
                                        title="Agregar un rol nuevo"
                                        aria-label="Agregar un rol nuevo">
                                    <i class="ri-add-line align-middle"></i>
                                </button>
                            </div>
                            <small class="text-muted fs-11">¿No encuentra el rol? Use el botón + para agregarlo.</small>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="mb-1">
                            <label for="password" class="form-label fw-bold text-dark fs-13 mb-1">
                                Contraseña de Acceso <span class="text-danger" id="req_pwd">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-lock-password-line"></i>
                                </span>
                                <input type="password"
                                       class="form-control validate"
                                       id="password"
                                       name="password"
                                       placeholder="Mínimo 6 caracteres"
                                       data-valid="La contraseña">
                            </div>
                            <span class="text-muted fs-11" id="help_pwd">Asigne una clave segura para el primer acceso.</span>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="form-check form-check-flat form-check-primary mt-1">
                            <label class="form-check-label fw-medium text-dark fs-13">
                                <input type="checkbox" class="form-check-input" name="require_password_change" id="require_password_change" value="1" checked>
                                Solicitar cambio de contraseña en el próximo inicio de sesión
                            </label>
                        </div>
                    </div>

                    <div class="col-md-12 d-none" id="contenedor_estado">
                        <div class="p-3 border border-dashed rounded bg-light-subtle mt-1">
                            <label for="id_estado" class="form-label fw-bold text-dark fs-13 mb-1">
                                Estado de la Cuenta <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-toggle-line"></i>
                                </span>
                                <select class="form-select fw-medium" id="id_estado" name="id_estado">
                                    @foreach($estados as $estado)
                                        <option value="{{ $estado->id_estado }}">{{ $estado->nombre_estado }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <x-slot name="footer">
            <div class="d-flex justify-content-between align-items-center w-100">
                <div class="text-muted small">
                    <span class="text-danger">*</span> Campos obligatorios
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light waves-effect fw-medium" data-bs-dismiss="modal">
                        Cerrar
                    </button>
                    <button type="button" class="btn btn-primary btn-label waves-effect waves-light" id="btnGuardarUsuario">
                        <i style="pointer-events: none;" class="ri-save-3-line label-icon align-middle fs-16 me-2"></i>
                        Guardar Usuario
                    </button>
                </div>
            </div>
        </x-slot>
    </x-modal>

    <x-modal id="RolModal" title="Agregar Nuevo Rol" size="md">
        <div class="row g-3" id="formRol">
            <input type="hidden" id="id_rol_edicion">
            <div class="col-12">
                <label for="nombre_rol" class="form-label fw-bold text-dark fs-13 mb-1">
                    Nombre del Rol <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted">
                        <i class="ri-shield-user-line"></i>
                    </span>
                    <input type="text"
                           class="form-control validate text-uppercase"
                           id="nombre_rol"
                           name="nombre_rol"
                           maxlength="50"
                           placeholder="Ej: SUPERVISOR"
                           data-valid="El nombre del rol"
                           required>
                </div>
            </div>

            <div class="col-12">
                <label for="descripcion_rol" class="form-label fw-bold text-dark fs-13 mb-1">
                    Descripción <span class="text-muted fw-normal">(opcional)</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted">
                        <i class="ri-file-text-line"></i>
                    </span>
                    <textarea class="form-control text-uppercase"
                              id="descripcion_rol"
                              name="descripcion"
                              maxlength="150"
                              rows="3"
                              placeholder="Describa brevemente los permisos o responsabilidades del rol"></textarea>
                </div>
            </div>
        </div>

        <x-slot name="footer">
            <div class="d-flex justify-content-end gap-2 w-100">
                <button type="button" class="btn btn-light waves-effect fw-medium" data-bs-dismiss="modal">
                    Cerrar
                </button>
                <button type="button" class="btn btn-primary btn-label waves-effect waves-light" id="btnGuardarRol">
                    <i style="pointer-events: none;" class="ri-save-3-line label-icon align-middle fs-16 me-2"></i>
                    <span id="btnGuardarRolTexto">Guardar Rol</span>
                </button>
            </div>
        </x-slot>
    </x-modal>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";

            // Rutas vinculadas hacia el UsersController
            const urlListarUsuarios = "{{ route('users.listar') }}";
            const urlListarRoles = "{{ route('users.roles.listar') }}";
            const urlGuardarUsuario = "{{ route('users.store') }}";
            const urlGuardarRol = "{{ route('users.roles.store') }}";
            const urlActualizarUsuario = "{{ route('users.update') }}";
            const urlActualizarRol = "{{ route('users.roles.update') }}";
            const urlBaja = "{{ route('users.baja', ':id') }}";
            const urlAlta = "{{ route('users.alta', ':id') }}";
            const urlBajaRol = "{{ route('users.roles.baja', ':id') }}";
            const urlAltaRol = "{{ route('users.roles.alta', ':id') }}";
        </script>
        <script src="{{ asset('js/custom/usuarios/index.js') }}?v={{ filemtime(public_path('js/custom/usuarios/index.js')) }}"></script>
    @endpush

</x-app-layout>
