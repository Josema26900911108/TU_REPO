<?php

namespace App\Http\Controllers;
use App\Models\Comprobante;
use App\Models\CuentaContable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Models\DetalleComprobante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class detallecomprobanteController extends Controller
{
    public function create($comprobanteId)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        // Obtener tienda y estatus del usuario desde la sesión
        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        // Obtener el comprobante específico por su ID
        $comprobante = Comprobante::with(['tienda', 'detalles.cuentaContable'])
            ->where('id', $comprobanteId) // Filtra por ID
            ->where('fkTienda', $fkTienda)
            ->where('estado', 1)
            ->first(); // Cambia a first() si buscas un solo comprobante

        if (!$comprobante) {
            $comprobante = DB::table('comprobantes')
            ->where('id',$comprobanteId)
            ->get();
            $detallecomprobante=null;
        }else{
        // Consultar los detalles del comprobante
        $detallecomprobante = DetalleComprobante::where('fkComprobante', $comprobante->id)->get();
    }
        // Consultar las cuentas contables que tienen padre
        $cuentacontable = DB::table('cuentas_contables')
        ->where('fkTienda', $fkTienda)
            ->whereNotNull('padre_id') // Asegurar que no sea NULL
            ->get();

        // Retornar la vista con los datos necesarios
        return view('detallecomprobante.create', compact('cuentacontable', 'detallecomprobante', 'comprobante','comprobanteId'));
    }

public function updateNaturaleza(Request $request)
{
    try {
        $request->validate([
            'id'         => 'required|integer|exists:detalle_comprobantes,id',
            'Naturaleza' => 'required|string|in:D,H',
        ]);

        $idDetalle       = $request->input('id');
        $nuevaNaturaleza = $request->input('Naturaleza');

        DB::transaction(function () use ($idDetalle, $nuevaNaturaleza, $request) {
            $detalleAnterior    = DB::table('detalle_comprobantes')->where('id', $idDetalle)->first();
            $naturalezaAnterior = $detalleAnterior->Naturaleza;

            $teniaMovimientos = 0;
            if (\Illuminate\Support\Facades\Schema::hasTable('Folio')) {
                $teniaMovimientos = DB::table('Folio')
                    ->where('fkComprobante', $detalleAnterior->fkComprobante)
                    ->exists() ? 1 : 0;
            }

            DB::table('detalle_comprobantes')
                ->where('id', $idDetalle)
                ->update([
                    'Naturaleza' => $nuevaNaturaleza,
                    'updated_at' => now()
                ]);

            DB::table('auditoria_detalle_comprobantes')->insert([
                'fkDetalleComprobante' => $idDetalle,
                'fkComprobante'        => $detalleAnterior->fkComprobante,
                'fkUsuario'            => Auth::id(),
                'campo_modificado'     => 'Naturaleza',
                'valor_anterior'       => $naturalezaAnterior,
                'valor_nuevo'          => $nuevaNaturaleza,
                'tenia_movimientos'    => $teniaMovimientos,
                'ip_origen'            => $request->ip(),
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            $this->registrarNuevaVersionEstructura(
                $detalleAnterior->fkComprobante,
                "Actualización de Naturaleza en detalle #{$idDetalle} ({$naturalezaAnterior} -> {$nuevaNaturaleza})",
                $request->ip()
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Naturaleza actualizada y auditada correctamente.'
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Error al actualizar naturaleza: ' . $e->getMessage()
        ], 500);
    }
}


public function obtenerdetalles(Request $request)
{
    try {
        if (!Auth::check()) {
            return response()->json(['error' => 'No autenticado'], 401);
        }

        $comprobanteId = $request->idcomprobante;
        $fkTienda      = session('user_fkTienda');

        // Subconsulta limpia para obtener el saldo por cuenta en la tienda actual
        $saldosSub = DB::table('DetalleFolio as df')
            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
            ->where('f.fkTienda', $fkTienda)
            ->select(
                'df.fkCuenetaContable',
                DB::raw("COALESCE(SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE -df.Monto END), 0) as saldo_disponible")
            )
            ->groupBy('df.fkCuenetaContable');

        $detallecomprobante = DB::table('detalle_comprobantes as dc')
            ->join('cuentas_contables as cc', 'cc.id', '=', 'dc.fkCuentaContable')
            ->leftJoinSub($saldosSub, 'saldos', function ($join) {
                $join->on('saldos.fkCuenetaContable', '=', 'cc.id');
            })
            ->where('dc.fkComprobante', $comprobanteId)
            ->select(
                'dc.id as id_detalle',
                'cc.id as idcuentacontable',
                'cc.formula as codigo_cuenta',
                'dc.formula',
                'cc.nombre',
                'dc.nombre as descripcion_detalle',
                'dc.Naturaleza',
                'dc.valorminimo as resultado',
                'dc.tipo_arqueo',
                DB::raw('COALESCE(saldos.saldo_disponible, 0) as saldo_disponible')
            )
            ->get();

        return response()->json($detallecomprobante);
    } catch (\Throwable $e) { // \Throwable captura también errores fatales de PHP/clases
        return response()->json([
            'error'   => 'Error al ejecutar la consulta',
            'detalle' => $e->getMessage()
        ], 500);
    }
}


    public function create2()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }
        
        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        if ($Estatus == 'ER') {
            $comprobante = Comprobante::all('tienda')
            ->where('estado',1)
            ->latest()
            ->get();
        } else {
            // Filtrar los productos solo por la tienda del usuario
            $comprobante = Comprobante::with([
                'tienda' // Incluye la tienda en la consulta
            ])->where('fkTienda', $fkTienda)
            ->where('estado',1)
            ->latest()->get();
        }
        //$comprobante = Comprobante::all();
        return view('detallecomprobante.create', compact('comprobante'));
    }
    public function store(Request $request)
    {
try {
        $request->validate([
            'arraynombre.*'          => 'required|string|max:255',
            'arrayNaturaleza.*'      => 'required|string|max:2',
            'arrayformula.*'         => 'required|string|max:255',
            'arrayvalorminimo.*'     => 'required|numeric|min:0',
            'arraycuentacontable_id.*' => 'nullable|exists:cuentas_contables,id',
            'arraytipo_arqueo.*'     => 'nullable|string|max:15',
        ]);

        $arraycomprobanteId    = $request->input('arrayidcomprobante');
        $arraynombres          = $request->input('arraynombre');
        $arrayformulas         = $request->input('arrayformula');
        $arrayvaloresminimos   = $request->input('arrayvalorminimo');
        $arraycuentascontables = $request->input('arraycuentacontable_id');
        $arraynaturalezas      = $request->input('arrayNaturaleza');
        $arraytiposArqueo      = $request->input('arraytipo_arqueo', []);

        $comprobanteId = $arraycomprobanteId[0] ?? null;

        DB::transaction(function () use ($comprobanteId, $arraynombres, $arrayformulas, $arrayvaloresminimos, $arraycuentascontables, $arraynaturalezas, $arraytiposArqueo, $request) {
            DetalleComprobante::where('fkComprobante', $comprobanteId)->delete();

            foreach ($arraynombres as $index => $nombre) {
                $tipoArq = $arraytiposArqueo[$index] ?? 'NO_APLICA';

                DB::table('detalle_comprobantes')->insert([
                    'nombre'           => (string) $nombre,
                    'formula'          => (string) $arrayformulas[$index],
                    'Naturaleza'       => (string) $arraynaturalezas[$index],
                    'valorminimo'      => (float) $arrayvaloresminimos[$index],
                    'fkComprobante'    => $comprobanteId,
                    'fkCuentaContable' => $arraycuentascontables[$index] ?? null,
                    'tipo_arqueo'      => ($tipoArq === 'NO_APLICA') ? null : $tipoArq,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            // Registrar nueva versión de toda la estructura guardada
            $this->registrarNuevaVersionEstructura(
                $comprobanteId,
                'Actualización general de estructura del comprobante',
                $request->ip()
            );
        });

        return redirect()->route('comprobante.index')->with('success', 'Se ha agregado Exitosamente');

        } catch (Exception $e) {
            Log::error('Error al crear detalle de comprobante: '.$e->getMessage());
            return redirect()->back()->withInput()->withErrors(['error' => 'Ocurrió un error al crear el detalle de comprobante.']);
        }

    }

private function registrarNuevaVersionEstructura($comprobanteId, $motivo, $ip)
{
    $ahora = now();

    // 1. Obtener el último número de versión registrado para este comprobante
    $ultimaVersion = DB::table('comprobante_estructura_versiones')
        ->where('fkComprobante', $comprobanteId)
        ->max('numero_version') ?? 0;

    // 2. Cerrar la vigencia de la versión activa anterior
    DB::table('comprobante_estructura_versiones')
        ->where('fkComprobante', $comprobanteId)
        ->whereNull('vigente_hasta')
        ->update([
            'vigente_hasta' => $ahora,
            'updated_at'    => $ahora,
        ]);

    // 3. Capturar el snapshot completo de la estructura actual
    $estructuraActual = DB::table('detalle_comprobantes')
        ->where('fkComprobante', $comprobanteId)
        ->get();

    // 4. Insertar la nueva versión vigente con los nombres exactos de tus columnas
    DB::table('comprobante_estructura_versiones')->insert([
        'fkComprobante'       => $comprobanteId,
        'numero_version'      => $ultimaVersion + 1,
        'fkUsuario'           => Auth::id(),
        'motivo_cambio'       => $motivo,
        'snapshot_estructura' => json_encode($estructuraActual, JSON_UNESCAPED_UNICODE),
        'vigente_desde'       => $ahora,
        'vigente_hasta'       => null,
        'ip_origen'           => $ip,
        'created_at'          => $ahora,
        'updated_at'          => $ahora,
    ]);
}


    
public function edit(Comprobante $comprobante) {
    if (!$comprobante) {
        return redirect()->route('comprobante.index')->with('error', 'Comprobante no encontrado');
    }

    $Estatus = session('user_estatus');
    $comprobanteId = $comprobante->id;

    // Agregamos 'cuentaContable' al método with() separated por una coma
    if ($Estatus == 'ER') {
        $detallecomprobante = DetalleComprobante::with(['tienda', 'cuentaContable'])
            ->where('fkComprobante', $comprobanteId)
            ->get();
    } else {
        $detallecomprobante = DetalleComprobante::with(['tienda', 'cuentaContable'])
            ->where('fkComprobante', $comprobanteId)
            ->get();
    }

    if ($detallecomprobante->isEmpty()) { // Es mejor usar isEmpty() para colecciones de Eloquent
        return redirect()->route('comprobante.index')->with('error', 'Detalle de comprobante no encontrado');
    }

    $cuentacontable = DB::table('cuentas_contables')
        ->whereNotNull('padre_id')
        ->get();

    return view('detallecomprobante.edit', compact('comprobante', 'cuentacontable', 'detallecomprobante', 'comprobanteId'));
}
public function updateArqueo(Request $request)
{
    try {
        $request->validate([
            'id'          => 'required|integer|exists:detalle_comprobantes,id',
            'tipo_arqueo' => 'required|string|in:NO_APLICA,CE,VO,CC,D,OG,CH,VA',
        ]);

        $idDetalle = $request->input('id');
        $valor     = ($request->input('tipo_arqueo') === 'NO_APLICA') ? null : $request->input('tipo_arqueo');

        DB::transaction(function () use ($idDetalle, $valor, $request) {
            // 1. Obtener estado anterior antes de modificar
            $detalleAnterior = DB::table('detalle_comprobantes')->where('id', $idDetalle)->first();
            $valorAnterior   = $detalleAnterior->tipo_arqueo;

            // 2. Verificar si el comprobante ya tiene movimientos contables registrados en folios
            $teniaMovimientos = DB::table('DetalleFolio')
                ->where('fkCuenetaContable', $detalleAnterior->fkComprobante)
                ->exists() ? 1 : 0;

            // 3. Actualizar la fila en detalle_comprobantes
            DB::table('detalle_comprobantes')
                ->where('id', $idDetalle)
                ->update([
                    'tipo_arqueo' => $valor,
                    'updated_at'  => now()
                ]);

            // 4. Registrar el cambio puntual en auditoria_detalle_comprobantes (columnas exactas)
            DB::table('auditoria_detalle_comprobantes')->insert([
                'fkDetalleComprobante' => $idDetalle,
                'fkComprobante'        => $detalleAnterior->fkComprobante,
                'fkUsuario'            => Auth::id(),
                'campo_modificado'     => 'tipo_arqueo',
                'valor_anterior'       => $valorAnterior ?? 'NO_APLICA',
                'valor_nuevo'          => $valor ?? 'NO_APLICA',
                'tenia_movimientos'    => $teniaMovimientos,
                'ip_origen'            => $request->ip(),
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            // 5. Registrar el snapshot general en comprobante_estructura_versiones
            $this->registrarNuevaVersionEstructura(
                $detalleAnterior->fkComprobante,
                'Actualización de tipo de arqueo en detalle #' . $idDetalle . ' (' . ($valorAnterior ?? 'NO_APLICA') . ' -> ' . ($valor ?? 'NO_APLICA') . ')',
                $request->ip()
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Tipo de arqueo actualizado y auditado correctamente.'
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Error al actualizar tipo de arqueo: ' . $e->getMessage()
        ], 500);
    }
}


}
