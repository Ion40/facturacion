<x-app-layout>
    <x-page-title title="Detalle de Cierre" breadcrumb="Caja"
                  breadcrumb_action="Snapshot histórico"/>

    @php
        $esperado = $cierre?->efectivo_esperado ?? $caja->total_teorico_esperado;
        $contado = $cierre?->efectivo_contado ?? $caja->total_efectivo_contado;
        $diferencia = $cierre?->diferencia ?? $caja->diferencia_final;
        $tasa = $cierre?->tasa_cambio_usd;
    @endphp

    <section class="container-fluid">
        <div class="d-flex justify-content-end gap-2 mb-3">
            <a href="{{ route('arqueo.historial') }}" class="btn btn-sm btn-light border">Volver al historial</a>
            <button type="button"
                    class="btn btn-sm btn-primary"
                    data-url="{{ route('arqueo.historial.imprimir', $caja->id_apertura) }}"
                    onclick="mostrarImpresionDetalle(this.dataset.url)">
                <i class="ri-printer-line me-1"></i> Imprimir
            </button>
        </div>

        @if(!$cierre)
            <div class="alert alert-warning">Esta caja fue cerrada antes de habilitar el snapshot de denominaciones. Se muestran los totales históricos disponibles.</div>
        @endif

        <div class="card shadow-sm mb-3">
            <div class="card-header"><h5 class="card-title mb-0 text-uppercase fs-13">Identificación y cierre</h5></div>
            <div class="card-body">
                <div class="row g-3 fs-13">
                    <div class="col-md-2"><span class="text-muted d-block">Apertura</span><strong>#{{ $caja->id_apertura }}</strong></div>
                    <div class="col-md-2"><span class="text-muted d-block">Fecha apertura</span><strong>{{ $caja->fecha_apertura?->format('d/m/Y H:i') }}</strong></div>
                    <div class="col-md-2"><span class="text-muted d-block">Fecha/hora cierre</span><strong>{{ ($cierre?->fecha_cierre ?? $caja->fecha_cierre)?->format('d/m/Y H:i') }}</strong></div>
                    <div class="col-md-2"><span class="text-muted d-block">Usuario</span><strong>{{ $cierre?->usuarioCierre?->nombre ?? $caja->usuario?->nombre ?? 'S/N' }}</strong></div>
                    <div class="col-md-2"><span class="text-muted d-block">Sucursal/terminal</span><strong>No configurado</strong></div>
                    <div class="col-md-2"><span class="text-muted d-block">Tasa USD</span><strong>{{ $tasa !== null ? number_format((float) $tasa, 4) : 'No disponible' }}</strong></div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><span class="text-muted d-block">Efectivo esperado</span><h4 class="mb-0">C$ {{ number_format((float) $esperado, 2) }}</h4></div></div></div>
            <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><span class="text-muted d-block">Efectivo contado</span><h4 class="mb-0">C$ {{ number_format((float) $contado, 2) }}</h4></div></div></div>
            <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><span class="text-muted d-block">Diferencia</span><h4 class="mb-0">C$ {{ number_format((float) $diferencia, 2) }}</h4></div></div></div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header"><h5 class="card-title mb-0 text-uppercase fs-13">Denominaciones contadas</h5></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light text-uppercase fs-11"><tr><th>Moneda</th><th>Tipo</th><th class="text-end">Denominación</th><th class="text-end">Cantidad</th><th class="text-end">Subtotal</th><th class="text-end">Equivalente NIO</th></tr></thead>
                    <tbody>
                    @forelse($detalles as $detalle)
                        <tr>
                            <td>{{ $detalle->moneda }}</td>
                            <td>{{ $detalle->tipo }}</td>
                            <td class="text-end">{{ $detalle->moneda === 'USD' ? 'US$' : 'C$' }} {{ number_format((float) $detalle->denominacion, 2) }}</td>
                            <td class="text-end">{{ $detalle->cantidad }}</td>
                            <td class="text-end">{{ $detalle->moneda === 'USD' ? 'US$' : 'C$' }} {{ number_format((float) $detalle->subtotal, 2) }}</td>
                            <td class="text-end">C$ {{ number_format((float) $detalle->equivalente_nio, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No hay detalle de denominaciones disponible.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($cierre?->observaciones ?? $caja->observaciones_cierre)
            <div class="card shadow-sm"><div class="card-body"><span class="text-muted d-block text-uppercase fs-11">Observaciones</span>{{ $cierre?->observaciones ?? $caja->observaciones_cierre }}</div></div>
        @endif
    </section>

    <div class="modal fade" id="modalImpresionDetalle" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark p-3">
                    <h5 class="modal-title text-white text-uppercase fs-13">
                        <i class="ri-printer-line me-1 align-middle"></i> Vista de impresión
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3 bg-light" style="max-height: 70vh; overflow-y: auto;" id="contenedor_impresion_detalle">
                    <div class="text-center text-muted py-4">Cargando formato...</div>
                </div>
                <div class="modal-footer bg-light p-2 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-light border text-uppercase" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-sm btn-primary text-uppercase fw-semibold" onclick="imprimirDetalleHistorico()">
                        <i class="ri-printer-fill me-1"></i> Imprimir
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            let modalImpresionDetalle;

            function mostrarImpresionDetalle(url) {
                const contenedor = document.getElementById('contenedor_impresion_detalle');
                contenedor.innerHTML = '<div class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-1" role="status"></div>Cargando formato...</div>';
                modalImpresionDetalle = modalImpresionDetalle || new bootstrap.Modal(document.getElementById('modalImpresionDetalle'));
                modalImpresionDetalle.show();

                fetch(url, { method: 'GET', headers: { 'Accept': 'text/html' } })
                    .then(response => {
                        if (!response.ok) throw new Error('No se pudo cargar el formato de impresión.');
                        return response.text();
                    })
                    .then(html => { contenedor.innerHTML = html; })
                    .catch(error => { contenedor.innerHTML = `<div class="alert alert-danger mb-0">${error.message}</div>`; });
            }

            function imprimirDetalleHistorico() {
                const contenedor = document.getElementById('contenedor_impresion_detalle');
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
