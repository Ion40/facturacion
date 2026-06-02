<style>
    /* Altura controlada y elipsis para descripciones largas */
    .style-description {
        height: 38px;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        white-space: normal;
    }

    /* Evita comportamientos extraños de encogimiento en elementos Flex internos */
    .item-producto .card-body {
        min-width: 0;
    }

    /* Evita que los badges se monten si el código de barra es inusualmente largo */
    .item-producto .badge {
        max-width: 100%;
        text-overflow: ellipsis;
        overflow: hidden;
        white-space: nowrap;
    }

    /* MEJORA DE VISIBILIDAD PARA ENFOQUES DE CAJERO */
    .input-busqueda-pos {
        background-color: #ffffff !important;
        border: 2px solid var(--vz-primary) !important; /* Borde de marca azul */
        box-shadow: 0 2px 6px rgba(64, 81, 137, 0.15) !important;
        font-weight: 500;
        color: #000000 !important;
        transition: all 0.2s ease;
    }
    .input-busqueda-pos:focus {
        box-shadow: 0 3px 10px rgba(64, 81, 137, 0.25) !important;
        background-color: #fffbf5 !important; /* Sutil tono cálido al escribir */
    }

    .input-cliente-pos {
        background-color: #ffffff !important;
        border: 2px solid var(--vz-success) !important; /* Borde de marca verde */
        box-shadow: 0 2px 6px rgba(10, 179, 156, 0.15) !important;
        font-weight: 600;
        color: #000000 !important;
        transition: all 0.2s ease;
    }
    .input-cliente-pos:focus {
        box-shadow: 0 3px 10px rgba(10, 179, 156, 0.25) !important;
    }

    /* Resaltado extra a los iconos e identificadores laterales */
    .addon-busqueda {
        border: 2px solid var(--vz-primary) !important;
        border-right: none !important;
        background-color: var(--vz-primary) !important;
        color: #ffffff !important;
    }
    .addon-cliente {
        border: 2px solid var(--vz-success) !important;
        border-right: none !important;
        background-color: var(--vz-success) !important;
        color: #ffffff !important;
    }

    /* ==========================================================================
       RESPONSIVE POS OPTIMIZATIONS (Velzon Custom Integration)
       ========================================================================== */

    /* Computadoras y Pantallas Grandes: Forzar viewport exacto sin scroll de página */
    @media (min-width: 992px) {
        .pos-container {
            height: calc(100vh - 160px) !important;
            min-height: 600px;
        }
        .contenedor-tabla-articulos {
            max-height: calc(100vh - 435px) !important;
            overflow-y: auto;
        }
    }

    /* Tablets y Móviles: Permitir scroll natural y adaptar contenedores */
    @media (max-width: 991.98px) {
        .pos-container {
            height: auto !important;
            min-height: auto !important;
        }
        .contenedor-tabla-articulos {
            max-height: 350px !important; /* Altura controlada en móviles para no perder el totalizador */
            overflow-y: auto;
        }
        .addon-cliente {
            padding-left: 10px !important;
            padding-right: 10px !important;
            font-size: 11px !important;
        }
    }

    /* Ajustes específicos para pantallas muy pequeñas (Celulares) */
    @media (max-width: 575.98px) {
        .card-header-pos {
            flex-direction: column;
            align-items: stretch !important;
            gap: 8px;
        }
        .select-lista-contenedor {
            width: 100% !important;
            justify-content: space-between;
        }
        .select-lista-contenedor > div,
        .select-lista-contenedor .input-group {
            width: 50% !important;
        }
        .input-busqueda-pos {
            font-size: 12px !important;
        }
    }
</style>

<x-app-layout>

    <section>
        <div class="row">
            <div class="col-xl-7 col-lg-7 mb-3 mb-lg-0">
                <div class="card border-0 shadow-sm mb-0 d-flex flex-column pos-container">
                    <div class="card-header bg-light border-0 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 card-header-pos">
                        <h6 class="card-title mb-0 fw-bold text-dark d-flex align-items-center fs-13 me-auto">
                            <i class="ri-store-2-line text-primary me-2 fs-16"></i> Catálogo de Artículos
                        </h6>

                        <div class="d-flex align-items-center gap-2 select-lista-contenedor">

                            <div class="input-group input-group-sm" style="width: 155px;">
                                <span class="input-group-text bg-warning-subtle text-warning border-warning fw-bold fs-11 px-2">
                                    Tasa $
                                </span>
                                <input type="number" id="tasa_cambio_input"
                                       class="form-control border-warning text-end fw-bold fs-13 text-dark bg-white"
                                       value="36.60"
                                       step="0.01"
                                       min="1"
                                       placeholder="0.00">
                            </div>

                            <div style="width: 175px;">
                                <select class="form-select form-select-sm border-warning fw-semibold text-dark" id="select_lista_precio" name="id_lista_aplicada">
                                    <option value="">-- Lista Precios --</option>
                                    @if(isset($lista_defecto))
                                        <option value="{{ $lista_defecto->id_lista }}" selected>{{ $lista_defecto->nombre_lista }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-2.5 d-flex flex-column flex-grow-1" style="min-height: 400px;">
                        <div class="input-group mb-3">
                            <span class="input-group-text addon-busqueda px-3 rounded-start-2">
                                <i class="ri-search-2-line fs-16 fw-bold"></i>
                            </span>
                            <input type="text" id="pos_search_input"
                                   class="form-control input-busqueda-pos py-2.5 ps-3 fs-14 rounded-end-2"
                                   placeholder="ESCANEA EL CÓDIGO DE BARRAS OR ESCRIBE AQUÍ... [F2]">
                        </div>

                        <div class="flex-grow-1 overflow-y-auto px-1" id="contenedor_catalogo_pos">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-2" id="grid_productos_pos">
                                @if(!isset($lista_defecto))
                                    <div class="col-12 w-100" id="alert_lista_requerida">
                                        <div class="alert alert-warning alert-additional border-warning border-dashed fade show mt-2 p-3" role="alert">
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="alert-icon me-2">
                                                    <i class="ri-error-warning-fill text-warning fs-20 animate-pulse"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <h6 class="alert-heading fw-bold text-warning mb-0 fs-13">Acción Requerida</h6>
                                                </div>
                                            </div>
                                            <div class="alert-content">
                                                <p class="mb-0 fs-12 fw-semibold text-dark">
                                                    Para visualizar el catálogo de inventario y poder escanear artículos, por favor <strong>seleccione una lista de precios</strong> en el menú desplegable de la esquina superior derecha.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="col-12 text-center py-5 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                        <p class="mb-0 fs-12">Cargando inventario...</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-5 col-lg-5">
                <div class="card border-0 shadow-sm mb-0 d-flex flex-column pos-container">
                    <div class="card-header bg-light border-0 py-2 d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0 fw-bold text-dark d-flex align-items-center fs-13">
                            <i class="ri-shopping-cart-2-line text-success me-2 fs-16"></i> Detalle de la Venta
                        </h6>
                        <span class="badge bg-soft-info text-info rounded px-2 py-0.5 fs-11 fw-medium" id="ticket_correlativo">
                            N° Factura: --
                        </span>
                    </div>

                    <div class="px-3 pt-3 pb-2 border-bottom bg-light-subtle">
                        <div class="input-group">
                            <span class="input-group-text addon-cliente px-3 rounded-start-2 text-white fs-12 fw-bold">
                                <i class="ri-user-shared-fill me-1 fs-14"></i> CLIENTE:
                            </span>
                            <input type="text" id="pos_cliente_input"
                                   class="form-control input-cliente-pos py-2 fs-13 rounded-end-2"
                                   value="Cliente Eventual"
                                   placeholder="Escribe el nombre del cliente aquí..."
                                   autocomplete="off">
                        </div>
                    </div>

                    <div class="flex-grow-1 contenedor-tabla-articulos">
                        <table class="table table-sm table-centered table-hover align-middle mb-0" id="tabla_pos_factura">
                            <thead class="table-light fs-10 text-uppercase text-muted sticky-top" style="z-index: 2; top: 0;">
                            <tr>
                                <th scope="col" class="ps-3 py-1.5" style="width: 50%;">Artículo</th>
                                <th scope="col" class="text-center py-1.5" style="width: 15%;">Cant.</th>
                                <th scope="col" class="text-end py-1.5" style="width: 25%;">Precio / Total</th>
                                <th scope="col" class="text-center pe-3 py-1.5" style="width: 10%;"></th>
                            </tr>
                            </thead>
                            <tbody id="tbody_pos_detalle">
                            <tr id="fila_vacia_pos">
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <div class="avatar-sm mx-auto mb-2" style="width: 30px; height: 30px;">
                                        <div class="avatar-title bg-light text-muted rounded-circle fs-16">
                                            <i class="ri-inbox-line"></i>
                                        </div>
                                    </div>
                                    <span class="fs-12">No hay artículos cargados</span>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="border-top bg-light-subtle p-3 mt-auto shadow-lg" style="border-top: 2px solid #e9ebec !important;">

                        <div class="row g-2 mb-2 px-1">
                            <div class="col-4">
                                <span class="text-muted fw-medium fs-11 text-uppercase d-block mb-1">Total Factura</span>
                                <h5 class="fw-bold text-dark fs-14 mb-0" id="lbl_subtotal">C$ 0.00</h5>
                            </div>
                            <div class="col-4 text-center">
                                <span class="text-muted fw-medium fs-11 text-uppercase d-block mb-1">Total Recibido</span>
                                <h5 class="fw-bold text-success fs-14 mb-0" id="lbl_total_abonado">C$ 0.00</h5>
                            </div>
                            <div class="col-4 text-end">
                                <span id="lbl_estado_titulo" class="text-primary fw-medium fs-11 text-uppercase d-block mb-1">Saldo Pendiente</span>
                                <h5 class="fw-bold text-primary fs-14 mb-0" id="lbl_total">C$ 0.00</h5>
                            </div>
                        </div>

                        <div class="p-2.5 bg-white rounded-3 border border-light-subtle mb-3">
                            <label class="form-label text-dark fs-11 text-uppercase fw-bold mb-2 tracking-wider">
                                <i class="ri-wallet-3-line me-1 text-primary"></i> Modalidad de Pago
                            </label>

                            <div class="mb-2">
                                <select class="form-select form-select-sm fw-bold p-2 text-primary border-primary-subtle" id="input_caso_pago" style="height: 40px; background-color: #f8f9fa;">
                                    <option value="CASE_NIO" selected>💵 EFECTIVO C$</option>
                                    <option value="CASE_USD">💵 EFECTIVO $ (DÓLARES)</option>
                                    <option value="CASE_CARD">💳 TARJETA</option>
                                    <option value="MIX_NIO_USD">🔀 MIXTO (EFECTIVO C$ y $)</option>
                                    <option value="MIX_NIO_CARD">🔀 MIXTO (EFECTIVO C$ y TARJETA)</option>
                                    <option value="MIX_USD_CARD">🔀 MIXTO (EFECTIVO $ y TARJETA)</option>
                                </select>
                            </div>

                            <div id="contenedor_inputs_dinamicos" class="row g-2">
                                <div class="col-12 model-input-group" id="group_input_nio">
                                    <label class="form-label text-muted fs-11 text-uppercase fw-semibold mb-1">Monto en Córdobas (C$)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 fw-bold text-muted px-2.5">C$</span>
                                        <input type="number" id="monto_nio" class="form-control border-start-0 text-dark fw-bold fs-14 text-end input-cobro-val" placeholder="0.00" min="0" step="any" style="height: 38px;">
                                        <button type="button" class="btn btn-sm btn-soft-secondary btn-pago-exacto-clic fw-semibold px-2" data-target="monto_nio">Exacto</button>
                                    </div>
                                </div>

                                <div class="col-12 model-input-group d-none" id="group_input_usd">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label text-muted fs-11 text-uppercase fw-semibold mb-0">Monto en Dólares ($)</label>
                                        <small class="text-success fw-bold" style="font-size: 10px;">Tasa: C$<span id="tasa_badge_dinamico">36.60</span></small>
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 fw-bold text-muted px-2.5">$</span>
                                        <input type="number" id="monto_usd" class="form-control border-start-0 text-dark fw-bold fs-14 text-end input-cobro-val" placeholder="0.00" min="0" step="any" style="height: 38px;">
                                        <button type="button" class="btn btn-sm btn-soft-secondary btn-pago-exacto-clic fw-semibold px-2" data-target="monto_usd">Exacto</button>
                                    </div>
                                </div>

                                <div class="col-12 model-input-group d-none" id="group_input_card">
                                    <label class="form-label text-muted fs-11 text-uppercase fw-semibold mb-1">Monto a Pasar por Tarjeta</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 fw-bold text-muted px-2.5"><i class="ri-bank-card-line"></i></span>
                                        <input type="number" id="monto_card" class="form-control border-start-0 text-dark fw-bold fs-14 text-end input-cobro-val" placeholder="0.00" min="0" step="any" style="height: 38px;">
                                        <button type="button" class="btn btn-sm btn-soft-secondary btn-pago-exacto-clic fw-semibold px-2" data-target="monto_card">Exacto</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-4">
                                <button type="button" class="btn btn-md btn-outline-danger w-100 py-2.5 fs-12 fw-medium rounded-3" id="btn_cancelar_venta">
                                    <i class="ri-delete-bin-line align-middle me-1 fs-14"></i> Cancelar
                                </button>
                            </div>
                            <div class="col-8">
                                <button type="button" class="btn btn-md btn-success w-100 py-2.5 fs-13 fw-bold btn-label right shadow-md rounded-3 disabled" id="btn_procesar_pago">
                                    <i class="ri-check-double-line label-icon align-middle fs-15 ms-2"></i> Emitir Factura [F10]
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const urlListaPrecio = "{{ route('ventas.obtenerListaPrecios') }}";
            const urlPrecioPorLista = "{{ route('ventas.obtenerProductosPorLista') }}";
            const procesarVenta = "{{ route('ventas.procesarVenta') }}";
            const previsualizarTicket = "{{ route('ventas.previsualizarTicket', ':id') }}";
        </script>
        <script src="{{ asset('js/custom/venta/index.js') }}"></script>
    @endpush
</x-app-layout>
