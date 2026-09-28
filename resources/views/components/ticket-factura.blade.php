@props(['data' => []])

@php
    $empresa = $data['empresa'] ?? [];
    $factura = $data['factura'] ?? [];
    $items   = $data['items'] ?? [];
    $totales = $data['totales'] ?? [];
    $esAnulada = (strtoupper($factura['estado'] ?? '') === 'ANULADA');

    // Definir el número de copias (por defecto 1 si no se envía)
    $copias = $data['copias'] ?? 1;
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

    @for ($i = 1; $i <= $copias; $i++)

        <div class="ticket-wrapper page-break">
            <!-- ENCABEZADO DE LA EMPRESA -->
            <div class="ticket-header">
                <div class="header-logo-top-left">
                    <img src="{{ asset('/images/logos/log_empresa.png') }}" alt="Logo">
                </div>
                <div class="header-text">
                    <div class="ticket-title">{{ strtoupper($empresa['empresa_nombre'] ?? 'EMPRESA') }}</div>
                    <!--if(!empty($empresa['nombre'])) <div> /*$empresa['nombre']*/ </div> endif-->
                    <div>{{ $empresa['direccion'] ?? '' }}</div>
                    @if(!empty($empresa['telefono'])) <div>TEL: {{ $empresa['telefono'] }}</div> @endif
                </div>
            </div>

            <!-- INDICADOR DE ORIGINAL / COPIA -->
            <div class="text-center" style="font-size: 9.5pt; font-weight: bold; margin-top: -2px; margin-bottom: 5px;">
                *** {{ $i === 1 ? 'ORIGINAL' : 'COPIA' }} ***
            </div>

            <div class="divider"></div>

            <!-- DATOS DE LA VENTA -->
            <table class="info-table">
                <tr>
                    <td class="bold" style="width: 35%;">FACTURA:</td>
                    <td>{{ $factura['numero'] }}</td>
                </tr>
                <tr>
                    <td class="bold">FECHA:</td>
                    <td>{{ $factura['fecha'] }}</td>
                </tr>
                <tr>
                    <td class="bold">CLIENTE:</td>
                    <td>{{ $factura['cliente'] }}</td>
                </tr>
                <tr>
                    <td class="bold">USUARIO:</td>
                    <td>{{ $factura['facturador'] }}</td>
                </tr>
                <tr>
                    <td class="bold">PAGO:</td>
                    <td>
                        <!--collect($factura['pagos'])->pluck('metodo')->map(fn($m) => strtoupper($m))->implode(', ')-->
                        {{
                            collect($factura['pagos'])
                                ->pluck('metodo')
                                ->map(function($m) {
                                    $m = strtoupper($m);
                                    // Si el método contiene la palabra EFECTIVO, lo simplificamos a EFECTIVO
                                    return str_contains($m, 'EFECTIVO') ? 'EFECTIVO' : $m;
                                })
                                ->unique() // Opcional: evita que diga "EFECTIVO, EFECTIVO" si hubo dos pagos en efectivo
                                ->implode(', ')
                        }}
                    </td>
                </tr>
            </table>

            <!-- BANNER DINÁMICO DE ESTADO DE LA FACTURA -->
            <div class="text-center mb-2 mt-2{{ $esAnulada ? '' : '' }}">
                @if($esAnulada)
                    *** FACTURA ANULADA ***
                @endif
            </div>

            <div class="divider"></div>

            <!-- DESGLOSE DE PRODUCTOS -->
            <table class="items-table">
                <thead>
                <tr>
                    <th class="text-left" style="width: 45%;">DESCRIPCIÓN</th>
                    <th class="text-right" style="width: 15%;">CANT</th>
                    <th class="text-right" style="width: 20%;">P.UNIT</th>
                    <th class="text-right" style="width: 20%;">TOTAL</th>
                </tr>
                </thead>
                <tbody>
                @foreach($items as $item)
                    <tr>
                        <td class="text-left">
                            {{ $item['descripcion'] }}
                            <span style="font-size: 7.5pt; display:block; color:var(--print-muted);">Cod: {{ $item['codigo'] }}</span>
                        </td>
                        <td class="text-right">{{ number_format($item['cantidad'], 2) }}</td>
                        <td class="text-right">{{ number_format($item['precio'], 2) }}</td>
                        <td class="text-right bold">{{ number_format($item['total'], 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            <div class="divider"></div>

            <table class="items-table">
            </table>

            @if(count($factura['pagos']) > 1)
                <div style="font-size: 8.5pt; margin-bottom: 5px;">
                    <div class="bold" style="border-bottom: 1px dashed var(--print-border); margin-bottom: 3px;">
                        DETALLE DE PAGOS MIXTOS:
                    </div>
                    @foreach($factura['pagos'] as $pago)
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ strtoupper($pago['metodo']) }}:</span>
                            <span class="bold">C${{ number_format($pago['monto'], 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- SECCIÓN DE TOTALES -->
            <table class="totals-container">
                <tr>
                    <td style="width: 50%;"></td>
                    <td class="text-left" style="width: 25%;">SUBTOTAL:</td>
                    <td class="text-right bold" style="width: 25%;">{{ number_format($totales['subtotal'], 2) }}</td>
                </tr>
                <tr style="font-size: 10.5pt;">
                    <td></td>
                    <td class="text-left bold">TOTAL:</td>
                    <td class="text-right bold" style="border-top: 1px solid var(--print-border); padding-top: 2px;">
                        C${{ number_format($totales['total_pagar'], 2) }}
                    </td>
                </tr>
            </table>

            <div class="divider"></div>

            <!-- DATOS DE AUDITORÍA -->
            <table class="info-table" style="font-size: 8pt;">
               <!-- <tr>
                    <td class="bold" style="width: 55%;">TOTAL UNIDADES ENTREGADAS:</td>
                    <td class="text-right">number_format($factura['total_unidades'], 2) </td>
                </tr>-->
                <tr>
                    <td class="bold">CANTIDAD DE ÍTEMS:</td>
                    <td class="text-right">{{ $factura['total_items'] }}</td>
                </tr>
            </table>

            <div class="divider"></div>

            <!-- PIE DE PÁGINA -->
            <div class="text-center" style="margin-top: 8px; font-size: 8.5pt;">
                <div style="margin-top: 10px; font-weight: bold;">
                    {{ $esAnulada ? 'MOVIMIENTO DE INVENTARIO REVERTIDO' : '¡GRACIAS POR SU COMPRA!' }}
                </div>
                <div style="margin-top: 6px; font-weight: bold;">
                    ¡CALIDAD A SU MESA!
                </div>
            </div>
        </div>

    @endfor
</div>
