@props(['cierreData' => []])

@php
    $empresa   = $cierreData['empresa'] ?? [];
    $caja      = $cierreData['caja'] ?? [];
    $auditoria = $cierreData['auditoria'] ?? [];
    $desglose  = $cierreData['desglose'] ?? [];
@endphp

<div class="print-container">
    <style>
        .print-container {
            --print-ink: #000;
            --print-border: #000;
            color: var(--print-ink);
        }

        html[data-bs-theme="dark"] .print-container {
            --print-ink: #fff;
            --print-border: #fff;
            color: var(--print-ink);
        }

        .cierre-wrapper {
            width: 76mm;
            margin: 0 auto;
            padding: 5px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 9pt;
            line-height: 1.3;
            color: var(--print-ink);
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .divider { border-top: 1px dashed var(--print-border); margin: 6px 0; }

        .totals-table { width: 100%; border-collapse: collapse; }
        .totals-table td { padding: 2px 0; font-size: 8.5pt; }

        .banner-cierre {
            /*border: 1px solid #000;*/
            padding: 5px;
            margin: 8px 0;
            font-size: 10pt;
            font-weight: bold;
            /*background-color: #fff;
            color: #000;*/
        }

        @media print {
            body * { visibility: hidden; }
            .print-container, .print-container * { visibility: visible; }
            .print-container { position: absolute; left: 0; top: 0; width: 100%; }
        }
    </style>

    <div class="cierre-wrapper">
        <div class="text-center">
            <div class="bold" style="font-size: 11pt;">{{ strtoupper($empresa['nombre']) }}</div>
            <div>{{ $empresa['direccion'] }}</div>
            <div>TEL: {{ $empresa['telefono'] }}</div>
        </div>

        <div class="text-center banner-cierre">
            *** ARQUEO / CIERRE DE CAJA ***
        </div>

        <table class="totals-table">
            <tr><td class="bold" style="width: 40%;">Nº APERTURA:</td><td>{{ str_pad($caja['id_apertura'] ?? 0, 5, '0', STR_PAD_LEFT) }}</td></tr>
            <tr><td class="bold">CAJERO:</td><td>{{ strtoupper($caja['cajero'] ?? 'S/N') }}</td></tr>
            <tr><td class="bold">APERTURA:</td><td>{{ $caja['fecha_apertura'] ?? 'N/A' }}</td></tr>
            <tr><td class="bold">CIERRE:</td><td>{{ $caja['fecha_cierre'] ?? 'N/A' }}</td></tr>
            @if(isset($caja['tasa_cambio_aplicada']))
                <tr><td class="bold">T. CAMBIO:</td><td>C$ {{ number_format($caja['tasa_cambio_aplicada'], 2) }}</td></tr>
            @endif
        </table>

        <div class="divider mt-2 mb-2"></div>

        <div class="bold" style="margin-bottom: 4px;">CONCILIACIÓN DE EFECTIVO (GAVETA)</div>
        <table class="totals-table">
            <tr>
                <td style="width: 65%;">(+) FONDO APERTURA:</td>
                <td class="text-right">C${{ number_format($caja['monto_apertura'] ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td>(+) VENTAS EFECTIVO:</td>
                <td class="text-right">C${{ number_format($caja['ventas_efectivo'] ?? 0, 2) }}</td>
            </tr>
            <!--<tr>
                <td>(+) ENTRADAS MANUALES:</td>
                <td class="text-right">C$ number_format($caja['ingresos_manuales'] ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td>(-) SALIDAS MANUALES/COMPRAS:</td>
                <td class="text-right">C$number_format($caja['egresos_manuales'] ?? 0, 2) }}</td>
            </tr>-->
            <tr class="bold" style="font-size: 9.5pt;">
                <td style="border-top: 1px dashed var(--print-border); padding-top: 4px;">(=) EFECTIVO ESPERADO:</td>
                <td class="text-right" style="border-top: 1px dashed var(--print-border); padding-top: 4px;">C${{ number_format($caja['efectivo_esperado'] ?? 0, 2) }}</td>
            </tr>
        </table>

        @if(count($desglose) > 0)
            <div class="divider"></div>
            <div class="bold" style="margin-bottom: 4px;">DESGLOSE FÍSICO CONTADO</div>
            <table class="totals-table">
                @foreach($desglose as $detalle)
                    <tr>
                        <td style="width: 55%;">
                            {{ $detalle['moneda'] === 'USD' ? 'US$' : 'C$' }} {{ number_format((float) $detalle['denominacion'], 2) }} × {{ $detalle['cantidad'] }}
                        </td>
                        <td class="text-right">C$ {{ number_format((float) $detalle['equivalente_nio'], 2) }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        <table class="totals-table" style="margin-top: 5px;">
            <tr><td class="bold">EFECTIVO CONTADO:</td><td class="text-right">C$ {{ number_format((float) ($caja['efectivo_contado'] ?? 0), 2) }}</td></tr>
            <tr><td class="bold">DIFERENCIA:</td><td class="text-right">C$ {{ number_format((float) ($caja['diferencia'] ?? 0), 2) }}</td></tr>
        </table>

        @if(!empty($caja['observaciones']))
            <div class="divider"></div>
            <div class="bold">OBSERVACIONES</div>
            <div>{{ $caja['observaciones'] }}</div>
        @endif

        <div class="divider mt2 mb-2"></div>

        <div class="bold" style="margin-bottom: 4px;">FLUJOS INFORMATIVOS (FUERA DE CAJA)</div>
        <table class="totals-table">
            <tr>
                <td style="width: 65%;">VENTAS TARJETA (POS):</td>
                <td class="text-right">C${{ number_format($caja['ventas_tarjeta'] ?? 0, 2) }}</td>
            </tr>
            <!--<tr>
                <td>COMPRAS TARJETA (CORP):</td>
                <td class="text-right">C$ number_format($caja['compras_tarjeta'] ?? 0, 2) }}</td>
            </tr>
            <tr>
                <td class="bold text-info">COMPRAS BOLSILLO (SOCIO):</td>
                <td class="text-right bold text-info">C$ number_format($caja['compras_bolsillo'] ?? 0, 2) }}</td>
            </tr>-->
            <tr class="bold">
                <td style="border-top: 1px solid var(--print-border); padding-top: 2px;">TOTAL NETO VENDIDO EFFECT+CARD:</td>
                <td class="text-right" style="border-top: 1px solid var(--print-border); padding-top: 2px;">C${{ number_format($caja['total_neto_dia'] ?? 0, 2) }}</td>
            </tr>
        </table>

        <div class="divider"></div>

        <!--<div class="bold" style="margin-bottom: 4px;">AUDITORÍA DE OPERACIONES</div>
        <table class="totals-table">
            <tr>
                <td style="width: 65%;">FACTURAS EMITIDAS:</td>
                <td class="text-right"> $auditoria['cant_facturadas'] ?? 0 }} u.</td>
            </tr>
            <tr>
                <td>FACTURAS ANULADAS:</td>
                <td class="text-right"> $auditoria['cant_anuladas'] ?? 0 }} u.</td>
            </tr>
            <tr>
                <td>TOTAL ANULADO:</td>
                <td class="text-right">C$number_format($auditoria['total_anulado'] ?? 0, 2) }}</td>
            </tr>
        </table>

        <div class="divider"></div>-->

        <div style="margin-top: 45px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td class="text-center" style="width: 50%; font-size: 8pt;">
                        <span style="border-top: 1px solid var(--print-border); padding-top: 3px; display: inline-block; width: 85%;">Firma Cajero</span>
                    </td>
                    <td class="text-center" style="width: 50%; font-size: 8pt;">
                        <span style="border-top: 1px solid var(--print-border); padding-top: 3px; display: inline-block; width: 85%;">Firma Supervisor</span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="text-center bold" style="margin-top: 25px; font-size: 8.5pt;">
            -- FIN DEL REPORTE --
        </div>
    </div>
</div>
