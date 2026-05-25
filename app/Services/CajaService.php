<?php

namespace App\Services;

use App\Models\CajaSesion;
use App\Models\Estado;
use Carbon\Carbon;

class CajaService
{
    /**
     * Valida si existe una caja abierta GLOBAL el día de hoy.
     * Ya no importa qué usuario la abrió, solo que el negocio tenga su caja activa hoy.
     *
     * @return bool
     */
    public function tieneCajaAbiertaHoy(): bool
    {
        $hoy = Carbon::today(); // Obtiene la fecha de hoy desde las 00:00:00

        //obtener estado
        $estado = Estado::where("nombre_estado", "ACTIVA")->first();

        return CajaSesion::where('id_estado', $estado->id_estado) // 1 = Estado 'ACTIVA'
        ->whereNull('fecha_cierre')
            ->whereDate('fecha_apertura', $hoy) // Válida que se haya abierto hoy
            ->exists();
    }

    /**
     * Obtiene la sesión de caja que se encuentra abierta el día de hoy.
     * Ideal para amarrar las facturas y compras a la caja del día.
     *
     * @return CajaSesion|null
     */
    public function obtenerCajaActivaHoy(): ?CajaSesion
    {
        $hoy = Carbon::today();

        //obtener estado
        $estado = Estado::where("nombre_estado", "ACTIVA")->first();

        return CajaSesion::where('id_estado', $estado->id_estado)
            ->whereNull('fecha_cierre')
            ->whereDate('fecha_apertura', $hoy)
            ->first();
    }

    /**
     * REGLA DE NEGOCIO EXTRA: Verifica si dejaron una caja abierta de días anteriores.
     * Útil para obligar al cajero a cerrar la caja del día anterior antes de abrir una nueva.
     *
     * @return bool
     */
    public function tieneCajaOlvidadaAbierta(): bool
    {
        $hoy = Carbon::today();

        //obtener estado
        $estado = Estado::where("nombre_estado", "ACTIVA")->first();

        return CajaSesion::where('id_estado', $estado->id_estado)
            ->whereNull('fecha_cierre')
            ->whereDate('fecha_apertura', '<', $hoy) // Abierta antes de hoy
            ->exists();
    }
}
