@props(['data' => []])

@php
    $empresa = $data['empresa'] ?? [];
    $factura = $data['factura'] ?? [];
    $items   = $data['items'] ?? [];
    $totales = $data['totales'] ?? [];
    $esAnulada = (strtoupper($factura['estado'] ?? '') === 'ANULADA');
@endphp

<div class="ticket-wrapper">
    <style>
        /* Estilos específicos de impresión térmica */
        .ticket-wrapper {
            width: 76mm; /* Optimizado para papel de 80mm */
            margin: 0 auto;
            padding: 5px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 9pt;
            line-height: 1.2;
            color: #000;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }

        .ticket-header { margin-bottom: 10px; }
        .ticket-title { font-size: 11pt; font-weight: bold; }

        .info-table, .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        .info-table td { font-size: 8.5pt; vertical-align: top; }

        .items-table th {
            border-bottom: 1px dashed #000;
            font-size: 8.5pt;
            padding: 3px 0;
        }

        .items-table td {
            padding: 4px 0;
            font-size: 8.5pt;
            vertical-align: top;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        .banner-estado {
            border: 1px solid #000;
            padding: 4px;
            margin: 5px 0;
            font-size: 10pt;
            font-weight: bold;
        }

        .banner-anulado {
            background-color: #000;
            color: #fff;
        }

        .totals-container {
            width: 100%;
            margin-top: 5px;
        }

        .totals-container td {
            padding: 2px 0;
        }

        /* Ocultar elementos innecesarios al imprimir en papel físico */
        @media print {
            body * {
                visibility: hidden;
            }
            .ticket-wrapper, .ticket-wrapper * {
                visibility: visible;
            }
            .ticket-wrapper {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>

    <!-- ENCABEZADO DE LA EMPRESA -->
    <div class="ticket-header text-center">
        <div class="ticket-title">{{ strtoupper($empresa['nombre']) }}</div>
        <div>{{ $empresa['direccion'] }}</div>
        @if($empresa['ruc']) <div>RUC: {{ $empresa['ruc'] }}</div> @endif
        @if($empresa['telefono']) <div>TEL: {{ $empresa['telefono'] }}</div> @endif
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
            <td class="bold">LISTA REF:</td>
            <td>{{ $factura['lista_precios'] }}</td>
        </tr>
    </table>

    <!-- BANNER DINÁMICO DE ESTADO DE LA FACTURA -->
    <div class="text-center banner-estado {{ $esAnulada ? 'banner-anulado' : '' }}">
        *** {{ $esAnulada ? 'FACTURA ANULADA' : 'COMPROBANTE ORIGINAL' }} ***
    </div>

    <div class="divider"></div>

    <!-- DESGLOSE DE PRODUCTOS (VENTAS_DETALLE) -->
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
                    <span style="font-size: 7.5pt; display:block; color:#444;">Cod: {{ $item['codigo'] }}</span>
                </td>
                <td class="text-right">{{ number_format($item['cantidad'], 2) }}</td>
                <td class="text-right">{{ number_format($item['precio'], 2) }}</td>
                <td class="text-right bold">{{ number_format($item['total'], 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="divider"></div>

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
            <td class="text-right bold" style="border-top: 1px solid #000; padding-top: 2px;">
                C${{ number_format($totales['total_pagar'], 2) }}
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- DATOS DE AUDITORÍA DE INVENTARIO -->
    <table class="info-table" style="font-size: 8pt;">
        <tr>
            <td class="bold" style="width: 55%;">TOTAL UNIDADES ENTREGADAS:</td>
            <td class="text-right">{{ number_format($factura['total_unidades'], 2) }}</td>
        </tr>
        <tr>
            <td class="bold">CANTIDAD DE ÍTEMS:</td>
            <td class="text-right">{{ $factura['total_items'] }}</td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- PIE DE PÁGINA -->
    <div class="text-center" style="margin-top: 8px; font-size: 8.5pt;">
        <div>Facturado por: {{ $factura['facturador'] }}</div>
        <div style="margin-top: 10px; font-weight: bold;">
            {{ $esAnulada ? 'MOVIMIENTO DE INVENTARIO REVERTIDO' : '¡GRACIAS POR SU PREFERENCIA!' }}
        </div>

        <!--<div style="margin-top: 35px;">
            <div>_______________________________</div>
            <div style="font-size: 7.5pt; margin-top: 3px;">
                {{ $esAnulada ? 'FIRMA AUTORIZACIÓN ANULADO' : 'FIRMA CONFORME RECEPCIÓN' }}
            </div>
        </div>-->
    </div>
</div>
