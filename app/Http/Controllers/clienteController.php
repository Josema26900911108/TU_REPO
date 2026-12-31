<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller; // Asegúrate de que esta línea esté presente

use Illuminate\Http\Request;
use App\Http\Requests\StorePersonaRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Http\Requests\StoreClienteExistenteRequest;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Documento;
use App\Models\Persona;
use App\Models\Tecnico;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class clienteController extends Controller
{
    public function __construct()
    {
        // Aplicar middleware de permisos
        $this->middleware('permission:ver-cliente', ['only' => ['index']]);
        $this->middleware('permission:crear-cliente', ['only' => ['create', 'store', 'exist']]);
        $this->middleware('permission:editar-cliente', ['only' => ['edit', 'update']]);
        $this->middleware('permission:eliminar-cliente', ['only' => ['destroy']]);

    }

    public function buscarPersonaPorNit(Request $request)
{
    $nit = trim($request->input('numero_documento', ''));
    if ($nit === '') {
        return response()->json(['found' => false]);
    }

    $persona = Persona::where('numero_documento', $nit)->first();

    if ($persona) {
        return response()->json([
            'found'   => true,
            'persona' => [
                'documento_id'     => $persona->documento_id,
                'razon_social'     => $persona->razon_social,
                'direccion'        => $persona->direccion,
                'telefono'         => $persona->telefono,
            ]
        ]);
    }

    return response()->json(['found' => false]);
}

public function index()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $clientes = Cliente::with(['persona.documento'])
        ->whereHas('persona')
        ->get()
        ->unique('persona_id');

    return view('cliente.index', compact('clientes'));
}

    public function show($id)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        // Lógica para mostrar un cliente específico
        $cliente = Cliente::find($id);
        return redirect()->route('clientes.index')->with('success', 'Cliente registrado');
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
        $numDoc = trim($request->numero_documento);

        // 1. Buscar si la persona ya existe por NIT/CUI
        $persona = Persona::where('numero_documento', $numDoc)->first();

        if ($persona) {
            // Reutilizar persona existente: asegurar que esté activa y completar teléfono/dirección si faltaban
            $persona->estado = 1;
            if (empty($persona->telefono) && !empty($request->telefono)) {
                $persona->telefono = $request->telefono;
            }
            if (empty($persona->direccion) && !empty($request->direccion)) {
                $persona->direccion = $request->direccion;
            }
            $persona->save();
        } else {
            // Crear persona nueva solo si no existía
            $persona = new Persona();
            $persona->razon_social     = $request->razon_social;
            $persona->direccion        = $request->direccion ?: 'Ciudad';
            $persona->tipo_persona     = 'natural';
            $persona->estado           = 1;
            $persona->documento_id     = $request->documento_id;
            $persona->numero_documento = $numDoc;
            $persona->telefono         = $request->telefono;
            $persona->save();
        }

        // 2. Crear únicamente el registro de Cliente si esa persona aún no era cliente
        $cliente = Cliente::where('persona_id', $persona->id)->first();
        if (!$cliente) {
            $cliente = new Cliente();
            $cliente->persona_id = $persona->id;
            $cliente->save();
        }

        return response()->json([
            'success' => true,
            'cliente' => [
                'id'               => $cliente->id,
                'numero_documento' => $persona->numero_documento,
                'razon_social'     => $persona->razon_social,
            ]
        ]);
    });
}
public function create()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $documentos = Documento::orderBy('id')
        ->get()
        ->unique('tipo_documento') // Ajusta al nombre de tu columna (ej. tipo_documento o nombre)
        ->values();

    return view('cliente.create', compact('documentos'));
}

    public function store(StorePersonaRequest $request)
    {
        try {
                            if(!Auth::check()){
            return redirect()->route('login');
        }

            DB::beginTransaction();
            $persona = Persona::create($request->validated());
            $persona->cliente()->create([
                'persona_id' => $persona->id
            ]);
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al registrar cliente: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al registrar el cliente.');
        }

        return redirect()->route('clientes.index')->with('success', 'Cliente registrado');
    }

    public function exist(StoreClienteExistenteRequest $request)
    {
        try {

                        if(!Auth::check()){
            return redirect()->route('login');
        }

            DB::beginTransaction();

            // Buscar la persona existente
            $persona = Persona::where('id', $request->persona_id)->firstOrFail();
            
            // Verificar si ya existe en clientes
        if ($persona->cliente()->exists()) {
            return response()->json(['error' => 'La persona ya está registrada como cliente.'], 422);
        }

            // Registrar como cliente
            $persona->cliente()->create(['persona_id' => $persona->id]);
            DB::commit();

            return redirect()->route('clientes.index')->with('success', 'Cliente registrado exitosamente.');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al registrar cliente existente - Persona ID: ' . $request->persona_id . ' - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al registrar el cliente.');
        }
    }
public function edit(Cliente $cliente)
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $cliente->load('persona.documento');
    $docActualId = $cliente->persona->documento_id ?? null;

    $documentos = Documento::orderByRaw("CASE WHEN id = ? THEN 0 ELSE 1 END, id ASC", [$docActualId])
        ->get()
        ->unique('tipo_documento') // Ajusta al nombre de tu columna
        ->values();

    return view('cliente.edit', compact('cliente', 'documentos'));
}

    public function update(UpdateClienteRequest $request, Cliente $cliente)
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            DB::beginTransaction();
            $datos = $request->validated();
            $datos['telefono'] = $request->input('telefono');

            Persona::where('id', $cliente->persona->id)->update($datos);
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar cliente: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al actualizar el cliente.');
        }

        return redirect()->route('clientes.index')->with('success', 'Cliente editado');
    }

    
public function obtenerClientes()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $personas = Persona::where('estado', 1)
        ->whereDoesntHave('cliente')
        ->select('id', 'numero_documento', 'razon_social')
        ->orderBy('razon_social')
        ->get()
        ->unique('numero_documento')
        ->values();

    return response()->json($personas);
}

    public function listaClientes(Request $request)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $query = Cliente::with('persona')->orderBy('persona.nombre', 'asc');

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->whereHas('persona', function ($q) use ($search) {
                $q->where('nombre', 'like', "%$search%");
            });
        }

        $clientes = $query->paginate(10); // Paginar los resultados
        return response()->json($clientes);
    }

    public function destroy(string $id)
    {
        try {
                            if(!Auth::check()){
            return redirect()->route('login');
        }

            $persona = Persona::findOrFail($id);
            $nuevoEstado = $persona->estado == 1 ? 0 : 1;
            $mensaje = $nuevoEstado == 0 ? 'Cliente desactivado' : 'Cliente reactivado';

            $persona->update(['estado' => $nuevoEstado]);

            return redirect()->route('clientes.index')->with('success', $mensaje);
        } catch (Exception $e) {
            Log::error('Error al cambiar estado del cliente - ID: ' . $id . ' - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al cambiar el estado del cliente.');
        }
    }
}
