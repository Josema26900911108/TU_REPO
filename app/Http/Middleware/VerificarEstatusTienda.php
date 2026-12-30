<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VerificarEstatusTienda
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return $next($request);
        }

        // Permitir siempre las rutas de suscripción, logout y administración SaaS
        if ($request->routeIs('suscripcion.*', 'logout')) {
            return $next($request);
        }

        $fkTienda = (int) session('user_fkTienda');
        if ($fkTienda > 0) {
            $tienda = DB::table('tienda')->where('idTienda', $fkTienda)->select('EstatusContable', 'Nombre')->first();

            if ($tienda) {
                if ($tienda->EstatusContable === 'D') {
                    Auth::logout();
                    return redirect()->route('login')->withErrors(['email' => 'Esta empresa se encuentra desactivada (D). Contacta a soporte.']);
                }

                if ($tienda->EstatusContable === 'B') {
                    return redirect()->route('suscripcion.cliente')
                        ->with('error', 'Tu suscripción mensual venció tras los 7 días de plazo (Estatus B). Sube tu comprobante de pago para desbloquear el sistema.');
                }
            }
        }

        return $next($request);
    }
}
