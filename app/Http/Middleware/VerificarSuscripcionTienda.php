<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class VerificarSuscripcionTienda
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $fkTienda = (int) (session('user_fkTienda') ?: session('idTienda'));
        if ($fkTienda <= 0) {
            return $next($request);
        }

        // Rutas permitidas incluso cuando la tienda está bloqueada ('B') para que el dueño pueda pagar o cerrar sesión
        $rutasPermitidas = [
            'suscripcion.cliente',
            'suscripcion.subir',
            'suscripcion.pdf',
            'saas.planes.configurador',
            'saas.planes.guardar',
            'saas.planes.auditoria.csv',
            'login',
            'logout',
        ];



        if ($request->routeIs($rutasPermitidas)) {
            return $next($request);
        }

        $tienda = DB::table('tienda')
            ->where('idTienda', $fkTienda)
            ->select('EstatusContable', 'Nombre')
            ->first();

        if (!$tienda) {
            return $next($request);
        }

        // Estatus 'D' (Desactivado): cerrar sesión inmediatamente
        if ($tienda->EstatusContable === 'D') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('Error', "La empresa {$tienda->Nombre} está desactivada.");
        }

        // Estatus 'B' (Bloqueado por falta de pago):
        // Solo el dueño con permiso 'gestionar-mi-suscripcion' puede permanecer en /mi-suscripcion;
        // cualquier otro usuario o intento de entrar a otro módulo es redirigido o expulsado.
        if ($tienda->EstatusContable === 'B') {
            if (Auth::user()->can('gestionar-mi-suscripcion')) {
                return redirect()->route('suscripcion.cliente')
                    ->with('error', "Sistema bloqueado por falta de pago (Estatus B). Sube tu comprobante de depósito para reactivar el servicio.");
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('Error', "El sistema de {$tienda->Nombre} está bloqueado por falta de pago. Contacta al administrador de tu empresa.");
        }

        return $next($request);
    }
}
