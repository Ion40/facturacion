<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Listas de precios"
                  breadcrumb_action="Asignación de Productos"/>

    <section class="mb-4">
        <!-- CABECERA PRINCIPAL: Panel Informativo de la Lista Seleccionada -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card border-0 shadow-sm position-relative overflow-hidden text-white rounded-3 mb-0"
                     style="background: linear-gradient(135deg, #364574 0%, #202946 100%);">
                    <!-- Patrón decorativo sutil de fondo típico de Velzon -->
                    <div class="position-absolute opacity-10 end-0 bottom-0 text-white" style="margin-right: -20px; margin-bottom: -30px;">
                        <i class="ri-price-tag-3-line" style="font-size: 160px;"></i>
                    </div>

                    <div class="card-body p-4 position-relative" style="z-index: 1;">
                        <div class="row align-items-center g-3">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-md flex-shrink-0 me-3">
                                        <div class="avatar-title bg-white-10 rounded-3 text-white fs-28 shadow-sm border border-white-10">
                                            <i class="ri-git-repository-line"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <p class="text-white-50 mb-0 fs-12 text-uppercase tracking-wider fw-medium">Configuración de Listas de Precios</p>
                                            <span class="badge bg-success shadow-sm px-2 py-0.5 fs-10 rounded-pill">
                                                <i class="ri-checkbox-circle-fill align-middle me-1"></i> {{ $data->estado->nombre_estado ?? 'Activa' }}
                                            </span>
                                        </div>
                                        <h3 class="text-white fw-bold mb-0 fs-22">{{ $data->nombre_lista }}</h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <div class="d-flex flex-column flex-md-row justify-content-md-end align-items-md-center gap-2">
                                    <div class="text-md-end me-md-3">
                                        <small class="text-white-50 d-block fs-13">
                                            <i class="ri-user-settings-fill align-middle me-1"></i> Responsable:
                                            <span class="fw-semibold text-white">{{ $data->usuario->nombre ?? 'Sistema' }}</span>
                                        </small>
                                        <small class="text-white-50 d-block fs-13 mt-0.5">
                                            <i class="ri-calendar-event-line align-middle me-1"></i> Alta: {{ $data->created_at ? $data->created_at->format('d/m/Y') : date('d/m/Y') }}
                                        </small>
                                    </div>
                                    <div class="mt-2 mt-md-0">
                                        <a href="{{ route('listaPrecio') }}" class="btn btn-danger fw-medium text-decoration-none shadow-none  p-2 me-1">
                                            <i class="ri-arrow-left-line align-middle me-1"></i> Volver
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CUERPO DE TRABAJO: Interfaz de doble columna sincronizada -->
        <div class="row" id="main_workspace" style="transition: opacity 0.3s ease;">

            <!-- COLUMNA IZQUIERDA: Catálogo de Productos Disponibles -->
            <div class="col-xl-4 col-lg-5 mb-4 mb-lg-0">
                <div class="card card-height-100 border-0 shadow-sm mb-0">
                    <div class="card-header bg-light border-0 py-3 d-flex align-items-center justify-content-between">
                        <h6 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                            <i class="ri-apps-2-line text-primary me-2 fs-18"></i> Catálogo Disponible
                        </h6>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2" id="contadorDisponibles">0 disp.</span>
                    </div>
                    <div class="card-body p-3 d-flex flex-column" style="height: 600px;">
                        <!-- Buscador Interno Premium con Icono Integrado -->
                        <div class="search-box position-relative mb-3">
                            <input type="text" id="searchCatalogo" class="form-control bg-light border-light py-2 ps-5 fs-13 rounded-2"
                                   placeholder="Filtrar por código, barras o descripción...">
                            <i class="ri-search-line search-icon text-muted position-absolute start-0 top-50 translate-middle-y ms-3 fs-14"></i>
                        </div>

                        <!-- Contenedor con Scroll Flotante Interno Elegante -->
                        <div class="todo-content px-1 flex-grow-1" style="overflow-y: auto;" id="listaCatalogoProductos">
                            <div class="text-center text-muted py-5">
                                <div class="spinner-border spinner-border-sm text-primary mb-3 d-block mx-auto" role="status"></div>
                                <span class="fs-13 fw-medium">Sincronizando maestro de productos...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLUMNA DERECHA: Productos Asignados con Gestión de Margen -->
            <div class="col-xl-8 col-lg-7">
                <div class="card card-height-100 border-0 shadow-sm mb-0">
                    <div class="card-header bg-light border-0 py-3 d-flex align-items-center justify-content-between">
                        <h6 class="card-title mb-0 fw-bold text-dark d-flex align-items-center">
                            <i class="ri-checkbox-multiple-line text-success me-2 fs-18"></i> Productos Asignados
                        </h6>
                        <button type="button" class="btn btn-success btn-label" id="btnGuardarCambiosPrecios">
                            <i class="ri-save-3-fill label-icon align-middle fs-16 me-2"></i>
                            Guardar Cambios
                        </button>
                    </div>
                    <div class="card-body p-0 d-flex flex-column" style="height: 600px;">
                        <!-- Tabla con cabecera fija y contenedor escrolleable -->
                        <div class="table-responsive flex-grow-1" style="overflow-y: auto;">
                            <table class="table table-hover table-striped align-middle mb-0" id="tableProductosAsignados">
                                <thead class="table-light fs-11 text-uppercase text-muted sticky-top border-bottom" style="z-index: 5; top: 0;">
                                <tr>
                                    <th scope="col" class="ps-4">Código</th>
                                    <th scope="col">Descripción del Artículo</th>
                                    <th scope="col" class="text-end">Costo Actual</th>
                                    <th scope="col" class="text-center">Margen (%)</th>
                                    <th scope="col" class="text-center pe-4">Acción</th>
                                </tr>
                                </thead>
                                <tbody id="tbodyAsignados" class=" list form-check-all">
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <div class="avatar-sm mx-auto mb-3">
                                            <div class="avatar-title bg-light text-muted rounded-circle fs-22">
                                                <i class="ri-refresh-line spinner"></i>
                                            </div>
                                        </div>
                                        <span class="fs-13 fw-medium">Cargando relaciones de listas de precios...</span>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const CURRENT_LISTA_PRECIO_ID = @json($data->id_lista);
            const allPriceListProd = "{{ route('listaPrecio.obtenerDetalleLista') }}";
            const guardarMargenes = "{{ route('listaPrecio.guardarMargenes') }}";
        </script>
        <script src="{{ asset('js/custom/listas_precio/asignaciones.js') }}"></script>
    @endpush
</x-app-layout>
