<x-app-layout>
    <x-page-title title="Catálogo de Productos" breadcrumb="Inventario"
                  breadcrumb_action="Productos"/>

    <section>
        <div class="col-12 col-xxl-12">
            <div class="alert alert-info alert-dismissible alert-additional fade show mb-4" role="alert">
                <div class="alert-body">
                    <div class="d-flex">
                        <div class="flex-shrink-0 me-3">
                            <i class="ri-store-2-line fs-22 align-middle text-info"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h5 class="alert-heading fw-bold mb-1 text-info text-uppercase fs-13">Administración del Catálogo</h5>
                            <p class="mb-0 fs-13 text-dark">Desde aquí puedes registrar tus productos (Lácteos, Carnes, Pollo), actualizar sus costos base en Córdoba (C$) y monitorear las existencias disponibles para la venta.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <header class="card-header border-bottom px-4 py-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 id="main-heading" class="h4 mb-1 fw-bold text-primary">
                                <i class="ri-shopping-basket-2-fill me-2 align-middle"></i> Listado de Productos
                            </h1>
                            <p class="text-muted mb-0 fs-13">Monitoree costos, controle existencias por unidades de medida y clasifique sus productos.</p>
                        </div>
                        <div class="flex-shrink-0">
                            <button type="button" id="btnNewProducto" class="btn btn-soft-primary shadow-none fw-medium fs-13 px-3 py-2">
                                <i class="ri-add-box-fill align-middle fs-15 me-1"></i> Registrar Nuevo Producto
                            </button>
                        </div>
                    </div>
                </header>

                <div class="card-body px-4 bg-light-subtle">
                    <div class="table-responsive p-3 bg-white rounded border shadow-sm">
                        <table class="table table-nowrap align-middle" id="tblProductos">
                            <thead class="table-light text-muted">
                            <tr>
                                <th scope="col">Código</th>
                                <th scope="col">Descripción del Producto</th>
                                <th scope="col">Categoría</th>
                                <th scope="col" class="text-end">Costo Base</th>
                                <th scope="col" class="text-center">Stock Actual</th>
                                <th scope="col" class="text-center">Unidad</th>
                                <th scope="col" class="text-center">Estado</th>
                                <th scope="col" class="text-center">Opciones</th>
                            </tr>
                            </thead>
                            <tbody class="list form-check-all">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <x-modal id="NewProductoModal" title="Registrar Producto" size="lg">
        <div class="row">
            <div class="col-12">
                <form id="formProducto" class="row g-3">
                    <input type="hidden" name="id_producto" id="id_producto">

                    <div class="col-12">
                        <h6 class="text-primary text-uppercase fw-bold fs-12 mb-2 border-bottom pb-1">
                            <i class="ri-file-text-line align-middle me-1"></i> Información Básica
                        </h6>
                    </div>

                    <div class="col-md-4">
                        <div class="mb-2">
                            <label for="codigo" class="form-label fw-bold text-dark fs-13 mb-1">Código de Barra / Único <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="ri-barcode-line"></i></span>
                                <input type="text" readonly class="form-control validate" id="codigo" name="codigo" placeholder="Ej: PROD-001" required>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <div class="mb-2">
                            <label for="descripcion" class="form-label fw-bold text-dark fs-13 mb-1">Descripción o Nombre <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="ri-edit-box-line"></i></span>
                                <input type="text" class="form-control validate" id="descripcion" name="descripcion" placeholder="Ej: Queso de crema premium, Lomo de cerdo..." required>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-2">
                            <label for="id_categoria" class="form-label fw-bold text-dark fs-13 mb-1">Categoría del Alimento <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="ri-folder-open-line"></i></span>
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
                        <div class="mb-2">
                            <label for="id_unidad" class="form-label fw-bold text-dark fs-13 mb-1">Unidad de Medida <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="ri-scales-3-line"></i></span>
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
                        <h6 class="text-primary text-uppercase fw-bold fs-12 mb-2 border-bottom pb-1">
                            <i class="ri-money-dollar-circle-line align-middle me-1"></i> Costos y Almacén
                        </h6>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-2">
                            <label for="costo_actual" class="form-label fw-bold text-dark fs-13 mb-1">Costo Actual (C$) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-primary-subtle text-primary fw-bold border-end-0">C$</span>
                                <input type="number" step="0.01" min="0" class="form-control border-start-0 fw-semibold fs-15 text-end validate" id="costo_actual" name="costo_actual" placeholder="0.00" required>
                            </div>
                            <span class="text-muted fs-12">Costo base sin ganancias, servirá para calcular tus listas de precios.</span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-2">
                            <label for="stock_actual" class="form-label fw-bold text-dark fs-13 mb-1">Inventario Inicial (Cantidad) <span class="text-danger">*</span></label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-warning-subtle text-warning border-end-0"><i class="ri-numbers-line"></i></span>
                                <input type="number" step="0.01" min="0" class="form-control border-start-0 fw-semibold fs-15 validate" id="stock_actual" name="stock_actual" placeholder="0" required>
                            </div>
                            <span class="text-muted fs-12">Cantidad disponible físicamente en bodega en este momento.</span>
                        </div>
                    </div>

                    <div class="col-md-12 mt-2">
                        <div class="p-3 border border-dashed rounded bg-light-subtle">
                            <label for="id_estado" class="form-label fw-bold text-dark fs-13 mb-1">¿Habilitar para facturar? <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="ri-toggle-line"></i></span>
                                <!-- Cambiado a id="id_estado" y removidas las opciones fijas -->
                                <select class="form-select fw-medium validate" id="id_estado" name="id_estado" style="width: 100%;">
                                    <option></option>
                                </select>
                            </div>
                        </div>
                    </div>

                </form>
            </div>
        </div>

        <x-slot name="footer">
            <div class="d-flex justify-content-between align-items-center w-100">
                <div class="text-muted small">
                    <span class="text-danger">*</span> Campos obligatorios
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light waves-effect fw-medium" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary btn-label waves-effect waves-light" id="btnGuardarProducto">
                        <i style="pointer-events: none;" class="ri-save-3-line label-icon align-middle fs-16 me-2"></i> Guardar Producto
                    </button>
                </div>
            </div>
        </x-slot>
    </x-modal>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const urlEstados = "{{ route("estados.obtenerEstados")  }}";
            const previsualizarCodigo = "{{ route("productos.previsualizarCodigo")  }}";
            const saveOrUpdateProd = "{{ route('productos.guardarProducto') }}";

        </script>
        <script src="{{ asset('js/custom/productos/index.js') }}"></script>
    @endpush
</x-app-layout>
