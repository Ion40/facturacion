<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class PermisosMenu extends Component
{
    public $menuItems = [];
    public $readyToLoad = false;

    public function getListeners()
    {
        $userId = Auth::id();
        return [
            "echo:user-permissions.{$userId},PermisosEvent" => 'refreshPermissions',
        ];
    }

    public function mount()
    {
        //$this->loadMenu();
    }

    // Este método se llamará automáticamente después del primer renderizado
    public function initMenu()
    {
        // Aquí va tu consulta a la DB
        $this->loadMenu();
        $this->readyToLoad = true;
    }

    public function loadMenu()
    {
        $results = DB::table('permissions_user as pu')
            ->join('permissions as p', 'p.id', '=', 'pu.permission_id')
            ->leftJoin('modules as m', 'm.id', '=', 'pu.module_id')
            ->leftJoin('modules as m1', 'm1.id', '=', 'm.parent_id')
            ->where('pu.permission_id', 1)
            ->where('pu.user_id', Auth::id())
            ->where('m.show_menu', 1)
            ->select([
                'pu.permission_id',
                'pu.module_id',
                'm.name as module_name',
                'm1.id as parent_id',
                'm1.name as parent_name',
                'm1.icon_class as parent_icon',
                'm1.order_menu as parent_order',
                'm.icon_class as module_icon',
                'm.url_path',
                'm.order_menu as module_order'
            ])
            ->get();

        $menu = [];

        foreach ($results as $row) {
            if ($row->parent_id) {
                if (!isset($menu[$row->parent_id])) {
                    $menu[$row->parent_id] = [
                        'name' => $row->parent_name,
                        'icon' => $row->parent_icon,
                        'order' => $row->parent_order,
                        'submodules' => []
                    ];
                }
                $menu[$row->parent_id]['submodules'][] = $row;
            } else {
                if (!isset($menu[$row->module_id])) {
                    $menu[$row->module_id] = [
                        'name' => $row->module_name,
                        'icon' => $row->module_icon,
                        'url' => $row->url_path,
                        'order' => $row->module_order,
                        'submodules' => []
                    ];
                }
            }
        }

        $menu = collect($menu)->sortBy('order')->all();

        foreach ($menu as $id => $item) {
            if (!empty($item['submodules'])) {
                $menu[$id]['submodules'] = collect($item['submodules'])
                    ->sortBy('module_order')
                    ->values()
                    ->all();
            }
        }

        $this->menuItems = $menu;
    }

    public function navegar($urlPath)
    {
        return redirect()->to(url($urlPath));
        /*if ($hasIframe) {
            // REDIRIGIR AL COMPONENTE VISOR
            // Asumiendo que tu ruta se llama 'report-viewer'
            return redirect()->to(url('/report-viewer/' . $urlPath));
        } else {
            // REDIRIGIR A LA RUTA REGISTRADA
            return redirect()->to(url($urlPath));
        }*/
    }

    public function refreshPermissions()
    {
        Log::info('Refrescando menú para el usuario '.Auth::id());
        //1. Recargar el menú
        $this->loadMenu();

        //2. Validacion Real-time
        $currentPath = request()->segment(1); // Obtiene el primer segmento de la URL

        //Buscamos el ID del modulo de la pagina actual
        $module = DB::table('modules')->where('url_path', $currentPath)->first();

        if ($module) {
            // Si ya no tiene el permiso de visualizar, lo expulsamos
            if  (!auth()->user()->tienePermiso($module->id,1)) {
                session()->flash('error', 'No tienes permisos para acceder a este modulo. Acceso denegado.');
                return $this->redirect(route('users.profile'), navigate: true);
            }
        }

        //3. Notificar al usuario sutilmente
        $this->dispatch('notify', ['type' => 'info', 'message' => 'Tus permisos han sido actualizados.']);
    }

    public function render()
    {
        return view('livewire.side-nav');
    }
}
