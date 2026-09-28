<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Modules;

class ModulesTableSeeder extends Seeder
{
    public function run(): void
    {
        $structure = [
            'Usuarios' => [
                ['name' => 'Permisos', 'icon' => 'ri-shield-keyhole-line', 'url' => 'permission.index'],
                ['name' => 'Usuarios', 'icon' => 'ri-user-3-line', 'url' => 'users.index'],
            ],
            'Productos' => [
                ['name' => 'Categorías', 'icon' => 'ri-file-list-2-line', 'url' => 'categoria'],
                ['name' => 'Unidad Medida', 'icon' => 'ri-menu-unfold-line', 'url' => 'umedida'],
                ['name' => 'Listas de precios', 'icon' => 'ri-price-tag-line', 'url' => 'listaPrecio'],
                ['name' => 'Productos', 'icon' => 'ri-box-2-fill', 'url' => 'productos'],
            ],
            'Facturación' => [
                ['name' => 'Facturación', 'icon' => 'ri-hand-coin-line', 'url' => 'ventas'],
                ['name' => 'Lista de Facturas', 'icon' => 'ri-shopping-bag-3-line', 'url' => 'ventas.listaVentas'],
            ],
            'Compras' => [
                ['name' => 'Registrar Compras', 'icon' => 'ri-shopping-cart-line', 'url' => 'compras'],
            ],
            'Arqueo' => [
                ['name' => 'Arqueo', 'icon' => 'ri-money-cny-box-line', 'url' => 'arqueo'],
            ],
            'Seguridad' => [
                ['name' => 'Backups', 'icon' => 'ri-database-2-line', 'url' => 'backups.index'],
            ],
        ];

        foreach ($structure as $parentName => $children) {
            $parent = Modules::firstOrCreate(
                ['name' => $parentName, 'parent_id' => null],
                ['show_menu' => true, 'order_menu' => 0]
            );

            foreach ($children as $child) {
                Modules::firstOrCreate(
                    ['name' => $child['name'], 'parent_id' => $parent->id],
                    [
                        'icon_class' => $child['icon'],
                        'url_path' => $child['url'], // Guardamos el nombre de la ruta
                        'show_menu' => true,
                        'order_menu' => 1
                    ]
                );
            }
        }
    }
}
