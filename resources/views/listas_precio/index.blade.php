<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Listas de precios"
                  breadcrumb_action="Listas de precios"/>

    <section>
        <div class="col-12 col-xxl-12">
            <div class="alert alert-success alert-dismissible alert-additional fade show mb-4" role="alert">
                <div class="alert-body">
                    <div class="d-flex">
                        <div class="flex-shrink-0 me-3">
                            <i class="ri-price-tag-3-line fs-22 align-middle text-success"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h5 class="alert-heading fw-bold mb-1 text-success text-uppercase fs-13">¿Para qué sirve una Lista de Precios?</h5>
                            <p class="mb-0 fs-13 text-dark">Te permite agrupar tarifas especiales (por ejemplo: "Precios Mayoristas", "Temporada Baja" o "Clientes VIP") para asignarlas a tus clientes.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <header class="card-header border-bottom px-4 py-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 id="main-heading" class="h4 mb-1 fw-bold text-primary">
                                <i class="ri-price-tag-fill me-2 align-middle"></i> Listas de Precios
                            </h1>
                            <p class="text-muted mb-0 fs-13">Cree una lista de precios y asignes productos a cada una con sus respectivos precios.</p>
                        </div>
                        <div class="flex-shrink-0">
                           <button type="button" id="btnNewListaPrecio" class="btn btn-soft-primary shadow-none fw-medium fs-13 px-3 py-2">
                                <i class="ri-add-box-fill align-middle fs-15"></i> Crear Lista de Precios
                            </button>
                        </div>
                    </div>
                </header>
                <div class="card-body px-4 bg-light-subtle">
                    <div class="table-responsive p-3 bg-white rounded border shadow-sm">
                        <table class="table table-striped table-nowrap align-middle" id="tblListasPrecios">
                            <thead class="table-light text-muted">
                            <tr>
                                <th scope="col">Nombre de la Lista</th>
                                <th scope="col">Creado por</th>
                                <th scope="col">Estado de la lista</th>
                                <th scope="col">Fecha de Creación</th>
                                <th scope="col">Opciones</th>

                            </tr>
                            </thead>
                            <tbody class="list form-check-all">
                            <!-- Se llena con JS -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <x-modal id="NewListModal" title="Crear Nueva Lista de Precios" size="md">
        <div class="row">
            <div class="col-12">
                <div class="row g-3" id="formListaPrecio">
                    <div class="col-md-12">
                        <div class="mb-2">
                            <label for="nombre_lista" class="form-label fw-bold text-dark fs-13 mb-1">
                                Nombre de la Lista <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="ri-edit-box-line"></i>
                            </span>
                                <input type="hidden" name="id_lista" id="id_lista">
                                <input type="text"
                                       class="form-control validate"
                                       id="nombre_lista"
                                       name="nombre_lista"
                                       placeholder="Ej: Lista Mayorista, Precios de Verano..."
                                       required>
                            </div>
                            <span class="text-muted fs-12">Asigna un nombre fácil de reconocer para ti y tus vendedores.</span>
                        </div>
                    </div>

                    <div class="col-md-12" style="display: none">
                        <div class="p-3 border border-dashed rounded bg-light-subtle mt-2">
                            <label for="id_estado" class="form-label fw-bold text-dark fs-13 mb-1">
                                ¿Estará activa inmediatamente? <span class="text-danger">*</span>
                            </label>
                            <p class="text-muted fs-12 mb-2">Si seleccionas "Activo", tus vendedores podrán usar estos precios de inmediato.</p>

                            <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="ri-toggle-line"></i>
                            </span>
                                <select class="form-select fw-medium validate" id="id_estado" name="id_estado" required>
                                    <option value="2" selected>Activo (Disponible para usar)</option>
                                    <option value="3">Inactivo (Guardar como borrador)</option>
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
                    <button type="button" class="btn btn-primary btn-label waves-effect waves-light" id="btnGuardarLista">
                        <i style="pointer-events: none;" class="ri-save-3-line label-icon align-middle fs-16 me-2"></i>
                        Guardar Lista
                    </button>
                </div>
            </div>
        </x-slot>
    </x-modal>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const allPriceList = "{{ route("listaPrecio.allPriceList") }}";
            const saveOrUpdate = " {{ route('listaPrecio.create') }}";
            const asignarProd = " {{ route('listaPrecio.asignar_productos', ':idListaPrecio') }}";
            const urlBaja = "{{ route('listaPrecio.baja', ':id') }}";
            const urlAlta = "{{ route('listaPrecio.alta', ':id') }}";
        </script>
        <script src="{{ asset('js/custom/listas_precio/index.js') }}"></script>
    @endpush

</x-app-layout>
