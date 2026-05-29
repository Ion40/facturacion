<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Unidades de Medida"
                  breadcrumb_action="Unidades de Medida"/>

    <section>
        <div class="col-12 col-xxl-12">
            <!-- Bloque Informativo adaptado a Unidades de Medida -->
            <div class="alert alert-success alert-dismissible alert-additional fade show mb-4" role="alert">
                <div class="alert-body">
                    <div class="d-flex">
                        <div class="flex-shrink-0 me-3">
                            <i class="ri-menu-unfold-line fs-22 align-middle text-success"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h5 class="alert-heading fw-bold mb-1 text-success text-uppercase fs-13">¿Para qué sirven las Unidades de Medida?</h5>
                            <p class="mb-0 fs-13 text-dark">Te permiten definir la métrica de distribución y venta de tus productos (ej: "Libras", "Kilogramos", "Unidades"). Es crucial para el control exacto de inventarios y pesajes en producción.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Principal -->
            <div class="card shadow-sm border-0">
                <header class="card-header border-bottom px-4 py-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 id="main-heading" class="h4 mb-1 fw-bold text-primary">
                                <i class="ri-scales-3-fill me-2 align-middle"></i> Unidades de Medida
                            </h1>
                            <p class="text-muted mb-0 fs-13">Administre las magnitudes de medida que utilizarán los productos en los módulos de Productos y facturación.</p>
                        </div>
                        <div class="flex-shrink-0">
                            <button type="button" id="btnNewUnidad" class="btn btn-soft-primary shadow-none fw-medium fs-13 px-3 py-2">
                                <i class="ri-add-box-fill align-middle fs-15"></i> Crear Unidad de Medida
                            </button>
                        </div>
                    </div>
                </header>
                <div class="card-body px-4 bg-light-subtle">
                    <div class="table-responsive p-3 bg-white rounded border shadow-sm">
                        <table class="table table-striped table-nowrap align-middle" id="tblUnidadesMedida">
                            <thead class="table-light text-muted">
                            <tr>
                                <th scope="col" style="width: 50%;">Descripción / Nombre</th>
                                <th scope="col" style="width: 20%;">Estado</th>
                                <th scope="col" style="width: 20%;" class="text-center">Opciones</th>
                            </tr>
                            </thead>
                            <tbody class="list form-check-all">
                            <!-- Se llena dinámicamente con JS (AJAX) -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal de Registro / Edición -->
    <x-modal id="UnidadModal" title="Crear Nueva Unidad de Medida" size="md">
        <div class="row">
            <div class="col-12">
                <div class="row g-3" id="formUnidadMedida">
                    <div class="col-md-12">
                        <div class="mb-2">
                            <label for="descripcion" class="form-label fw-bold text-dark fs-13 mb-1">
                                Descripción de la Unidad <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-edit-box-line"></i>
                                </span>
                                <!-- Llave primaria personalizada mapeada -->
                                <input type="hidden" name="id_unidad" id="id_unidad">
                                <input type="text"
                                       class="form-control validate text-uppercase"
                                       id="descripcion"
                                       name="descripcion"
                                       placeholder="Ej: LIBRAS, KILOGRAMOS, UNIDADES, CAJAS..."
                                       data-valid="La descripción"
                                       required>
                            </div>
                            <span class="text-muted fs-12">Defina un nombre claro. Se guardará automáticamente en mayúsculas.</span>
                        </div>
                    </div>

                    <!-- Input de Estado (Solo visible al editar si fuera necesario, o configurado dinámicamente) -->
                    <div class="col-md-12 d-none" id="contenedor_estado">
                        <div class="p-3 border border-dashed rounded bg-light-subtle mt-2">
                            <label for="estado" class="form-label fw-bold text-dark fs-13 mb-1">
                                Estado de la Unidad <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-toggle-line"></i>
                                </span>
                                <select class="form-select fw-medium validate" id="estado" name="estado">
                                    <option value="ACTIVO">Activo (Disponible para productos)</option>
                                    <option value="INACTIVO">Inactivo (Deshabilitado)</option>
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
                    <button type="button" class="btn btn-primary btn-label waves-effect waves-light" id="btnGuardarUnidad">
                        <i style="pointer-events: none;" class="ri-save-3-line label-icon align-middle fs-16 me-2"></i>
                        Guardar Unidad
                    </button>
                </div>
            </div>
        </x-slot>
    </x-modal>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            // Rutas base centralizadas para tu JS
            const listar = "{{ route('umedida.listar') }}";
            const guardarUM  = "{{ route('umedida.guardarUM') }}";
            const actualizarUM = "{{ route('umedida.actualizarUM') }}";
        </script>
        <script src="{{ asset('js/custom/unidades_medida/index.js') }}"></script>
    @endpush

</x-app-layout>
