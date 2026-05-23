<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Compras"
                  breadcrumb_action="Entradas de productos por compras"/>

    <section class="container-fluid">
        <div class="row">
            <!-- Columna Izquierda: Datos del Comprobante e Inserción -->
            <div class="col-xl-4">
                <!-- Bloque 1: Datos de Referencia de la Factura -->
                <div class="card mb-3">
                    <div class="card-header border-bottom-dashed">
                        <h4 class="card-title mb-0 fs-12 text-uppercase"><i
                                class="ri-file-text-line align-middle me-1"></i> Referencia del Comprobante</h4>
                    </div>
                    <div class="card-body">
                        <div class="mb-2">
                            <label for="codigo_factura_input" class="form-label fs-11 text-uppercase">N° Factura
                                Proveedor <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm text-uppercase"
                                   id="codigo_factura_input" placeholder="Ej: FAC-12345" data-valid="Código de Factura">
                        </div>
                        <div>
                            <label for="proveedor_input" class="form-label fs-11 text-uppercase">Proveedor (Nombre/Razón
                                Social)</label>
                            <input type="text" class="form-control form-control-sm text-uppercase" id="proveedor_input"
                                   placeholder="Ej: Distribuidora Local S.A.">
                        </div>
                    </div>
                </div>

                <!-- Bloque 2: Selector de productos -->
                <div class="card">
                    <div class="card-header align-items-center d-flex border-bottom-dashed">
                        <h4 class="card-title mb-0 flex-grow-1 fs-12 text-uppercase"><i
                                class="ri-add-box-line align-middle me-1"></i> Agregar Ítem</h4>
                    </div>
                    <div class="card-body">
                        <form id="form_agregar_item" onsubmit="event.preventDefault(); agregarProductoAlCarrito();">

                            <div class="mb-3">
                                <label for="id_producto_select" class="form-label fs-11 text-uppercase">Seleccionar
                                    Producto <span class="text-danger">*</span></label>
                                <select class="form-control" id="id_producto_select" data-valid="Producto"
                                        style="width: 100%;">
                                    <option value="">-- Busque por código o descripción --</option>
                                </select>
                            </div>

                            <!-- SECCIÓN DINÁMICA: Producto nuevo -->
                            <div id="contenedor_categoria_nueva"
                                 class="mb-3 d-none border p-3 bg-light-subtle rounded-2 border-dashed border-primary">
                                <span class="badge bg-primary-subtle text-primary text-uppercase mb-2 fs-9">¡Detectado como Producto Nuevo!</span>
                                <div class="mb-2">
                                    <label for="id_categoria_select" class="form-label fs-11 text-uppercase">Asignar
                                        Categoría <span class="text-danger">*</span></label>
                                    <select class="form-control" id="id_categoria_select" style="width: 100%;">
                                        <option value="">-- Seleccione una categoría --</option>
                                        @foreach($categorias as $cat)
                                            <option
                                                value="{{ $cat->id_categoria }}">{{ $cat->nombre_categoria }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="id_unidad_medida_select" class="form-label fs-11 text-uppercase">Asignar
                                        Unidad de medida <span class="text-danger">*</span></label>
                                    <select class="form-control" id="id_unidad_medida_select" style="width: 100%;">
                                        <option value="">-- Seleccione una um --</option>
                                        @foreach($unidades as $un)
                                            <option value="{{ $un->id_unidad }}">{{ $un->descripcion }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <!-- Input de Cantidad -->
                                <div class="col-6 mb-3">
                                    <label for="cantidad_input" class="form-label fs-11 text-uppercase">Cantidad <span
                                            class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" id="cantidad_input"
                                           placeholder="0.00" data-valid="Cantidad">
                                </div>
                                <!-- Input de Costo Unitario -->
                                <div class="col-6 mb-3">
                                    <label for="costo_input" class="form-label fs-11 text-uppercase">Costo U. <span
                                            class="text-danger">*</span></label>
                                    <input type="number" step="0.01" class="form-control" id="costo_input"
                                           placeholder="0.00" data-valid="Costo Unitario">
                                </div>
                            </div>

                            <button type="submit"
                                    class="btn btn-soft-secondary btn-sm w-100 fw-semibold text-uppercase mt-2">
                                <i class="ri-arrow-right-line me-1 align-middle"></i> Insertar en Tabla
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Columna Derecha: Detalle de la compra -->
            <div class="col-xl-8">
                <div class="card card-height-100">
                    <div class="card-header align-items-center d-flex border-bottom-dashed">
                        <h4 class="card-title mb-0 flex-grow-1 fs-12 text-uppercase"><i
                                class="ri-file-list-3-line align-middle me-1"></i> Cuerpo del Comprobante</h4>
                        <div class="flex-shrink-0">
                            <span class="badge bg-warning-subtle text-warning text-uppercase px-2 py-1 fs-10">Borrador en Proceso</span>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive style-scroll" style="max-height: 410px; min-height: 410px;">
                            <table class="table table-centered align-middle table-nowrap mb-0"
                                   id="tabla_detalle_compra">
                                <thead class="table-light fs-11 text-uppercase text-muted">
                                <tr>
                                    <th scope="col" style="width: 10%;">Código</th>
                                    <th scope="col" style="width: 35%;">Descripción</th>
                                    <th scope="col" style="width: 15%;">Categoría</th>
                                    <th scope="col" class="text-end" style="width: 12%;">Cantidad</th>
                                    <th scope="col" class="text-end" style="width: 12%;">Costo U.</th>
                                    <th scope="col" class="text-end" style="width: 12%;">Subtotal</th>
                                    <th scope="col" class="text-center" style="width: 4%;">Acción</th>
                                </tr>
                                </thead>
                                <tbody id="tbody_items_compra">
                                <tr id="tr_placeholder_vacio">
                                    <td colspan="7" class="text-center text-muted py-5">
                                        <i class="ri-shopping-cart-2-line d-block fs-24 mb-1"></i> No hay productos
                                        cargados
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Panel de Totales Automatizado -->
                        <div
                            class="p-3 bg-light border-top border-top-dashed d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-12 text-uppercase">Total de Ítems:</span>
                                <span class="fw-bold fs-13 ms-1" id="span_conteo_items">0</span>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <div>
                                    <span class="text-muted fs-11 text-uppercase d-block text-end">Importe Total Calculado</span>
                                    <div class="input-group input-group-sm" style="width: 160px;">
                                        <span class="input-group-text bg-dark text-white fw-bold">$</span>
                                        <!-- readonly para que el usuario no lo manipule; se calcula solo -->
                                        <input type="number" step="0.01"
                                               class="form-control fw-bold text-end fs-13 bg-white"
                                               id="total_compra_final" value="0.00" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-transparent border-top d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-sm btn-light border px-3 text-uppercase fw-medium"
                                onclick="limpiarMóduloCompra()">Limpiar Todo
                        </button>
                        <button type="button" class="btn btn-sm btn-primary shadow-sm px-4 text-uppercase fw-semibold"
                                onclick="guardarCompraSistema()">
                            <i class="ri-save-3-fill align-middle me-1"></i> Procesar Entrada
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const obtenerProductosSelect2 = "{{ route('productos.obtenerProductosSelect2') }}";
        </script>
        <script src="{{ asset('js/custom/compra/index.js') }}"></script>
    @endpush
</x-app-layout>
