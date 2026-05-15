<x-app-layout>
    <x-page-title title="Configuraciones" breadcrumb="Configuraciones"
                  breadcrumb_action="Administrar Configuraciones"/>

    <section>
        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <header class="card-header border-bottom px-4 py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h1 id="main-heading" class="h4 mb-2 fw-bold text-primary">
                                    <i class="ri-file-list-line align-middle me-1"></i>
                                    Información General
                                </h1>
                                <p class="text-muted mb-0 small">Gestión de información general de la entidad.</p>
                            </div>
                            <button type="button" id="saveConfig" class="btn btn-success material-shadow-none">
                                <i class="ri-save-3-line align-bottom"></i>
                                Guardar Cambios
                            </button>
                        </div>
                    </header>
                    <div class="card-body">
                        <div class="row">
                            <div class="row">
                                <div class="col-lg-4 mb-3">
                                    <div>
                                        <label for="url" class="form-label fw-bold fs-12 text-uppercase">Direccion Web de la empresa</label>
                                        <livewire:app-config :show="['url_web']"/>
                                    </div>
                                </div>
                                <div class="col-lg-4 mb-3">
                                    <label class="form-label fw-bold fs-12 text-uppercase">País</label>
                                    <select id="country" class="form-select">
                                        <option value="NI" data-prefix="+505">Nicaragua</option>
                                        <option value="CR" data-prefix="+506">Costa Rica</option>
                                        <option value="HN" data-prefix="+504">Honduras</option>
                                        <option value="SV" data-prefix="+503">El Salvador</option>
                                        <option value="GT" data-prefix="+502">Guatemala</option>
                                        <option value="PA" data-prefix="+507">Panamá</option>
                                    </select>
                                </div>

                                <div class="col-lg-4 mb-3">
                                    <label for="telefono" class="form-label fw-bold fs-12 text-uppercase">Teléfono Oficinas</label>
                                    <livewire:app-config :show="['telefono_oficina']"/>
                                </div>

                                <div class="col-lg-4 mb-3">
                                    <div>
                                        <label for="telefono_celular" class="form-label fw-bold fs-12 text-uppercase">Telefono Celular</label>
                                        <livewire:app-config :show="['telefono_celular']"/>
                                    </div>
                                </div>
                                <div class="col-lg-4 mb-3">
                                    <div>
                                        <label for="ruc" class="form-label fw-bold fs-12 text-uppercase">RUC</label>
                                        <livewire:app-config :show="['ruc']"/>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold fs-12 text-uppercase">Dirección</label>
                                <div id="ckeditor-classic">
                                    <livewire:app-config :show="['direccion']"/>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end card body -->
                </div>
                <!-- end card -->

                <div class="card shadow-sm border-0">
                    <header class="card-header border-bottom px-4 py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h1 id="main-heading" class="h4 mb-2 fw-bold text-primary">
                                    <i class="ri-image-line align-middle me-1"></i>
                                    Logo de la empresa
                                </h1>
                            </div>
                        </div>
                    </header>
                    <div class="card-body">
                        <div>
                            <p class="text-muted">Arrastra y suelta los archivos aquí o haz clic para cargar.</p>

                            <div class="dropzone">
                                <div class="fallback">
                                    <input name="file" type="file" multiple="multiple">
                                </div>
                                <div class="dz-message needsclick">
                                    <div class="mb-3">
                                        <i class="display-4 text-muted ri-upload-cloud-2-fill"></i>
                                    </div>

                                    <h5>Suelta los archivos aquí o haz clic para cargar.</h5>
                                </div>
                            </div>

                            <livewire:app-config :show="['logo_preview']"/>

                            <ul class="list-unstyled mb-0" id="dropzone-preview">
                                <li class="mt-2" id="dropzone-preview-list">
                                    <!-- This is used as the file preview template -->
                                    <div class="border">
                                        <div class="d-flex p-2">
                                            <div class="flex-shrink-0 me-3">
                                                <div class="avatar-md bg-light">
                                                    <img id="logoPreview" src="#" alt="Project-Image" data-dz-thumbnail
                                                         class="img-fluid d-block"/>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="pt-1">
                                                    <h5 class="fs-14 mb-1" data-dz-name>&nbsp;</h5>
                                                    <p class="fs-13 text-muted mb-0" data-dz-size></p>
                                                    <strong class="error text-danger" data-dz-errormessage></strong>
                                                </div>
                                            </div>
                                            <div class="flex-shrink-0 ms-3">
                                                <button data-dz-remove class="btn btn-sm btn-danger">Eliminar</button>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            </ul>
                            <!-- end dropzon-preview -->
                        </div>
                    </div>
                </div>
            </div>
            <!-- end col -->
            <div class="col-lg-4">
                <div class="card shadow-sm border-0">
                    <header class="card-header border-bottom px-4 py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h1 id="main-heading" class="h4 mb-2 fw-bold text-primary">
                                    <i class="ri-bank-fill align-middle me-1"></i>
                                    Información bancaria
                                </h1>
                                <p class="text-muted mb-0 small">Ingresa tus números de cuentas y el nombre de emisión de cheque.</p>
                            </div>
                        </div>
                    </header>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-12 mb-3">
                                <div>
                                    <label for="cheque" class="form-label fw-bold fs-12 text-uppercase">Emitir Cheque a nombre de</label>
                                    <livewire:app-config :show="['nombre_cheques']"/>
                                </div>
                            </div>
                            <div class="col-lg-12 mb-3">
                                <h5 class="mb-2 form-label fw-bold text-uppercase">Cuentas bancarias</h5>
                                <div class="table-responsive">
                                    <table id="cuentas_bancarias"
                                           class="invoice-table table table-borderless table-nowrap mb-0">
                                        <thead class="align-middle">
                                        <tr class="table-primary">
                                            <th scope="col" style="width: 50px">#</th>
                                            <th scope="col">Banco</th>
                                            <th scope="col">Cuenta</th>
                                            <th scope="col" class="text-end" style="width: 105px"></th>
                                        </tr>
                                        </thead>
                                        <tbody id="clonParent">
                                        <tr style="display: none;" class="clonElement">
                                            <td scope="col" class="number"></td>
                                            <td scope="col">
                                                <input class="form-control bg-light border-0 account-bank" type="text"
                                                       placeholder="Banco">
                                            </td>
                                            <td scope="col">
                                                <input class="form-control bg-light border-0 account-number" type="text"
                                                       placeholder="Cuenta">
                                            </td>
                                            <td scope="col" class="text-end">
                                                <a class="btn btn-danger remove-item"><i
                                                        class="ri-delete-bin-line remove-item"></i></a>
                                            </td>
                                        </tr>
                                        <livewire:app-config :show="['cuentas_bancarias']"/>
                                        <tr>
                                            <td colspan="5">
                                                <a href="javascript:void(0)" id="addAccount"
                                                   class="btn btn-outline-primary btn-border fw-medium"><i
                                                        class="ri-add-fill me-1 align-bottom"></i> Agregar Cuenta</a>
                                            </td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end card body -->
                </div>
                <!-- end card -->
            </div>
            <!-- end col -->
        </div>
    </section>

    @push('scripts')
        <script>
            const csrf_token = "{{ csrf_token() }}";
            const apiSaveConfiguration = "{{ route('saveConfiguration') }}";
        </script>
        <script src="{{asset("/js/custom/configuracion.js")}}"></script>
    @endpush
</x-app-layout>
