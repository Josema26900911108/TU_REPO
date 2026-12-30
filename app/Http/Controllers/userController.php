<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Models\Tecnico;
use Exception;
use GuzzleHttp\Psr7\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Crypt;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;

class userController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:ver-user|crear-user|editar-user|eliminar-user', ['only' => ['index']]);
        $this->middleware('permission:crear-user', ['only' => ['create', 'store']]);
        $this->middleware('permission:editar-user', ['only' => ['edit', 'update']]);
        $this->middleware('permission:eliminar-user', ['only' => ['destroy']]);
    }
    /**
     * Display a listing of the resource.
     */
    public function getTiendasByEmail(Request $request)
    {
             

        $email = $request->email;

        // Verificar que el correo electrónico no esté vacío
        if (empty($email)) {
            return response()->json(['message' => 'El correo electrónico no puede estar vacío.'], 400);
        }

        // Suponiendo que la tabla `usuario_tienda` tiene el campo `fkUsuario`
        $tiendas = DB::table('users as u')
            ->join('usuario_tienda as ut', 'u.id', '=', 'ut.fkUsuario')
            ->join('tienda as t', 'ut.fkTienda', '=', 't.idTienda')
            ->where('u.email', $email)
            ->whereNotIn('ut.Estatus', ['EB', 'EI']) // Excluir estados
            ->select('t.Nombre', 't.idTienda') // Seleccionar los campos necesarios
            ->distinct()
            ->get();

        // Comprobar si se encontraron tiendas
        if ($tiendas->isEmpty()) {
            return response()->json(['message' => 'No se encontraron tiendas para el usuario'], 404);
        }

        // Opcional: si quieres almacenar los nombres en una variable
        $nombresTiendas = $tiendas->pluck('Nombre');

        return response()->json($tiendas);
    }


    public function index()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }
    $Estatus = session('user_estatus');
    if ($Estatus == 'ER') {
        $users = User::all();
    }else{
        $fkTienda = session('user_fkTienda');
        $fkusuario = Auth::id();
        $users= User::join('usuario_tienda as ut', 'users.id', '=', 'ut.fkUsuario')
        ->where('users.name', '!=', 'root')
            ->wherein('ut.fkTienda', function ($query) use ($fkusuario) {
                $query->select('fkTienda')
                    ->from('usuario_tienda')
                    ->where('fkUsuario', $fkusuario);
            })
            ->select('users.*')
            ->distinct()
            ->get();
    }


        return view('user.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $fkTienda = (int) session('user_fkTienda');
        $roles    = session('user_estatus') === 'ER'
            ? Role::all()
            : Role::where('fkTienda', $fkTienda)->get();

            return view('user.create', compact('roles'));

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda  = (int) session('user_fkTienda');
        $errorCupo = $this->validarCupoUsuarioPorRol($fkTienda, (string) $request->role);
        if ($errorCupo) {
            return back()->withInput()->with('error', $errorCupo);
        }

        try {
            DB::beginTransaction();

            $imageBase64 = null;

            if ($request->hasFile('image')) {
                $file    = $request->file('image');
                $manager = new ImageManager(new GdDriver());

                $processedImage = $manager->read($file->getPathname())
                    ->resize(300, 300, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    })
                    ->toWebp(50);

                $imageBase64 = $processedImage->toDataUri();
            }

            $datosUsuario = [
                'name'     => trim($request->name),
                'email'    => trim($request->email),
                'telefono' => trim((string) $request->telefono) ?: null,
                'password' => Hash::make($request->password),
                'status'   => 1,
                'logo'     => $imageBase64,
            ];

            // Crear usuario
            $user = User::create($datosUsuario);

            // Asignar su rol
            $user->assignRole($request->role);

            // Vincular usuario activo a la tienda en usuario_tienda
            DB::table('usuario_tienda')->updateOrInsert(
                ['fkUsuario' => $user->id, 'fkTienda' => $fkTienda],
                [
                    'Estatus'            => 'A',
                    'FechaIngreso'       => now(),
                    'FechaActualizacion' => now(),
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ]
            );

            DB::commit();

            return redirect()->route('users.index')->with('success', 'Usuario registrado correctamente.');
        } catch (Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al registrar usuario: ' . $e->getMessage());
        }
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
    public function edit(User $user)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = (int) session('user_fkTienda');
        $roles    = session('user_estatus') === 'ER'
            ? Role::all()
            : Role::where('fkTienda', $fkTienda)->get();

            return view('user.edit', compact('user','roles'));

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user)
{
    try {
                        if(!Auth::check()){
            return redirect()->route('login');
        }
        $fkTienda  = (int) session('user_fkTienda');
        $errorCupo = $this->validarCupoUsuarioPorRol($fkTienda, (string) $request->role, (int) $user->id);
        if ($errorCupo) {
            return back()->withInput()->with('error', $errorCupo);
        }

        DB::beginTransaction();

        $data = $request->all();

        // --- Actualizar contraseña si viene ---
        if (!empty($request->password)) {
            $data['password'] = Hash::make($request->password);
        } else {
            unset($data['password']);
        }

// --- Actualizar imagen si viene ---
if ($request->hasFile('image')) {
    $file = $request->file('image');
    
    // 1. Inicializa el manager con el driver de GD
    $manager = new ImageManager(new GdDriver());

    // 2. Lee, redimensiona y convierte la foto a WebP ligera
    $processedImage = $manager->read($file->getPathname())
        ->resize(300, 300, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
        })
        ->toWebp(50); // Compresión eficiente al 50%

    // 3. Generamos el Base64 limpio (Data URI completo)
    $base64String = $processedImage->toDataUri();

    // 4. Asignamos el mismo Base64 optimizado a ambos campos del arreglo
    $data['image'] = $base64String;
    $data['logo'] = $base64String;
}


        // --- Actualizar usuario ---
        $user->update($data);

        // --- Actualizar rol ---
        $user->syncRoles([$request->role]);

        DB::commit();

    } catch (Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Error: '.$e->getMessage());
    }

    return redirect()->route('users.index')->with('success','Usuario editado correctamente');
}

public function guardarFirmaUsuario(Request $request)
{
    try {
        // 1. Validar que se reciba un ID de usuario existente y la firma
        $request->validate([
            'id' => 'required|exists:users,id',
            'firma_base64' => 'required'
        ]);

        // 2. Buscar el registro del usuario en la base de datos local
        $usuario = \App\Models\User::findOrFail($request->input('id'));

        if ($request->has('firma_base64') && !empty($request->input('firma_base64'))) {
            $image_data = $request->input('firma_base64');
            
            // 3. Separar y aislar la cadena Base64 pura (eliminando el encabezado "data:image/...")
            $image_split = explode(',', $image_data);
            
            // Si el JavaScript envía el prefijo, tomamos solo el contenido; si no, lo dejamos intacto
            $firmaLimpia = isset($image_split[1]) ? trim($image_split[1]) : trim($image_data);

            // 4. Actualizar directamente el campo de texto en la tabla local
            $usuario->firma = $firmaLimpia;
            $usuario->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Firma del usuario guardada en base de datos local con éxito.'
            ]);
        }

        return response()->json(['status' => 'error', 'message' => 'No se recibieron datos de la firma.'], 400);

    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
}



    /**
     * Remove the specified resource from storage.
     */
public function destroy(string $id)
{
    try {
        $user     = User::findOrFail($id);
        $fkTienda = (int) session('user_fkTienda');

        if ($user->status == 1) {
            // Desactivar usuario -> libera su silla inmediatamente
            $user->update(['status' => 0]);
            DB::table('usuario_tienda')
                ->where('fkUsuario', $user->id)
                ->where('fkTienda', $fkTienda)
                ->update(['Estatus' => 'I', 'FechaBaja' => now(), 'updated_at' => now()]);

            $tecnico = Tecnico::where('fkuser', $user->id)->first();
            if ($tecnico) {
                $tecnico->update(['especialidad' => 'INACTIVO']);
            }

            return redirect()->route('users.index')->with('success', 'Usuario desactivado correctamente. Su licencia quedó disponible.');
        } else {
            // Restaurar usuario -> validar que haya cupo libre antes de reactivar
            $rolActual = (string) ($user->getRoleNames()->first() ?? 'Perfil Operativo');
            $errorCupo = $this->validarCupoUsuarioPorRol($fkTienda, $rolActual, (int) $user->id);
            if ($errorCupo) {
                return back()->with('error', $errorCupo);
            }

            $user->update(['status' => 1]);
            DB::table('usuario_tienda')
                ->where('fkUsuario', $user->id)
                ->where('fkTienda', $fkTienda)
                ->update(['Estatus' => 'A', 'FechaBaja' => null, 'updated_at' => now()]);

            return redirect()->route('users.index')->with('success', 'Usuario restaurado y activado correctamente.');
        }
    } catch (\Exception $e) {
        return back()->with('error', 'Error al cambiar estado del usuario: ' . $e->getMessage());
    }
}

    /**
     * Valida si la tienda tiene cupos disponibles para el perfil del rol elegido
     * (solo cuenta usuarios activos: users.status = 1 y usuario_tienda.Estatus = 'A').
     */
    private function validarCupoUsuarioPorRol(int $fkTienda, string $nombreRol, ?int $excluirUserId = null): ?string
    {
        $rolUpper = mb_strtoupper($nombreRol);
        $perfil   = 'OPERATIVO';

        if (str_contains($rolUpper, 'CORPORATIVO')) {
            $perfil = 'CORPORATIVO';
        } elseif (str_contains($rolUpper, 'GERENCIAL') || str_contains($rolUpper, 'ADMINISTRADOR')) {
            $perfil = 'GERENCIAL';
        } elseif (str_contains($rolUpper, 'ADMINISTRATIVO')) {
            $perfil = 'ADMINISTRATIVO';
        } elseif (str_contains($rolUpper, 'TÉCNICO') || str_contains($rolUpper, 'TECNICO')) {
            $perfil = 'TECNICO';
        } elseif (str_contains($rolUpper, 'AUDITOR')) {
            $perfil = 'AUDITOR';
        }


        // Si el usuario ya tiene acceso activo en otra tienda con rol Corporativo, no consume cupo duplicado
        if ($excluirUserId && $perfil === 'CORPORATIVO') {
            $yaActivoEnCorp = DB::table('usuario_tienda')
                ->where('fkUsuario', $excluirUserId)
                ->where('Estatus', 'A')
                ->exists();
            if ($yaActivoEnCorp) {
                return null;
            }
        }

        $planesCtrl = new \App\Http\Controllers\PlanesSaasController();
        $resumen    = $planesCtrl->obtenerResumenUsuariosYCupos($fkTienda);
        $cupos      = $resumen['cupos_por_perfil'] ?? [];
        $cupoPerfil = (int) ($cupos[$perfil] ?? 1);

        // Contar cuántos usuarios activos (status = 1) ya ocupan ese perfil en la tienda
        $activosPerfil = DB::table('users as u')
            ->join('usuario_tienda as ut', 'ut.fkUsuario', '=', 'u.id')
            ->join('model_has_roles as mhr', function ($j) {
                $j->on('mhr.model_id', '=', 'u.id')
                  ->where('mhr.model_type', '=', 'App\\Models\\User');
            })
            ->join('roles as r', function ($j) use ($fkTienda) {
                $j->on('r.id', '=', 'mhr.role_id')
                  ->where('r.fkTienda', '=', $fkTienda);
            })
            ->where('ut.fkTienda', $fkTienda)
            ->where('ut.Estatus', 'A')
            ->where('u.status', 1)
            ->when($excluirUserId, fn ($q) => $q->where('u.id', '!=', $excluirUserId))
            ->where(function ($q) use ($perfil) {
                if ($perfil === 'GERENCIAL') {
                    $q->where('r.name', 'LIKE', '%Gerencial%')->orWhere('r.name', 'LIKE', '%administrador%');
                } elseif ($perfil === 'ADMINISTRATIVO') {
                    $q->where('r.name', 'LIKE', '%Administrativo%');
                } elseif ($perfil === 'CORPORATIVO') {
                    $q->where('r.name', 'LIKE', '%Corporativo%');
                } elseif ($perfil === 'TÉCNICO') {
                    $q->where('r.name', 'LIKE', '%Tecnico%');
                } elseif ($perfil === 'AUDITOR') {
                    $q->where('r.name', 'LIKE', '%Auditor%');
                } else {
                    $q->where('r.name', 'LIKE', '%Operativo%');
                }
            })
            ->distinct('u.id')
            ->count('u.id');

        if ($activosPerfil >= $cupoPerfil) {
            return "Has alcanzado el límite de usuarios activos para el perfil {$perfil} ({$activosPerfil} de {$cupoPerfil} cupos contratados). Amplía tus licencias en Mi Suscripción -> Personalizar Mi Plan (USD).";
        }

        return null;
    }

}
