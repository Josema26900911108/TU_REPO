<?php

namespace App\Http\Controllers;

use App\Models\ReglaPrecio;
use App\Models\Producto;
use App\Models\ReglaPrecioAplicacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\FacadesDB;


class ReglaPrecioController extends Controller
{


public function index()
{
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    $fkTienda = session('user_fkTienda') ?? auth()->user()->idTienda ?? auth()->user()->tienda_id ?? 1;

    // Filtramos usando el scope activas()
    $reglas = ReglaPrecio::with(['productos', 'productoBonificado'])
        ->activas()
        ->where('fkTienda', $fkTienda)
        ->orderBy('created_at', 'desc')
        ->get();

    return view('reglas.index', compact('reglas'));
}



public function create()
{
            $fkTienda = session('user_fkTienda');

    // Obtenemos los productos de la tienda para llenar el select de la vista
    $productos = Producto::where('fkTienda', $fkTienda)
                         ->where('estado', 1)
                         ->orderBy('nombre', 'asc')
                         ->get();

    return view('reglas.create', compact('productos'));
}

public function show($id)
{
    $regla = ReglaPrecio::with('productos')->activas()->findOrFail($id);
    return view('reglas.show', compact('regla'));
}

public function store(Request $request)
{
    if (!auth()->check()) {
        return redirect()->back()->withErrors(['error' => 'Debes iniciar sesión para realizar esta acción.']);
    }

    $fkTienda = auth()->user()->fkTienda ?? auth()->user()->idTienda ?? auth()->user()->tienda_id ?? 1;

    $validated = $request->validate([
        'nombre'                   => 'required|string|max:255',
        'tipo_regla'               => 'required|in:escala_cantidad,bonificacion,combo_mixto,descuento_fijo',
        'cantidad_minima'          => 'required|integer|min:1',
        'cantidad_paso'            => 'nullable|integer|min:1',
        'tipo_beneficio'           => 'required|in:precio_fijo,porcentaje,unidad_gratis,eleccion_libre',
        'valor_beneficio'          => 'required|numeric|min:0',
        'producto_bonificacion_id' => 'nullable|exists:productos,id',
        'fecha_inicio'             => 'nullable|date',
        'fecha_fin'                => 'nullable|date|after_or_equal:fecha_inicio',
        'prioritaria'              => 'required|boolean',
        'requiere_confirmacion'    => 'required|boolean',
        'productos'                => 'required|array',
        'productos.*'              => 'exists:productos,id'
    ]);

    $productoRegaloId = ($request->tipo_regla === 'bonificacion' && $request->tipo_beneficio === 'unidad_gratis')
        ? $request->producto_bonificacion_id
        : null;

    DB::beginTransaction();

    try {
        $regla = ReglaPrecio::create([
            'nombre'                   => $validated['nombre'],
            'tipo_regla'               => $validated['tipo_regla'],
            'cantidad_minima'          => $validated['cantidad_minima'],
            'cantidad_paso'            => $validated['cantidad_paso'] ?? null,
            'tipo_beneficio'           => $validated['tipo_beneficio'],
            'valor_beneficio'          => $validated['valor_beneficio'],
            'producto_bonificacion_id' => $productoRegaloId,
            'fecha_inicio'             => $validated['fecha_inicio'] ?? null,
            'fecha_fin'                => $validated['fecha_fin'] ?? null,
            'prioritaria'              => $validated['prioritaria'],
            'requiere_confirmacion'    => $validated['requiere_confirmacion'],
            'fkTienda'                 => $fkTienda,
            'activo'                   => true,
        ]);

        $regla->productos()->attach($validated['productos']);

        DB::commit();
        return redirect()->route('reglas.index')->with('success', 'Regla de precio creada y asociada correctamente.');

    } catch (\Exception $e) {
        DB::rollBack();
        return redirect()->back()->withErrors(['error' => 'Error en la base de datos: ' . $e->getMessage()]);
    }
}
    /**
     * Asignar una regla existente a un producto específico.
     */
    public function asignarAProducto(Request $request)
    {
        $producto = Producto::findOrFail($request->producto_id);
        $producto->reglasPrecios()->syncWithoutDetaching($request->regla_id);        
        return response()->json(['message' => 'Regla vinculada al producto']);
    }

public function destroy($id)
{
    $regla = ReglaPrecio::findOrFail($id);
    $regla->update(['activo' => false]);

    return response()->json(['message' => 'Regla eliminada correctamente']);
}

}
