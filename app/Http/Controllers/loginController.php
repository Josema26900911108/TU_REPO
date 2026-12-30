<?php

namespace App\Http\Controllers;

use App\Http\Requests\loginRequest;
use App\Models\Tienda;
use Illuminate\Support\Facades\Auth;

class loginController extends Controller
{
    public function index(){

        return view('auth.login');
    }

      public function login(loginRequest $request)
    {
        if (Auth::attempt(['email' => $request->email, 'password' => $request->password, 'status' => 1])) {
            // Validar credenciales
            if (!Auth::validate($request->only('email', 'password'))) {
                return redirect()->to('login')->withErrors('Credenciales incorrectas');
            }
            if ($request->idTienda == null) {
                return redirect()->to('login')->withErrors('Debe seleccionar una tienda');
            }

            // Consultar datos de la tienda y su EstatusContable
            $centro = Tienda::leftJoin('centro', 'tienda.fkCentro', '=', 'centro.id')
                ->where('tienda.idTienda', $request->idTienda)
                ->select(
                    'centro.codigo',
                    'tienda.logo',
                    'tienda.Nombre as nombreTienda',
                    'tienda.EstatusContable'
                )
                ->first();

            if (!$centro) {
                Auth::logout();
                return redirect()->to('login')->withErrors('La tienda seleccionada no existe.');
            }

            // Si la tienda está Desactivada ('D'), bloquear acceso total
            if ($centro->EstatusContable === 'D') {
                Auth::logout();
                return redirect()->route('login')
                    ->with('Error', "La empresa {$centro->nombreTienda} se encuentra desactivada en el sistema.");
            }

            // Crear una sesión
            $user = Auth::getProvider()->retrieveByCredentials($request->only('email', 'password'));
            Auth::login($user);
            $user->idtienda = $request->idTienda;

            $tienda = $request->idTienda;

            // Almacenar en la sesión
            session([
                'nombreUsuario' => $user->name,
                'user_fkTienda' => $tienda ?? null,
                'idTienda'      => $tienda ?? null,
                'logo'          => $user->logo ?? $centro->logo ?? null,
                'centro'        => ($centro && $centro->codigo) ? $centro->codigo : null,
            ]);

            // Si la tienda está Bloqueada por falta de pago ('B'):
            // - Al dueño (permiso gestionar-mi-suscripcion) lo lleva directo a subir su comprobante.
            // - A cualquier otro usuario operativo le impide ingresar.
            if ($centro->EstatusContable === 'B') {
                if ($user->can('gestionar-mi-suscripcion')) {
                    return redirect()->route('suscripcion.cliente')
                        ->with('error', "El acceso operativo de {$centro->nombreTienda} está bloqueado por falta de pago (Estatus B). Sube tu comprobante de depósito para reactivar el sistema.");
                }

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('Error', "El sistema de {$centro->nombreTienda} se encuentra temporalmente bloqueado por falta de pago. Comunícate con el administrador de tu empresa.");
            }

            return redirect()->route('panel')->with('success', 'Bienvenido ' . $user->name);
        } else {
            return redirect()->route('login')
                ->with('Error', 'No se pudo iniciar sesion favor validar Correo, Contraseña, y validar si usuario esta activo en sistema.');
        }
    }


}
