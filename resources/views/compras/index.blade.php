<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Compras"
                  breadcrumb_action="Entradas de productos por compras"/>

    <section class="container-fluid">
        <div class="row">
            <div class="col-xl-4">
                <div class="card mb-3 shadow-sm">
                    <div class="card-header border-bottom-dashed d-flex align-items-center bg-light-subtle py-3">
                        <h4 class="card-title mb-0 flex-grow-1 fs-13 text-uppercase fw-semibold text-primary">
                            <i class="ri-file-text-line align-middle me-1 fs-16"></i> Referencia del Comprobante
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="codigo_factura_input" class="form-label fs-11 text-uppercase fw-medium text-muted">N° Factura Proveedor <span class="text-danger">*</span></label>
                            <div class="form-icon">
                                <input type="text" class="form-control form-control-sm text-uppercase form-control-icon"
                                       id="codigo_factura_input" placeholder="Ej: FAC-12345" data-valid="Código de Factura">
                                <i class="ri-barcode-box-fill"></i>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="proveedor_input" class="form-label fs-11 text-uppercase fw-medium text-muted">Proveedor (Nombre/Razón Social)</label>
                            <div class="form-icon">
                                <input type="text" class="form-control form-control-sm text-uppercase form-control-icon" id="proveedor_input"
                                       placeholder="Ej: Distribuidora Local S.A.">
                                <i class="ri-user-shared-line"></i>
                            </div>
                        </div>

                        <div class="mb-3 px-1">
                            <label class="form-label text-muted fs-11 text-uppercase fw-bold mb-1.5">Método de Pago</label>
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="form-check card-radio p-0">
                                        <input id="pago_efectivo" name="metodo_pago" type="radio" value="EFECTIVO" class="form-check-input" checked>
                                        <label class="form-check-label d-flex align-items-center p-2 border rounded-2" for="pago_efectivo" style="cursor: pointer;">
                                            <i class="ri-money-dollar-circle-line text-success fs-16 me-1"></i>
                                            <span class="fs-11 fw-medium">Efectivo (Caja)</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-check card-radio p-0">
                                        <input id="pago_tarjeta" name="metodo_pago" type="radio" value="TARJETA" class="form-check-input">
                                        <label class="form-check-label d-flex align-items-center p-2 border rounded-2" for="pago_tarjeta" style="cursor: pointer;">
                                            <i class="ri-bank-card-line text-info fs-16 me-1"></i>
                                            <span class="fs-11 fw-medium">Tarjeta</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-check card-radio p-0">
                                        <input id="pago_bolsillo" name="metodo_pago" type="radio" value="BOLSILLO" class="form-check-input">
                                        <label class="form-check-label d-flex align-items-center p-2 border rounded-2" for="pago_bolsillo" style="cursor: pointer;">
                                            <i class="ri-wallet-3-line text-warning fs-16 me-1"></i>
                                            <span class="fs-11 fw-medium">Fondos Propios</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header border-bottom-dashed d-flex align-items-center bg-light-subtle py-3">
                        <h4 class="card-title mb-0 flex-grow-1 fs-13 text-uppercase fw-semibold text-primary">
                            <i class="ri-add-box-line align-middle me-1 fs-16"></i> Agregar Ítem
                        </h4>
                    </div>
                    <div class="card-body">
                        <form id="form_agregar_item" onsubmit="event.preventDefault(); agregarProductoAlCarrito();">

                            <div class="mb-3">
                                <label for="id_producto_select" class="form-label fs-11 text-uppercase fw-medium text-muted">Seleccionar Producto <span class="text-danger">*</span></label>
                                <select class="form-control" id="id_producto_select" data-valid="Producto"
                                        style="width: 100%;">
                                    <option value="">-- Busque por código o descripción --</option>
                                </select>
                            </div>

                            <div id="contenedor_categoria_nueva"
                                 class="mb-3 d-none alert alert-success alert-dismissible alert-solid label-arrow fade show border border-dashed border-success p-3 rounded-2">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="ri-star-line label-icon align-middle fs-16 me-2"></i>
                                    <span class="fw-bold text-uppercase fs-10">¡Detectado como Producto Nuevo!</span>
                                </div>

                                <div class="mb-2">
                                    <label for="codigo_barra_nuevo_input" class="form-label fs-11 text-uppercase text-success">Código de Barras (Opcional)</label>
                                    <div class="form-icon">
                                        <input type="text" class="form-control form-control-sm text-uppercase text-dark form-control-icon bg-white"
                                               id="codigo_barra_nuevo_input" placeholder="Escanee o digite el código">
                                        <i class="ri-barcode-line text-success"></i>
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <label for="id_categoria_select" class="form-label fs-11 text-uppercase text-success">Asignar Categoría <span class="text-danger">*</span></label>
                                    <select class="form-control text-dark" id="id_categoria_select" style="width: 100%;">
                                        <option value="">-- Seleccione una categoría --</option>
                                        @foreach($categorias as $cat)
                                            <option value="{{ $cat->id_categoria }}">{{ $cat->nombre_categoria }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="id_unidad_medida_select" class="form-label fs-11 text-uppercase text-success">Asignar Unidad de medida <span class="text-danger">*</span></label>
                                    <select class="form-control text-dark" id="id_unidad_medida_select" style="width: 100%;">
                                        <option value="">-- Seleccione una um --</option>
                                        @foreach($unidades as $un)
                                            <option value="{{ $un->id_unidad }}">{{ $un->descripcion }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label for="cantidad_input" class="form-label fs-11 text-uppercase fw-medium text-muted">Cantidad <span class="text-danger">*</span></label>
                                    <div class="form-icon">
                                        <input type="number" step="0.01" class="form-control form-control-icon" id="cantidad_input"
                                               placeholder="0.00" data-valid="Cantidad">
                                        <i class="ri-add-line text-muted"></i>
                                    </div>
                                </div>
                                <div class="col-6 mb-3">
                                    <label for="costo_input" class="form-label fs-11 text-uppercase fw-medium text-muted">Costo U. <span class="text-danger">*</span></label>
                                    <div class="form-icon">
                                        <input type="number" step="0.01" class="form-control form-control-icon" id="costo_input"
                                               placeholder="0.00" data-valid="Costo Unitario">
                                        <i class="ri-money-dollar-circle-line text-muted"></i>
                                    </div>
                                </div>
                            </div>

                            <button type="submit"
                                    class="btn btn-primary btn-sm w-100 fw-semibold text-uppercase mt-2 shadow-sm">
                                <i class="ri-arrow-right-line me-1 align-middle"></i> Insertar en Tabla
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-xl-8">
                <div class="card card-height-100 shadow-sm">
                    <div class="card-header align-items-center d-flex border-bottom-dashed bg-light-subtle py-3">
                        <h4 class="card-title mb-0 flex-grow-1 fs-13 text-uppercase fw-semibold text-primary">
                            <i class="ri-file-list-3-line align-middle me-1 fs-16"></i> Cuerpo del Comprobante
                        </h4>
                        <div class="flex-shrink-0">
                            <span class="badge bg-warning-subtle text-warning badge-border text-uppercase px-2 py-1 fs-10">Borrador en Proceso</span>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive style-scroll" style="max-height: 410px; min-height: 410px;">
                            <table class="table table-striped table-centered align-middle table-nowrap mb-0"
                                   id="tabla_detalle_compra">
                                <thead class="table-light fs-11 text-uppercase text-muted">
                                <tr>
                                    <th scope="col" style="width: 12%;">Código</th>
                                    <th scope="col" style="width: 33%;">Descripción</th>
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
                                        <div class="avatar-md mx-auto mb-3">
                                            <div class="avatar-title bg-light text-muted display-6 rounded-circle">
                                                <i class="ri-shopping-cart-2-line"></i>
                                            </div>
                                        </div>
                                        <span class="fw-medium">No hay productos cargados en esta compra</span>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3 bg-light border-top border-top-dashed d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-12 text-uppercase fw-medium">Total de Ítems:</span>
                                <span class="badge bg-success fs-12 ms-1" id="span_conteo_items">0</span>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <div>
                                    <span class="text-muted fs-11 text-uppercase d-block text-end fw-medium mb-1">Importe Total Calculado</span>
                                    <div class="input-group input-group-sm" style="width: 170px;">
                                        <span class="input-group-text bg-primary text-white fw-semibold border-primary">$</span>
                                        <input type="number" step="0.01"
                                               class="form-control fw-bold text-end fs-14 bg-dark-subtle border-primary text-primary"
                                               id="total_compra_final" value="0.00" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-transparent border-top d-flex justify-content-end gap-2 py-3">
                        <button type="button" class="btn btn-sm btn-soft-danger px-3 text-uppercase fw-semibold"
                                onclick="limpiarMóduloCompra()">
                            <i class="ri-delete-bin-line align-middle me-1"></i> Limpiar Todo
                        </button>
                        <button type="button" class="btn btn-sm btn-success btn-label right shadow-sm px-4 text-uppercase fw-semibold"
                                onclick="guardarCompraSistema()">
                            <i class="ri-save-3-fill label-icon align-middle fs-16 ms-2"></i> Procesar Entrada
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
            const guardarCompra = "{{ route('compras.guardarCompra') }}";
        </script>
        <script src="{{ asset('js/custom/compra/index.js') }}"></script>
    @endpush
</x-app-layout>
