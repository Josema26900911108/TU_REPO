<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cash_registers;
use App\Models\Tienda;
use App\Models\Comprobante;
use App\Models\EvidenciaFotograficaArqueo;
use App\Http\Requests\UpdateCashRegisterRequest;
use App\Http\Requests\StoreCashRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Exception;

class CashRegisterController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:ver-caja|crear-caja|editar-caja|eliminar-caja', ['only' => ['index']]);
        $this->middleware('permission:crear-caja', ['only' => ['create', 'store', 'abrirTurno']]);
        $this->middleware('permission:editar-caja', ['only' => ['edit', 'update', 'cerrarTurno', 'trasladarCaja', 'depositarBanco']]);
        $this->middleware('permission:eliminar-caja', ['only' => ['destroy']]);
    }
public function index()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $fkTienda     = session('user_fkTienda');
    $esAdmin      = (session('user_estatus') === 'ER');
    $esSupervisor = auth()->user()->can('ver-todas-cajas');

    // 1. Cajas físicas disponibles
    $cajasQuery = Cash_registers::with('tienda');
    if (!$esAdmin) {
        $cajasQuery->where('fkTienda', $fkTienda);
        if (!$esSupervisor) {
            $cajasQuery->where(function ($q) {
                $q->whereNull('user_id')->orWhere('user_id', Auth::id());
            });
        }
    }
    $cajas = $cajasQuery->get();

    // Sincronizar remanente de cada caja desde el último turno cerrado si closing_amount está en 0
// Sincronizar remanente real de cada caja desde el último turno cerrado (CEF - monto_enviado)
foreach ($cajas as $caja) {
    $ultimoTurno = DB::table('ArqueoCaja')
        ->where('fkCaja', $caja->id)
        ->where('fkTienda', $caja->fkTienda)
        ->whereRaw("TRIM(UPPER(Estatus)) = 'C'")
        ->orderByDesc('idArqueoCaja')
        ->first();

    if ($ultimoTurno) {
        $cef           = floatval($ultimoTurno->CEF ?? 0);
        $enviado       = floatval($ultimoTurno->monto_enviado ?? 0);
        $remanenteReal = max(0, round($cef - $enviado, 2));
        $caja->closing_amount = $remanenteReal;
    } else {
        $caja->closing_amount = floatval($caja->closing_amount ?? 0);
    }
}

    // 2. Historial de Arqueos (Turnos) con verificación dinámica de columnas
    $tieneColumnaValores = Schema::hasColumn('ArqueoCaja', 'fkPersonaValores');

    $arqueosQuery = DB::table('ArqueoCaja as a')
        ->leftJoin('cash_registers as cr', 'a.fkCaja', '=', 'cr.id')
        ->leftJoin('tienda as t', 'a.fkTienda', '=', 't.idTienda')
        ->leftJoin('users as u', 'a.user_id', '=', 'u.id');

    if ($tieneColumnaValores) {
        $arqueosQuery->leftJoin('personas as pv', 'a.fkPersonaValores', '=', 'pv.id')
            ->select(
                'a.*',
                'cr.Nombre as nombre_caja',
                't.nombre as nombre_tienda',
                'u.name as nombre_cajero',
                'pv.razon_social as nombre_empresa_valores',
                'pv.numero_documento as nit_empresa_valores'
            );
    } else {
        $arqueosQuery->select(
            'a.*',
            'cr.Nombre as nombre_caja',
            't.nombre as nombre_tienda',
            'u.name as nombre_cajero'
        );
    }

    $arqueosQuery->orderByDesc('a.idArqueoCaja');

    if ($esAdmin) {
        // Admin global ve todo
    } elseif ($esSupervisor) {
        $arqueosQuery->where('a.fkTienda', $fkTienda);
    } else {
        $arqueosQuery->where('a.user_id', Auth::id());
    }

    $cashRegister = $arqueosQuery->get();

    // Cargar evidencias fotográficas agrupadas por idArqueoCaja
    $evidenciasPorArqueo = collect([]);
    if (Schema::hasTable('evidencia_fotografica_arqueo') && $cashRegister->isNotEmpty()) {
        $idsArqueos = $cashRegister->pluck('idArqueoCaja')->toArray();
        $evidenciasPorArqueo = DB::table('evidencia_fotografica_arqueo')
            ->whereIn('idArqueoCaja', $idsArqueos)
            ->get()
            ->groupBy('idArqueoCaja');
    }

    // 3. Catálogos filtrados ESTRICTAMENTE por la tienda activa ($fkTienda)
// 3. Catálogos filtrados por Tienda ($fkTienda) o Globales
$compQuery = Comprobante::where(function ($q) use ($fkTienda) {
    $q->where('fkTienda', $fkTienda)
      ->orWhereNull('fkTienda')
      ->orWhere('fkTienda', 0);
});

if (Schema::hasColumn('comprobantes', 'estado')) {
    $compQuery->where('estado', 1);
}

$todosComprobantes = $compQuery->get()->map(function ($c) {
    $rawClave = $c->ClaveVista ?? $c->clave_vista ?? '';
    $c->clave_limpia = strtoupper(trim($rawClave));
    return $c;
});

$comprobantesGasto    = $todosComprobantes->whereIn('clave_limpia', ['GC', 'AJ']);
$comprobantesDotacion = $todosComprobantes->whereIn('clave_limpia', ['DO', 'TR']);
$comprobantesTraslado = $todosComprobantes->whereIn('clave_limpia', ['TR']);
$comprobantesAjuste   = $todosComprobantes->whereIn('clave_limpia', ['AC', 'AJ']);
$comprobantesDeposito = $todosComprobantes->whereIn('clave_limpia', ['DI', 'BB']);
$comprobantesValores  = $todosComprobantes->whereIn('clave_limpia', ['EV', 'TR']);
$comprobantes         = $todosComprobantes;



    $cuentasQuery = DB::table('cuentas_contables');
    if (Schema::hasColumn('cuentas_contables', 'fkTienda')) {
        $cuentasQuery->where('fkTienda', $fkTienda);
    }
    if (Schema::hasColumn('cuentas_contables', 'estado')) {
        $cuentasQuery->where('estado', 1);
    }
    $cuentasContables = $cuentasQuery->get();

    // Bancos activos
    $bancos = collect([]);
    if (Schema::hasTable('bancos')) {
        $bancosQuery = DB::table('bancos');
        if (Schema::hasColumn('bancos', 'fkTienda')) {
            $bancosQuery->where('fkTienda', $fkTienda);
        }
        $bancos = $bancosQuery->get();
    }

    // Proveedores / Personas activas para Empresa de Valores
    $empresasQuery = DB::table('personas as p')
        ->leftJoin('proveedores as pr', 'p.id', '=', 'pr.persona_id')
        ->select('p.id', 'p.razon_social', 'p.numero_documento', 'pr.id as proveedor_id')
        ->orderBy('p.razon_social');

    if (Schema::hasColumn('personas', 'estado')) {
        $empresasQuery->where('p.estado', 1);
    }
    $empresasValores = $empresasQuery->get();

return view('cash_register.index', compact(
    'cajas',
    'cashRegister',
    'comprobantes',
    'comprobantesGasto',
    'comprobantesDotacion',
    'comprobantesTraslado',
    'comprobantesAjuste',
    'comprobantesDeposito',
    'comprobantesValores',
    'cuentasContables',
    'bancos',
    'empresasValores',
    'evidenciasPorArqueo'
));

}


    /**
     * 1. APERTURA DE TURNO (Enlaza a cash_registers, ArqueoCaja, caja y Folio)
     */
     public function abrirTurno(Request $request)
    {
        $request->validate([
            'fkCaja' => 'required|exists:cash_registers,id',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda     = session('user_fkTienda');

            $caja = Cash_registers::lockForUpdate()->findOrFail($request->fkCaja);
            $userId = Auth::id();

            // Validaciones de usuario y caja ocupada
            if (DB::table('ArqueoCaja')->where('user_id', $userId)->whereRaw("TRIM(UPPER(Estatus)) = 'A'")->exists()) {
                DB::rollBack();
                return response()->json(['error' => 'Ya tienes un turno abierto en otra caja.'], 422);
            }

            

            if (DB::table('ArqueoCaja')->where('fkCaja', $caja->id)->whereRaw("TRIM(UPPER(Estatus)) = 'A'")->exists()) {
                DB::rollBack();
                return response()->json(['error' => "La caja '{$caja->Nombre}' ya tiene un turno abierto."], 422);
            }



            // 1. Buscar el último turno cerrado de esta misma caja física en la tienda
            $ultimoTurnoCerrado = DB::table('ArqueoCaja')
                ->where('fkCaja', $caja->id)
                ->where('fkTienda', $fkTienda)
                ->whereRaw("TRIM(UPPER(Estatus)) = 'C'")
                ->orderByDesc('idArqueoCaja')
                ->first();

            // 2. Calcular remanente real: CEF menos lo enviado a banco/valores en el cierre
            $saldoContableActual = 0.00;
            if ($ultimoTurnoCerrado) {
                $cef     = floatval($ultimoTurnoCerrado->CEF ?? 0);
                $enviado = floatval($ultimoTurnoCerrado->monto_enviado ?? 0);
                $saldoContableActual = max(0, round($cef - $enviado, 2));
            } else {
                $saldoContableActual = max(0, round(floatval($caja->closing_amount ?? 0), 2));
            }

            // A) Crear turno en ArqueoCaja heredando el saldo remanente real
// Dentro de abrirTurno(), justo después de validar que la caja no esté ocupada:
if (empty($caja->fkCuentaContable)) {
    DB::rollBack();
    return response()->json([
        'error' => "La caja '{$caja->Nombre}' no tiene una Cuenta Contable asignada. Edita la caja y asígnale su cuenta antes de abrir turno."
    ], 422);
}

// Y en el insert de ArqueoCaja agrega 'fkCuentaContable':
$idArqueo = DB::table('ArqueoCaja')->insertGetId([
    'CEI'              => $saldoContableActual,
    'CEF'              => 0,
    'VD'               => 0,
    'VO'               => 0,
    'D'                => 0,
    'CC'               => 0,
    'OG'               => 0,
    'ChCo'             => 0,
    'vales'            => 0,
    'fkTienda'         => $fkTienda,
    'fkCaja'           => $caja->id,
    'fkCuentaContable' => $caja->fkCuentaContable,
    'user_id'          => $userId,
    'Estatus'          => 'A',
    'created_at'       => now(),
    'updated_at'       => now(),
]);


            // B) Actualizar estado de cash_registers
            $caja->update([
                'initial_amount' => $saldoContableActual,
                'opened_at'      => now(),
                'Estatus'        => 'A'
            ]);

            // C) Registro operativo en tabla auxiliar 'caja' (EstatusContable = 'N' porque NO genera partida nueva)
            DB::table('caja')->insert([
                'tipo_movimiento' => 'APERTURA_TURNO',
                'monto'           => $saldoContableActual,
                'saldo'           => $saldoContableActual,
                'descripcion'     => "Apertura Turno #{$idArqueo} en {$caja->Nombre} con saldo remanente Q." . number_format($saldoContableActual, 2),
                'EstatusContable' => 'N',
                'idVenta'         => 0,
                'idCompra'        => 0,
                'idArqueoCaja'    => $idArqueo,
                'idCaja'          => $caja->id,
                'EstatusArqueo'   => 'A',
                'fkTienda'        => $fkTienda,
                'fkBanco'         => 0,
                'fkOtro'          => 0,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            DB::commit();
            return response()->json([
                'success' => "Turno aperturado con el saldo contable en caja de Q. " . number_format($saldoContableActual, 2)
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al abrir caja: ' . $e->getMessage()], 500);
        }
    }


    /**
     * 2. CIERRE DE TURNO (Calcula cuadre, incluye ChCo/Vales, actualiza caja y genera Folio de ajuste)
     */
public function cerrarTurno(Request $request, $id)
{
    $request->validate([
        'efectivo_fisico_contenedor' => 'required|numeric|min:0',
        'cheques_cierre'             => 'nullable|numeric|min:0',
        'vales_cierre'               => 'nullable|numeric|min:0',
        'comprobante_id'             => 'nullable|integer|exists:comprobantes,id',
        'destino_efectivo'           => 'required|string|in:REMANENTE_CAJA,DEPOSITO_BANCO,EMPRESA_VALORES',
        'monto_enviado'              => 'nullable|numeric|min:0',
        'fkBanco'                    => 'nullable|integer',
        'fkPersonaValores'           => 'nullable|integer|exists:personas,id',
        'numero_documento_cierre'    => 'nullable|string|max:80',
        'comprobante_destino_id'     => 'nullable|integer|exists:comprobantes,id',
        'photos'                     => 'nullable|array',
        'names'                      => 'nullable|array',
    ]);

    try {
        DB::beginTransaction();

        $userId   = auth()->id();
        $fkTienda = session('user_fkTienda');
        $idArqueo = (int) $id;

        // 1. Bloquear registro para evitar doble cierre concurrente
        $arqueo = DB::table('ArqueoCaja')
            ->where('idArqueoCaja', $idArqueo)
            ->lockForUpdate()
            ->first();

        if (!$arqueo) {
            throw new \Exception("No se encontró el registro de arqueo solicitado.");
        }

        if (strtoupper(trim($arqueo->Estatus)) === 'C') {
            throw new \Exception("Este turno de caja ya fue cerrado anteriormente y es inmutable.");
        }

        // 2. Cálculos exactos de cuadre
        $cei        = round(floatval($arqueo->CEI ?? 0), 2);
        $vd         = round(floatval($arqueo->VD  ?? 0), 2);
        $og         = round(floatval($arqueo->OG  ?? 0), 2);
        $cefContado = round(floatval($request->input('efectivo_fisico_contenedor', 0)), 2);
        $cheques    = round(floatval($request->input('cheques_cierre', 0)), 2);
        $vales      = round(floatval($request->input('vales_cierre', 0)), 2);

        $efectivoEsperado = round(($cei + $vd) - $og, 2);
        $diferencia       = round($cefContado - $efectivoEsperado, 2); // (+) Sobrante | (-) Faltante
        $montoAbsDif      = abs($diferencia);

        $destinoEfectivo  = $request->input('destino_efectivo', 'REMANENTE_CAJA');
        $montoEnviado     = ($destinoEfectivo === 'REMANENTE_CAJA')
            ? 0.00
            : round(floatval($request->input('monto_enviado', $cefContado)), 2);

        if ($montoEnviado > $cefContado) {
            throw new \Exception("El monto a depositar o enviar (Q. " . number_format($montoEnviado, 2) . ") no puede ser mayor al efectivo físico contado (Q. " . number_format($cefContado, 2) . ").");
        }

        // =========================================================================
        // 3. PÓLIZA 1: AJUSTE CONTABLE POR SOBRANTE O FALTANTE (SI EXISTE DIFERENCIA)
        // =========================================================================
        $folioDiferenciaId = null;
        $comprobanteDifId  = $request->input('comprobante_id');
        $tipoFolioDif      = $request->input('TipoFolioDif', 'A');

        if ($montoAbsDif >= 0.01) {
            $esSobrante = ($diferencia > 0);
            $tipoTexto  = $esSobrante ? 'SOBRANTE' : 'FALTANTE';

            $difCuentas = $request->input('dif_arrayidcuenta', []);
            $difMontos  = $request->input('dif_arraymonto', []);
            $difTipos   = $request->input('dif_arraytipomovimiento', []);
            $difArqueos = $request->input('dif_arraytipo_arqueo', []);

            if (empty($comprobanteDifId) && empty($difCuentas)) {
                throw new \Exception("Existe una diferencia de Q. " . number_format($diferencia, 2) . ". Debe seleccionar un Comprobante Contable o armar un Folio Libre de ajuste.");
            }

            $folioDiferenciaId = DB::table('Folio')->insertGetId([
                'descripcion'          => "Ajuste por {$tipoTexto} de caja en cierre Turno #{$idArqueo} por Q. " . number_format($montoAbsDif, 2),
                'cabecera'             => "Arqueo de Caja - {$tipoTexto}",
                'EstatusContable'      => 'C',
                'TipoFolio'            => $tipoFolioDif,
                'FechaContabilizacion' => now(),
                'fkUsuario'            => $userId,
                'fkComprobante'        => $comprobanteDifId ?: 0,
                'idOrigen'             => $idArqueo,
                'TipoMovimiento'       => 'C',
                'fkTienda'             => $fkTienda,
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            if (!empty($difCuentas)) {
                foreach ($difCuentas as $idx => $cuentaId) {
                    $mLinea = round(floatval($difMontos[$idx] ?? 0), 2);
                    if ($mLinea <= 0) continue;

                    DB::table('DetalleFolio')->insert([
                        'Monto'             => $mLinea,
                        'Naturaleza'        => $difTipos[$idx] ?? 'D',
                        'tipo_arqueo'       => ($difArqueos[$idx] ?? 'NO_APLICA') !== 'NO_APLICA' ? $difArqueos[$idx] : null,
                        'fkCuenetaContable' => $cuentaId,
                        'fkUsuario'         => $userId,
                        'fkTienda'          => $fkTienda,
                        'fkFolio'           => $folioDiferenciaId,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }
            } else {
                $lineasPlantilla = DB::table('detalle_comprobantes')->where('fkComprobante', $comprobanteDifId)->get();
                foreach ($lineasPlantilla as $linea) {
                    $nat = in_array($linea->tipo_arqueo, ['CE', 'OG'])
                        ? ($esSobrante ? 'D' : 'H')
                        : ($esSobrante ? 'H' : 'D');

                    DB::table('DetalleFolio')->insert([
                        'Monto'             => $montoAbsDif,
                        'Naturaleza'        => $nat,
                        'tipo_arqueo'       => $linea->tipo_arqueo,
                        'fkCuenetaContable' => $linea->fkCuentaContable,
                        'fkUsuario'         => $userId,
                        'fkTienda'          => $fkTienda,
                        'fkFolio'           => $folioDiferenciaId,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }
            }
        }

        // =========================================================================
        // 4. PÓLIZA 2 Y EVIDENCIAS GCS: DEPÓSITO BANCARIO O EMPRESA DE VALORES
        // =========================================================================
        $folioDestinoId   = null;
        $fkBanco          = $request->input('fkBanco') ?: null;
        $fkPersonaValores = $request->input('fkPersonaValores') ?: null;
        $numDocumento     = trim($request->input('numero_documento_cierre', ''));
        $compDestinoId    = $request->input('comprobante_destino_id');
        $tipoFolioDest    = $request->input('TipoFolioDest', 'A');

        if ($destinoEfectivo !== 'REMANENTE_CAJA' && $montoEnviado > 0) {
            if ($destinoEfectivo === 'DEPOSITO_BANCO' && empty($fkBanco)) {
                throw new \Exception("Debe seleccionar el Banco destino para el depósito.");
            }
            if ($destinoEfectivo === 'EMPRESA_VALORES' && empty($fkPersonaValores)) {
                throw new \Exception("Debe seleccionar el Proveedor de Servicio de Valores.");
            }
            if (empty($numDocumento)) {
                throw new \Exception("Debe ingresar el Número de Boleta de Depósito o Manifiesto de Valores.");
            }

            $photos = $request->input('photos', []);
            $names  = $request->input('names', []);

            if (empty($photos) || !is_array($photos)) {
                throw new \Exception("Debe adjuntar al menos una fotografía de evidencia (boleta de depósito o manifiesto firmado).");
            }

            $destCuentas = $request->input('dest_arrayidcuenta', []);
            $destMontos  = $request->input('dest_arraymonto', []);
            $destTipos   = $request->input('dest_arraytipomovimiento', []);
            $destArqueos = $request->input('dest_arraytipo_arqueo', []);

            if (empty($compDestinoId) && empty($destCuentas)) {
                throw new \Exception("Debe seleccionar un Comprobante Contable o armar un Folio Libre para contabilizar el envío de efectivo.");
            }

            $nombreDestinoTexto = ($destinoEfectivo === 'DEPOSITO_BANCO')
                ? "Depósito Bancario (Boleta #{$numDocumento})"
                : "Envío Empresa de Valores (Manifiesto #{$numDocumento})";

            $folioDestinoId = DB::table('Folio')->insertGetId([
                'descripcion'          => "{$nombreDestinoTexto} - Cierre Turno #{$idArqueo} por Q. " . number_format($montoEnviado, 2),
                'cabecera'             => "Cierre de Caja - {$nombreDestinoTexto}",
                'EstatusContable'      => 'C',
                'TipoFolio'            => $tipoFolioDest,
                'FechaContabilizacion' => now(),
                'fkUsuario'            => $userId,
                'fkComprobante'        => $compDestinoId ?: 0,
                'idOrigen'             => $idArqueo,
                'TipoMovimiento'       => 'C',
                'fkTienda'             => $fkTienda,
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            if (!empty($destCuentas)) {
                foreach ($destCuentas as $idx => $cuentaId) {
                    $mLinea = round(floatval($destMontos[$idx] ?? 0), 2);
                    if ($mLinea <= 0) continue;

                    DB::table('DetalleFolio')->insert([
                        'Monto'             => $mLinea,
                        'Naturaleza'        => $destTipos[$idx] ?? 'D',
                        'tipo_arqueo'       => ($destArqueos[$idx] ?? 'NO_APLICA') !== 'NO_APLICA' ? $destArqueos[$idx] : null,
                        'fkCuenetaContable' => $cuentaId,
                        'fkUsuario'         => $userId,
                        'fkTienda'          => $fkTienda,
                        'fkFolio'           => $folioDestinoId,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }
            } else {
                $lineasDest = DB::table('detalle_comprobantes')->where('fkComprobante', $compDestinoId)->get();
                foreach ($lineasDest as $linea) {
                    $mCalc = $this->evaluarFormula($linea->formula ?? 'A', $montoEnviado);
                    if ($mCalc <= 0) $mCalc = $montoEnviado;

                    DB::table('DetalleFolio')->insert([
                        'Monto'             => $mCalc,
                        'Naturaleza'        => $linea->Naturaleza,
                        'tipo_arqueo'       => $linea->tipo_arqueo,
                        'fkCuenetaContable' => $linea->fkCuentaContable,
                        'fkUsuario'         => $userId,
                        'fkTienda'          => $fkTienda,
                        'fkFolio'           => $folioDestinoId,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }
            }

            // Subida múltiple de fotografías Base64 a Google Cloud Storage (gcs_images)
            foreach ($photos as $i => $photoBase64) {
                if (preg_match('/^data:image\/(\w+);base64,/', $photoBase64, $typeMatch)) {
                    $extension = strtolower($typeMatch[1]);
                    $fileData  = base64_decode(substr($photoBase64, strpos($photoBase64, ',') + 1));

                    if ($fileData) {
                        $nombreFotoLetras = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $names[$i] ?? 'evidencia');
                        $docLetras        = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $numDocumento ?: 'doc');

                        $nombreLimpio = trim(preg_replace('/_+/', '_', preg_replace('/[^A-Za-z0-9\-]/', '_', $nombreFotoLetras)), '_');
                        $docLimpio    = trim(preg_replace('/_+/', '_', preg_replace('/[^A-Za-z0-9\-]/', '_', $docLetras)), '_');

                        $fileName = "{$nombreLimpio}_{$docLimpio}_" . uniqid() . ".{$extension}";
                        $gcsPath  = "fotos/arqueos/{$idArqueo}/{$fileName}";

                        $subido = Storage::disk('gcs_images')->put($gcsPath, $fileData);
                        if (!$subido) {
                            throw new \Exception("Google Cloud Storage rechazó la subida de la evidencia: {$gcsPath}");
                        }

                        $urlFotografia = Storage::disk('gcs_images')->url($gcsPath);

                        EvidenciaFotograficaArqueo::create([
                            'fkTienda'         => $fkTienda,
                            'idArqueoCaja'     => $idArqueo,
                            'numero_documento' => $numDocumento,
                            'nombre_archivo'   => $names[$i] ?? $fileName,
                            'fotografia'       => $urlFotografia,
                            'fkUsuario'        => $userId,
                        ]);

                        unset($fileData);
                    }
                }
            }
        }

        // =========================================================================
        // 5. ACTUALIZAR ARQUEOCAJA, KARDEX DE CAJA Y REMANENTE DE CAJA FÍSICA
        // =========================================================================
        $remanenteEnCaja = round($cefContado - $montoEnviado, 2);

        $datosUpdate = [
            'CEF'                     => $cefContado,
            'D'                       => $diferencia,
            'ChCo'                    => $cheques,
            'vales'                   => $vales,
            'destino_efectivo'        => $destinoEfectivo,
            'monto_enviado'           => $montoEnviado,
            'fkBanco'                 => $fkBanco,
            'fkPersonaValores'        => $fkPersonaValores,
            'numero_documento_cierre' => $numDocumento ?: null,
            'fkFolioDiferencia'       => $folioDiferenciaId,
            'fkFolioDestino'          => $folioDestinoId,
            'Estatus'                 => 'C',
            'updated_at'              => now(),
        ];

        DB::table('ArqueoCaja')
            ->where('idArqueoCaja', $idArqueo)
            ->update($datosUpdate);

        // Actualizar el remanente disponible en la caja física para la siguiente apertura
        DB::table('cash_registers')
            ->where('id', $arqueo->fkCaja)
            ->update([
                'closing_amount' => $remanenteEnCaja,
                'updated_at'     => now(),
            ]);

        // Cerrar movimientos operativos de 'caja'
        DB::table('caja')
            ->where('idArqueoCaja', $idArqueo)
            ->where('EstatusArqueo', 'A')
            ->update([
                'EstatusArqueo' => 'C',
                'updated_at'    => now(),
            ]);

        // Si hubo salida por Depósito o Empresa de Valores, registrarla en el Kardex de caja
        if ($montoEnviado > 0 && $folioDestinoId) {
            DB::table('caja')->insert([
                'tipo_movimiento' => ($destinoEfectivo === 'DEPOSITO_BANCO') ? 'DEPOSITO_CIERRE' : 'VALORES_CIERRE',
                'monto'           => -$montoEnviado,
                'saldo'           => $remanenteEnCaja,
                'descripcion'     => "{$nombreDestinoTexto} | Turno #{$idArqueo} | Remanente en caja: Q." . number_format($remanenteEnCaja, 2),
                'EstatusContable' => 'C',
                'idVenta'         => 0,
                'idCompra'        => 0,
                'idArqueoCaja'    => $idArqueo,
                'idCaja'          => $arqueo->fkCaja,
                'EstatusArqueo'   => 'C',
                'fkTienda'        => $fkTienda,
                'fkBanco'         => $fkBanco ?? 0,
                'fkOtro'          => $fkPersonaValores ?? 0,
                'fkFolio'         => $folioDestinoId,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }

        // Registro final de cierre de turno
        DB::table('caja')->insert([
            'tipo_movimiento' => 'CIERRE_TURNO',
            'monto'           => $cefContado,
            'saldo'           => $remanenteEnCaja,
            'descripcion'     => "Cierre Turno #{$idArqueo} | Esperado: Q." . number_format($efectivoEsperado, 2) . " | Contado: Q." . number_format($cefContado, 2) . " | Dif: Q." . number_format($diferencia, 2) . " | Remanente: Q." . number_format($remanenteEnCaja, 2),
            'EstatusContable' => 'C',
            'idVenta'         => 0,
            'idCompra'        => 0,
            'idArqueoCaja'    => $idArqueo,
            'idCaja'          => $arqueo->fkCaja,
            'EstatusArqueo'   => 'C',
            'fkTienda'        => $fkTienda,
            'fkBanco'         => $fkBanco ?? 0,
            'fkOtro'          => $fkPersonaValores ?? 0,
            'fkFolio'         => $folioDiferenciaId,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        DB::commit();

        return response()->json([
            'success' => "Turno #{$idArqueo} cerrado con éxito. Remanente en caja: Q. " . number_format($remanenteEnCaja, 2)
        ], 200);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'error' => $e->getMessage()
        ], 422);
    }
}


    /**
     * 4. MOVIMIENTO A BANCOS (Depósito del cierre hacia fkBanco)
     */
    public function depositarBanco(Request $request)
    {
        $request->validate([
            'idArqueoCaja'  => 'required|exists:ArqueoCaja,idArqueoCaja',
            'fkBanco'       => 'required|integer',
            'numero_boleta' => 'required|string',
            'monto'         => 'required|numeric|min:0.01',
            'comprobante_id'=> 'required|exists:comprobantes,id'
        ]);

        try {
            DB::beginTransaction();

            $arqueo = DB::table('ArqueoCaja')->where('idArqueoCaja', $request->idArqueoCaja)->first();
            $monto  = floatval($request->monto);
            $fkTienda     = session('user_fkTienda');
            // Registrar salida de caja hacia banco en tabla 'caja' usando 'fkBanco'
            DB::table('caja')->insert([
                'tipo_movimiento' => 'DEPOSITO_BANCO',
                'monto'           => -$monto,
                'saldo'           => 0,
                'descripcion'     => "Depósito Bancario Boleta #{$request->numero_boleta} (Arqueo #{$arqueo->idArqueoCaja})",
                'EstatusContable' => 'C',
                'idArqueoCaja'    => $arqueo->idArqueoCaja,
                'idCaja'          => $arqueo->fkCaja,
                'fkBanco'         => $request->fkBanco,
                'fkTienda'        => $arqueo->fkTienda,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            // Marcar el arqueo como 'D' (Depositado en Banco)
            DB::table('ArqueoCaja')->where('idArqueoCaja', $arqueo->idArqueoCaja)->update([
                'Estatus'    => 'D',
                'updated_at' => now()
            ]);

            // Descontar el monto depositado del remanente físico de la caja
            $cajaFisica = Cash_registers::find($arqueo->fkCaja);
            if ($cajaFisica) {
                $nuevoRemanente = max(0, round(floatval($cajaFisica->closing_amount ?? 0) - $monto, 2));
                $cajaFisica->update(['closing_amount' => $nuevoRemanente]);
            }

            // Generar Folio Contable (Debe: Bancos / Haber: Caja)
            $this->crearFolioContable(
                $request->comprobante_id,
                $monto,
                "Depósito Bancario Boleta #{$request->numero_boleta} - Arqueo #{$arqueo->idArqueoCaja}",
                $arqueo->fkTienda
            );

            DB::commit();
            return response()->json(['success' => 'Depósito bancario contabilizado exitosamente.']);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al registrar depósito: ' . $e->getMessage()], 500);
        }
    }

        /**
     * 3. TRASLADO ENTRE CAJAS (Ej. De Caja Registradora a Caja General / Bóveda)
     */
    public function trasladarCaja(Request $request)
    {
        $request->validate([
            'idArqueoOrigen' => 'required|exists:ArqueoCaja,idArqueoCaja',
            'fkCajaDestino' => 'required|exists:cash_registers,id',
            'monto' => 'required|numeric|min:0.01',
            'comprobante_id' => 'required|exists:comprobantes,id',
            'observacion' => 'nullable|string'
        ]);

        try {
            DB::beginTransaction();

            $arqueoOrigen = DB::table('ArqueoCaja')->where('idArqueoCaja', $request->idArqueoOrigen)->first();
            $cajaDestino = Cash_registers::findOrFail($request->fkCajaDestino);
            $monto = floatval($request->monto);

            // Salida en tabla 'caja' (Caja Origen)
            DB::table('caja')->insert([
                'tipo_movimiento' => 'TRASLADO_SALIDA',
                'monto' => -$monto,
                'saldo' => 0,
                'descripcion' => "Traslado hacia {$cajaDestino->Nombre}. " . ($request->observacion ?? ''),
                'EstatusContable' => 'C',
                'idArqueoCaja' => $arqueoOrigen->idArqueoCaja,
                'idCaja' => $arqueoOrigen->fkCaja,
                'fkOtro' => $cajaDestino->id,
                'fkTienda' => $arqueoOrigen->fkTienda,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Entrada en tabla 'caja' (Caja Destino)
            DB::table('caja')->insert([
                'tipo_movimiento' => 'TRASLADO_ENTRADA',
                'monto' => $monto,
                'saldo' => $monto,
                'descripcion' => "Recepción desde Arqueo #{$arqueoOrigen->idArqueoCaja}. " . ($request->observacion ?? ''),
                'EstatusContable' => 'C',
                'idCaja' => $cajaDestino->id,
                'fkOtro' => $arqueoOrigen->fkCaja,
                'fkTienda' => $cajaDestino->fkTienda,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Sumar a Otros Gastos/Salidas (OG) del arqueo origen si aún está abierto
            if ($arqueoOrigen->Estatus === 'A') {
                DB::table('ArqueoCaja')->where('idArqueoCaja', $arqueoOrigen->idArqueoCaja)
                    ->increment('OG', $monto);
            }

            // Generar Folio Contable (Debe: Caja Destino / Haber: Caja Origen)
            $this->crearFolioContable(
                $request->comprobante_id,
                $monto,
                "Traslado de efectivo hacia {$cajaDestino->Nombre} (Ref. Arqueo #{$arqueoOrigen->idArqueoCaja})",
                $arqueoOrigen->fkTienda
            );

            DB::commit();
            return response()->json(['success' => 'Traslado entre cajas registrado y contabilizado.']);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error en traslado: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 4. MOVIMIENTO A BANCOS (Depósito del cierre hacia fkBanco)
     */

        /**
     * MOTOR CONTABLE: Crea cabecera y detalles en tus tablas de Folios según las fórmulas del Comprobante
     */
    private function crearFolioContable($comprobanteId, $montoA, $descripcion, $fkTienda)
    {
        $comprobante = Comprobante::with('detalles')->findOrFail($comprobanteId);

        // 1. Insertar cabecera en tabla 'folios'
        $folioId = DB::table('folios')->insertGetId([
            'comprobante_id' => $comprobante->id,
            'fecha' => now()->toDateString(),
            'descripcion' => $descripcion,
            'total' => $montoA,
            'fkTienda' => $fkTienda,
            'user_id' => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Evaluar fórmulas de cada cuenta configurada en el comprobante
        foreach ($comprobante->detalles as $det) {
            // Reemplaza la variable 'A' de la fórmula por el monto del movimiento
            $formulaEval = str_replace('A', $montoA, $det->formula);
            
            // Validación de seguridad para evitar inyección en eval()
            if (!preg_match('/^[0-9\+\-\*\/\(\)\.\s]+$/', $formulaEval)) {
                throw new Exception("Fórmula contable inválida en el comprobante: {$det->formula}");
            }

            $valor = round(eval("return ({$formulaEval});"), 2);

            DB::table('detalle_folios')->insert([
                'folio_id' => $folioId,
                'cuenta_contable_id' => $det->cuenta_contable_id,
                'monto' => $valor,
                'Naturaleza' => $det->Naturaleza, // 'D' (Debe) o 'H' (Haber)
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $folioId;
    }

    /**
     * MÉTODOS CRUD DEL CATÁLOGO DE CAJAS FÍSICAS (cash_registers)
     */
public function create()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $fkTienda = session('user_fkTienda');
    $tiendas = Tienda::all();
    $cuentasContables = DB::table('cuentas_contables')
        ->where('fkTienda', $fkTienda)
        ->where('formula', 'like', '01.%')
        ->orderBy('formula')
        ->get();

    return view('cash_register.create', compact('tiendas', 'cuentasContables'));
}
    public function store(StoreCashRequest $request)
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            DB::beginTransaction();

            Cash_registers::create(array_merge(
                $request->validated(),
                [
                    'fkTienda' => $request->fkTienda,
                    'initial_amount' => 0,
                    'closing_amount' => 0,
                    'Estatus' => 'A'
                ]
            ));

            DB::commit();
            return redirect()->route('cash.index')->with('success', 'Caja registrada correctamente.');
        } catch (Exception $e) {
            DB::rollBack();
            return redirect()->route('cash.create')->with('error', 'Hubo un error al registrar la Caja.');
        }
    }

public function edit(Cash_registers $cash)
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $Tienda = Tienda::all();
    $cuentasContables = DB::table('cuentas_contables')
        ->where('fkTienda', $cash->fkTienda ?? session('user_fkTienda'))
        ->where('formula', 'like', '01.%')
        ->orderBy('formula')
        ->get();

    return view('cash_register.edit', compact('cash', 'Tienda', 'cuentasContables'));
}

    public function update(UpdateCashRegisterRequest $request, Cash_registers $cash)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        Cash_registers::where('id', $cash->id)->update($request->validated());

        return redirect()->route('cash.index')->with('success', 'Caja editada correctamente.');
    }

    public function destroy(string $id)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        Cash_registers::where('id', $id)->delete();

        return redirect()->route('cash.index')->with('success', 'Caja eliminada correctamente.');
    }

    /**
     * 1. DOTAR EFECTIVO A CAJA (Bóveda / Banco -> Gaveta)
     */
    public function dotarEfectivo(Request $request)
    {
        // Capturar idArqueoCaja (o variantes por compatibilidad entre modales)
        $idArqueo = $request->input('idArqueoCaja')
            ?? $request->input('idArqueoDestino')
            ?? $request->input('idArqueo');

        $request->merge(['idArqueoCaja' => $idArqueo]);

        $request->validate([
            'idArqueoCaja'        => 'required|integer|exists:ArqueoCaja,idArqueoCaja',
            'monto'               => 'required|numeric|min:0.01',
            'observacion'         => 'nullable|string|max:255',
            'TipoFolio'           => 'required|string|in:A,M,F',
            'comprobante_id'      => 'nullable|integer',
            'arrayidcuenta'       => 'required|array|min:2',
            'arraymonto'          => 'required|array|min:2',
            'arraytipomovimiento' => 'required|array|min:2',
            'arraytipo_arqueo'    => 'required|array|min:2',
        ]);

        DB::beginTransaction();
        try {
            $fkTienda = session('user_fkTienda');
            $arqueo = DB::table('ArqueoCaja')
                ->where('idArqueoCaja', $idArqueo)
                ->lockForUpdate()
                ->first();

            $estadoTurno = $arqueo->estatus ?? $arqueo->Estado ?? $arqueo->estado ?? 1;
            if (!$arqueo || !in_array((string) $estadoTurno, ['1', 'A', 'Abierto', 'ABIERTO'])) {
                throw new \Exception('El turno destino no se encuentra abierto.');
            }

            // Valida que la cuenta origen en el Haber (ej. Caja Bóveda / Bancos) tenga fondos y cuadre D=H
            $this->validarDisponibilidadFondos($request, $fkTienda, null);

            $idTurnoReal = $arqueo->idArqueoCaja;
            $descripcion = trim(($request->observacion ?: 'Dotación de efectivo a caja') . " (Turno #{$idTurnoReal})");

            $idFolio = $this->registrarFolioYArqueo(
                $request,
                $fkTienda,
                $idTurnoReal,
                $arqueo->fkCaja,
                'DOTACION',
                $descripcion
            );

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Dotación de Q ' . number_format($request->monto, 2) . ' registrada correctamente.',
                'idFolio' => $idFolio,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * 2. TRASLADAR EFECTIVO A BÓVEDA U OTRA CAJA (Gaveta -> Bóveda / Destino)
     */
    public function trasladarEfectivo(Request $request)
    {
        $request->validate([
            'idArqueoOrigen'        => 'required|integer|exists:ArqueoCaja,idArqueoCaja',
            'fkCajaDestino'         => 'nullable|integer',
            'monto'                 => 'required|numeric|min:0.01',
            'observacion'           => 'nullable|string|max:255',
            'TipoFolio'             => 'required|string|in:A,M,F',
            'comprobante_id'        => 'nullable|integer',
            'arrayidcuenta'         => 'required|array|min:2',
            'arraymonto'            => 'required|array|min:2',
            'arraytipomovimiento'   => 'required|array|min:2',
            'arraytipo_arqueo'      => 'required|array|min:2',
        ]);

        DB::beginTransaction();
        try {
            $fkTienda = session('user_fkTienda');
            $arqueo = DB::table('ArqueoCaja')
                ->where('idArqueoCaja', $request->idArqueoOrigen)
                ->lockForUpdate()
                ->first();

            if (!$arqueo || (int) $arqueo->Estatus !== 1) {
                throw new \Exception('El turno origen no se encuentra abierto.');
            }

            // Valida efectivo físico del turno origen + saldo contable de cuentas acreditadas (H) + partida doble
            $this->validarDisponibilidadFondos($request, $fkTienda, $arqueo);

            $descripcion = trim(($request->observacion ?: 'Traslado de efectivo a bóveda') . " (Turno #{$arqueo->id})");

            $idFolio = $this->registrarFolioYArqueo(
                $request,
                $fkTienda,
                $arqueo->id,
                $arqueo->fkCaja,
                'TRASLADO',
                $descripcion
            );

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Traslado de Q ' . number_format($request->monto, 2) . ' ejecutado correctamente.',
                'idFolio' => $idFolio,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * 3. REGISTRAR GASTO / SALIDA DE CAJA (Gasto -> Gaveta)
     */
    public function registrarGastoMenor(Request $request)
    {
        $request->validate([
            'idArqueo'              => 'required|integer|exists:ArqueoCaja,idArqueoCaja',
            'monto'                 => 'required|numeric|min:0.01',
            'observacion'           => 'nullable|string|max:255',
            'TipoFolio'             => 'required|string|in:A,M,F',
            'comprobante_id'        => 'nullable|integer',
            'arrayidcuenta'         => 'required|array|min:2',
            'arraymonto'            => 'required|array|min:2',
            'arraytipomovimiento'   => 'required|array|min:2',
            'arraytipo_arqueo'      => 'required|array|min:2',
        ]);

        DB::beginTransaction();
        try {
            $fkTienda = session('user_fkTienda');
            $arqueo = DB::table('ArqueoCaja')
                ->where('idArqueoCaja', $request->idArqueo)
                ->lockForUpdate()
                ->first();

            if (!$arqueo || (int) $arqueo->estado !== 1) {
                throw new \Exception('El turno de caja no se encuentra abierto.');
            }

            // Valida efectivo físico del turno + saldo contable de cuentas acreditadas (H) + partida doble
            $this->validarDisponibilidadFondos($request, $fkTienda, $arqueo);

            $descripcion = trim(($request->observacion ?: 'Gasto operativo de caja') . " (Turno #{$arqueo->id})");

            $idFolio = $this->registrarFolioYArqueo(
                $request,
                $fkTienda,
                $arqueo->id,
                $arqueo->fkCaja,
                'GASTO',
                $descripcion
            );

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Gasto de Q ' . number_format($request->monto, 2) . ' registrado correctamente.',
                'idFolio' => $idFolio,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * VALIDADOR CENTRAL DE FONDOS FÍSICOS Y CONTABLES
     */
    private function validarDisponibilidadFondos(Request $request, $fkTienda, $arqueoOrigen = null): void
    {
        $montoSolicitado = round((float) $request->monto, 2);

        // 1. Validar efectivo físico disponible en el turno si es una salida de gaveta
        if ($arqueoOrigen !== null) {
            $disponibleTurno = round(
                ((float) $arqueoOrigen->CEI + (float) $arqueoOrigen->VD) - (float) $arqueoOrigen->OG,
                2
            );

            if ($montoSolicitado > $disponibleTurno) {
                throw new \Exception(
                    "Fondos insuficientes en el Turno #{$arqueoOrigen->id}. Disponible en gaveta: Q " .
                    number_format($disponibleTurno, 2) . " (Intentaste retirar Q " .
                    number_format($montoSolicitado, 2) . ")."
                );
            }
        }

        $cuentasIds   = $request->input('arrayidcuenta', []);
        $montos       = $request->input('arraymonto', []);
        $lados        = $request->input('arraytipomovimiento', []);
        $tiposArqueo  = $request->input('arraytipo_arqueo', []);

        $sumaDebe  = 0.0;
        $sumaHaber = 0.0;
        $tieneImpactoCaja = false;

        foreach ($cuentasIds as $idx => $idCuenta) {
            $lado       = strtoupper(trim((string) ($lados[$idx] ?? '')));
            $montoLinea = round((float) ($montos[$idx] ?? 0), 2);
            $tipoArq    = strtoupper(trim((string) ($tiposArqueo[$idx] ?? 'NO_APLICA')));

            if ($montoLinea <= 0) {
                throw new \Exception('Todas las líneas del asiento contable deben tener un monto mayor a Q 0.00.');
            }

            if ($lado === 'D') {
                $sumaDebe = round($sumaDebe + $montoLinea, 2);
            } elseif ($lado === 'H') {
                $sumaHaber = round($sumaHaber + $montoLinea, 2);
            } else {
                throw new \Exception("Naturaleza contable inválida ('{$lado}'). Use D o H.");
            }

            if (in_array($tipoArq, ['CE', 'OG', 'VO', 'CC', 'CH', 'VA', 'D'])) {
                $tieneImpactoCaja = true;
            }

            // 2. Si es salida contable (Haber) en una cuenta de Activo (01.), verificar su saldo mayorizado
            if ($lado === 'H') {
                $cuenta = DB::table('cuentas_contables')->where('id', $idCuenta)->first();
                if (!$cuenta) {
                    throw new \Exception("La cuenta contable ID {$idCuenta} no existe.");
                }

                    if (str_starts_with((string) $cuenta->formula, '01.')) {
                        $saldoCuenta = DB::table('DetalleFolio as df')
                            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
                            ->where('f.fkTienda', $fkTienda)
                            ->where('df.fkCuenetaContable', $idCuenta)
                            ->selectRaw("
                                COALESCE(SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE 0 END), 0) -
                                COALESCE(SUM(CASE WHEN df.Naturaleza = 'H' THEN df.Monto ELSE 0 END), 0) as saldo
                            ")
                            ->value('saldo');

                        $saldoCuenta = round((float) $saldoCuenta, 2);

                        if ($montoLinea > $saldoCuenta) {
                            throw new \Exception(
                                "Fondos insuficientes en la cuenta '{$cuenta->formula} - {$cuenta->nombre}'. " .
                                "Disponible: Q " . number_format($saldoCuenta, 2) .
                                " | Requerido: Q " . number_format($montoLinea, 2) . "."
                            );
                        }
                    }

            }
        }

        // 3. Validar partida doble exacta
        if (abs($sumaDebe - $sumaHaber) > 0.009) {
            throw new \Exception(
                "El asiento contable no cuadra (Debe: Q " . number_format($sumaDebe, 2) .
                " vs Haber: Q " . number_format($sumaHaber, 2) . ")."
            );
        }

        if (!$tieneImpactoCaja) {
            throw new \Exception('El asiento debe incluir al menos una línea con tipo de arqueo activo (ej. CE u OG).');
        }
    }

    /**
     * HELPER TRANSACCIONAL: Inserta Folio, DetalleFolio y actualiza ArqueoCajaService
     */
    private function registrarFolioYArqueo(
        Request $request,
        $fkTienda,
        $idArqueo,
        $fkCaja,
        string $origen,
        string $descripcion
    ): int {
        $idFolio = DB::table('Folio')->insertGetId([
            'FechaContabilizacion' => now(),
            'cabecera'             => $origen,
            'descripcion'          => $descripcion,
            'idOrigen'             => $idArqueo,
            'TipoMovimiento'       => $request->TipoFolio,
            'fkComprobante'        => $request->comprobante_id ?: null,
            'fkTienda'             => $fkTienda,
            'fkUsuario'            => Auth::id(),
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        $cuentasIds  = $request->input('arrayidcuenta', []);
        $montos      = $request->input('arraymonto', []);
        $lados       = $request->input('arraytipomovimiento', []);
        $tiposArqueo = $request->input('arraytipo_arqueo', []);

        $lineasParaMotor = [];

        foreach ($cuentasIds as $idx => $idCuenta) {
            $lado       = strtoupper($lados[$idx]);
            $montoLinea = round((float) $montos[$idx], 2);
            $tipoArq    = strtoupper($tiposArqueo[$idx] ?? 'NO_APLICA');
DB::table('DetalleFolio')->insert([
    'fkFolio'           => $idFolio,
    'fkCuenetaContable' => $idCuenta, // <-- Nombre exacto en tu BD
    'Monto'             => $montoLinea,
    'Naturaleza'        => $lado,
    'tipo_arqueo'       => ($tipoArq === 'NO_APLICA') ? null : $tipoArq,
    'created_at'        => now(),
    'updated_at'        => now(),
]);


            $lineasParaMotor[] = [
                'fkCuentaContable' => $idCuenta,
                'Monto'            => $montoLinea,
                'Naturaleza'       => $lado,
                'tipo_arqueo'      => $tipoArq,
            ];
        }

        // Invocar tu motor de arqueo y kardex físico de caja
        app(\App\Services\ArqueoCajaService::class)->procesarMovimientoContable(
            $idArqueo,
            $fkCaja,
            $lineasParaMotor,
            $origen,
            $idFolio
        );

        return $idFolio;
    }


private function procesarPolizaOperativaCaja(
    int $userId,
    int $fkTienda,
    int $idArqueo,
    float $monto,
    int $compId,
    string $tipoFolio,
    string $cabecera,
    string $descripcion,
    string $origenArqueo,
    string $tipoMovimientoFolio,
    array $lineasFormulario = []
): int {
    if ($compId <= 0 && empty($lineasFormulario['cuentas'])) {
        throw new \Exception("Debe seleccionar un Comprobante Contable o armar un Folio Libre (F).");
    }

    $folioId = DB::table('Folio')->insertGetId([
        'descripcion'          => $descripcion,
        'cabecera'             => $cabecera,
        'EstatusContable'      => 'C',
        'TipoFolio'            => $tipoFolio,
        'FechaContabilizacion' => now(),
        'fkUsuario'            => $userId,
        'fkComprobante'        => $compId,
        'idOrigen'             => $idArqueo,
        'TipoMovimiento'       => $tipoMovimientoFolio,
        'fkTienda'             => $fkTienda,
        'created_at'           => now(),
        'updated_at'           => now(),
    ]);

    $lineasAsiento = [];

    if (!empty($lineasFormulario['cuentas'])) {
        foreach ($lineasFormulario['cuentas'] as $idx => $cuentaId) {
            $mLinea = round(floatval($lineasFormulario['montos'][$idx] ?? 0), 2);
            if ($mLinea <= 0) continue;

            $lado   = $lineasFormulario['lados'][$idx] ?? 'D';
            $arqueo = $lineasFormulario['arqueos'][$idx] ?? 'NO_APLICA';

            DB::table('DetalleFolio')->insert([
                'Monto'             => $mLinea,
                'Naturaleza'        => $lado,
                'tipo_arqueo'       => ($arqueo !== 'NO_APLICA') ? $arqueo : null,
                'fkCuenetaContable' => $cuentaId,
                'fkUsuario'         => $userId,
                'fkTienda'          => $fkTienda,
                'fkFolio'           => $folioId,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);

            $lineasAsiento[] = [
                'cuenta_id'   => $cuentaId,
                'naturaleza'  => $lado,
                'monto'       => $mLinea,
                'tipo_arqueo' => $arqueo,
            ];
        }
    } else {
        $lineas = DB::table('detalle_comprobantes')->where('fkComprobante', $compId)->get();
        if ($lineas->isEmpty()) {
            throw new \Exception("El comprobante seleccionado no tiene cuentas contables configuradas.");
        }

        foreach ($lineas as $linea) {
            $mLinea = $this->evaluarFormula($linea->formula ?? 'A', $monto);
            if ($mLinea <= 0) $mLinea = $monto;

            DB::table('DetalleFolio')->insert([
                'Monto'             => $mLinea,
                'Naturaleza'        => $linea->Naturaleza,
                'tipo_arqueo'       => $linea->tipo_arqueo,
                'fkCuenetaContable' => $linea->fkCuentaContable,
                'fkUsuario'         => $userId,
                'fkTienda'          => $fkTienda,
                'fkFolio'           => $folioId,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);

            $lineasAsiento[] = [
                'cuenta_id'   => $linea->fkCuentaContable,
                'naturaleza'  => $linea->Naturaleza,
                'monto'       => $mLinea,
                'tipo_arqueo' => $linea->tipo_arqueo,
            ];
        }
    }

    \App\Services\ArqueoCajaService::procesarMovimientoContable(
        $userId,
        $fkTienda,
        $compId,
        $lineasAsiento,
        $origenArqueo,
        0,
        0,
        $descripcion,
        $folioId
    );

    return $folioId;
}

}
