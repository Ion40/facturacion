<x-app-layout>
    <x-page-title title="Permisos de Usuario" breadcrumb="Seguridad" breadcrumb_action="Asignación"/>

    <section>
        <div class="card shadow-sm border-0">
            <header class="card-header bg-white border-bottom px-4 py-3">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h4 class="mb-1 fw-bold text-dark">Gestión de Accesos</h4>
                        <p class="text-muted mb-0">Define las capacidades de cada colaborador por módulo.</p>
                    </div>
                    <button type="button" id="btnGuardarPermisos" class="btn btn-primary shadow-sm">
                        <i class="ri-save-line me-2"></i> Guardar Cambios
                    </button>
                </div>
            </header>

            <div class="card-body px-4">
                <div class="row mb-4">
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Seleccionar Usuario</label>
                        <select id="user_select" class="form-select select2"></select>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <label class="form-label fw-bold">Acciones Rápidas</label><br>
                        <button type="button" id="btnAll" class="btn btn-sm btn-outline-success">Marcar todos</button>
                        <button type="button" id="btnClear" class="btn btn-sm btn-outline-danger">Desmarcar todos</button>
                    </div>
                </div>

                <hr>

                <div class="row g-4" id="permissions-container">
                    <div class="col-12 text-center py-5">
                        <p class="text-muted">Seleccione un usuario para visualizar sus permisos</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const obtenerUsuarios = "{{ route('users.UsuariosSelect2') }}";
            const cargarPermisos = "{{ route('permission.matriz') }}";
            const savePermissions = "{{ route('permission.savePermissions') }}";
        </script>
        <script src="{{ asset('js/custom/permisos/index.js') }}"></script>
    @endpush
</x-app-layout>
