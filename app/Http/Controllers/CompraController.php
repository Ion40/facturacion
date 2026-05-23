<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\UnidadesMedida;
use Illuminate\Http\Request;

class CompraController extends Controller
{
    public function index()
    {
        $categorias = Categoria::all();
        $unidades = UnidadesMedida::all();
        return view('compras.index', compact('categorias', 'unidades'));
    }
}
