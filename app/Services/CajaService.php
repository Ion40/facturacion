<?php

namespace App\Services;

use App\Models\CajaSesion;
use App\Models\Estado;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class CajaService
{
    /**
     * Obtiene el id de un estado de caja sin asumir que el catálogo conserva
     * ids numéricos fijos.
     */
    public function obtenerIdEstado(string $nombre): ?int
    {
        $estado = Estado::where('nombre_estado', strtoupper($nombre))->first();

        return $estado?->id_estado;
    }

    /**
     * Base común para consultar sesiones abiertas.
     */
    protected function consultaCajasAbiertas(): Builder
    {
        $idEstadoActivo = $this->obtenerIdEstado('ACTIVA');

        return CajaSesion::query()
            ->where('id_estado', $idEstadoActivo)
            ->whereNull('fecha_cierre');
    }

    /**
     * Valida si existe una caja abierta el día de hoy.
     *
     * @return bool
     */
    public function tieneCajaAbiertaHoy(): bool
    {
        return (bool) $this->obtenerCajaActivaActual();
    }

    /**
     * Obtiene la caja activa actual. La fecha solo define si es la caja
     * operativa de hoy; no se usa para localizar una apertura histórica.
     *
     * @return CajaSesion|null
     */
    public function obtenerCajaActivaActual(): ?CajaSesion
    {
        return $this->consultaCajasAbiertas()
            ->whereDate('fecha_apertura', Carbon::today())
            ->orderBy('id_apertura')
            ->first();
    }

    /**
     * Alias de compatibilidad para los módulos existentes de ventas y compras.
     */
    public function obtenerCajaActivaHoy(): ?CajaSesion
    {
        return $this->obtenerCajaActivaActual();
    }

    /**
     * Obtiene una apertura exacta, independientemente de su fecha o estado.
     */
    public function obtenerCajaPorApertura(int $idApertura): ?CajaSesion
    {
        return CajaSesion::query()->find($idApertura);
    }

    /**
     * Obtiene cajas abiertas cuya fecha de apertura ya pasó.
     */
    public function obtenerCajasPendientesCierre(): \Illuminate\Support\Collection
    {
        return $this->consultaCajasAbiertas()
            ->whereDate('fecha_apertura', '<', Carbon::today())
            ->orderBy('fecha_apertura')
            ->get();
    }

    /**
     * REGLA OPERATIVA: Verifica si dejaron una caja abierta de días anteriores.
     *
     * @return bool
     */
    public function tieneCajaOlvidadaAbierta(): bool
    {
        return $this->obtenerCajasPendientesCierre()->isNotEmpty();
    }

    /**
     * Obtiene el historial de cajas cerradas con filtros disponibles para
     * auditoría. Sucursal y terminal no existen en la estructura actual.
     */
    public function consultaHistorialCajas(array $filtros = []): Builder
    {
        $idEstadoCerrada = $this->obtenerIdEstado('CERRADA');

        return CajaSesion::query()
            ->with(['usuario', 'estado', 'cierre.usuarioCierre'])
            ->where('id_estado', $idEstadoCerrada)
            ->whereNotNull('fecha_cierre')
            ->when(array_key_exists('estado', $filtros) && $filtros['estado'] !== '', function (Builder $query) use ($filtros) {
                $query->where('id_estado', $this->obtenerIdEstado((string) $filtros['estado']) ?? -1);
            })
            ->when(!empty($filtros['fecha_apertura_desde']), function (Builder $query) use ($filtros) {
                $query->whereDate('fecha_apertura', '>=', $filtros['fecha_apertura_desde']);
            })
            ->when(!empty($filtros['fecha_apertura_hasta']), function (Builder $query) use ($filtros) {
                $query->whereDate('fecha_apertura', '<=', $filtros['fecha_apertura_hasta']);
            })
            ->when(!empty($filtros['fecha_cierre_desde']), function (Builder $query) use ($filtros) {
                $query->whereDate('fecha_cierre', '>=', $filtros['fecha_cierre_desde']);
            })
            ->when(!empty($filtros['fecha_cierre_hasta']), function (Builder $query) use ($filtros) {
                $query->whereDate('fecha_cierre', '<=', $filtros['fecha_cierre_hasta']);
            })
            ->when(!empty($filtros['id_usuario']), function (Builder $query) use ($filtros) {
                $query->where('id_usuario', $filtros['id_usuario']);
            })
            ->orderByDesc('fecha_cierre');
    }

    /**
     * Obtiene todos los cierres históricos para usos que no requieren paginación.
     */
    public function obtenerHistorialCajas(array $filtros = []): \Illuminate\Support\Collection
    {
        return $this->consultaHistorialCajas($filtros)->get();
    }

    /**
     * Valida la pertenencia de una caja al contexto que puede administrarla.
     * El esquema actual no tiene sucursal ni terminal, por lo que la relación
     * disponible es usuario propietario o rol administrador.
     */
    public function usuarioPuedeGestionarCaja(CajaSesion $caja, ?User $usuario = null): bool
    {
        $usuario ??= auth()->user();

        if (!$usuario) {
            return false;
        }

        return (int) $caja->id_usuario === (int) $usuario->id_usuario
            || $usuario->hasRol('ADMINISTRADOR');
    }
}
