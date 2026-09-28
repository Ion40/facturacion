<x-app-layout>
    <x-page-title title="Sistema de Facturación" breadcrumb="Seguridad"
                  breadcrumb_action="Backups del sistema"/>

    <section>
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="ri-checkbox-circle-line me-2 align-middle"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="ri-error-warning-line me-2 align-middle"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if(!$passwordOperacionConfigurada)
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="ri-lock-line me-2 align-middle"></i>
                Configure <code>BACKUP_OPERATION_PASSWORD</code> en el archivo <code>.env</code> para habilitar las operaciones de generación y restauración.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        <div class="row g-4">
            <div class="col-xl-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom px-4 py-3">
                        <h5 class="card-title mb-1 fw-bold text-primary">
                            <i class="ri-file-download-line me-2 align-middle"></i>Respaldo lógico
                        </h5>
                        <p class="text-muted mb-0 fs-13">Incluye estructura y datos en un archivo BACPAC.</p>
                    </div>
                    <div class="card-body px-4">
                        @if(!$sqlPackageDisponible)
                            <div class="alert alert-danger border-0 bg-danger-subtle text-dark fs-13">
                                <i class="ri-error-warning-line me-1 align-middle"></i>
                                No se encontró <strong>SqlPackage.exe</strong>. Configure <code>SQLPACKAGE_PATH</code> en el archivo .env.
                            </div>
                        @else
                            <div class="alert alert-info border-0 bg-info-subtle text-dark fs-13">
                                <i class="ri-information-line me-1 align-middle"></i>
                                Este respaldo se genera desde el servidor web y no requiere una carpeta compartida para SQL Server.
                            </div>
                        @endif

                        <div class="mb-4">
                            <label class="form-label fw-semibold text-dark fs-13">Ruta de almacenamiento</label>
                            <div class="form-control bg-light text-muted text-break fs-12">{{ $rutaBackupLogico }}</div>
                        </div>

                        @if($sqlPackageDisponible && $passwordOperacionConfigurada)
                            <form id="form-generar-bacpac" method="POST" action="{{ route('backups.generar-logico') }}"
                                  class="js-backup-password-form" data-operation="generar el respaldo lógico BACPAC">
                                @csrf
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="ri-download-cloud-2-line me-2 align-middle"></i>Generar y descargar BACPAC
                                </button>
                            </form>
                        @elseif(!$sqlPackageDisponible)
                            <div class="text-muted fs-13">
                                Las opciones de generar y restaurar BACPAC están deshabilitadas hasta instalar o configurar SqlPackage.
                            </div>
                        @else
                            <div class="text-muted fs-13">
                                Configure la contraseña de operaciones para habilitar la generación y restauración de BACPAC.
                            </div>
                        @endif

                        <hr class="my-4">

                        @if($sqlPackageDisponible)
                            <div class="alert alert-warning border-0 bg-warning-subtle text-dark fs-13 mb-0">
                                <i class="ri-alarm-warning-line me-1 align-middle"></i>
                                Restaurar reemplaza la base activa. La base anterior se conserva con otro nombre para permitir una recuperación manual.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom px-4 py-3">
                        <h5 class="card-title mb-1 fw-bold text-dark">
                            <i class="ri-file-settings-line me-2 align-middle"></i>BACPAC disponibles
                        </h5>
                        <p class="text-muted mb-0 fs-13">Seleccione un archivo para descargarlo{{ $sqlPackageDisponible ? ' o restaurarlo' : '' }}.</p>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-muted fs-11 text-uppercase">
                                <tr>
                                    <th class="ps-4">Archivo</th>
                                    <th>Tamaño</th>
                                    <th>Fecha</th>
                                    <th class="text-center pe-4">Acciones</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($backupsLogicos as $backup)
                                    <tr>
                                        <td class="ps-4">
                                            <span class="font-monospace fs-12 text-dark">{{ $backup['nombre'] }}</span>
                                        </td>
                                        <td class="text-muted fs-13">{{ $backup['tamano'] }}</td>
                                        <td class="text-muted fs-13">{{ $backup['fecha'] }}</td>
                                        <td class="pe-4">
                                            <div class="d-flex flex-column gap-2" style="min-width: 220px;">
                                                <a href="{{ route('backups.descargar', ['filename' => $backup['nombre']]) }}"
                                                   class="btn btn-sm btn-soft-primary">
                                                    <i class="ri-download-2-line me-1 align-middle"></i>Descargar
                                                </a>
                                                @if($sqlPackageDisponible && $passwordOperacionConfigurada)
                                                    <form method="POST" action="{{ route('backups.restaurar') }}"
                                                          class="js-backup-restore-form">
                                                        @csrf
                                                        <input type="hidden" name="filename" value="{{ $backup['nombre'] }}">
                                                        <button type="submit" class="btn btn-sm btn-danger w-100" title="Restaurar base de datos">
                                                            <i class="ri-database-2-line me-1 align-middle"></i>Restaurar
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted fs-13">
                                            <i class="ri-inbox-line fs-24 d-block mb-2"></i>
                                            Todavía no hay respaldos BACPAC generados.
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom px-4 py-3">
                        <h5 class="card-title mb-1 fw-bold text-dark">
                            <i class="ri-database-2-line me-2 align-middle"></i>Backups nativos (.bak)
                        </h5>
                        <p class="text-muted mb-0 fs-13">Respaldo completo de SQL Server. Requiere permisos de escritura del servicio SQL Server.</p>
                    </div>
                    <div class="card-body px-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                            <div class="text-muted fs-12 text-break">Ruta: {{ $rutaBackup }}</div>
                            @if($passwordOperacionConfigurada)
                                <form method="POST" action="{{ route('backups.generar') }}"
                                      class="d-flex gap-2 align-items-center js-backup-password-form"
                                      data-operation="generar el backup nativo .bak">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm text-nowrap">
                                        <i class="ri-save-3-line me-1 align-middle"></i>Generar y descargar .bak
                                    </button>
                                </form>
                            @else
                                <span class="text-muted fs-13">Generación deshabilitada: falta BACKUP_OPERATION_PASSWORD.</span>
                            @endif
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light text-muted fs-11 text-uppercase">
                                <tr>
                                    <th>Archivo</th>
                                    <th>Tamaño</th>
                                    <th>Fecha</th>
                                    <th class="text-center">Acción</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($backups as $backup)
                                    <tr>
                                        <td><span class="font-monospace fs-12 text-dark">{{ $backup['nombre'] }}</span></td>
                                        <td class="text-muted fs-13">{{ $backup['tamano'] }}</td>
                                        <td class="text-muted fs-13">{{ $backup['fecha'] }}</td>
                                        <td class="text-center">
                                            <a href="{{ route('backups.descargar', ['filename' => $backup['nombre']]) }}"
                                               class="btn btn-sm btn-soft-primary" title="Descargar backup">
                                                <i class="ri-download-2-line align-middle"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted fs-13">No hay backups nativos disponibles.</td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div id="backupOperationOverlay" class="backup-operation-overlay d-none" aria-live="polite" aria-busy="true">
        <div class="backup-operation-panel">
            <div class="spinner-border text-primary mb-3" role="status" aria-hidden="true"></div>
            <h4 id="backupOperationTitle" class="fw-bold mb-2">Procesando operación</h4>
            <p id="backupOperationMessage" class="text-muted mb-3">Preparando...</p>
            <div class="progress backup-operation-progress" role="progressbar" aria-label="Progreso de operación">
                <div id="backupOperationProgressBar" class="progress-bar progress-bar-striped progress-bar-animated"
                     style="width: 0%">0%</div>
            </div>
            <div class="small text-muted mt-3">
                <i class="ri-lock-line me-1 align-middle"></i>
                Esta ventana muestra el avance de la operación. Puede continuar utilizando el sistema desde otras ventanas.
            </div>
        </div>
    </div>

    <style>
        .backup-operation-overlay {
            position: fixed;
            inset: 0;
            z-index: 2000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: rgba(15, 23, 42, .78);
            backdrop-filter: blur(3px);
        }

        .backup-operation-panel {
            width: min(520px, 100%);
            padding: 2.25rem 2rem;
            border-radius: 1rem;
            background: #fff;
            text-align: center;
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, .25);
        }

        .backup-operation-progress {
            height: 1.25rem;
            overflow: hidden;
            border-radius: .75rem;
        }
    </style>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const overlay = document.getElementById('backupOperationOverlay');
            const progressBar = document.getElementById('backupOperationProgressBar');
            const operationTitle = document.getElementById('backupOperationTitle');
            const operationMessage = document.getElementById('backupOperationMessage');

            const mostrarLoader = (titulo) => {
                operationTitle.textContent = titulo;
                operationMessage.textContent = 'Preparando...';
                progressBar.style.width = '0%';
                progressBar.textContent = '0%';
                overlay.classList.remove('d-none');
                document.body.classList.add('overflow-hidden');
            };

            const ocultarLoader = () => {
                overlay.classList.add('d-none');
                document.body.classList.remove('overflow-hidden');
            };

            const actualizarLoader = (estado) => {
                const progreso = Math.max(0, Math.min(100, Number(estado.progress || 0)));
                progressBar.style.width = `${progreso}%`;
                progressBar.textContent = `${progreso}%`;
                operationMessage.textContent = estado.message || 'Procesando...';
            };

            const solicitarPassword = async (operacion) => Swal.fire({
                title: 'Contraseña requerida',
                text: `Ingrese la contraseña para ${operacion}.`,
                input: 'password',
                inputPlaceholder: 'Contraseña de operaciones',
                inputAttributes: {
                    autocomplete: 'current-password',
                    autocapitalize: 'off',
                    autocorrect: 'off'
                },
                showCancelButton: true,
                confirmButtonText: 'Continuar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                allowOutsideClick: false,
                inputValidator: (value) => value ? undefined : 'Ingrese la contraseña para continuar.'
            });

            const mostrarError = (mensaje) => Swal.fire({
                icon: 'error',
                title: 'Operación no iniciada',
                text: mensaje || 'No se pudo iniciar la operación.',
                confirmButtonText: 'Cerrar'
            });

            const consultarEstado = async (statusUrl, tipoOperacion) => {
                let erroresConexion = 0;

                while (true) {
                    try {
                        const response = await fetch(statusUrl, {
                            headers: {Accept: 'application/json'},
                            cache: 'no-store'
                        });
                        const estado = await response.json();

                        if (!response.ok) {
                            throw new Error(estado.message || 'No se pudo consultar el estado.');
                        }

                        erroresConexion = 0;
                        actualizarLoader(estado);

                        if (estado.status === 'completed') {
                            ocultarLoader();

                            if (estado.download_url) {
                                window.location.href = estado.download_url;
                            } else {
                                await Swal.fire({
                                    icon: 'success',
                                    title: 'Restauración completada',
                                    text: estado.message,
                                    confirmButtonText: 'Continuar'
                                });
                                window.location.reload();
                            }

                            return;
                        }

                        if (estado.status === 'failed') {
                            ocultarLoader();
                            await Swal.fire({
                                icon: 'error',
                                title: 'Operación fallida',
                                text: estado.message,
                                confirmButtonText: 'Cerrar'
                            });
                            return;
                        }
                    } catch (error) {
                        erroresConexion++;

                        // Durante el intercambio de bases puede reiniciarse la
                        // conexión web. Se continúa consultando el estado firmado.
                        if (erroresConexion > 30) {
                            ocultarLoader();
                            await Swal.fire({
                                icon: 'error',
                                title: 'No se pudo consultar el progreso',
                                text: error.message || 'La operación puede seguir ejecutándose; revise el módulo de backups.',
                                confirmButtonText: 'Cerrar'
                            });
                            return;
                        }
                    }

                    await new Promise((resolve) => setTimeout(resolve, 1000));
                }
            };

            const iniciarOperacion = async (formulario, password) => {
                mostrarLoader(formulario.dataset.operation || 'la operación');

                try {
                    const formData = new FormData(formulario);
                    formData.set('password', password);

                    const response = await fetch(formulario.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.message || 'No se pudo iniciar la operación.');
                    }

                    await consultarEstado(data.status_url, formulario.dataset.operation);
                } catch (error) {
                    ocultarLoader();
                    await mostrarError(error.message);
                }
            };

            document.querySelectorAll('.js-backup-password-form').forEach((formulario) => {
                formulario.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const resultado = await solicitarPassword(formulario.dataset.operation);

                    if (resultado.isConfirmed) {
                        await iniciarOperacion(formulario, resultado.value);
                    }
                });
            });

            document.querySelectorAll('.js-backup-restore-form').forEach((formulario) => {
                formulario.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    const confirmacion = await Swal.fire({
                        icon: 'warning',
                        title: '¿Restaurar base de datos?',
                        text: 'La base actual será reemplazada. La base anterior se conservará con otro nombre.',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, continuar',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        reverseButtons: true,
                        allowOutsideClick: false
                    });

                    if (!confirmacion.isConfirmed) {
                        return;
                    }

                    const resultado = await solicitarPassword('restaurar la base de datos');

                    if (resultado.isConfirmed) {
                        await iniciarOperacion(formulario, resultado.value);
                    }
                });
            });
        });
    </script>
@endpush
</x-app-layout>
