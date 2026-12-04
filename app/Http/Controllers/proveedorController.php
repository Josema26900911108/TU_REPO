<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePersonaRequest;
use App\Http\Requests\UpdateProveedoreRequest;
use App\Models\Documento;
use App\Models\Persona;
use App\Models\Proveedore;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class proveedorController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:ver-proveedore|crear-proveedore|editar-proveedore|eliminar-proveedore', ['only' => ['index']]);
        $this->middleware('permission:crear-proveedore', ['only' => ['create', 'store']]);
        $this->middleware('permission:editar-proveedore', ['only' => ['edit', 'update']]);
        $this->middleware('permission:eliminar-proveedore', ['only' => ['destroy']]);
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $proveedores = Proveedore::with('persona.documento')->get();
        return view('proveedore.index',compact('proveedores'));
    }

    public function obtener(Request $request)
{
    $search = trim($request->input('search', ''));
    $fkTienda = session('user_fkTienda');

    $query = Proveedore::with('persona')
        ->where('fkTienda', $fkTienda)
        ->whereHas('persona', function ($q) use ($search) {
            $q->where('estado', 1);
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('razon_social', 'LIKE', "%{$search}%")
                        ->orWhere('numero_documento', 'LIKE', "%{$search}%");
                });
            }
        });

    return response()->json($query->limit(25)->get());
}

public function storeRapido(Request $request)
{
    $request->validate([
        'documento_id'     => 'required|integer',
        'numero_documento' => 'required|string|max:20',
        'razon_social'     => 'required|string|max:80',
        'direccion'        => 'nullable|string|max:80',
        'telefono'         => 'nullable|string|max:20',
    ]);

    return DB::transaction(function () use ($request) {
        $fkTienda = session('user_fkTienda');
        $numDoc = trim($request->numero_documento);

        // 1. Buscar si la persona ya existe por NIT/CUI
        $persona = Persona::where('numero_documento', $numDoc)->first();

        if ($persona) {
            $persona->estado = 1;
            if (empty($persona->telefono) && !empty($request->telefono)) {
                $persona->telefono = $request->telefono;
            }
            if (empty($persona->direccion) && !empty($request->direccion)) {
                $persona->direccion = $request->direccion;
            }
            $persona->save();
        } else {
            $persona = new Persona();
            $persona->razon_social     = $request->razon_social;
            $persona->direccion        = $request->direccion ?: 'Ciudad';
            $persona->tipo_persona     = 'juridica';
            $persona->estado           = 1;
            $persona->documento_id     = $request->documento_id;
            $persona->numero_documento = $numDoc;
            $persona->telefono         = $request->telefono;
            $persona->save();
        }

        // 2. Crear únicamente el registro de Proveedor en la tienda actual si aún no existía
        $proveedor = Proveedore::where('persona_id', $persona->id)
            ->where('fkTienda', $fkTienda)
            ->first();

        if (!$proveedor) {
            $proveedor = new Proveedore();
            $proveedor->persona_id = $persona->id;
            $proveedor->fkTienda   = $fkTienda;
            $proveedor->save();
        }

        return response()->json([
            'success' => true,
            'proveedor' => [
                'id'               => $proveedor->id,
                'numero_documento' => $persona->numero_documento,
                'razon_social'     => $persona->razon_social,
            ]
        ]);
    });
}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $documentos = Documento::all();
        return view('proveedore.create',compact('documentos'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePersonaRequest $request)
    {
        try {
                            if(!Auth::check()){
            return redirect()->route('login');
        }

            DB::beginTransaction();
            $persona = Persona::create($request->validated());
            $persona->proveedore()->create([
                'persona_id' => $persona->id
            ]);
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
        }

        return redirect()->route('proveedores.index')->with('success', 'Proveedor registrado');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Proveedore $proveedore)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $proveedore->load('persona.documento');
        $documentos = Documento::all();
        return view('proveedore.edit',compact('proveedore','documentos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProveedoreRequest $request, Proveedore $proveedore)
    {
        try{
                            if(!Auth::check()){
            return redirect()->route('login');
        }

            DB::beginTransaction();

            Persona::where('id',$proveedore->persona->id)
            ->update($request->validated());

            DB::commit();
        }catch(Exception $e){
            DB::rollBack();
        }

        return redirect()->route('proveedores.index')->with('success','Proveedor editado');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }
        
        $message = '';
        $persona = Persona::find($id);
        if ($persona->estado == 1) {
            Persona::where('id', $persona->id)
                ->update([
                    'estado' => 0
                ]);
            $message = 'Proveedor eliminado';
        } else {
            Persona::where('id', $persona->id)
                ->update([
                    'estado' => 1
                ]);
            $message = 'Proveedor restaurado';
        }

        return redirect()->route('proveedores.index')->with('success', $message);
    }
}
