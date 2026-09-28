@props(['data' => []])

@php
    $empresa = $data['empresa'] ?? [];
    $caja    = $data['caja'] ?? [];
    $ventas  = $data['ventas'] ?? [];
    $totales = $data['totales'] ?? [];
@endphp

<div class="print-container">
    <style>
        .print-container {
            --print-ink: #000;
            --print-border: #000;
            --print-muted: #444;
            color: var(--print-ink);
        }

        html[data-bs-theme="dark"] .print-container {
            --print-ink: #fff;
            --print-border: #fff;
            --print-muted: #cbd5e1;
            color: var(--print-ink);
        }

        .ticket-wrapper {
            width: 76mm;
            margin: 0 auto;
            padding: 5px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 9pt;
            line-height: 1.2;
            color: var(--print-ink);
        }

        .page-break {
            page-break-after: always;
            break-after: page;
        }

        .print-container > .page-break:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }

        .ticket-header { margin-bottom: 10px; }
        .header-logo-top-left { text-align: center; margin-bottom: 8px; }
        .header-logo-top-left img { width: 90px; height: auto; filter: grayscale(100%) contrast(120%); }
        .header-text { text-align: center; }
        .ticket-title { font-size: 11pt; font-weight: bold; }

        .info-table, .items-table { width: 100%; border-collapse: collapse; margin-top: 5px; }
        .info-table td { font-size: 8.5pt; vertical-align: top; }
        .items-table th { border-bottom: 1px dashed var(--print-border); font-size: 8.5pt; padding: 3px 0; }
        .items-table td { padding: 4px 0; font-size: 8.5pt; vertical-align: top; }
        .divider { border-top: 1px dashed var(--print-border); margin: 6px 0; }
        .banner-estado { border: 1px solid var(--print-border); padding: 4px; margin: 5px 0; font-size: 10pt; font-weight: bold; }
        .banner-anulado { background-color: #000; color: #fff; }
        .totals-container { width: 100%; margin-top: 5px; }
        .totals-container td { padding: 2px 0; }

        @media print {
            body * { visibility: hidden; }
            .print-container, .print-container * { visibility: visible; }
            .print-container { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none !important; }
        }
    </style>

    <div class="ticket-wrapper">
        <div class="ticket-header">
            <div class="header-logo-top-left">
                <img src="{{ asset('/images/logos/log_empresa.png') }}" alt="Logo">
            </div>
            <div class="header-text">
                <div class="ticket-title">{{ strtoupper($empresa['empresa_nombre'] ?? 'EMPRESA') }}</div>
                <div>{{ $empresa['direccion'] ?? '' }}</div>
                @if(!empty($empresa['telefono'])) <div>TEL: {{ $empresa['telefono'] }}</div> @endif
            </div>
        </div>

        <div class="text-center" style="font-size: 10pt; font-weight: bold; margin-top: -2px; margin-bottom: 5px;">
            *** REPORTE FIN DE DÍA ***
        </div>

        <div class="divider"></div>

        <table class="info-table">
            <tr>
                <td class="bold" style="width: 35%;">IMPRESIÓN:</td>
                <td>{{ $caja['fecha_impresion'] ?? now()->format('d/m/Y h:i A') }}</td>
            </tr>
            <tr>
                <td class="bold">CAJERO:</td>
                <td>{{ strtoupper($caja['cajero'] ?? 'CAJERO SISTEMA') }}</td>
            </tr>
        </table>

        <div class="divider"></div>

        <table class="items-table">
            <thead>
            <tr>
                <th class="text-left" style="width: 45%;">FACTURA</th>
                <th class="text-center" style="width: 25%;">HORA</th>
                <th class="text-right" style="width: 30%;">TOTAL</th>
            </tr>
            </thead>
            <tbody>
            @forelse($ventas as $venta)
                <tr>
                    <td class="text-left">{{ $venta['numero'] ?? 'S/N' }}</td>
                    <td class="text-center">{{ $venta['hora'] ?? '--:--' }}</td>
                    <td class="text-right bold">{{ number_format($venta['total'] ?? 0, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center" style="padding: 10px 0;">SIN VENTAS REGISTRADAS HOY</td>
                </tr>
            @endforelse
            </tbody>
        </table>

        <div class="divider"></div>

        <table class="totals-container">
            <tr>
                <td style="width: 30%;"></td>
                <td class="text-left" style="width: 40%;">EFECTIVO NETO:</td>
                <td class="text-right bold" style="width: 30%;">{{ number_format($totales['efectivo'] ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td></td>
                <td class="text-left">TARJETAS:</td>
                <td class="text-right bold">{{ number_format($totales['tarjeta'] ?? 0, 2) }}</td>
            </tr>
            <tr style="font-size: 10.5pt;">
                <td></td>
                <td class="text-left bold">TOTAL GENERAL:</td>
                <td class="text-right bold" style="border-top: 1px solid var(--print-border); padding-top: 2px;">
                    C${{ number_format($totales['general'] ?? 0, 2) }}
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        <table class="info-table" style="font-size: 8pt;">
            <tr>
                <td class="bold">CANTIDAD DE FACTURAS:</td>
                <td class="text-right">{{ $caja['cantidad_items'] ?? 0 }}</td>
            </tr>
        </table>

        <div class="divider"></div>

        <div class="text-center" style="margin-top: 8px; font-size: 8.5pt;">
            <div style="margin-top: 10px; font-weight: bold;">
                FIN DEL REPORTE
            </div>
        </div>
    </div>
</div>
