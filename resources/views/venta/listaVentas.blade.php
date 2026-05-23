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
    <x-modal id="modal_detalle_factura" title="Detalle Documento" size="xl">
        <div class="row">
            <div class="col-12">

                <!-- Contenedor dinámico para Banner de Anulación Premium (Velzon Style) -->
                <div id="modal_alerta_anulada"></div>

                <!-- Dashboard de Datos de Facturación (Velzon Invoice Style) -->
                <div class="row g-3 mb-4">

                    <!-- Tarjeta: Info Factura (Se añade ID para poder cambiar el borde dinámicamente) -->
                    <div class="col-xl-3 col-sm-6">
                        <div id="card_info_factura" class="card border-start border-start-width-3 border-primary card-animate shadow-sm h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm flex-shrink-0">
                                <span class="avatar-title bg-primary-subtle text-primary rounded-2 fs-3 shadow-sm" id="avatar_info_factura">
                                    <i class="ri-file-text-line"></i>
                                </span>
                                    </div>
                                    <div class="flex-grow-1 ms-3 overflow-hidden">
                                        <span class="text-uppercase fw-bold text-muted fs-11 tracking-wider d-block mb-1">No. Documento</span>
                                        <h5 class="fw-bold text-dark fs-14 mb-0 text-truncate" id="modal_titulo_factura">-</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tarjeta: Cliente / Cuenta -->
                    <div class="col-xl-5 col-sm-6">
                        <div class="card border-start border-start-width-3 border-info card-animate shadow-sm h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm flex-shrink-0">
                                <span class="avatar-title bg-info-subtle text-info rounded-2 fs-3 shadow-sm">
                                    <i class="ri-user-star-line"></i>
                                </span>
                                    </div>
                                    <div class="flex-grow-1 ms-3 overflow-hidden">
                                        <span class="text-uppercase fw-bold text-muted fs-11 tracking-wider d-block mb-1">Cliente / Cuenta Beneficiaria</span>
                                        <h5 class="fw-semibold text-dark fs-14 mb-0 text-truncate" id="det_cliente">--</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tarjeta: Registro & Auditoría -->
                    <div class="col-xl-4 col-sm-12">
                        <div class="card border-start border-start-width-3 border-success card-animate shadow-sm h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm flex-shrink-0">
                                <span class="avatar-title bg-success-subtle text-success rounded-2 fs-3 shadow-sm">
                                    <i class="ri-calendar-check-line"></i>
                                </span>
                                    </div>
                                    <div class="flex-grow-1 ms-3 overflow-hidden">
                                        <span class="text-uppercase fw-bold text-muted fs-11 tracking-wider d-block mb-1">Auditoría de Venta</span>
                                        <div class="text-truncate">
                                            <span class="fw-semibold text-dark fs-13" id="det_usuario">--</span>
                                            <span class="text-muted mx-1">|</span>
                                            <span class="text-muted fs-11" id="det_fecha">--</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Sección Tabla de Artículos Facturados -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-light-subtle py-3 d-flex align-items-center justify-content-between">
                        <h6 class="card-title fw-bold fs-12 text-uppercase text-muted tracking-wide mb-0">
                            <i class="ri-shopping-basket-2-line me-1 align-middle text-primary fs-16"></i> Ítems Consolidados en Factura
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-centered align-middle table-nowrap table-sm mb-0" style="width:100%">
                                <thead class="table-light text-muted border-bottom border-light fs-11 text-uppercase tracking-wider">
                                <tr>
                                    <th scope="col" class="py-2.5 ps-4">Descripción del Artículo</th>
                                    <th scope="col" class="text-center py-2.5" style="width: 12%;">Cantidad</th>
                                    <th scope="col" class="text-end py-2.5" style="width: 18%;">Precio Unitario</th>
                                    <th scope="col" class="text-end py-2.5 pe-4" style="width: 18%;">Subtotal</th>
                                </tr>
                                </thead>
                                <tbody id="tbody_modal_detalles" class="fs-13">
                                <!-- Filas inyectadas por JS dinámicamente -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Bloque Comercial de Liquidación de Totales -->
                <div class="row justify-content-end">
                    <div class="col-xl-4 col-md-5 col-sm-7">
                        <div class="table-responsive">
                            <table class="table table-borderless table-sm mb-0">
                                <tbody>
                                <tr class="border-top border-top-dashed border-light">
                                    <td class="text-muted fw-semibold py-2">Moneda de Transacción:</td>
                                    <td class="text-end fw-bold text-dark py-2">Córdobas (NIO)</td>
                                </tr>
                                <tr class="table-active bg-primary-subtle rounded-2" id="row_total_liquidacion">
                                    <td class="text-primary fw-bold py-2.5 ps-3 fs-12 text-uppercase tracking-wider" id="label_total_liquidacion">Total Neto Liquidado</td>
                                    <td class="text-end text-primary fw-black fs-18 pe-3" id="det_total">C$0.00</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Footer del Modal -->
        <x-slot name="footer">
            <div class="d-flex justify-content-between align-items-center w-100 flex-wrap gap-2">
                <!-- Botón de Seguridad de Anulación -->
                <button type="button" class="btn btn-sm btn-soft-danger fw-bold px-3 waves-effect waves-light" id="btn_anular_factura" data-id="">
                    <i class="ri-close-circle-fill align-middle me-1 fs-14"></i> Anular Factura Permanente
                </button>

                <!-- Acciones Estándar -->
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-light border fw-semibold px-3" data-bs-dismiss="modal">Regresar</button>
                    <button type="button" class="btn btn-sm btn-primary shadow-sm px-3 waves-effect waves-light" id="btn_reimprimir_ticket">
                        <i class="ri-printer-fill align-middle me-1 fs-14"></i> Imprimir Comprobante (Ticket)
                    </button>
                </div>
            </div>
        </x-slot>
    </x-modal>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const mostrarVentas = "{{ route("ventas.mostrarVentas") }}";
            const detalleVentas = "{{ route("ventas.obtenerDetallesVenta", ':id')  }}";
            const anularVenta = "{{ route("ventas.anularVenta", ':id')  }}";
            const previsualizarTicket = "{{ route("ventas.previsualizarTicket", ':id')  }}";
        </script>
        <script src="{{ asset('js/custom/venta/listaVentas.js') }}"></script>
    @endpush
</x-app-layout>
