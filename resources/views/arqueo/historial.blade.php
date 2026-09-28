<x-app-layout>
    <x-page-title title="Historial de Cierres" breadcrumb="Caja"
                  breadcrumb_action="Historial de cajas cerradas"/>

    <section class="container-fluid">
        <div class="card shadow-sm mb-3">
            <div class="card-header d-flex align-items-center">
                <h5 class="card-title mb-0 flex-grow-1 text-uppercase fs-13">Filtros de auditoría</h5>
                <a href="{{ route('arqueo') }}" class="btn btn-sm btn-light border">Volver al arqueo</a>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('arqueo.historial') }}" class="row g-2 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label fs-11 text-uppercase">Apertura desde</label>
                        <input type="date" name="fecha_apertura_desde" class="form-control form-control-sm" value="{{ request('fecha_apertura_desde') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fs-11 text-uppercase">Apertura hasta</label>
                        <input type="date" name="fecha_apertura_hasta" class="form-control form-control-sm" value="{{ request('fecha_apertura_hasta') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fs-11 text-uppercase">Cierre desde</label>
                        <input type="date" name="fecha_cierre_desde" class="form-control form-control-sm" value="{{ request('fecha_cierre_desde') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fs-11 text-uppercase">Cierre hasta</label>
                        <input type="date" name="fecha_cierre_hasta" class="form-control form-control-sm" value="{{ request('fecha_cierre_hasta') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fs-11 text-uppercase">Usuario</label>
                        <select name="id_usuario" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            @foreach($usuarios as $usuario)
                                <option value="{{ $usuario->id_usuario }}" @selected((string) request('id_usuario') === (string) $usuario->id_usuario)>{{ $usuario->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label fs-11 text-uppercase">Estado</label>
                        <select name="estado" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            <option value="CERRADA" @selected(request('estado') === 'CERRADA')>CERRADA</option>
                        </select>
                    </div>
                    <div class="col-md-1 d-flex gap-1">
                        <button class="btn btn-sm btn-primary" type="submit" title="Filtrar"><i class="ri-search-line"></i></button>
                        <a class="btn btn-sm btn-light border" href="{{ route('arqueo.historial') }}" title="Limpiar"><i class="ri-refresh-line"></i></a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="card-title mb-0 text-uppercase fs-13">Cajas cerradas</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase fs-11">
                    <tr>
                        <th>Apertura</th>
                        <th>Fecha apertura</th>
                        <th>Fecha cierre</th>
                        <th>Usuario</th>
                        <th class="text-end">Esperado</th>
                        <th class="text-end">Contado</th>
                        <th class="text-end">Diferencia</th>
                        <th class="text-center">Estado</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($cajas as $caja)
                        @php($snapshot = $caja->cierre)
                        <tr>
                            <td class="fw-semibold">#{{ $caja->id_apertura }}</td>
                            <td>{{ $caja->fecha_apertura?->format('d/m/Y H:i') }}</td>
                            <td>{{ $caja->fecha_cierre?->format('d/m/Y H:i') }}</td>
                            <td>{{ $snapshot?->usuarioCierre?->nombre ?? $caja->usuario?->nombre ?? 'S/N' }}</td>
                            <td class="text-end">C$ {{ number_format((float) ($snapshot?->efectivo_esperado ?? $caja->total_teorico_esperado), 2) }}</td>
                            <td class="text-end">C$ {{ number_format((float) ($snapshot?->efectivo_contado ?? $caja->total_efectivo_contado), 2) }}</td>
                            <td class="text-end">C$ {{ number_format((float) ($snapshot?->diferencia ?? $caja->diferencia_final), 2) }}</td>
                            <td class="text-center"><span class="badge bg-success-subtle text-success">CERRADA</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('arqueo.historial.detalle', $caja->id_apertura) }}" class="btn btn-sm btn-soft-info">Detalle</a>
                                <button type="button"
                                        class="btn btn-sm btn-soft-dark"
                                        data-url="{{ route('arqueo.historial.imprimir', $caja->id_apertura) }}"
                                        onclick="mostrarImpresionCierre(this.dataset.url)">
                                    Imprimir
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No hay cierres que coincidan con los filtros.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($cajas->hasPages())
                <div class="card-footer d-flex justify-content-end">
                    {{ $cajas->onEachSide(1)->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </section>

    <div class="modal fade" id="modalImpresionHistorica" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark p-3">
                    <h5 class="modal-title text-white text-uppercase fs-13">
                        <i class="ri-printer-line me-1 align-middle"></i> Vista de impresión
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3 bg-light" style="max-height: 70vh; overflow-y: auto;" id="contenedor_impresion_historica">
                    <div class="text-center text-muted py-4" id="loader_impresion_historica">
                        <div class="spinner-border spinner-border-sm me-1" role="status"></div>
                        Cargando formato...
                    </div>
                </div>
                <div class="modal-footer bg-light p-2 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-light border text-uppercase" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-sm btn-primary text-uppercase fw-semibold" onclick="imprimirCierreHistorico()">
                        <i class="ri-printer-fill me-1"></i> Imprimir
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            let modalImpresionHistorica;

            function mostrarImpresionCierre(url) {
                const contenedor = document.getElementById('contenedor_impresion_historica');
                contenedor.innerHTML = `
                    <div class="text-center text-muted py-4" id="loader_impresion_historica">
                        <div class="spinner-border spinner-border-sm me-1" role="status"></div>
                        Cargando formato...
                    </div>`;

                modalImpresionHistorica = modalImpresionHistorica || new bootstrap.Modal(document.getElementById('modalImpresionHistorica'));
                modalImpresionHistorica.show();

                fetch(url, {
                    method: 'GET',
                    headers: { 'Accept': 'text/html' }
                })
                    .then(response => {
                        if (!response.ok) throw new Error('No se pudo cargar el formato de impresión.');
                        return response.text();
                    })
                    .then(html => {
                        contenedor.innerHTML = html;
                    })
                    .catch(error => {
                        contenedor.innerHTML = `<div class="alert alert-danger mb-0">${error.message}</div>`;
                    });
            }

            function imprimirCierreHistorico() {
                imprimirContenidoHistorico('contenedor_impresion_historica');
            }

            function imprimirContenidoHistorico(idContenedor) {
                const contenedor = document.getElementById(idContenedor);
                const formato = contenedor?.querySelector('.print-container');

                if (!formato) {
                    alert('El formato de impresión todavía no está disponible.');
                    return;
                }

                const ventana = window.open('', '_blank', 'width=480,height=800');
                if (!ventana) {
                    alert('El navegador bloqueó la ventana de impresión. Permita ventanas emergentes para este sitio.');
                    return;
                }

                const tema = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
                const fondo = tema === 'dark' ? '#1a1d21' : '#fff';
                const copia = formato.cloneNode(true);
                const estilos = Array.from(copia.querySelectorAll('style'))
                    .map(style => style.textContent)
                    .join('\n');
                copia.querySelectorAll('style').forEach(style => style.remove());

                ventana.document.open();
                ventana.document.write(`<!doctype html>
                    <html lang="es" data-bs-theme="${tema}">
                        <head>
                            <meta charset="utf-8">
                            <title>Impresión de cierre</title>
                            <style>
                                html[data-bs-theme="dark"] body { color: #fff; color-scheme: dark; }
                                html[data-bs-theme="light"] body { color: #000; color-scheme: light; }
                                ${estilos}
                            </style>
                        </head>
                        <body style="margin:0; background:${fondo};">${copia.outerHTML}</body>
                    </html>`);

                ventana.addEventListener('load', () => {
                    ventana.addEventListener('afterprint', () => ventana.close(), {once: true});
                    ventana.focus();
                    ventana.print();
                }, {once: true});
                ventana.document.close();
            }
        </script>
    @endpush
</x-app-layout>
