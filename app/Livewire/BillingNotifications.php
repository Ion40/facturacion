<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\SolicitudAutorizacion;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use App\Events\SellerRequestEvent;
use Illuminate\Support\Facades\Log;

class BillingNotifications extends Component
{
    public $notificaciones;
    public int $contador = 0;

    public function mount()
    {
        $this->cargarNotificaciones();
    }

    public function cargarNotificaciones()
    {
        $this->notificaciones = SolicitudAutorizacion::with('solicitante')
            ->where('estado', 'pendiente')
            ->latest()
            ->get();

        $this->contador = $this->notificaciones->count();
    }

    #[On('echo:notificaciones,SellerRequestEvent')]
    public function refrescarNotificaciones()
    {
        Log::info('Evento SellerRequestEvent recibido en BillingNotifications Livewire component.');
        $this->cargarNotificaciones();
    }

    public function render()
    {
        return view('livewire.billing-notifications');
    }
}
