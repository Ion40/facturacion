<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Configuracion;
use Illuminate\Support\Facades\Log;

class AppConfig extends Component
{
    public $config;
    public array $show;
    //propiedad para las cuentas bancarias decodificadas
    public array $cuentasBancarias = [];

    public function mount($show = null)
    {
        $this->show = $show;
        $this->cargarConfiguracion();
    }

    public function cargarConfiguracion()
    {
        $this->config = Configuracion::firstOrFail();

        // Verificamos el contenido de cuentas_bancarias
        $data = $this->config['cuentas_bancarias'];

        if (isset($data)) {
            // Si ya es un array, lo asignamos directamente.
            // Si es un string, lo decodificamos.
            if (is_array($data)) {
                $this->cuentasBancarias = $data;
            } else {
                $decoded = json_decode($data, true);
                $this->cuentasBancarias = is_array($decoded) ? $decoded : [];
            }
        }

        Log::info('Cargando configuración en AppConfig Livewire component.' . $this->config['logo']);
    }

    #[On('echo:app-config-updated,AppConfigUpdated')]
    public function refrescarConfiguracion()
    {
        Log::info('Evento AppConfigUpdated recibido en AppConfig Livewire component.');
        $this->cargarConfiguracion();
    }

    public function render()
    {
        return view('livewire.app-config', [
            'cuentas' => $this->cuentasBancarias
        ]);
    }
}
