<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use App\Services\AlertaOperativaService;
use Carbon\Carbon;

class logoutController extends Controller
{
    public function logout(Request $request)
    {
        $user     = Auth::user();
        $fkTienda = session('user_fkTienda');

        if ($user) {
            // 1. VALIDAR CAJA ABIERTA (Cajeros)
            $turnoAbierto = DB::table('ArqueoCaja as a')
                ->join('cash_registers as cr', 'cr.id', '=', 'a.fkCaja')
                ->where('a.user_id', $user->id)
                ->whereRaw("TRIM(UPPER(a.Estatus)) = 'A'")
                ->select('a.idArqueoCaja', 'a.fkTienda', 'a.created_at', 'cr.Nombre as nombre_caja')
                ->first();

            if ($turnoAbierto) {
                if (!$request->boolean('forzar_logout')) {
                    return redirect()
                        ->route('cash.index')
                        ->with('alerta_caja_abierta', [
                            'idArqueoCaja' => $turnoAbierto->idArqueoCaja,
                            'nombre_caja'  => $turnoAbierto->nombre_caja,
                            'fecha'        => Carbon::parse($turnoAbierto->created_at)->format('d/m/Y H:i'),
                        ]);
                }

                Log::warning('CIERRE_SESION_CON_CAJA_ABIERTA', [
                    'user_id'      => $user->id,
                    'idArqueoCaja' => $turnoAbierto->idArqueoCaja,
                ]);
            }

            // 2. VALIDAR ÓRDENES INICIADAS SIN CERRAR (Técnicos)
            $pendientesTecnico = AlertaOperativaService::verificarOrdenesTecnicoPendientes($user->id, $fkTienda);

            if ($pendientesTecnico) {
                // Enviar mensaje al teléfono del técnico (personas.telefono)
                AlertaOperativaService::notificarTecnicoPorTelefono($pendientesTecnico, 'Intento de cierre de sesión');

                if (!$request->boolean('forzar_logout')) {
                    $listaOrdenes = $pendientesTecnico['ordenes']
                        ->map(fn($o) => '#' . ($o->numero_orden ?? $o->id))
                        ->implode(', ');

                    return redirect()
                        ->back()
                        ->with('alerta_tecnico_ordenes', [
                            'tecnico'  => $pendientesTecnico['tecnico']->tecnico_nombre,
                            'telefono' => $pendientesTecnico['tecnico']->telefono ?? 'Sin teléfono registrado',
                            'total'    => $pendientesTecnico['total'],
                            'ordenes'  => $listaOrdenes,
                        ]);
                }
            }
        }

        Session::flush();
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
