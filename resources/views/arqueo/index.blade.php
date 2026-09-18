<x-app-layout>
    <x-page-title title="Control de Caja" breadcrumb="Caja"
                  breadcrumb_action="Arqueo y Cierre de Caja Diaria"/>

    <style>
        /* La tabla de córdobas tiene diez denominaciones; debe crecer para no ocultar la última fila. */
        .arqueo-desglose-wrapper {
            height: auto;
            min-height: 0;
            max-height: none;
            overflow-x: auto !important;
            overflow-y: visible !important;
        }

        .arqueo-desglose-table {
            width: 100%;
            min-width: 470px;
        }

        .arqueo-desglose-table th,
        .arqueo-desglose-table td {
            vertical-align: middle;
        }

        .arqueo-desglose-table .input-cantidad-dinero {
            width: 100%;
            min-width: 72px;
        }
    </style>

    <section class="container-fluid">
        @if(session('error'))
            <div class="row mb-3 mt-2">
                <div class="col-12">
                    <div class="alert alert-danger alert-dismissible alert-label-icon label-arrow fade show shadow-sm mb-0" role="alert">
                        <i class="ri-error-warning-fill label-icon"></i><strong>Operación Detenida</strong> - {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
            </div>
        @endif

        @if(session('success'))
            <div class="row mb-3 mt-2">
                <div class="col-12">
                    <div class="alert alert-success alert-dismissible alert-label-icon label-arrow fade show shadow-sm mb-0" role="alert">
                        <i class="ri-checkbox-circle-fill label-icon"></i><strong>¡Excelente!</strong> - {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
            </div>
        @endif

        <div class="row mb-3">
            <div class="col-12">
                <div id="alert_estado_caja"
                     class="alert alert-warning border border-dashed border-warning d-flex align-items-center p-3 rounded-2 mb-0"
                     role="alert">
                    <i class="ri-error-warning-line align-middle fs-20 me-2 text-warning"></i>
                    <div class="flex-grow-1">
                        <span class="fw-semibold text-uppercase fs-12">Estado de Caja:</span>
                        <span id="badge_estado_texto"
                              class="badge bg-warning-subtle text-warning badge-border text-uppercase ms-1 fs-10">Inactiva</span>
                        <span id="Sesion_caja_info" class="ms-2 text-muted fs-12 d-block d-sm-inline">Debe aperturar la caja con un fondo inicial para poder operar el sistema de facturación y compras.</span>
                    </div>
                    <div class="flex-shrink-0 d-flex gap-2">
                        <button type="button"
                                class="btn btn-sm btn-soft-dark text-uppercase fw-semibold"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapseGuiaUsuario"
                                aria-expanded="false"
                                aria-controls="collapseGuiaUsuario">
                            <i class="ri-question-line align-middle me-1"></i> Ayuda
                        </button>
                        <button type="button" id="btn_accion_rapida"
                                class="btn btn-sm btn-warning text-uppercase fw-semibold shadow-sm"
                                onclick="abrirModalApertura()">
                            <i class="ri-key-2-line align-middle me-1"></i> Aperturar Caja
                        </button>
                        <a href="{{ route('arqueo.historial') }}"
                           class="btn btn-sm btn-soft-dark text-uppercase fw-semibold">
                            <i class="ri-history-line align-middle me-1"></i> Historial
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="collapse mb-3" id="collapseGuiaUsuario">
            <div class="card border border-dashed border-info bg-info-subtle mb-0 shadow-sm">
                <div class="card-body p-3">
                    <div class="d-flex font-sans-serif">
                        <i class="ri-information-line fs-22 text-info me-3 mt-1"></i>
                        <div>
                            <h5 class="text-info fw-semibold fs-14 mb-2 text-uppercase"><i class="ri-guide-line me-1"></i> Guía Fácil: ¿Cómo usar el control de caja?</h5>
                            <div class="row text-dark fs-12">
                                <div class="col-md-3 border-end border-info-subtle">
                                    <p class="mb-1 fw-bold text-info">1. EMPEZAR EL DÍA</p>
                                    <p class="text-muted mb-0">Dale clic a <strong>Aperturar Caja</strong> y escribe cuánto dinero en efectivo estás dejando en la gaveta para dar vueltos.</p>
                                </div>
                                <div class="col-md-3 border-end border-info-subtle">
                                    <p class="mb-1 fw-bold text-info">2. TRABAJAR NORMAL</p>
                                    <p class="text-muted mb-0">Mientras la caja esté abierta, puedes hacer facturas o registrar compras de productos. El sistema sumará o restará el dinero solito.</p>
                                </div>
                                <div class="col-md-3 border-end border-info-subtle">
                                    <p class="mb-1 fw-bold text-info">3. ENTRADAS Y SALIDAS</p>
                                    <p class="text-muted mb-0">Si metes más dinero para cambio o sacas efectivo para pagarle a un proveedor desde la gaveta, regístralo abajo en <strong>Movimientos Manuales</strong>.</p>
                                </div>
                                <div class="col-md-3">
                                    <p class="mb-1 fw-bold text-info">4. TERMINAR EL TURNO</p>
                                    <p class="text-muted mb-0">Cuenta todos los billetes y monedas que tienes físicamente en la gaveta y anótalos en la tabla. Revisa que el sistema cuadre en 0 y dale a <strong>Ejecutar Cierre</strong>.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- COLUMNA IZQUIERDA: CONTEO FISICO BIMONETARIO -->
            <div class="col-xl-6">
                <div class="card shadow-sm card-height-100">
                    <div class="card-header border-bottom-dashed d-flex align-items-center bg-light-subtle py-2">
                        <h4 class="card-title mb-0 flex-grow-1 fs-13 text-uppercase fw-semibold text-primary">
                            <i class="ri-coins-line align-middle me-1 fs-16"></i> Conteo Físico en Gaveta
                        </h4>
                        <ul class="nav nav-tabs-custom card-header-tabs border-bottom-0" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active text-uppercase fw-semibold fs-11" data-bs-toggle="tab" href="#tab_nio" role="tab">
                                    Córdobas (NIO)
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-uppercase fw-semibold fs-11 text-success" data-bs-toggle="tab" href="#tab_usd" role="tab">
                                    Dólares (USD)
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="px-3 pt-3 pb-2 border-bottom border-bottom-dashed">
                        <div class="row g-2 align-items-end">
                            <div class="col-sm-6 col-lg-5">
                                <label for="tasa_cambio_usd" class="form-label fs-11 text-uppercase fw-medium text-muted mb-1">
                                    Tasa de cambio USD
                                </label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light">C$</span>
                                    <input type="number" step="0.001" min="0.001" id="tasa_cambio_usd"
                                           name="tasa_cambio_usd"
                                           class="form-control text-end fw-semibold"
                                           value="{{ number_format($tasaCambioUsdPredeterminada, 2, '.', '') }}"
                                           required oninput="calcularArqueoFisico()">
                                    <span class="input-group-text bg-light">por USD</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-0 tab-content">
                        <!-- PESTAÑA 1: CÓRDOBAS (NIO) -->
                        <div class="tab-pane active" id="tab_nio" role="tabpanel">
                            <div class="table-responsive style-scroll arqueo-desglose-wrapper">
                                <table class="table table-striped table-centered align-middle table-nowrap mb-0 arqueo-desglose-table" id="tabla_desglose_efectivo">
                                    <thead class="table-light fs-11 text-uppercase text-muted">
                                    <tr>
                                        <th scope="col" class="text-center" style="width: 15%;">Denominación</th>
                                        <th scope="col" style="width: 35%;">Tipo</th>
                                        <th scope="col" class="text-center" style="width: 25%;">Cantidad Física</th>
                                        <th scope="col" class="text-end" style="width: 25%;">Subtotal</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr data-denominacion="1000" data-tipo="BILLETE" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 1,000</td>
                                        <td><span class="badge bg-primary-subtle text-primary text-uppercase fs-10">Billete</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="500" data-tipo="BILLETE" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 500</td>
                                        <td><span class="badge bg-primary-subtle text-primary text-uppercase fs-10">Billete</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="200" data-tipo="BILLETE" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 200</td>
                                        <td><span class="badge bg-primary-subtle text-primary text-uppercase fs-10">Billete</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="100" data-tipo="BILLETE" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 100</td>
                                        <td><span class="badge bg-primary-subtle text-primary text-uppercase fs-10">Billete</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="50" data-tipo="BILLETE" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 50</td>
                                        <td><span class="badge bg-primary-subtle text-primary text-uppercase fs-10">Billete</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="20" data-tipo="BILLETE" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 20</td>
                                        <td><span class="badge bg-primary-subtle text-primary text-uppercase fs-10">Billete</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="10" data-tipo="BILLETE" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 10</td>
                                        <td><span class="badge bg-primary-subtle text-primary text-uppercase fs-10">Billete</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="5" data-tipo="MONEDA" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 5</td>
                                        <td><span class="badge bg-warning-subtle text-warning text-uppercase fs-10">Moneda</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="1" data-tipo="MONEDA" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 1</td>
                                        <td><span class="badge bg-warning-subtle text-warning text-uppercase fs-10">Moneda</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="0.50" data-tipo="MONEDA" data-moneda="NIO">
                                        <td class="text-center fw-bold fs-13 text-dark">C$ 0.50</td>
                                        <td><span class="badge bg-warning-subtle text-warning text-uppercase fs-10">Moneda</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- PESTAÑA 2: DÓLARES (USD) -->
                        <div class="tab-pane" id="tab_usd" role="tabpanel">
                            <div class="table-responsive style-scroll arqueo-desglose-wrapper">
                                <table class="table table-striped table-centered align-middle table-nowrap mb-0 arqueo-desglose-table" id="tabla_desglose_dolares">
                                    <thead class="table-light fs-11 text-uppercase text-success bg-success-subtle">
                                    <tr>
                                        <th scope="col" class="text-center" style="width: 15%;">Denominación</th>
                                        <th scope="col" style="width: 35%;">Tipo</th>
                                        <th scope="col" class="text-center" style="width: 25%;">Cantidad Física</th>
                                        <th scope="col" class="text-end" style="width: 25%;">Subtotal (NIO)</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr data-denominacion="100" data-tipo="BILLETE" data-moneda="USD">
                                        <td class="text-center fw-bold fs-13 text-success">$ 100</td>
                                        <td><span class="badge bg-success-subtle text-success text-uppercase fs-10">Dólar</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="50" data-tipo="BILLETE" data-moneda="USD">
                                        <td class="text-center fw-bold fs-13 text-success">$ 50</td>
                                        <td><span class="badge bg-success-subtle text-success text-uppercase fs-10">Dólar</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="20" data-tipo="BILLETE" data-moneda="USD">
                                        <td class="text-center fw-bold fs-13 text-success">$ 20</td>
                                        <td><span class="badge bg-success-subtle text-success text-uppercase fs-10">Dólar</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="10" data-tipo="BILLETE" data-moneda="USD">
                                        <td class="text-center fw-bold fs-13 text-success">$ 10</td>
                                        <td><span class="badge bg-success-subtle text-success text-uppercase fs-10">Dólar</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="5" data-tipo="BILLETE" data-moneda="USD">
                                        <td class="text-center fw-bold fs-13 text-success">$ 5</td>
                                        <td><span class="badge bg-success-subtle text-success text-uppercase fs-10">Dólar</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    <tr data-denominacion="1" data-tipo="BILLETE" data-moneda="USD">
                                        <td class="text-center fw-bold fs-13 text-success">$ 1</td>
                                        <td><span class="badge bg-success-subtle text-success text-uppercase fs-10">Dólar</span></td>
                                        <td><input type="number" min="0" class="form-control form-control-sm text-center input-cantidad-dinero fs-13 fw-semibold" value="0" oninput="calcularArqueoFisico()"></td>
                                        <td class="text-end fw-bold text-muted fs-13 label-subtotal-dinero">C$ 0.00</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- PIE DE TARJETA: TOTAL UNIFICADO EN NIO -->
                    <div class="p-3 bg-light border-top border-top-dashed d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fs-11 text-uppercase fw-semibold d-block">Total Efectivo Neto Contado (Unificado):</span>
                            <small class="text-muted fs-10 text-uppercase" id="info_conversion_usd">Incluye Dólares cambiados a C$ {{ number_format($tasaCambioUsdPredeterminada, 2, '.', '') }}</small>
                        </div>
                        <span class="fw-bold fs-15 text-primary" id="label_total_efectivo_conteo">C$ 0.00</span>
                    </div>
                </div>
            </div>

            <!-- COLUMNA DERECHA: BALANCE, MOVIMIENTOS Y ACCIONES -->
            <div class="col-xl-6">
                <div class="card shadow-sm mb-3">
                    <div class="card-header border-bottom-dashed bg-light-subtle py-3">
                        <h4 class="card-title mb-0 fs-13 text-uppercase fw-semibold text-primary">
                            <i class="ri-calculator-line align-middle me-1 fs-16"></i> Balance de Caja (Teórico del Sistema)
                        </h4>
                    </div>
                    <div class="card-body">
                        <!-- El texto explicativo de abajo ahora especifica "en EFECTIVO" -->
                        <div class="row text-center border-bottom border-bottom-dashed pb-3 mb-3 fs-12">
                            <div class="col-3 border-end border-end-dashed">
                                <span class="text-muted fs-10 text-uppercase d-block mb-1">Monto Apertura</span>
                                <h5 class="fw-semibold mb-0 text-dark fs-13" id="resumen_monto_apertura">C$ 0.00</h5>
                            </div>
                            <div class="col-3 border-end border-end-dashed">
                                <span class="text-muted fs-10 text-uppercase d-block mb-1">(+) Ingreso Ventas</span>
                                <h5 class="fw-semibold mb-0 text-success fs-13" id="resumen_ventas_efectivo">C$ 0.00</h5>
                            </div>
                            <div class="col-3 border-end border-end-dashed">
                                <span class="text-muted fs-10 text-uppercase d-block mb-1">(+) Entradas Extra</span>
                                <h5 class="fw-semibold mb-0 text-info fs-13" id="resumen_entradas_manuales">C$ 0.00</h5>
                            </div>
                            <div class="col-3">
                                <span class="text-muted fs-10 text-uppercase d-block mb-1">(-) Salidas / Compras</span>
                                <h5 class="fw-semibold mb-0 text-danger fs-13" id="resumen_salidas_totales">C$ 0.00</h5>
                            </div>
                        </div>

                        <div class="row text-center mb-3">
                            <div class="col-12">
                                <span class="text-muted fs-11 text-uppercase d-block mb-1 fw-semibold">Total Teórico Esperado en Efectivo</span>
                                <h4 class="fw-bold text-primary mb-0 fs-18" id="resumen_total_teorico">C$ 0.00</h4>
                                <small class="text-muted fs-10">(Apertura + Ventas Efectivo + Entradas) - Salidas Efectivo</small>
                            </div>
                        </div>

                        <div id="wrapper_resultado_arqueo" class="alert alert-light border p-3 rounded-3 text-center mb-0">
                            <span class="text-muted fs-11 text-uppercase d-block mb-1 fw-medium">Diferencia Final Calculada</span>
                            <h2 class="fw-bold mb-1 fs-24 text-muted" id="label_monto_diferencia">C$ 0.00</h2>
                            <span id="badge_resultado_diferencia" class="badge bg-light text-muted text-uppercase fs-11 px-3 py-1 mt-1">Caja Sin Cuadrar</span>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm mb-3" id="card_movimientos_caja" style="display: none;">
                    <div class="card-header border-bottom-dashed bg-light-subtle py-2 d-flex align-items-center">
                        <h4 class="card-title mb-0 flex-grow-1 fs-12 text-uppercase fw-semibold text-muted">
                            <i class="ri-exchange-funds-line align-middle me-1 fs-14"></i> Registrar Movimiento de Caja Manual
                        </h4>
                        <span class="badge bg-info-subtle text-info text-uppercase fs-9">Opcional</span>
                    </div>
                    <div class="card-body py-3">
                        <form id="form_movimiento_manual" onsubmit="event.preventDefault(); registrarMovimientoManual();">
                            <div class="row g-2">
                                <div class="col-sm-4">
                                    <select class="form-select form-select-sm" id="movimiento_tipo" required>
                                        <option value="INGRESO">(+) INGRESO (Más cambio)</option>
                                        <option value="EGRESO">(-) EGRESO (Gasto/Proveedor)</option>
                                    </select>
                                </div>
                                <div class="col-sm-3">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light">C$</span>
                                        <input type="number" step="0.01" min="0.01" class="form-control text-end fw-semibold" id="movimiento_monto" placeholder="0.00" required>
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control text-uppercase" id="movimiento_concepto" placeholder="CONCEPTO / MOTIVO" required>
                                        <button class="btn btn-primary text-uppercase fw-semibold" type="submit">
                                            <i class="ri-add-fill"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- SECCIÓN OPTIMIZADA: FLUJOS INFORMATIVOS (MÉTODOS BANCARIOS Y PROPIOS) -->
                <div class="card shadow-sm mb-3">
                    <div class="card-header border-bottom-dashed bg-light-subtle py-2">
                        <h4 class="card-title mb-0 fs-12 text-uppercase fw-semibold text-muted">
                            <i class="ri-git-repository-private-line align-middle me-1 fs-14"></i> Conciliación de Flujos Informativos (Fuera de Caja)
                        </h4>
                    </div>
                    <div class="card-body py-2 fs-12">
                        <!-- Bloque de Tarjetas / POS -->
                        <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom border-bottom-dashed">
                            <span class="text-muted"><i class="ri-visa-line align-middle me-1"></i> Ventas por Tarjetas / POS:</span>
                            <span class="fw-semibold text-success" id="total_pagos_tarjeta">C$ 0.00</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom border-bottom-dashed">
                            <span class="text-muted"><i class="ri-shopping-bag-3-line align-middle me-1"></i> Compras con Tarjeta Corporativa:</span>
                            <span class="fw-semibold text-danger" id="total_compras_tarjeta">C$ 0.00</span>
                        </div>

                        <!-- Bloque de Transferencias -->
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom border-bottom-dashed">
                            <span class="text-muted"><i class="ri-bank-line align-middle me-1"></i> Transferencias Recibidas (Ventas):</span>
                            <span class="fw-semibold text-dark" id="total_pagos_transferencia">C$ 0.00</span>
                        </div>

                        <!-- Bloque Nuevo: Fondos Propios -->
                        <div class="d-flex justify-content-between align-items-center mb-0">
                            <span class="text-muted fw-medium text-info"><i class="ri-wallet-3-line align-middle me-1"></i> Compras Financiadas (BOLSILLO):</span>
                            <span class="fw-bold text-info" id="total_compras_bolsillo">C$ 0.00</span>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="observaciones_cierre" class="form-label fs-11 text-uppercase fw-medium text-muted">Notas u Observaciones del Arqueo</label>
                            <textarea class="form-control text-uppercase" id="observaciones_cierre" rows="2"
                                      placeholder="Escriba aquí justificaciones de faltantes, sobrantes o novedades en el turno..."></textarea>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-sm btn-soft-danger px-3 text-uppercase fw-semibold"
                                    onclick="limpiarFormularioArqueo()">
                                <i class="ri-refresh-line align-middle me-1"></i> Limpiar Conteo
                            </button>
                            <button type="button" id="btn_previsualizar_cierre"
                                    class="btn btn-sm btn-soft-info px-3 text-uppercase fw-semibold disabled"
                                    onclick="previsualizarCierreCaja()">
                                <i class="ri-eye-line align-middle me-1"></i> Previsualizar Reporte
                            </button>
                            <button type="button" id="btn_procesar_cierre"
                                    class="btn btn-sm btn-success btn-label right shadow-sm px-4 text-uppercase fw-semibold disabled"
                                    onclick="procesarCierreCaja()">
                                <i class="ri-checkbox-circle-fill label-icon align-middle fs-16 ms-2"></i> Ejecutar Cierre de Caja
                            </button>
                            <button type="button" id="btn_fin_dia"
                                    class="btn btn-sm btn-primary px-3 text-uppercase fw-semibold shadow-sm ml-2"
                                    onclick="abrirModalFinDia()">
                                <i class="ri-printer-line align-middle me-1"></i> Fin de Día (Ventas)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- MODAL APERTURA -->
    <div class="modal fade" id="modalAperturaCaja" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary p-3">
                    <h5 class="modal-title text-white text-uppercase fs-13 fw-semibold"><i class="ri-key-2-line me-1 align-middle"></i> Apertura de Caja Diaria</h5>
                </div>
                <div class="modal-body p-4">
                    <form id="form_apertura_caja" onsubmit="event.preventDefault(); ejecutarAperturaCaja();">
                        <div class="mb-0">
                            <label for="monto_apertura_input" class="form-label fs-11 text-uppercase fw-semibold text-muted">Monto Inicial en Efectivo <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold">C$</span>
                                <input type="number" step="0.01" min="0" class="form-control fw-bold fs-14 text-end" id="monto_apertura_input" placeholder="0.00" required>
                            </div>
                            <small class="text-muted mt-1 d-block fs-11">Dinero base destinado para dar vuelto/cambio a los clientes.</small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer bg-light p-2 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-xs btn-light border text-uppercase" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="form_apertura_caja" class="btn btn-xs btn-primary text-uppercase fw-semibold">Confirmar Apertura</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL PREVISUALIZAR -->
    <div class="modal fade" id="modalPrevisualizarCierre" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark p-3">
                    <h5 class="modal-title text-white text-uppercase fs-13 fw-semibold">
                        <i class="ri-printer-line me-1 align-middle"></i> Previsualización de Cierre
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 bg-light style-scroll" style="max-height: 500px; overflow-y: auto;" id="contenedor_ticket_cierre">
                </div>
                <div class="modal-footer bg-light p-2 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-light border text-uppercase" data-bs-dismiss="modal">Cerrar Ventana</button>
                    <button type="button" class="btn btn-sm btn-primary text-uppercase fw-semibold" onclick="imprimirCierreDesdeModal()">
                        <i class="ri-printer-fill me-1 align-middle"></i> Imprimir Ticket
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL FIN DE DIA -->
    <div class="modal fade" id="modalFinDia" tabindex="-1" aria-labelledby="modalFinDiaLabel" aria-hidden="true">
        <div class="modal-dialog"> <div class="modal-content">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title" id="modalFinDiaLabel">Previsualización de Fin de Día.</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pb-0">

                    <div id="ticket_loader" class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Calculando...</span>
                        </div>
                        <p class="mt-2 mb-0 text-muted" style="font-size: 13px;">Procesando facturas...</p>
                    </div>

                    <div id="ticket_contenido" style="display: none;">
                    </div>

                </div>
                <div class="modal-footer border-top-0 pt-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success" id="btn_imprimir_ticket_fd" onclick="imprimirTicketFinDia()" disabled>
                        <i class="ri-printer-fill me-1"></i> Imprimir
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const urlObtenerEstadoCaja = "{{ route('arqueo.estado') }}";
            const urlGuardarApertura = "{{ route('arqueo.aperturar') }}";
            const urlGuardarCierre = "{{ route('arqueo.cerrar') }}";
            const urlGuardarMovimientoManual = "{{ route('arqueo.guardarMovimiento') }}";
            const urlTicketCierre = "{{ route('arqueo.ticketCierre') }}";
            const previsualizarFinDia = "{{ route('ventas.previsualizarFinDia')  }}";

        </script>
        <script src="{{ asset('js/custom/arqueo/arqueo.js') }}"></script>
    @endpush
</x-app-layout>
