<?php

namespace App\Http\Controllers;

use App\Support\Categorias;
use Illuminate\Http\Request;

class ElementController extends Controller
{
    private function cfg(string $categoria): array
    {
        abort_unless(isset(Categorias::MAP[$categoria]), 404);

        return Categorias::MAP[$categoria];
    }

    public function index(string $categoria)
    {
        $cfg = $this->cfg($categoria);

        return view('elementos.index', ['categoria' => $categoria, 'cfg' => $cfg, 'itens' => $cfg['model']::latest()->paginate(15)]);
    }

    public function store(Request $request, string $categoria)
    {
        $cfg = $this->cfg($categoria);
        $cfg['model']::create($request->validate(['name' => ['required', 'string', 'max:500'], 'description' => ['nullable', 'string', 'max:2000']]));

        return back()->with('ok', 'Fragmento acrescentado ao arquivo.');
    }

    public function destroy(string $categoria, int $id)
    {
        $this->cfg($categoria)['model']::findOrFail($id)->delete();

        return back()->with('ok', 'Fragmento devolvido ao vazio.');
    }
}
