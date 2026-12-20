<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Exception;
use Throwable;


class FolioContableController extends Controller
{

    public function __construct()
    {
        $this->middleware('permission:ver-foliocontable|crear-foliocontable|panel-foliocontable', ['only' => ['index', 'show', 'imprimir']]);
        $this->middleware('permission:crear-foliocontable', ['only' => ['store']]);
        $this->middleware('permission:revertir-foliocontable|anular-foliocontable', ['only' => ['anular']]);
    }

    
    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');

        // 1. Comprobantes administrativos/bancarios (excluye exclusivos de gaveta: DO, TR, AC)
        $comprobantes = DB::table('comprobantes')
            ->where('fkTienda', $fkTienda)
            ->where('estado', 1)
            ->where(function ($q) {
                $q->whereNull('ClaveVista')
                  ->orWhereNotIn('ClaveVista', ['DO', 'TR', 'AC']);
            })
            ->orderBy('tipo_comprobante', 'asc')
            ->get();

        // 2. Catálogo completo de cuentas de movimiento (con saldo actual incluido para Folio Libre)
        $cuentas = DB::table('cuentas_contables as cc')
            ->leftJoin('DetalleFolio as df', 'df.fkCuenetaContable', '=', 'cc.id')
            ->leftJoin('Folio as f', function ($join) use ($fkTienda) {
                $join->on('f.idFolio', '=', 'df.fkFolio')
                     ->where('f.fkTienda', '=', $fkTienda);
            })
            ->where('cc.fkTienda', $fkTienda)
            ->whereNotNull('cc.padre_id')
            ->groupBy('cc.id', 'cc.formula', 'cc.nombre')
            ->orderBy('cc.formula', 'asc')
            ->select(
                'cc.id',
                'cc.formula',
                'cc.nombre',
                DB::raw("COALESCE(SUM(CASE WHEN f.idFolio IS NOT NULL AND df.Naturaleza = 'D' THEN df.Monto ELSE 0 END), 0) - 
                         COALESCE(SUM(CASE WHEN f.idFolio IS NOT NULL AND df.Naturaleza = 'H' THEN df.Monto ELSE 0 END), 0) as saldo")
            )
            ->get();

        // 3. Saldos reales de Bancos (01.03.%), Bóveda (01.01.04) y Tránsito (01.01.06)
        $saldosTesorería = $cuentas->filter(function ($c) {
            return str_starts_with($c->formula, '01.03.')
                || in_array($c->formula, ['01.01.04', '01.01.06']);
        });

        // 4. Listado histórico de pólizas con filtros
        $queryFolios = DB::table('Folio as f')
            ->leftJoin('comprobantes as c', 'c.id', '=', 'f.fkComprobante')
            ->where('f.fkTienda', $fkTienda)
            ->select(
                'f.*',
                'c.tipo_comprobante',
                'c.ClaveVista',
                DB::raw("(SELECT COALESCE(SUM(Monto), 0) FROM DetalleFolio WHERE fkFolio = f.idFolio AND Naturaleza = 'D') as total_debe"),
                DB::raw("(SELECT COALESCE(SUM(Monto), 0) FROM DetalleFolio WHERE fkFolio = f.idFolio AND Naturaleza = 'H') as total_haber")
            );

        if ($request->filled('fecha_inicio')) {
            $queryFolios->whereDate('f.FechaContabilizacion', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $queryFolios->whereDate('f.FechaContabilizacion', '<=', $request->fecha_fin);
        }
        if ($request->filled('categoria')) {
            $queryFolios->where('f.cabecera', $request->categoria);
        }
        if ($request->filled('buscar')) {
            $term = '%' . trim($request->buscar) . '%';
            $queryFolios->where(function ($q) use ($term) {
                $q->where('f.descripcion', 'LIKE', $term)
                  ->orWhere('f.idFolio', 'LIKE', $term)
                  ->orWhere('c.tipo_comprobante', 'LIKE', $term);
            });
        }

        $folios = $queryFolios->orderBy('f.idFolio', 'desc')->paginate(15)->appends($request->query());

        return view('contabilidad.folios.index', compact(
            'comprobantes',
            'cuentas',
            'saldosTesorería',
            'folios'
        ));
    }

    public function store(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Sesión expirada.'], 401);
        }

        $request->validate([
            'fecha_contable'      => 'required|date',
            'categoria_operacion' => 'required|string|in:COMPRA_INSUMOS,PAGO_BANCO,INGRESO_BANCO,NOMINA_IMPUESTOS,DIARIO',
            'referencia'          => 'nullable|string|max:100',
            'descripcion'         => 'required|string|max:255',
            'TipoFolio'           => 'required|string|in:A,M,F',
            'comprobante_id'      => 'nullable|integer',
            'arrayidcuenta'       => 'required|array|min:2',
            'arraymonto'          => 'required|array|min:2',
            'arraytipomovimiento' => 'required|array|min:2',
        ]);

        DB::beginTransaction();
        try {
            $fkTienda    = session('user_fkTienda');
            $cuentasIds  = $request->input('arrayidcuenta', []);
            $montos      = $request->input('arraymonto', []);
            $lados       = $request->input('arraytipomovimiento', []);

            $sumaDebe  = 0.0;
            $sumaHaber = 0.0;
            $salidasPorCuenta = [];

            // 1. Validar líneas, partida doble y acumular salidas por cuenta de Activo
            foreach ($cuentasIds as $idx => $idCuenta) {
                $lado       = strtoupper(trim((string) ($lados[$idx] ?? '')));
                $montoLinea = round((float) ($montos[$idx] ?? 0), 2);

                if (empty($idCuenta)) {
                    throw new Exception("Selecciona una cuenta contable válida en la línea #" . ($idx + 1) . ".");
                }
                if ($montoLinea <= 0) {
                    throw new Exception("El monto en la línea #" . ($idx + 1) . " debe ser mayor a Q 0.00.");
                }

                if ($lado === 'D') {
                    $sumaDebe = round($sumaDebe + $montoLinea, 2);
                } elseif ($lado === 'H') {
                    $sumaHaber = round($sumaHaber + $montoLinea, 2);
                    $salidasPorCuenta[$idCuenta] = round(($salidasPorCuenta[$idCuenta] ?? 0) + $montoLinea, 2);
                } else {
                    throw new Exception("Naturaleza contable inválida ('{$lado}') en la línea #" . ($idx + 1) . ".");
                }
            }

            if (abs($sumaDebe - $sumaHaber) > 0.009) {
                throw new Exception(
                    "La póliza está descuadrada (Debe: Q " . number_format($sumaDebe, 2) .
                    " vs Haber: Q " . number_format($sumaHaber, 2) . ")."
                );
            }

            // 2. Validar disponibilidad de fondos acumulada por cuenta de Activo (01.01.% y 01.03.%)
            foreach ($salidasPorCuenta as $idCuenta => $totalSalida) {
                $queryCuenta = DB::table('cuentas_contables')->where('id', $idCuenta);

                if (Schema::hasColumn('cuentas_contables', 'fkTienda')) {
                    $queryCuenta->where(function ($q) use ($fkTienda) {
                        $q->where('fkTienda', $fkTienda)->orWhereNull('fkTienda');
                    });
                }

                $cuenta = $queryCuenta->lockForUpdate()->first();

                if (!$cuenta) {
                    throw new Exception("La cuenta contable ID {$idCuenta} no existe o no pertenece a esta tienda.");
                }

                if (str_starts_with((string) $cuenta->formula, '01.01.') || str_starts_with((string) $cuenta->formula, '01.03.')) {
                    $saldoActual = DB::table('DetalleFolio as df')
                        ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
                        ->where('f.fkTienda', $fkTienda)
                        ->where('df.fkCuenetaContable', $idCuenta)
                        ->selectRaw("
                            COALESCE(SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE 0 END), 0) -
                            COALESCE(SUM(CASE WHEN df.Naturaleza = 'H' THEN df.Monto ELSE 0 END), 0) as saldo
                        ")
                        ->value('saldo');

                    $saldoActual = round((float) $saldoActual, 2);

                    if ($totalSalida > $saldoActual) {
                        throw new Exception(
                            "Fondos insuficientes en '{$cuenta->formula} - {$cuenta->nombre}'. " .
                            "Disponible: Q " . number_format($saldoActual, 2) .
                            " | Total salida en póliza: Q " . number_format($totalSalida, 2) . "."
                        );
                    }
                }
            }

            // 3. Construir descripción auditable con documento de referencia
            $refTexto = $request->filled('referencia') ? " [Ref: " . trim($request->referencia) . "]" : '';
            $descripcionFinal = mb_substr(trim($request->descripcion . $refTexto), 0, 255);

            // 4. Insertar cabecera en `Folio`
            // 4. Insertar cabecera en `Folio`
            $datosFolio = [
                'FechaContabilizacion' => $request->fecha_contable . ' ' . now()->format('H:i:s'),
                'cabecera'             => $request->categoria_operacion,
                'descripcion'          => $descripcionFinal,
                'idOrigen'             => 0,
                'TipoMovimiento'       => $request->TipoFolio,   // char(3) -> 'A', 'M' o 'F'
                'TipoFolio'            => $request->TipoFolio,   // char(1) -> 'A', 'M' o 'F'
                'EstatusContable'      => 'A',                   // char(1) -> 'A' (Activo/Contabilizado)
                'fkComprobante'        => $request->comprobante_id ?: null,
                'fkTienda'             => $fkTienda,
                'fkUsuario'            => Auth::id(),
                'created_at'           => now(),
                'updated_at'           => now(),
            ];



            if (Schema::hasColumn('Folio', 'fkUsuario')) {
                $datosFolio['fkUsuario'] = Auth::id();
            }

            $idFolio = DB::table('Folio')->insertGetId($datosFolio);

            // 5. Insertar partidas en `DetalleFolio`
            // 5. Insertar partidas en `DetalleFolio`
            foreach ($cuentasIds as $idx => $idCuenta) {
                DB::table('DetalleFolio')->insert([
                    'fkFolio'           => $idFolio,
                    'fkCuenetaContable' => $idCuenta,
                    'Monto'             => round((float) $montos[$idx], 2),
                    'Naturaleza'        => strtoupper(trim($lados[$idx])),
                    'tipo_arqueo'       => 'NO_APLICA',
                    'fkTienda'          => $fkTienda,
                    'fkUsuario'         => Auth::id(),
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            }


            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "Póliza contable #{$idFolio} contabilizada correctamente por Q " . number_format($sumaDebe, 2) . ".",
                'idFolio' => $idFolio,
            ]);
        } catch (Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

    }

    public function show($idFolio)
    {
        $fkTienda = session('user_fkTienda');

        $folio = DB::table('Folio as f')
            ->leftJoin('comprobantes as c', 'c.id', '=', 'f.fkComprobante')
            ->where('f.idFolio', $idFolio)
            ->where('f.fkTienda', $fkTienda)
            ->select('f.*', 'c.tipo_comprobante')
            ->first();

        if (!$folio) {
            return response()->json(['error' => 'Póliza no encontrada'], 404);
        }

        $detalles = DB::table('DetalleFolio as df')
            ->join('cuentas_contables as cc', 'cc.id', '=', 'df.fkCuenetaContable')
            ->where('df.fkFolio', $idFolio)
            ->orderBy('df.Naturaleza', 'asc') // D primero, luego H
            ->select('df.*', 'cc.formula as codigo', 'cc.nombre as cuenta')
            ->get();

        return response()->json([
            'folio'    => $folio,
            'detalles' => $detalles,
        ]);
    }

    /**
     * Vista imprimible de Póliza Contable (Voucher de Diario / Egreso / Ingreso)
     */
public function imprimir($idFolio)
{
    $fkTienda = session('user_fkTienda');

    $tienda = DB::table('tienda')->where('idTienda', $fkTienda)->first();

    $folio = DB::table('Folio as f')
        ->leftJoin('comprobantes as c', 'c.id', '=', 'f.fkComprobante')
        ->where('f.idFolio', $idFolio)
        ->where('f.fkTienda', $fkTienda)
        ->select('f.*', 'c.tipo_comprobante')
        ->first();

    if (!$folio) {
        abort(404, 'Póliza contable no encontrada.');
    }

        $detalles = DB::table('DetalleFolio as df')
            ->join('cuentas_contables as cc', 'cc.id', '=', 'df.fkCuenetaContable')
            ->where('df.fkFolio', $idFolio)
            ->orderBy('df.Naturaleza', 'asc')
            ->select('df.*', 'cc.formula as codigo', 'cc.nombre as cuenta')
            ->get();

        return view('contabilidad.folios.imprimir', compact('tienda', 'folio', 'detalles'));
    }

        /**
     * Genera una contrapartida contable exacta (D <-> H) sin eliminar el folio original.
     */
    public function anular(Request $request, $idFolio)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $request->validate([
            'motivo_anulacion' => 'required|string|min:5|max:200',
        ]);

        DB::beginTransaction();
        try {
            $fkTienda = session('user_fkTienda');

            $folioOriginal = DB::table('Folio')
                ->where('idFolio', $idFolio)
                ->where('fkTienda', $fkTienda)
                ->lockForUpdate()
                ->first();

            if (!$folioOriginal) {
                throw new Exception("La póliza #{$idFolio} no existe.");
            }

            // Evitar anular una póliza que ya fue anulada previamente
            if (str_contains((string) $folioOriginal->descripcion, '[ANULADA') || $folioOriginal->cabecera === 'REVERSION') {
                throw new Exception("Esta póliza ya fue revertida o corresponde a una anulación.");
            }

            // Bloquear anulación directa de folios operativos de turno desde este módulo
            if ((int) $folioOriginal->idOrigen > 0) {
                throw new Exception("La póliza #{$idFolio} pertenece al Turno de Caja #{$folioOriginal->idOrigen}. Debe gestionarse desde el cierre/arqueo de caja.");
            }

            $detallesOriginales = DB::table('DetalleFolio')
                ->where('fkFolio', $idFolio)
                ->get();

            if ($detallesOriginales->isEmpty()) {
                throw new Exception("La póliza #{$idFolio} no tiene partidas contables para revertir.");
            }

            // Verificar que al revertir una entrada de banco/efectivo (D -> H) no se sobregire el saldo actual
            foreach ($detallesOriginales as $det) {
                if (strtoupper($det->Naturaleza) === 'D') {
                    $cuenta = DB::table('cuentas_contables')->where('id', $det->fkCuenetaContable)->first();
                    if ($cuenta && (str_starts_with($cuenta->formula, '01.01.') || str_starts_with($cuenta->formula, '01.03.'))) {
                        $saldoActual = DB::table('DetalleFolio as df')
                            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
                            ->where('f.fkTienda', $fkTienda)
                            ->where('df.fkCuenetaContable', $cuenta->id)
                            ->selectRaw("
                                COALESCE(SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE 0 END), 0) -
                                COALESCE(SUM(CASE WHEN df.Naturaleza = 'H' THEN df.Monto ELSE 0 END), 0) as saldo
                            ")
                            ->value('saldo');

                        if (round((float) $det->Monto, 2) > round((float) $saldoActual, 2)) {
                            throw new Exception(
                                "No se puede revertir el ingreso en '{$cuenta->nombre}' porque esos fondos ya fueron utilizados (Saldo actual: Q " .
                                number_format($saldoActual, 2) . ")."
                            );
                        }
                    }
                }
            }

            // 1. Crear el nuevo Folio de Reversión
            $motivo = trim($request->motivo_anulacion);
            $datosReversion = [
                'FechaContabilizacion' => now(),
                'cabecera'             => 'REVERSION',
                'descripcion'          => mb_substr("Reversión Póliza #{$idFolio} — Motivo: {$motivo}", 0, 255),
                'idOrigen'             => 0,
                'TipoMovimiento'       => 'R',
                'fkComprobante'        => $folioOriginal->fkComprobante,
                'fkTienda'             => $fkTienda,
                'created_at'           => now(),
                'updated_at'           => now(),
            ];

            if (Schema::hasColumn('Folio', 'fkUsuario')) {
                $datosReversion['fkUsuario'] = Auth::id();
            }

            $idFolioReversion = DB::table('Folio')->insertGetId($datosReversion);

            // 2. Insertar partidas invertidas (D -> H y H -> D)
            foreach ($detallesOriginales as $det) {
                $ladoInvertido = (strtoupper($det->Naturaleza) === 'D') ? 'H' : 'D';

                DB::table('DetalleFolio')->insert([
                    'fkFolio'           => $idFolioReversion,
                    'fkCuenetaContable' => $det->fkCuenetaContable,
                    'Monto'             => round((float) $det->Monto, 2),
                    'Naturaleza'        => $ladoInvertido,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            }

            // 3. Marcar visualmente la descripción del Folio original para auditoría
            $marcaOriginal = mb_substr("{$folioOriginal->descripcion} [ANULADA POR PÓLIZA #{$idFolioReversion}]", 0, 255);
            DB::table('Folio')
                ->where('idFolio', $idFolio)
                ->update([
                    'descripcion' => $marcaOriginal,
                    'updated_at'  => now(),
                ]);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => "Póliza #{$idFolio} revertida mediante la Póliza de Anulación #{$idFolioReversion}.",
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

}
