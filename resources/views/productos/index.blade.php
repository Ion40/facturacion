<x-app-layout>
    <x-page-title title="Catálogo de Productos" breadcrumb="Inventario"
                  breadcrumb_action="Productos"/>

    <style>
        /* Estilo exclusivo para los selectores del modal Registrar Producto. */
        #NewProductoModal .producto-select-field .form-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            letter-spacing: .01em;
        }

        #NewProductoModal .producto-select-label-content {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
        }

        #NewProductoModal .producto-select-label-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.65rem;
            height: 1.65rem;
            border-radius: .45rem;
            font-size: .9rem;
        }

        #NewProductoModal .producto-select-control {
            position: relative;
        }

        #NewProductoModal .producto-select-control .select2-container {
            width: 100% !important;
        }

        #NewProductoModal .producto-select-control .select2-selection--single {
            display: flex;
            align-items: center;
            width: 100%;
            height: 44px;
            padding: 0 42px 0 14px;
            border: 1px solid var(--vz-input-border-custom, #dbe0f0);
            border-radius: .5rem;
            background: #fff;
            box-shadow: 0 1px 2px rgba(56, 65, 74, .06);
            transition: border-color .2s ease, box-shadow .2s ease, background-color .2s ease;
        }

        #NewProductoModal .producto-select-control .select2-selection--single:hover {
            border-color: rgba(64, 81, 137, .45);
            background-color: #fcfcff;
        }

        #NewProductoModal .producto-select-control .select2-container--open .select2-selection--single,
        #NewProductoModal .producto-select-control .select2-selection--single:focus {
            border-color: var(--vz-primary, #405189);
            box-shadow: 0 0 0 .2rem rgba(64, 81, 137, .12);
            outline: 0;
        }

        #NewProductoModal .producto-select-control .select2-selection__rendered {
            width: 100%;
            padding: 0 !important;
            overflow: hidden;
            color: var(--vz-body-color, #212529);
            font-size: .8125rem;
            line-height: 1.5 !important;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        #NewProductoModal .producto-select-control .select2-selection__placeholder {
            color: #98a1b2;
        }

        #NewProductoModal .producto-select-control .select2-selection__arrow {
            top: 0 !important;
            right: 0 !important;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 42px !important;
            height: 100% !important;
        }

        #NewProductoModal .producto-select-control .select2-selection__arrow b {
            position: static;
            margin-top: 4px;
            border-width: 5px 5px 0;
            border-color: #7b8497 transparent transparent;
        }

        #NewProductoModal .producto-select-control .select2-container--open .select2-selection__arrow b {
            margin-top: -4px;
            border-width: 0 5px 5px;
            border-color: transparent transparent var(--vz-primary, #405189);
        }

        #NewProductoModal .select2-dropdown {
            margin-top: .25rem;
            overflow: hidden;
            border: 1px solid #dbe0f0;
            border-radius: .5rem;
            box-shadow: 0 .5rem 1.25rem rgba(30, 32, 37, .14);
        }

        #NewProductoModal .select2-search--dropdown {
            padding: .6rem;
            border-bottom: 1px solid #eef0f6;
        }

        #NewProductoModal .select2-search--dropdown .select2-search__field {
            min-height: 36px;
            padding: .45rem .7rem;
            border: 1px solid #dbe0f0;
            border-radius: .4rem;
        }

        #NewProductoModal .select2-results__option {
            padding: .55rem .75rem;
            font-size: .8125rem;
        }

        #NewProductoModal .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background: var(--vz-primary, #405189);
        }

        #NewProductoModal .select2-container--default .select2-results__option[aria-selected=true] {
            background: #eef1fb;
            color: var(--vz-primary, #405189);
            font-weight: 600;
        }

        #NewProductoModal .producto-select-control .select2-selection.is-invalid {
            border-color: var(--vz-danger, #f06548);
        }

        @media (max-width: 575.98px) {
            #NewProductoModal .producto-select-control .select2-selection--single {
                height: 42px;
            }
        }
    </style>

    <section>
        <div class="col-12 col-xxl-12">
            <!-- Alerta Informativa Estilo Velzon -->
            <div class="alert alert-info alert-dismissible alert-additional fade show mb-4 border-0 shadow-sm"
                 role="alert">
                <div class="alert-body">
                    <div class="d-flex">
                        <div class="flex-shrink-0 me-3">
                            <div
                                class="avatar-sm bg-info-subtle text-info rounded-circle d-flex align-items-center justify-content-center">
                                <i class="ri-store-2-line fs-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 align-self-center">
                            <h5 class="alert-heading fw-bold mb-1 text-info text-uppercase fs-12">Administración del
                                Catálogo</h5>
                            <p class="mb-0 fs-13 text-muted">Desde aquí puedes registrar tus productos, actualizar sus
                                costos base en Córdoba (C$) y monitorear las existencias disponibles para la venta de
                                manera segmentada.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Principal -->
            <div class="card shadow-sm border-0">
                <header class="card-header border-bottom px-4 py-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div>
                            <h1 id="main-heading" class="h4 mb-1 fw-bold text-primary d-flex align-items-center">
                                <i class="ri-shopping-basket-2-fill me-2 align-middle text-primary-gradient"></i>
                                Listado de Productos
                            </h1>
                            <p class="text-muted mb-0 fs-13">Monitoree costos, controle existencias por unidades de
                                medida y clasifique sus productos.</p>
                        </div>
                        <div class="flex-shrink-0">
                            <!-- Botón con Label Estilo Velzon -->
                            <button type="button" id="btnNewProducto"
                                    class="btn btn-primary btn-label waves-effect waves-light shadow-none">
                                <i class="ri-add-box-fill label-icon align-middle fs-16 me-2"></i> Registrar Nuevo
                                Producto
                            </button>
                        </div>
                    </div>
                </header>

                <div class="card-body p-4 bg-light-subtle">
                    <!-- TABS DINÁMICAS ESTILO VELZON (Nav Pills con Bordes) -->
                    @php
                        $badgeColors = ['primary', 'success', 'warning', 'danger', 'info', 'secondary', 'dark'];
                    @endphp

                    <div class="row mb-4">
                        <div class="col-12">
                            <ul class="nav nav-pills nav-customs gap-2 pb-2 flex-nowrap overflow-x-auto scrollbar-hidden"
                                role="tablist" style="-webkit-overflow-scrolling: touch;">
                                <li class="nav-item flex-shrink-0" role="presentation">
                                    <a href="#tab-categoria"
                                       class="nav-link active fw-semibold fs-13 py-2 px-4 tab-filtro-categoria"
                                       data-categoria-id="todos"
                                       data-bs-toggle="tab"
                                       type="button"
                                       role="tab">
                                        <i class="ri-grid-fill align-middle me-1"></i> Todos los Productos
                                    </a>
                                </li>
                                @foreach($categorias as $cat)
                                    @php
                                        // Asigna un color secuencial de la paleta basándose en el índice
                                        $color = $badgeColors[$loop->index % count($badgeColors)];
                                    @endphp

                                    <li class="nav-item flex-shrink-0" role="presentation">
                                        <a href="#tab-categoria"
                                           class="nav-link fw-semibold fs-13 py-2 px-4 tab-filtro-categoria"
                                           data-categoria-id="{{ $cat->id_categoria }}"
                                           data-bs-toggle="tab"
                                           type="button"
                                           role="tab">
                                           <span
                                               class="badge bg-{{ $color }}-subtle text-{{ $color }} me-2 fs-10 text-uppercase fw-bold px-2 py-1">
                                                {{ $cat->siglas ?? 'GEN' }}
                                            </span>
                                            {{ $cat->nombre_categoria }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <div class="tab-content">
                        <div class="tab-pane active show" role="tabpanel" id="tab-categoria">
                            <!-- Contenedor Único de la Tabla para Alto Rendimiento -->
                            <div class="table-responsive p-3 bg-white rounded border shadow-sm">
                                <table class="table table-hover table-striped table-nowrap align-middle mb-0"
                                       id="tblProductos">
                                    <thead class="table-light text-muted">
                                    <tr>
                                        <th scope="col">Código</th>
                                        <th scope="col">Descripción del Producto</th>
                                        <th scope="col">Categoría</th>
                                        <th scope="col" class="text-end">Costo Actual</th>
                                        <th scope="col" class="text-end">Existencia Actual</th>
                                        <th scope="col">Unidad Medida</th>
                                        <th scope="col" class="text-center">Estado</th>
                                        <th scope="col" class="text-center">Opciones</th>
                                    </tr>
                                    </thead>
                                    <tbody class="list form-check-all">
                                    <!-- Renderizado dinámico vía JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal Optimizado con Clases Estéticas de Velzon -->
    <x-modal id="NewProductoModal" title="Registrar Producto" size="lg">
        <div class="row">
            <div class="col-12">
                <form id="formProducto" class="row g-3 needs-validation" novalidate>
                    <input type="hidden" name="id_producto" id="id_producto">

                    <div class="col-12">
                        <h6 class="text-primary text-uppercase fw-bold fs-11 mb-2 border-bottom pb-2 d-flex align-items-center">
                            <i class="ri-file-text-line align-middle me-1 fs-14"></i> Información Básica
                        </h6>
                    </div>

                    <!-- Código Interno del Sistema -->
                    <div class="col-md-4">
                        <div class="mb-1">
                            <label for="codigo" class="form-label fw-semibold text-dark fs-12 mb-1">Código Interno <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i
                                        class="ri-key-line"></i></span>
                                <input type="text" readonly
                                       class="form-control bg-light border-start-0 fw-bold text-primary validate"
                                       id="codigo" name="codigo" placeholder="Autogenerado..." required>
                            </div>
                        </div>
                    </div>

                    <!-- NUEVO: Código de Barras Comercial (Opcional) -->
                    <div class="col-md-4">
                        <div class="mb-1">
                            <label for="codigo_barras" class="form-label fw-semibold text-dark fs-12 mb-1">Código de Barras</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i
                                        class="ri-barcode-line"></i></span>
                                <input type="text"
                                       class="form-control border-start-0 fw-bold text-dark"
                                       id="codigo_barras" name="codigo_barras" placeholder="Escanee o digite aquí...">
                            </div>
                        </div>
                    </div>

                    <!-- Descripción o Nombre (Cambió a col-md-4 para cerrar perfectamente la fila de 12 columnas) -->
                    <div class="col-md-4">
                        <div class="mb-1">
                            <label for="descripcion" class="form-label fw-semibold text-dark fs-12 mb-1">Descripción o Nombre <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i
                                        class="ri-edit-box-line"></i></span>
                                <input type="text" class="form-control border-start-0 validate" id="descripcion"
                                       name="descripcion" placeholder="Ej: Queso crema, Lomo..."
                                       required>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-1 producto-select-field">
                            <label for="id_categoria" class="form-label fw-semibold text-dark fs-12 mb-1">
                                <span class="producto-select-label-content">
                                    <span class="producto-select-label-icon bg-primary-subtle text-primary">
                                        <i class="ri-folder-open-line"></i>
                                    </span>
                                    <span>Categoría del Alimento</span>
                                </span>
                                <span class="text-danger">*</span>
                            </label>
                            <div class="producto-select-control">
                                <select class="form-select fw-medium validate" id="id_categoria" name="id_categoria" required>
                                    <option value="" disabled selected>Seleccione una categoría...</option>
                                    @foreach($categorias as $cat)
                                        <option value="{{ $cat->id_categoria }}">{{ $cat->nombre_categoria }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-1 producto-select-field">
                            <label for="id_unidad" class="form-label fw-semibold text-dark fs-12 mb-1">
                                <span class="producto-select-label-content">
                                    <span class="producto-select-label-icon bg-info-subtle text-info">
                                        <i class="ri-scales-3-line"></i>
                                    </span>
                                    <span>Unidad de Medida</span>
                                </span>
                                <span class="text-danger">*</span>
                            </label>
                            <div class="producto-select-control">
                                <select class="form-select fw-medium validate" id="id_unidad" name="id_unidad" required>
                                    <option value="" disabled selected>Seleccione unidad...</option>
                                    @foreach($unidades as $un)
                                        <option value="{{ $un->id_unidad }}">{{ $un->descripcion }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 mt-4">
                        <h6 class="text-primary text-uppercase fw-bold fs-11 mb-2 border-bottom pb-2 d-flex align-items-center">
                            <i class="ri-money-dollar-circle-line align-middle me-1 fs-14"></i> Costos y Almacén
                        </h6>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-1">
                            <label for="costo_actual" class="form-label fw-semibold text-dark fs-12 mb-1">Costo Actual
                                (C$) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-lg">
                                <span
                                    class="input-group-text bg-primary-subtle text-primary border-end-0 fw-bold fs-14">C$</span>
                                <input type="number" step="0.01" min="0"
                                       class="form-control border-start-0 fw-bold text-end text-primary validate"
                                       id="costo_actual" name="costo_actual" placeholder="0.00" required>
                            </div>
                            <span class="text-muted fs-11 mt-1 d-block"><i class="ri-information-line"></i> Costo base neto sin márgenes de ganancia.</span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-1">
                            <label for="stock_actual" class="form-label fw-semibold text-dark fs-12 mb-1">Inventario
                                Inicial (Cantidad) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-warning-subtle text-warning border-end-0"><i
                                        class="ri-numbers-line fs-16"></i></span>
                                <input type="number" step="0.01" min="0"
                                       class="form-control border-start-0 fw-bold text-warning validate"
                                       id="stock_actual" name="stock_actual" placeholder="0.00" required>
                            </div>
                            <span class="text-muted fs-11 mt-1 d-block"><i class="ri-information-line"></i> Cantidad física real disponible en bodega.</span>
                        </div>
                    </div>

                </form>
            </div>
        </div>

        <x-slot name="footer">
            <div class="d-flex justify-content-between align-items-center w-100">
                <div class="text-muted small fs-12">
                    Campos con <span class="text-danger">*</span> son obligatorios
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light fw-medium fs-13" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary btn-label waves-effect waves-light fs-13"
                            id="btnGuardarProducto">
                        <i style="pointer-events: none;" class="ri-save-3-line label-icon align-middle fs-16 me-2"></i>
                        Guardar Producto
                    </button>
                </div>
            </div>
        </x-slot>
    </x-modal>

    <!-- Modal Kárdex de Movimientos -->
    <x-modal id="KardexMovimientosModal" title="Historial de Movimientos (Kárdex)" size="xl">
        <div class="row">
            <div class="col-12">
                <!-- Mini Dashboard del Producto (Kárdex UI) -->
                <div class="row g-3 mb-4 pb-3 border-bottom border-dashed border-light">

                    <!-- Card: Código de Producto -->
                    <div class="col-xl-3 col-md-4">
                        <div class="card card-animate border-0 bg-light-subtle shadow-sm h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1 overflow-hidden">
                                        <p class="text-uppercase fw-semibold text-muted text-truncate fs-11 mb-2">
                                            Identificador</p>
                                        <h5 class="fw-bold text-primary fs-14 mb-0 text-truncate"
                                            id="kardex_prod_codigo">-</h5>
                                    </div>
                                    <div class="flex-shrink-0 ms-2">
                                        <div class="avatar-sm">
                            <span class="avatar-title bg-primary-subtle text-primary rounded-circle fs-18">
                                <i class="ri-barcode-box-line"></i>
                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card: Descripción / Nombre -->
                    <div class="col-xl-6 col-md-5">
                        <div class="card card-animate border-0 bg-light-subtle shadow-sm h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1 overflow-hidden">
                                        <p class="text-uppercase fw-semibold text-muted text-truncate fs-11 mb-2">
                                            Producto Seleccionado</p>
                                        <h5 class="fw-semibold text-dark fs-14 mb-0 text-truncate"
                                            id="kardex_prod_desc">-</h5>
                                    </div>
                                    <div class="flex-shrink-0 ms-2">
                                        <div class="avatar-sm">
                            <span class="avatar-title bg-info-subtle text-info rounded-circle fs-18">
                                <i class="ri-shopping-bag-3-line"></i>
                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card: Stock Físico Actual -->
                    <div class="col-xl-3 col-md-3">
                        <div class="card card-animate border-0 bg-success-subtle shadow-sm h-100 mb-0"
                             id="kardex_card_stock">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1 overflow-hidden">
                                        <p class="text-uppercase fw-bold text-success text-truncate fs-11 mb-2">
                                            Existencias Actuales</p>
                                        <h4 class="fw-bold text-success fs-20 mb-0" id="kardex_prod_stock">0.00</h4>
                                    </div>
                                    <div class="flex-shrink-0 ms-2">
                                        <div class="avatar-sm">
                                            <span class="avatar-title bg-success text-white rounded-circle fs-18 shadow">
                                                <i class="ri-database-2-line"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Tabla de Movimientos Modificada -->
                <div class="table-responsive">
                    <table id="tblKardexMovimientos"
                           class="table table-bordered dt-responsive nowrap table-striped align-middle"
                           style="width:100%">
                        <thead class="table-light">
                        <tr>
                            <th class="text-center">Fecha / Hora</th>
                            <th>Tipo Operación</th>
                            <th>Documento / Ref.</th>
                            <th class="text-end text-success">Entradas (+)</th>
                            <th class="text-end text-danger">Salidas (-)</th>
                            <th class="text-end">Costo Unit.</th>
                            <th class="text-end bg-primary-subtle text-primary">Existencia</th>
                            <th>Usuario</th>
                        </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

        <x-slot name="footer">
            <div class="d-flex justify-content-end w-100">
                <button type="button" class="btn btn-light fw-medium fs-13" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </x-slot>
    </x-modal>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const obtenerProductos = "{{ route('productos.obtenerProductos') }}";
            const previsualizarCodigo = "{{ route('productos.previsualizarCodigo') }}";
            const saveOrUpdateProd = "{{ route('productos.guardarProducto') }}";
            const cambiarEstado = "{{ route('productos.cambiarEstado') }}";
            const obtenerKardex = "{{ route('productos.obtenerKardex') }}";
        </script>
        <script src="{{ asset('js/custom/productos/index.js') }}"></script>
    @endpush
</x-app-layout>
