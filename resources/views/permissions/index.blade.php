<x-app-layout>
    <x-page-title title="Permisos de Usuario" breadcrumb="Seguridad" breadcrumb_action="Asignación"/>

    <section>
        <div class="card shadow-sm border-0">
            <header class="card-header bg-white border-bottom px-4 py-3">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h4 class="mb-1 fw-bold text-dark">
                            <i class="ri-key-2-line text-primary me-2"></i>Llaves de Acceso al Sistema
                        </h4>
                        <p class="text-muted mb-0">Elija qué puede ver y hacer cada colaborador dentro de la plataforma.</p>
                    </div>
                    <div class="flex-shrink-0">
                        <button type="button" id="btnGuardarPermisos" class="btn btn-primary btn-label shadow-sm">
                            <i class="ri-save-line label-icon align-middle fs-16 me-2"></i>
                            <strong>Paso 3:</strong> Confirmar y Guardar
                        </button>
                    </div>
                </div>
            </header>

            <div class="card-body px-4">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex justify-content-between p-3 bg-light rounded-3 border-start border-4 border-primary">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 avatar-xs">
                                    <div class="avatar-title bg-primary text-white rounded-circle fs-13">1</div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="mb-0 fw-bold">Busque al usuario</h6>
                                    <small class="text-muted">Escriba su nombre abajo</small>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 avatar-xs">
                                    <div class="avatar-title bg-primary text-white rounded-circle fs-13">2</div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="mb-0 fw-bold">Active los interruptores</h6>
                                    <small class="text-muted">Deslice para dar permiso</small>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 avatar-xs">
                                    <div class="avatar-title bg-primary text-white rounded-circle fs-13">3</div>
                                </div>
                                <div class="ms-3">
                                    <h6 class="mb-0 fw-bold">Guarde arriba</h6>
                                    <small class="text-muted">Use el botón azul</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-7">
                        <div class="p-3 border rounded-3 shadow-none border-primary">
                            <label for="user_select" class="form-label text-primary fw-bold mb-2">
                                <i class="ri-search-line me-1"></i> ¿A quién le asignaremos los permisos?
                            </label>
                            <select id="user_select" class="form-select select2 border-0">
                                <option></option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="p-3 border rounded-3 bg-light h-100 d-flex align-items-center justify-content-around border-dashed">
                            <div class="text-center">
                                <span class="d-block form-label text-primary fw-bold mb-2">Ayuda rápida</span>
                                <div class="btn-group shadow-sm">
                                    <button type="button" id="btnAll" class="btn btn-outline-success btn-sm fs-6">
                                        <i class="ri-checkbox-multiple-line"></i> Dar todo el acceso
                                    </button>
                                    <button type="button" id="btnClear" class="btn btn-outline-danger btn-sm fs-6">
                                        <i class="ri-close-circle-line"></i> Quitar todo
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12">
                        <div wire:loading.block wire:target="toggleAll, checkAllRow" class="text-center py-2 text-primary">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                            Actualizando matriz de seguridad...
                        </div>
                        <livewire:modules-monitor />
                    </div>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const apiSaveConfiguration = "{{ route('users.savePermissions') }}";
        </script>
        <script src="{{asset("/js/custom/permissions.js")}}"></script>
    @endpush
</x-app-layout>
