<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Categorías"
                  breadcrumb_action="Catálogo de Categorías"/>

    <section>
        <div class="col-12 col-xxl-12">
            <!-- Bloque Informativo adaptado a Categorías -->
            <div class="alert alert-success alert-dismissible alert-additional fade show mb-4" role="alert">
                <div class="alert-body">
                    <div class="d-flex">
                        <div class="flex-shrink-0 me-3">
                            <i class="ri-folder-keyhole-line fs-22 align-middle text-success"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h5 class="alert-heading fw-bold mb-1 text-success text-uppercase fs-13">¿Para qué sirven las Categorías de Productos?</h5>
                            <p class="mb-0 fs-13 text-dark">Te permiten clasificar y agrupar de manera lógica tus artículos (ej: "Lácteos", "Bebidas", "Abarrotes"). Esto optimiza la búsqueda rápida en el punto de venta (POS), la organización de reportes fiscales y el control de almacenes.</p>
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
                                <i class="ri-price-tag-3-fill me-2 align-middle"></i> Categorías de Productos
                            </h1>
                            <p class="text-muted mb-0 fs-13">Administre los grupos y agrupaciones familiares en los que se segmentarán los artículos del inventario.</p>
                        </div>
                        <div class="flex-shrink-0">
                            <button type="button" id="btnNewCategoria" class="btn btn-soft-primary shadow-none fw-medium fs-13 px-3 py-2">
                                <i class="ri-add-box-fill align-middle fs-15"></i> Crear Categoría
                            </button>
                        </div>
                    </div>
                </header>
                <div class="card-body px-4 bg-light-subtle">
                    <div class="table-responsive p-3 bg-white rounded border shadow-sm">
                        <table class="table table-striped table-nowrap align-middle" id="tblCategorias">
                            <thead class="table-light text-muted">
                            <tr>
                                <th scope="col" style="width: 10%;">Siglas</th>
                                <th scope="col" style="width: 35%;">Nombre de Categoría</th>
                                <th scope="col" style="width: 25%;">Descripción Ampliada</th>
                                <th scope="col" style="width: 15%;">Estado</th>
                                <th scope="col" style="width: 15%;" class="text-center">Opciones</th>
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
    <x-modal id="CategoriaModal" title="Crear Nueva Categoría" size="md">
        <div class="row">
            <div class="col-12">
                <div class="row g-3" id="formCategoria">

                    <!-- Fila para Nombre de Categoría y Siglas -->
                    <div class="col-md-8">
                        <div class="mb-2">
                            <label for="nombre_categoria" class="form-label fw-bold text-dark fs-13 mb-1">
                                Nombre de la Categoría <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-price-tag-3-line"></i>
                                </span>
                                <!-- Llave primaria de asignación masiva -->
                                <input type="hidden" name="id_categoria" id="id_categoria">
                                <input type="text"
                                       class="form-control validate text-uppercase"
                                       id="nombre_categoria"
                                       name="nombre_categoria"
                                       placeholder="Ej: LÁCTEOS, BEBIDAS, ABARROTES..."
                                       data-valid="El nombre de la categoría"
                                       required>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="mb-2">
                            <label for="siglas" class="form-label fw-bold text-dark fs-13 mb-1">
                                Siglas / Código
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-hashtag"></i>
                                </span>
                                <input type="text"
                                       class="form-control text-uppercase"
                                       id="siglas"
                                       name="siglas"
                                       placeholder="Ej: LAC"
                                       maxlength="10">
                            </div>
                        </div>
                    </div>

                    <!-- Fila para Descripción -->
                    <div class="col-md-12">
                        <div class="mb-2">
                            <label for="descripcion" class="form-label fw-bold text-dark fs-13 mb-1">
                                Descripción Opcional
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-edit-box-line"></i>
                                </span>
                                <input type="text"
                                       class="form-control text-uppercase"
                                       id="descripcion"
                                       name="descripcion"
                                       placeholder="Detalle del tipo de productos de este grupo...">
                            </div>
                        </div>
                    </div>

                    <!-- Input de Estado (Solo visible al editar) -->
                    <div class="col-md-12 d-none" id="contenedor_estado">
                        <div class="p-3 border border-dashed rounded bg-light-subtle mt-2">
                            <label for="estado" class="form-label fw-bold text-dark fs-13 mb-1">
                                Estado de la Categoría <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">
                                    <i class="ri-toggle-line"></i>
                                </span>
                                <select class="form-select fw-medium validate" id="estado" name="estado">
                                    <option value="ACTIVO">Activo (Disponible para enlazar artículos)</option>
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
                    <button type="button" class="btn btn-primary btn-label waves-effect waves-light" id="btnGuardarCategoria">
                        <i style="pointer-events: none;" class="ri-save-3-line label-icon align-middle fs-16 me-2"></i>
                        Guardar Categoría
                    </button>
                </div>
            </div>
        </x-slot>
    </x-modal>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";

            // Constantes mapeadas hacia las rutas del CategoriaController
            const urlListarCategorias = "{{ route('categorias.listar') }}";
            const urlGuardarCategoria = "{{ route('categorias.store') }}";
            const urlActualizarCategoria = "{{ route('categorias.update') }}";
            const urlBaja = "{{ route('categorias.baja', ':id') }}";
            const urlAlta = "{{ route('categorias.alta', ':id') }}";
        </script>
        <script src="{{ asset('js/custom/categorias/index.js') }}"></script>
    @endpush

</x-app-layout>
