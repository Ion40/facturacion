<style>
    /* Estilos Premium para Cards y Filtros de Alta Visibilidad */
    .card-animate-custom {
        transition: all 0.25s ease;
        border-radius: 0.45rem !important;
    }

    .card-animate-custom:hover {
        transform: translateY(-4px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08) !important;
    }

    /* Input de búsqueda estilo Velzon Pro */
    .search-box-modern {
        position: relative;
    }

    .search-box-modern .form-control {
        padding-left: 2.3rem !important;
        border-color: #e9ebec !important;
    }

    .search-box-modern .search-icon {
        position: absolute;
        top: 50%;
        left: 0.85rem;
        transform: translateY(-50%);
        color: #878a99;
        font-size: 14px;
        pointer-events: none;
    }

    /* Estilo Base para las Píldoras Personalizadas */
    .nav-customs .nav-link {
        border-radius: 6px !important;
        font-weight: 500;
        padding: 0.5rem 1rem;
        font-size: 12.5px;
        color: var(--vz-gray-600);
        background-color: var(--vz-gray-100);
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    /* Ocultar barra de scroll en navegadores conservando la funcionalidad nativa */
    .scrollbar-hidden::-webkit-scrollbar {
        display: none;
    }

    .scrollbar-hidden {
        -ms-overflow-style: none; /* IE and Edge */
        scrollbar-width: none; /* Firefox */
    }

    /* Ajustes específicos para responsive en celulares */
    @media (max-width: 575.98px) {
        .card-animate-custom .avatar-sm {
            width: 2.2rem !important;
            height: 2.2rem !important;
            font-size: 1rem !important;
        }

        .card-animate-custom h4 {
            font-size: 1.25rem !important;
        }
    }
</style>

<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Facturación" breadcrumb_action="Historial de Ventas"/>

    <section class="container-fluid">
        <div class="row g-3 mb-4">
            <!-- Total Facturado -->
            <div class="col-xl-4 col-sm-6">
                <div
                    class="card card-animate card-animate-custom border-0 border-start border-4 border-success shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1 overflow-hidden">
                                <p class="text-uppercase fw-semibold text-muted text-truncate mb-0 fs-11">Total
                                    Facturado (Hoy)</p>
                            </div>
                            <!--<div class="flex-shrink-0">
                                <h5 class="text-success fs-12 mb-0 fw-bold">
                                    <i class="ri-arrow-right-up-line fs-13 align-middle"></i> +12.5%
                                </h5>
                            </div>-->
                        </div>
                        <div class="d-flex align-items-center justify-content-between mt-3">
                            <div class="overflow-hidden">
                                <h4 class="fs-20 fw-bold ff-secondary mb-1 text-truncate" id="metric_total_facturado">
                                    C$0.00</h4>
                                <span class="badge bg-success-subtle text-success fs-11 rounded-pill"
                                      id="metric_count_facturadas">0 Facturas</span>
                            </div>
                            <div class="avatar-sm flex-shrink-0 ms-2">
                                <span class="avatar-title bg-success-subtle text-success rounded-3 fs-2">
                                    <i class="ri-money-dollar-box-line"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ventas Anuladas -->
            <div class="col-xl-4 col-sm-6">
                <div
                    class="card card-animate card-animate-custom border-0 border-start border-4 border-danger shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1 overflow-hidden">
                                <p class="text-uppercase fw-semibold text-muted text-truncate mb-0 fs-11">Ventas
                                    Anuladas</p>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mt-3">
                            <div class="overflow-hidden">
                                <h4 class="fs-20 fw-bold ff-secondary mb-1 text-danger text-truncate"
                                    id="metric_total_anulado">C$0.00</h4>
                                <span class="badge bg-danger-subtle text-danger fs-11 rounded-pill"
                                      id="metric_count_anuladas">0 Anuladas</span>
                            </div>
                            <div class="avatar-sm flex-shrink-0 ms-2">
                                <span class="avatar-title bg-danger-subtle text-danger rounded-3 fs-2">
                                    <i class="ri-chat-delete-line"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Terminal POS -->
            <div class="col-xl-4 col-sm-12">
                <div class="card border-0 bg-primary position-relative shadow-sm card-height-100 mb-0"
                     style="overflow: hidden;">
                    <div
                        class="card-body p-3 text-start text-white z-1 d-flex flex-column justify-content-center h-100">
                        <div class="row align-items-center">
                            <div class="col-8 col-sm-9 col-xl-8">
                                <h5 class="text-white fw-bold mb-1 fs-14">¿Debes atender a un cliente?</h5>
                                <p class="text-white-50 fs-11 mb-0 text-truncate d-none d-md-block">Abre la terminal de
                                    cobro inmediato del POS.</p>
                            </div>
                            <div class="col-4 col-sm-3 col-xl-4">
                                <a href="{{ route('ventas') }}"
                                   class="btn btn-success fw-bold px-2.5 py-1.5 shadow-sm rounded-2 fs-11 text-nowrap me-2">
                                    <i class="ri-add-line align-middle me-0.5 fw-bold"></i> Generar Nueva Venta
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="position-absolute end-0 bottom-0 opacity-10 me-n3 mb-n3">
                        <i class="ri-store-2-line" style="font-size: 80px;"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- BLOQUE 2: CONTROL DE LISTADO Y FILTROS AVANZADOS -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">

                    <!-- SECCIÓN SUPERIOR FIJA: Filtros de Rango de Fecha y Buscador -->
                    <div class="card-header border-0 bg-light-subtle py-3 border-bottom border-light">
                        <div class="row g-2.5 align-items-center">

                            <div class="col-12 col-md-3 text-center text-md-start">
                                <h6 class="card-title mb-0 fw-bold text-dark fs-13">
                                    <i class="ri-list-ordered text-primary me-1 fs-15"></i> LISTA DE VENTAS REALIZADAS
                                </h6>
                            </div>

                            <div class="col-12 col-md-9">
                                <div class="row g-2 justify-content-center justify-content-md-end">

                                    <!-- Filtro: Rango de Fecha -->
                                    <div class="col-12 col-sm-6 col-lg-5">
                                        <div class="input-group input-group shadow-sm">
                                            <span
                                                class="input-group-text bg-primary border-primary-subtle text-muted fs-12">
                                                <i class="ri-calendar-event-fill text-white fs-16"></i>
                                            </span>
                                            <input type="text"
                                                   class="form-control border-light-subtle fs-12 text-muted fw-medium py-1.5 ps-3"
                                                   id="filter_rango_fecha"
                                                   placeholder="Seleccione Rango de Fechas...">
                                        </div>
                                    </div>

                                    <!-- Filtro: Buscador General -->
                                    <div class="col-12 col-sm-6 col-lg-5">
                                        <div class="search-box-modern">
                                            <div class="input-group mb-0">
                                                <span
                                                    class="input-group-text bg-primary border-primary-subtle addon-busqueda px-3 rounded-start-2">
                                                    <i class="ri-search-2-line fs-16 fw-bold text-white"></i>
                                                </span>
                                                <input type="text"
                                                       class="form-control search border-primary-subtle shadow-sm py-1.5 ps-3"
                                                       id="search_venta_input" placeholder="N° Factura o Cliente...">
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- SECCIÓN INTERMEDIA: Nuevas Píldoras con Scroll Oculto Fluidas -->
                    <div class="bg-light-subtle px-3 pt-2">
                        <ul class="nav nav-pills nav-customs gap-2 pb-2 flex-nowrap overflow-x-auto scrollbar-hidden"
                            role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active tab-filtro-estado tab-all" data-bs-toggle="tab"
                                   href="#tab_contenido_ventas" role="tab" data-estado="">
                                    <i class="ri-folders-line align-middle me-1 fs-16 text-warning"></i> Todas las
                                    Ventas
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link tab-filtro-estado tab-success" data-bs-toggle="tab"
                                   href="#tab_contenido_ventas" role="tab"
                                   data-estado="{{ $estados['FACTURADA'] ?? '' }}">
                                    <i class="ri-checkbox-circle-line align-middle me-1 fs-16 text-success"></i>
                                    Facturadas
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link tab-filtro-estado tab-danger" data-bs-toggle="tab"
                                   href="#tab_contenido_ventas" role="tab"
                                   data-estado="{{ $estados['ANULADA'] ?? '' }}">
                                    <i class="ri-close-circle-line align-middle me-1 fs-16 text-danger"></i> Anuladas
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Cuerpo de la Tarjeta con Tabla Fluida -->
                    <div class="card-body p-0">
                        <div class="tab-content text-muted">
                            <div class="tab-pane active" id="tab_contenido_ventas" role="tabpanel">
                                <div class="table-responsive">
                                    <table class="table table-striped table-centered table-hover align-middle mb-0"
                                           id="tabla_historial_ventas">
                                        <thead class="table-light fs-11 text-uppercase text-muted">
                                        <tr>
                                            <th scope="col" class="ps-3 py-2.5">N° Factura</th>
                                            <th scope="col" class="py-2.5">Cliente</th>
                                            <th scope="col" class="py-2.5">Fecha / Hora</th>
                                            <th scope="col" class="py-2.5">Lista Aplicada</th>
                                            <th scope="col" class="text-center py-2.5">Estado</th>
                                            <th scope="col" class="text-end py-2.5">Total</th>
                                            <th scope="col" class="text-center pe-3 py-2.5">Acciones</th>
                                        </tr>
                                        </thead>
                                        <tbody id="tbody_lista_ventas" class="fs-13">
                                        <tr>
                                            <td colspan="7" class="text-center py-5 text-muted">
                                                <div class="spinner-border spinner-border-sm text-primary mb-2"
                                                     role="status"></div>
                                                <p class="mb-0 fs-12">Cargando registros de venta...</p>
                                            </td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Sección de Paginación -->
                        <div
                            class="d-flex flex-column flex-sm-row justify-content-between align-items-center p-3 border-top bg-light-subtle gap-2">
                            <div class="text-muted fs-12 text-center text-sm-start">
                                Mostrando <span id="paginacion_mostrando" class="fw-semibold">0</span> de <span
                                    id="paginacion_total" class="fw-semibold">0</span> registros
                            </div>
                            <div id="contenedor_paginacion" class="pagination-sm mb-0">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- MODAL DE DETALLE DE FACTURA -->
    <div class="modal fade right" id="modal_detalle_factura" isset-tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-slideout modal-md">
            <div class="modal-content border-0 h-100 rounded-0">
                <div class="modal-header bg-light border-bottom py-3">
                    <h5 class="modal-title fw-bold text-dark fs-14 d-flex align-items-center" id="modal_titulo_factura">
                        <i class="ri-file-text-line text-primary me-2 fs-18"></i> Detalle Documento: --
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 overflow-y-auto">
                    <div class="bg-light-subtle rounded-3 p-3 border border-dashed mb-3 fs-12">
                        <div class="row g-2">
                            <div class="col-6"><span class="text-muted">Cajero:</span> <strong id="det_usuario"
                                                                                               class="text-dark">--</strong>
                            </div>
                            <div class="col-6 text-end"><span class="text-muted">Fecha:</span> <strong id="det_fecha"
                                                                                                       class="text-dark">--</strong>
                            </div>
                            <div class="col-12"><span class="text-muted">Cliente:</span> <strong id="det_cliente"
                                                                                                 class="text-dark">--</strong>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold fs-12 mb-2 text-uppercase text-muted tracking-wide">Artículos Facturados</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-centered align-middle border-bottom fs-12 mb-0">
                            <thead class="table-light text-muted">
                            <tr>
                                <th>Artículo</th>
                                <th class="text-center" style="width: 15%;">Cant.</th>
                                <th class="text-end" style="width: 25%;">P. Unit</th>
                                <th class="text-end" style="width: 25%;">Subtotal</th>
                            </tr>
                            </thead>
                            <tbody id="tbody_modal_detalles">
                            </tbody>
                        </table>
                    </div>

                    <div
                        class="d-flex justify-content-between align-items-center bg-primary-subtle rounded p-2 mt-3 mx-1">
                        <span class="text-primary fw-bold fs-13">TOTAL LIQUIDADO:</span>
                        <span class="text-primary fw-bold fs-16" id="det_total">$0.00</span>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top p-2.5 d-flex gap-1 justify-content-end flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-danger shadow-sm me-auto"
                            id="btn_anular_factura" data-id="">
                        <i class="ri-close-circle-line align-middle me-1"></i> Anular Venta
                    </button>
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-sm btn-primary" id="btn_reimprimir_ticket">
                        <i class="ri-printer-line align-middle me-1"></i> Imprimir
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const mostrarVentas = "{{ route("ventas.mostrarVentas") }}";
        </script>
        <script src="{{ asset('js/custom/venta/listaVentas.js') }}"></script>
    @endpush
</x-app-layout>
