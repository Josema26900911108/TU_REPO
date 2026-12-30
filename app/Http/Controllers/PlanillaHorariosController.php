<?php

namespace App\Http\Controllers;

use App\Services\PlanillaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PlanillaHorariosController extends Controller
{
    public function __construct()
{
    $this->middleware('permission:ver-planilla|crear-planilla|editar-planilla|contabilizar-planilla', ['only' => ['index', 'show']]);
    $this->middleware('permission:crear-planilla', ['only' => ['storeTurno', 'asignarHorario', 'guardarConfigSalarial', 'generar', 'solicitarVacaciones']]);
    $this->middleware('permission:editar-planilla', ['only' => ['registrarAsistencia', 'aprobarVacaciones', 'actualizarDetalle']]);
    $this->middleware('permission:contabilizar-planilla', ['only' => ['contabilizar']]);
}


    public function index()
    {
        $fkTienda = session('user_fkTienda');

        // Empleados activos asociados a personas (incluye técnicos y personal administrativo)
        $empleados = DB::table('empleados as e')
            ->join('personas as p', 'p.id', '=', 'e.fkpersona')
            ->leftJoin('users as u', 'u.id', '=', 'e.fkuser')
            ->leftJoin('tecnico as t', 't.id', '=', 'e.fktecnico')
            ->where('e.fkTienda', $fkTienda)
            ->where('e.estado', 1)
            ->select(
                'e.*',
                'p.razon_social as name',
                'p.numero_documento',
                'p.telefono',
                'u.email',
                't.codigo as codigo_tecnico'
            )
            ->orderBy('p.razon_social')
            ->get();

        // Usuarios de la tienda disponibles para vincular opcionalmente al crear un empleado
        $usuariosTienda = DB::table('users as u')
            ->join('usuario_tienda as ut', 'ut.fkUsuario', '=', 'u.id')
            ->where('ut.fkTienda', $fkTienda)
            ->select('u.id', 'u.name')
            ->orderBy('u.name')
            ->get();

        $turnos = DB::table('horarios_turnos')
            ->where('fkTienda', $fkTienda)
            ->where('estado', 1)
            ->get();

        $asignacionesSemana = DB::table('asignacion_horarios as ah')
            ->join('empleados as e', 'e.id', '=', 'ah.empleado_id')
            ->join('personas as p', 'p.id', '=', 'e.fkpersona')
            ->leftJoin('horarios_turnos as ht', 'ht.id', '=', 'ah.fkHorarioTurno')
            ->where('ah.fkTienda', $fkTienda)
            ->whereBetween('ah.fecha', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->addDays(7)->toDateString()])
            ->select('ah.*', 'p.razon_social as empleado', 'ht.nombre as turno', 'ht.hora_entrada', 'ht.hora_salida')
            ->orderBy('ah.fecha')
            ->get();

        $vacaciones = DB::table('vacaciones_solicitudes as vs')
            ->join('empleados as e', 'e.id', '=', 'vs.empleado_id')
            ->join('personas as p', 'p.id', '=', 'e.fkpersona')
            ->where('vs.fkTienda', $fkTienda)
            ->select('vs.*', 'p.razon_social as empleado')
            ->orderByDesc('vs.id')
            ->get();

        $planillas = DB::table('planillas')
            ->where('fkTienda', $fkTienda)
            ->orderByDesc('id')
            ->get();

        return view('planillas.index', compact(
            'empleados',
            'usuariosTienda',
            'turnos',
            'asignacionesSemana',
            'vacaciones',
            'planillas'
        ));
    }



    public function storeTurno(Request $request)
    {
        $request->validate([
            'nombre'               => 'required|string|max:80',
            'hora_entrada'         => 'required',
            'hora_salida'          => 'required',
            'minutos_tolerancia'   => 'nullable|integer|min:0',
            'horas_jornada_normal' => 'required|numeric|min:1|max:24',
        ]);

        DB::table('horarios_turnos')->insert([
            'fkTienda'             => session('user_fkTienda'),
            'nombre'               => $request->nombre,
            'hora_entrada'         => $request->hora_entrada,
            'hora_salida'          => $request->hora_salida,
            'minutos_tolerancia'   => $request->input('minutos_tolerancia', 10),
            'horas_jornada_normal' => $request->horas_jornada_normal,
            'cruza_medianoche'     => $request->boolean('cruza_medianoche') ? 1 : 0,
            'estado'               => 1,
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        return back()->with('success', 'Turno laboral creado correctamente.');
    }

    public function asignarHorario(Request $request)
    {
        $request->validate([
            'user_id'        => 'required|integer',
            'fecha_desde'    => 'required|date',
            'fecha_hasta'    => 'required|date|after_or_equal:fecha_desde',
            'fkHorarioTurno' => 'nullable|integer',
        ]);

        $fkTienda   = session('user_fkTienda');
        $esDescanso = $request->boolean('es_descanso') ? 1 : 0;

        $inicio = Carbon::parse($request->fecha_desde);
        $fin    = Carbon::parse($request->fecha_hasta);

        for ($fecha = $inicio->copy(); $fecha->lte($fin); $fecha->addDay()) {
            DB::table('asignacion_horarios')->updateOrInsert(
                [
                    'user_id'  => $request->user_id,
                    'fkTienda' => $fkTienda,
                    'fecha'    => $fecha->toDateString(),
                ],
                [
                    'fkHorarioTurno' => $esDescanso ? null : $request->fkHorarioTurno,
                    'es_descanso'    => $esDescanso,
                    'observacion'    => $request->observacion,
                    'updated_at'     => now(),
                    'created_at'     => now(),
                ]
            );
        }

        return back()->with('success', 'Horario dinámico asignado correctamente.');
    }

    public function registrarAsistencia(Request $request)
    {
        $request->validate([
            'user_id'           => 'required|integer',
            'fecha'             => 'required|date',
            'hora_entrada_real' => 'required',
            'hora_salida_real'  => 'required',
        ]);

        $fkTienda = session('user_fkTienda');
        $entrada  = Carbon::parse($request->fecha . ' ' . $request->hora_entrada_real);
        $salida   = Carbon::parse($request->fecha . ' ' . $request->hora_salida_real);
        if ($salida->lt($entrada)) {
            $salida->addDay();
        }

        $horasTotales = round($entrada->diffInMinutes($salida) / 60, 2);

        $asignacion = DB::table('asignacion_horarios as ah')
            ->leftJoin('horarios_turnos as ht', 'ht.id', '=', 'ah.fkHorarioTurno')
            ->where('ah.user_id', $request->user_id)
            ->where('ah.fkTienda', $fkTienda)
            ->where('ah.fecha', $request->fecha)
            ->select('ah.es_descanso', 'ht.hora_entrada', 'ht.minutos_tolerancia', 'ht.horas_jornada_normal')
            ->first();

        $horasOrd = 0;
        $extras15 = 0;
        $extras20 = 0;
        $tardanza = 0;

        if ($asignacion && (int) $asignacion->es_descanso === 1) {
            // Día de descanso trabajado -> Horas extras dobles (2.0x)
            $extras20 = $horasTotales;
        } else {
            $jornadaNormal = (float) ($asignacion->horas_jornada_normal ?? 8.00);
            $horasOrd      = min($horasTotales, $jornadaNormal);
            $extras15      = max(0, round($horasTotales - $jornadaNormal, 2));

            if ($asignacion && $asignacion->hora_entrada) {
                $entradaProg = Carbon::parse($request->fecha . ' ' . $asignacion->hora_entrada)
                    ->addMinutes((int) ($asignacion->minutos_tolerancia ?? 0));
                if ($entrada->gt($entradaProg)) {
                    $tardanza = $entradaProg->diffInMinutes($entrada);
                }
            }
        }

        DB::table('asistencias_horas')->updateOrInsert(
            ['user_id' => $request->user_id, 'fkTienda' => $fkTienda, 'fecha' => $request->fecha],
            [
                'hora_entrada_real'    => $entrada,
                'hora_salida_real'     => $salida,
                'horas_ordinarias'     => $horasOrd,
                'horas_extras_15'      => $extras15,
                'horas_extras_20'      => $extras20,
                'minutos_tardanza'     => $tardanza,
                'aprobado_horas_extra' => $request->boolean('aprobado_horas_extra') ? 1 : 0,
                'updated_at'           => now(),
                'created_at'           => now(),
            ]
        );

        return back()->with('success', 'Asistencia y cálculo de horas extras registrados.');
    }

    public function guardarConfigSalarial(Request $request)
    {
        $request->validate([
            'user_id'                => 'required|integer',
            'salario_base_mensual'   => 'required|numeric|min:0',
            'bonificacion_incentivo' => 'required|numeric|min:0',
            'tipo_pago'              => 'required|in:MENSUAL,QUINCENAL,SEMANAL',
        ]);

        $fkTienda = session('user_fkTienda');

        DB::table('empleados_config_salarial')->updateOrInsert(
            ['user_id' => $request->user_id, 'fkTienda' => $fkTienda],
            [
                'fecha_ingreso'              => $request->fecha_ingreso,
                'numero_afiliacion_igss'     => $request->numero_afiliacion_igss,
                'puesto'                     => $request->puesto,
                'salario_base_mensual'       => $request->salario_base_mensual,
                'bonificacion_incentivo'     => $request->bonificacion_incentivo,
                'aplica_igss'                => $request->boolean('aplica_igss') ? 1 : 0,
                'tipo_pago'                  => $request->tipo_pago,
                'dias_vacaciones_acumulados' => $request->input('dias_vacaciones_acumulados', 0),
                'updated_at'                 => now(),
                'created_at'                 => now(),
            ]
        );

        return back()->with('success', 'Perfil salarial del empleado actualizado.');
    }

    public function solicitarVacaciones(Request $request)
    {
        $request->validate([
            'user_id'      => 'required|integer',
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
            'dias_habiles' => 'required|numeric|min:0.5|max:30',
        ]);

        DB::table('vacaciones_solicitudes')->insert([
            'fkTienda'     => session('user_fkTienda'),
            'user_id'      => $request->user_id,
            'fecha_inicio' => $request->fecha_inicio,
            'fecha_fin'    => $request->fecha_fin,
            'dias_habiles' => $request->dias_habiles,
            'estatus'      => 'P',
            'observacion'  => $request->observacion,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return back()->with('success', 'Solicitud de vacaciones registrada.');
    }

    public function aprobarVacaciones($id)
    {
        $fkTienda  = session('user_fkTienda');
        $solicitud = DB::table('vacaciones_solicitudes')->where('id', $id)->first();

        if (!$solicitud || $solicitud->estatus !== 'P') {
            return back()->with('error', 'La solicitud no está pendiente.');
        }

        DB::table('vacaciones_solicitudes')->where('id', $id)->update([
            'estatus'      => 'A',
            'aprobado_por' => Auth::id(),
            'updated_at'   => now(),
        ]);

        // Marcar automáticamente los días como descanso/vacaciones en asignacion_horarios
        $inicio = Carbon::parse($solicitud->fecha_inicio);
        $fin    = Carbon::parse($solicitud->fecha_fin);

        for ($f = $inicio->copy(); $f->lte($fin); $f->addDay()) {
            DB::table('asignacion_horarios')->updateOrInsert(
                ['user_id' => $solicitud->user_id, 'fkTienda' => $fkTienda, 'fecha' => $f->toDateString()],
                ['fkHorarioTurno' => null, 'es_descanso' => 1, 'observacion' => 'Vacaciones aprobadas #' . $id, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return back()->with('success', 'Vacaciones aprobadas y bloqueadas en el calendario de turnos.');
    }

    public function generar(Request $request)
    {
        $request->validate([
            'fecha_inicio'  => 'required|date',
            'fecha_fin'     => 'required|date|after_or_equal:fecha_inicio',
            'tipo_planilla' => 'required|in:ORDINARIA,BONO_14,AGUINALDO',
        ]);

        try {
            $planillaId = PlanillaService::generarPlanilla(
                (int) session('user_fkTienda'),
                $request->fecha_inicio,
                $request->fecha_fin,
                $request->tipo_planilla,
                (int) Auth::id()
            );

            return redirect()->route('planillas.show', $planillaId)
                ->with('success', 'Planilla generada en borrador correctamente.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function show($id)
    {
        $fkTienda = session('user_fkTienda');
        $planilla = DB::table('planillas')->where('id', $id)->where('fkTienda', $fkTienda)->firstOrFail();

        $detalles = DB::table('planilla_detalles as pd')
            ->join('empleados as e', 'e.id', '=', 'pd.empleado_id')
            ->join('personas as p', 'p.id', '=', 'e.fkpersona')
            ->where('pd.planilla_id', $id)
            ->select('pd.*', 'p.razon_social as empleado', 'e.puesto', 'e.codigo_empleado')
            ->get();

        $comprobantes     = DB::table('comprobantes')->where('fkTienda', $fkTienda)->where('estado', 1)->get();
        $cuentasContables = DB::table('cuentas_contables')->where('fkTienda', $fkTienda)->get();

        return view('planillas.show', compact('planilla', 'detalles', 'comprobantes', 'cuentasContables'));
    }


    public function actualizarDetalle(Request $request, $id)
    {
        $detalle  = DB::table('planilla_detalles')->where('id', $id)->firstOrFail();
        $planilla = DB::table('planillas')->where('id', $detalle->planilla_id)->firstOrFail();

        if ($planilla->estatus === 'C') {
            return back()->with('error', 'La planilla ya está contabilizada y no puede modificarse.');
        }

        $otrosBonos      = round((float) $request->input('otros_bonos', 0), 2);
        $otrosDescuentos = round((float) $request->input('otros_descuentos', 0), 2);

        $baseIgss = round(
            (float) $detalle->salario_ordinario +
            (float) $detalle->monto_horas_extras +
            (float) $detalle->monto_vacaciones +
            $otrosBonos,
            2
        );

        $igssLaboral   = round($baseIgss * 0.0483, 2);
        $igssPatronal  = round($baseIgss * 0.1067, 2);
        $irtra         = round($baseIgss * 0.0100, 2);
        $intecap       = round($baseIgss * 0.0100, 2);

        $totalIngresos = round($baseIgss + (float) $detalle->bonificacion_ley + (float) $detalle->monto_aguinaldo + (float) $detalle->monto_bono14, 2);
        $totalDesc     = round($igssLaboral + (float) $detalle->descuento_isr + $otrosDescuentos, 2);
        $liquido       = round($totalIngresos - $totalDesc, 2);

        DB::table('planilla_detalles')->where('id', $id)->update([
            'otros_bonos'      => $otrosBonos,
            'otros_descuentos' => $otrosDescuentos,
            'descuento_igss'   => $igssLaboral,
            'liquido_recibir'  => $liquido,
            'igss_patronal'    => $igssPatronal,
            'irtra_patronal'   => $irtra,
            'intecap_patronal' => $intecap,
            'updated_at'       => now(),
        ]);

        // Recalcular totales de cabecera
        $totales = DB::table('planilla_detalles')
            ->where('planilla_id', $planilla->id)
            ->selectRaw('
                SUM(salario_ordinario + monto_horas_extras + monto_vacaciones + bonificacion_ley + otros_bonos + monto_aguinaldo + monto_bono14) as dev,
                SUM(descuento_igss) as igss,
                SUM(igss_patronal + irtra_patronal + intecap_patronal) as pat,
                SUM(descuento_igss + descuento_isr + otros_descuentos) as ded,
                SUM(liquido_recibir) as liq
            ')
            ->first();

        DB::table('planillas')->where('id', $planilla->id)->update([
            'total_devengado'      => round((float) $totales->dev, 2),
            'total_igss_laboral'   => round((float) $totales->igss, 2),
            'total_cuota_patronal' => round((float) $totales->pat, 2),
            'total_deducciones'    => round((float) $totales->ded, 2),
            'total_liquido'        => round((float) $totales->liq, 2),
            'updated_at'           => now(),
        ]);

        return back()->with('success', 'Renglón recalculado.');
    }

    public function contabilizar(Request $request, $id)
    {
        $request->validate([
            'comprobante_id'      => 'required|integer',
            'arrayidcuenta'       => 'required|array|min:2',
            'arraymonto'          => 'required|array|min:2',
            'arraytipomovimiento' => 'required|array|min:2',
        ]);

        try {
            $lineas = [];
            foreach ($request->arrayidcuenta as $idx => $cta) {
                $lineas[] = [
                    'cuenta_id'   => $cta,
                    'monto'       => $request->arraymonto[$idx] ?? 0,
                    'naturaleza'  => $request->arraytipomovimiento[$idx] ?? 'D',
                    'tipo_arqueo' => $request->arraytipo_arqueo[$idx] ?? 'NO_APLICA',
                ];
            }

            $folioId = PlanillaService::contabilizarPlanilla(
                (int) $id,
                (int) Auth::id(),
                (int) session('user_fkTienda'),
                (int) $request->comprobante_id,
                $lineas
            );

            return redirect()->route('planillas.show', $id)
                ->with('success', "Planilla contabilizada y pagada correctamente (Folio #{$folioId}).");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeEmpleado(Request $request)
{
    $request->validate([
        'documento_id'           => 'required|integer',
        'numero_documento'       => 'required|string|max:20',
        'razon_social'           => 'required|string|max:80',
        'telefono'               => 'nullable|string|max:20',
        'direccion'              => 'nullable|string|max:80',
        'fkuser'                 => 'nullable|integer',
        'puesto'                 => 'required|string|max:80',
        'fecha_ingreso'          => 'required|date',
        'salario_base_mensual'   => 'required|numeric|min:0',
        'bonificacion_incentivo' => 'required|numeric|min:0',
        'tipo_pago'              => 'required|in:MENSUAL,QUINCENAL,SEMANAL',
    ]);

    return DB::transaction(function () use ($request) {
        $fkTienda = session('user_fkTienda');

        // 1. Buscar o crear registro en tabla personas
        $persona = DB::table('personas')
            ->where('numero_documento', trim($request->numero_documento))
            ->first();

        if (!$persona) {
            $personaId = DB::table('personas')->insertGetId([
                'razon_social'     => trim($request->razon_social),
                'direccion'        => $request->direccion ?: 'Ciudad',
                'tipo_persona'     => 'natural',
                'estado'           => 1,
                'documento_id'     => $request->documento_id,
                'numero_documento' => trim($request->numero_documento),
                'telefono'         => $request->telefono,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        } else {
            $personaId = $persona->id;
            if ($request->filled('telefono')) {
                DB::table('personas')->where('id', $personaId)->update([
                    'telefono'   => $request->telefono,
                    'updated_at' => now(),
                ]);
            }
        }

        // 2. Verificar si esa persona ya está vinculada a un técnico
        $tecnico = DB::table('tecnico')
            ->where('fkpersona', $personaId)
            ->where('fkTienda', $fkTienda)
            ->first();

        // 3. Crear o actualizar empleado en planilla
        DB::table('empleados')->updateOrInsert(
            ['fkpersona' => $personaId, 'fkTienda' => $fkTienda],
            [
                'fkuser'                     => $request->fkuser ?: ($tecnico->fkuser ?? null),
                'fktecnico'                  => $tecnico->id ?? null,
                'codigo_empleado'            => $request->codigo_empleado ?: ('EMP-' . str_pad($personaId, 4, '0', STR_PAD_LEFT)),
                'puesto'                     => $request->puesto,
                'fecha_ingreso'              => $request->fecha_ingreso,
                'numero_afiliacion_igss'     => $request->numero_afiliacion_igss,
                'salario_base_mensual'       => $request->salario_base_mensual,
                'bonificacion_incentivo'     => $request->bonificacion_incentivo,
                'aplica_igss'                => $request->boolean('aplica_igss') ? 1 : 0,
                'tipo_pago'                  => $request->tipo_pago,
                'dias_vacaciones_acumulados' => $request->input('dias_vacaciones_acumulados', 15),
                'estado'                     => 1,
                'updated_at'                 => now(),
                'created_at'                 => now(),
            ]
        );

        return back()->with('success', 'Empleado registrado y vinculado a Persona correctamente.');
    });
}

}
