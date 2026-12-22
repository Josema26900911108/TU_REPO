<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller; // Asegúrate de que esta línea esté presente

use App\Models\Materialmanoobra;
use Illuminate\Http\Request;
use App\Http\Requests\StorePersonaRequest;
use App\Models\Eta;
use App\Models\Material_relaciones;
use App\Models\Persona;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use MathParser\StdMathParser;
use MathParser\Interpreting\Evaluator;
use  App\Models\Caracteristica;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Cache\Adapter\NullAdapter;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

trait AutomataMamoTrait
{
    /** Instancia única por request */
    private static ?ExpressionLanguage $exprLang = null;
    /** AST por fórmula */
    private static array $astCache = [];
    /** Resultado por (fórmula + variables) */
    private static array $resCache = [];

    // =========================================================================
    // PRECARGA — 4 a 6 queries por orden
    // =========================================================================

    protected function precargarContextoOrden(string $orden, string $fkTienda): array
{
    $t0 = microtime(true);

    // 1. Items de la orden
    $itemsEta = DB::table('ETA')
        ->where('Orden', $orden)
        ->where('fkTienda', $fkTienda)
        ->select('SKU', 'CENTRO', 'TIPO_DE_SERVICIO', DB::raw('SUM(Cantidad) as Cantidad'))
        ->groupBy('SKU', 'CENTRO', 'TIPO_DE_SERVICIO')
        ->get();

    $skusEta = $itemsEta->pluck('SKU')->map(fn($s) => trim((string)$s))->unique()->values()->all();

     $centroOrden = $itemsEta->first()->CENTRO ?? "'G845";

    // 2. Árbol completo (join al padre en una sola pasada)
    $arbol = DB::table('treematerialescategoria as tm')
        ->leftJoin('treematerialescategoria as tmc', 'tm.padre_id', '=', 'tmc.id')
        ->where('tm.fkTienda', $fkTienda)
        ->select(
            'tm.SKU as sku', 
            'tm.padre_id', 
            'tm.id as id_nodo',
            'tmc.id as id_padre', 
            'tmc.SKU as sku_padre',
            'tmc.nombre as nombre_padre', 
            'tmc.minimo as minimo_padre',
            'tmc.limite as limite_padre', 
            'tmc.tipo as tipo_padre', 
            'tmc.valor as valor_padre'
        )->get();

    $mapaNodo = [];      
    $mapaHermanos = [];  
    $padreCategoriaPorSku = [];

    foreach ($arbol as $row) {
        $skuL = trim((string)$row->sku);
        $mapaNodo[$skuL] = $row;
        
        if ($row->padre_id !== null) {
            $mapaHermanos[$row->padre_id][] = $skuL;
        }
        
        if ($row->sku_padre) {
            $padreCategoriaPorSku[$skuL] = (object)[
                'SKU' => $row->sku_padre, 'nombre' => $row->nombre_padre, 
                'minimo' => $row->minimo_padre, 'limite' => $row->limite_padre, 
                'tipo' => $row->tipo_padre, 'valor' => $row->valor_padre,
            ];
        }
    }

    // 3. CONSULTA MAESTRA DE RELACIONES (Optimizada: Disparadores -> Hermanos -> Reglas)
    $relacionesRaw = collect();
    $skufinalesRelevantes = [];

    if (!empty($skusEta)) {
        
// 🎯 PASO 1: Buscar los disparadores reales (minimo=1)
$disparadores = DB::table('material_relaciones')
    ->where('fkTienda', $fkTienda)
    ->where('minimo', 1.0)
    ->where(function($q) use ($skusEta) {
        // Buscamos que el depende_SKU esté en la orden
        $q->whereIn('depende_SKU', $skusEta)
          // O que el SKU esté en la orden (por si el depende_SKU es hermano)
          ->orWhereIn('SKU', $skusEta);
    })
    ->get();

        foreach ($disparadores as $disparador) {
            // Agregamos el skufinal del disparador
            $skufinalesRelevantes[] = trim((string)$disparador->skufinal);

            // 🎯 PASO 2: Evaluar el maximo del disparador para expandir hermanos
            if ((float)$disparador->maximo == 10000.0) {
                $nodoDisparador = $mapaNodo[trim((string)$disparador->depende_SKU)] ?? null;
                
                if ($nodoDisparador && $nodoDisparador->padre_id !== null) {
                    $hermanos = $mapaHermanos[$nodoDisparador->padre_id] ?? [];
                    
                    if (!empty($hermanos)) {
                        // Buscamos reglas asociadas a esos hermanos (como SKU o como depende_SKU)
                        // Nota: Quitamos el filtro where('maximo', 10000) para no perder 
                        // reglas de niveles inferiores que dependan de estos hermanos.
                        $skfHermanos = DB::table('material_relaciones')
                            ->where('fkTienda', $fkTienda)
                            ->where(function($q) use ($hermanos) {
                                $q->whereIn('SKU', $hermanos)
                                  ->orWhereIn('depende_SKU', $hermanos);
                            })
                            ->pluck('skufinal')
                            ->map(fn($s) => trim((string)$s))
                            ->all();
                            
                        $skufinalesRelevantes = array_merge($skufinalesRelevantes, $skfHermanos);
                    }
                }
            }
        }

        // 🎯 PASO 3: Limpiamos duplicados y buscamos TODAS las reglas de esos skufinales
        $skufinalesRelevantes = array_values(array_unique(array_filter($skufinalesRelevantes)));

        if (!empty($skufinalesRelevantes)) {
            $relacionesRaw = DB::table('material_relaciones')
                ->where('fkTienda', $fkTienda)
                ->whereIn('skufinal', $skufinalesRelevantes)
                ->orderBy('id', 'ASC')
                ->get();
        }
    }

    // Indexación rápida
    $relPorDepende = []; $relPorSkufinal = []; $relPorSku = []; $relacionesPorSkufinalSinFiltro = [];
    foreach ($relacionesRaw as $r) {
        $dep = trim((string)$r->depende_SKU);
        $sku = trim((string)$r->SKU);
        $skf = trim((string)$r->skufinal);
        
        $relPorDepende[$dep][] = $r;
        $relPorSkufinal[$skf][] = $r;
        $relPorSku[$sku][] = $r;
        $relacionesPorSkufinalSinFiltro[$skf][] = $r;
    }
    
    $conteoSinFiltroPorSkufinal = array_map('count', $relacionesPorSkufinalSinFiltro);

    // 4. ETA por SKU (Para los cálculos en RAM)
    $etaPorSku = [];
    foreach ($itemsEta as $it) {
        $etaPorSku[trim((string)$it->SKU)][] = $it;
    }

    // 5. Mapa O(1)
    $itemsReportados = array_flip($skusEta);

    Log::info(sprintf(
        'Precarga orden %s: %.1fms (items=%d, arbol=%d, rel=%d, skf=%d)',
        $orden, (microtime(true) - $t0) * 1000,
        $itemsEta->count(), $arbol->count(),
        $relacionesRaw->count(), count($relacionesPorSkufinalSinFiltro)
    ));

    return compact(
        'itemsEta', 'skusEta', 'mapaNodo', 'mapaHermanos', 'padreCategoriaPorSku',
        'relPorDepende', 'relPorSkufinal', 'relPorSku',
        'relacionesPorSkufinalSinFiltro', 'conteoSinFiltroPorSkufinal',
        'etaPorSku', 'itemsReportados', 'centroOrden'
    );
}
protected function precargarContextoOrdenSS(string $orden, string $fkTienda): array
{
    $t0 = microtime(true);

    // 1. Items de la orden
    $itemsEta = DB::table('ETA')
        ->where('Orden', $orden)
        ->where('fkTienda', $fkTienda)
        ->select('SKU', 'CENTRO', 'TIPO_DE_SERVICIO', DB::raw('SUM(Cantidad) as Cantidad'))
        ->groupBy('SKU', 'CENTRO', 'TIPO_DE_SERVICIO')
        ->get();

    $skusEta = $itemsEta->pluck('SKU')->map(fn($s) => trim((string)$s))->unique()->values()->all();

    // 2. Árbol completo (join al padre en una sola pasada)
    $arbol = DB::table('treematerialescategoria as tm')
        ->leftJoin('treematerialescategoria as tmc', 'tm.padre_id', '=', 'tmc.id')
        ->where('tm.fkTienda', $fkTienda)
        ->select(
            'tm.SKU as sku', 
            'tm.padre_id', 
            'tm.id as id_nodo',
            'tmc.id as id_padre', 
            'tmc.SKU as sku_padre',
            'tmc.nombre as nombre_padre', 
            'tmc.minimo as minimo_padre',
            'tmc.limite as limite_padre', 
            'tmc.tipo as tipo_padre', 
            'tmc.valor as valor_padre'
        )->get();

    $mapaNodo = [];      
    $mapaHermanos = [];  
    $padreCategoriaPorSku = [];

    foreach ($arbol as $row) {
        $skuL = trim((string)$row->sku);
        $mapaNodo[$skuL] = $row;
        
        if ($row->padre_id !== null) {
            $mapaHermanos[$row->padre_id][] = $skuL;
        }
        
        if ($row->sku_padre) {
            $padreCategoriaPorSku[$skuL] = (object)[
                'SKU' => $row->sku_padre, 'nombre' => $row->nombre_padre, 
                'minimo' => $row->minimo_padre, 'limite' => $row->limite_padre, 
                'tipo' => $row->tipo_padre, 'valor' => $row->valor_padre,
            ];
        }
    }

    // 3. CONSULTA MAESTRA DE RELACIONES
    $relacionesRaw = collect();
    $skufinalesRelevantes = [];

    if (!empty($skusEta)) {
        
        // 3.a) Buscar skufinales directos de los SKUs de la orden
        $skufinalesDirectos = DB::table('material_relaciones')
            ->where('fkTienda', $fkTienda)
            ->whereIn('SKU', $skusEta)
            ->pluck('skufinal')
            ->map(fn($s) => trim((string)$s))
            ->filter()->unique()->values()->all();

        // 3.a.2) Buscar skufinales de reglas donde el depende_SKU esté en la orden
        $skufinalesPorDepende = DB::table('material_relaciones')
            ->where('fkTienda', $fkTienda)
            ->whereIn('depende_SKU', $skusEta) // Simplificado, asumiendo que la BD está limpia
            ->pluck('skufinal')
            ->map(fn($s) => trim((string)$s))
            ->filter()->unique()->values()->all();

        // 3.b) Verificar si hay reglas con maximo=10000
        $hayReglasConMaximo10000 = DB::table('material_relaciones')
            ->where('fkTienda', $fkTienda)
            ->whereIn('SKU', $skusEta)
            ->where('maximo', 10000.0)
            ->exists();

        // 3.c) Si hay reglas con maximo=10000, buscar skufinales de hermanos EN BLOQUE
        $skufinalesHermanos = [];
        if ($hayReglasConMaximo10000) {
            $hermanos = [];
            foreach ($itemsEta as $item) {
                $sku = trim((string)$item->SKU);
                $nodo = $mapaNodo[$sku] ?? null;
                
                if ($nodo && $nodo->padre_id !== null) {
                    foreach ($mapaHermanos[$nodo->padre_id] ?? [] as $h) {
                        $hermanos[trim((string)$h)] = true;
                    }
                }
            }
            $hermanos = array_keys($hermanos);

            if (!empty($hermanos)) {
                $skufinalesHermanos = DB::table('material_relaciones')
                    ->where('fkTienda', $fkTienda)
                    ->where(function($q) use ($hermanos) {
                        $q->whereIn('SKU', $hermanos)
                          ->orWhereIn('depende_SKU', $hermanos);
                    })
                    ->where('maximo', 10000.0)                    
                    ->pluck('skufinal')
                    ->map(fn($s) => trim((string)$s))
                    ->filter()->unique()->values()->all();
            }
        }

        // 🚨 CORRECCIÓN CLAVE: FUSIÓN SEGURA DE TODOS LOS SKUFINALES 🚨
        // Juntamos los tres arreglos y eliminamos duplicados sin perder ninguno
        $todosLosSkufinales = array_merge(
            $skufinalesDirectos,
            $skufinalesPorDepende,
            $skufinalesHermanos
        );
        
        $skufinalesRelevantes = array_values(array_unique(array_filter($todosLosSkufinales)));

        // 3.d) Traer TODAS las reglas de esos skufinales
        if (!empty($skufinalesRelevantes)) {
            $relacionesRaw = DB::table('material_relaciones')
                ->where('fkTienda', $fkTienda)
                ->whereIn('skufinal', $skufinalesRelevantes)
                ->orderBy('id', 'ASC')
                ->get();
        }
    }

    // Indexación rápida
    $relPorDepende = []; $relPorSkufinal = []; $relPorSku = []; $relacionesPorSkufinalSinFiltro = [];
    foreach ($relacionesRaw as $r) {
        $dep = trim((string)$r->depende_SKU);
        $sku = trim((string)$r->SKU);
        $skf = trim((string)$r->skufinal);
        
        $relPorDepende[$dep][] = $r;
        $relPorSkufinal[$skf][] = $r;
        $relPorSku[$sku][] = $r;
        $relacionesPorSkufinalSinFiltro[$skf][] = $r;
    }
    
    $conteoSinFiltroPorSkufinal = array_map('count', $relacionesPorSkufinalSinFiltro);

    // 4. ETA por SKU (Para los cálculos en RAM)
    $etaPorSku = [];
    foreach ($itemsEta as $it) {
        $etaPorSku[trim((string)$it->SKU)][] = $it;
    }

    // 5. Mapa O(1)
    $itemsReportados = array_flip($skusEta);

    Log::info(sprintf(
        'Precarga orden %s: %.1fms (items=%d, arbol=%d, rel=%d, skf=%d)',
        $orden, (microtime(true) - $t0) * 1000,
        $itemsEta->count(), $arbol->count(),
        $relacionesRaw->count(), count($relacionesPorSkufinalSinFiltro)
    ));

    return compact(
        'itemsEta', 'skusEta', 'mapaNodo', 'mapaHermanos', 'padreCategoriaPorSku',
        'relPorDepende', 'relPorSkufinal', 'relPorSku',
        'relacionesPorSkufinalSinFiltro', 'conteoSinFiltroPorSkufinal',
        'etaPorSku', 'itemsReportados'
    );
}   // =========================================================================
    // CÁLCULO USADO — pivote = SKU
    //   - minimo==1 && maximo==10000 → Σ hermanos(SKU) + SKU
    //   - cualquier otro caso        → Σ SKU específico
    // =========================================================================
private function calcularUsadoEnRam(string $sku, float $minimo, float $maximo, array $ctx, bool $esNivelCero = false): float
{
    $sku = trim($sku);
    $sumar = fn(array $skus): float => $this->sumarCantidades($skus, $ctx);

    // 🚨 REGLA DE NEGOCIO: El 'usado' expande a hermanos si MINIMO == 10000
    if ($minimo == 10000.0) {
        $nodo = $ctx['mapaNodo'][$sku] ?? null;
        
        if (!$nodo || $nodo->padre_id === null) {
            return $sumar([$sku]);
        }
        
        $hermanos = $ctx['mapaHermanos'][$nodo->padre_id] ?? [];
        if (!in_array($sku, $hermanos, true)) {
            $hermanos[] = $sku;
        }
        
        return $sumar($hermanos);
    }

    // Si el minimo NO es 10000, solo sumamos el SKU específico
    return $sumar([$sku]);
}

    private function sumarCantidades(array $skus, array $ctx): float
    {
        $t = 0.0;
        foreach ($skus as $s) {
            $s = trim((string)$s);
            if (isset($ctx['etaPorSku'][$s])) {
                foreach ($ctx['etaPorSku'][$s] as $row) {
                    $t += (float)$row->Cantidad;
                }
            }
        }
        return $t;
    }

    

    // =========================================================================
    // EVALUADOR DE FÓRMULAS (AST + caché resultado)
    // =========================================================================
protected function getExpressionLanguage(): ExpressionLanguage
{
    if (self::$exprLang === null) {
        // ArrayAdapter guarda el AST en memoria para que sea rápido
        self::$exprLang = new ExpressionLanguage(new ArrayAdapter());

        self::$exprLang->register('round',
            fn($v, $p = 0) => sprintf('round(%s, %s)', $v, $p),
            fn($vars, $v, $p = 0) => round((float)$v, (int)$p));

        self::$exprLang->register('floor',
            fn($v) => sprintf('floor(%s)', $v),
            fn($vars, $v) => floor((float)$v));

        self::$exprLang->register('ceil',
            fn($v) => sprintf('ceil(%s)', $v),
            fn($vars, $v) => ceil((float)$v));

        self::$exprLang->register('abs',
            fn($v) => sprintf('abs(%s)', $v),
            fn($vars, $v) => abs((float)$v));

        self::$exprLang->register('paso',
            fn($v) => sprintf('paso(%s)', $v),
            function ($vars, $v) {
                if ($v == 0) return 0;
                $s = rtrim(sprintf('%.14f', (float)$v), '0');
                $d = strpos($s, '.') !== false ? strlen(explode('.', $s)[1]) : 0;
                return $d >= 6 ? 1 : 0;
            });

                    self::$exprLang->register('existe',
            fn($v) => sprintf('existe(%s)', $v), // Para depuración (AST)
            function ($vars, $v) {
                return ((float)$v > 0) ? 1 : 0;
            }
        );
        
        // 🆕 Función que devuelve 1 SIEMPRE, sin importar el valor de entrada
self::$exprLang->register('siempre_positivo',
    fn($v) => sprintf('siempre_positivo(%s)', $v),
    function ($vars, $v) {
        return 1; 
    }
);

        // 🆕 Variante por si necesitas que devuelva el valor original si existe, o 0
        self::$exprLang->register('si_existe',
            fn($v) => sprintf('si_existe(%s)', $v),
            function ($vars, $v) {
                return ((float)$v > 0) ? $v : 0;
            }
        );

        // 🆕 NUEVA FUNCIÓN: Devuelve 1 si AMBOS valores son mayores a 0, de lo contrario 0
            self::$exprLang->register('ambos_existen',
                fn($v1, $v2) => sprintf('ambos_existen(%s, %s)', $v1, $v2),
                function ($vars, $v1, $v2) {
                    return (((float)$v1 > 0) && ((float)$v2 > 0)) ? 1 : 0;
                }
            );

            // 1. Devuelve 1 SOLO si 'usado' existe y 'valor' NO existe.
self::$exprLang->register('solo_usado',
    fn($usado, $valor) => sprintf('solo_usado(%s, %s)', $usado, $valor),
    function ($vars, $usado, $valor) {
        return ((float)$usado > 0 && (float)$valor <= 0) ? 1 : 0;
    }
);

// 🆕 Devuelve 1 SOLO si usado > 0 y valant == 0. En cualquier otro caso, devuelve 0.
self::$exprLang->register('solo_usado_sin_valant',
    fn($usado, $valant) => sprintf('solo_usado_sin_valant(%s, %s)', $usado, $valant),
    function ($vars, $usado, $valant) {
        return ((float)$usado > 0 && (float)$valant == 0) ? 1 : 0;
    }
);

// 2. Devuelve 1 SOLO si 'valor' existe y 'usado' NO existe.
self::$exprLang->register('solo_valor',
    fn($valor, $usado) => sprintf('solo_valor(%s, %s)', $valor, $usado),
    function ($vars, $valor, $usado) {
        return ((float)$valor > 0 && (float)$usado <= 0) ? 1 : 0;
    }
);

self::$exprLang->register('ninguno_existe',
    fn($v1, $v2) => sprintf('ninguno_existe(%s, %s)', $v1, $v2),
    function ($vars, $v1, $v2) {
        // Si ambos valores son 0 (ninguno existe), devuelve 1. En cualquier otro caso, devuelve 0.
        return ((float)$v1 == 0 && (float)$v2 == 0) ? 1 : 0;
    }
);


self::$exprLang->register('ambos_existen_cero',
    fn($v1, $v2) => sprintf('ambos_existen_cero(%s, %s)', $v1, $v2),
    function ($vars, $v1, $v2) {
        // "Existir" significa que el valor es diferente de cero (positivo o negativo)
        return ((float)$v1 != 0 && (float)$v2 != 0) ? 0 : 1;
    }
);

self::$exprLang->register('existen_cero_o_dev_v2',
    fn($v1, $v2) => sprintf('existen_cero_o_dev_v2(%s, %s)', $v1, $v2),
    function ($vars, $v1, $v2) {
        // "Existir" significa que el valor es diferente de cero (positivo o negativo)
        return ((float)$v1 != 0 && (float)$v2 != 0) ? 0 : $v2;
    }
);

self::$exprLang->register('ambos_existen_segundo',
    fn($v1, $v2) => sprintf('ambos_existen_segundo(%s, %s)', $v1, $v2),
    function ($vars, $v1, $v2) {
        // Si ambos son distintos de cero (existen), devuelve el segundo valor ($v2). Si no, devuelve 0.
        return ((float)$v1 != 0 && (float)$v2 != 0) ? $v2 : 0;
    }
);

self::$exprLang->register('alguno_existe',
    fn($v1, $v2) => sprintf('alguno_existe(%s, %s)', $v1, $v2),
    function ($vars, $v1, $v2) {
        // Si al menos uno es distinto de cero (positivo o negativo), devuelve 1. Si ambos son 0, devuelve 0.
        return ((float)$v1 != 0 || (float)$v2 != 0) ? 1 : 0;
    }
);



            self::$exprLang->register('encontrar',
        fn($texto, ...$palabras) => sprintf('encontrar(%s, %s)',
            $texto, implode(', ', $palabras)),
        function ($vars, $texto, ...$palabras) {
            $t = strtolower((string)$texto);
            foreach ($palabras as $p) {
                if ($p !== '' && str_contains($t, strtolower((string)$p))) {
                    return 1;
                }
            }
            return 0;
        });

        self::$exprLang->register('max',
            fn(...$a) => sprintf('max(%s)', implode(', ', $a)),
            fn($vars, ...$a) => max(...$a));

        self::$exprLang->register('min',
            fn(...$a) => sprintf('min(%s)', implode(', ', $a)),
            fn($vars, ...$a) => min(...$a));
    }
    return self::$exprLang;
}

protected function evaluarFormulaexp(string $formula, array $variables)
{
    $formula = strtolower(trim($formula));
    if ($formula === '') return 0;

    // Fast path para ahorrar procesamiento
    if (($variables['usado'] ?? null) == 1 && str_contains($formula, 'usado - 1')) {
        return 0;
    }

    // Reparar paréntesis desbalanceados
    $a = substr_count($formula, '(');
    $c = substr_count($formula, ')');
    if ($a > $c) $formula .= str_repeat(')', $a - $c);

    // Caché en memoria del resultado
    $hash = md5($formula . '|' . serialize($variables));
    if (isset(self::$resCache[$hash])) return self::$resCache[$hash];

    try {
        $expr = $this->getExpressionLanguage();
        // evaluate() internamente usa ArrayAdapter para no re-parsear la fórmula
        $resultado = $expr->evaluate($formula, $variables);
        return self::$resCache[$hash] = $resultado;
    } catch (\Throwable $e) {
        Log::error('Error evaluando fórmula: ' . $e->getMessage(), [
            'formula' => $formula, 'variables' => $variables,
        ]);
        return self::$resCache[$hash] = 0;
    }
}

}
class etadirectController extends Controller
{
    use AutomataMamoTrait;

    public function __construct()
    {
        // Aplicar middleware de permisos
        $this->middleware('permission:ver-eta', ['only' => ['index']]);
        $this->middleware('permission:crear-eta', ['only' => ['create', 'store', 'exist']]);
        $this->middleware('permission:editar-eta', ['only' => ['edit', 'update']]);
        $this->middleware('permission:eliminar-eta', ['only' => ['destroy']]);


    }

    public function index()
    {

                if(!Auth::check()){
            return redirect()->route('login');
        }
        return view('ETA.index');
    }

public function reporteDiscrepancias(Request $request)
{
    // 1. Validar las fechas que vienen del formulario
    $request->validate([
        'fechaincio' => 'required|date',
        'fechafin'   => 'required|date',
    ]);

    // Ajustar horas para cubrir el día completo en el filtro BETWEEN
    $fechaInicio = $request->fechaincio . ' 00:00:00';
    $fechaFin    = $request->fechafin . ' 23:59:59';

    // 2. Tu consulta original con la inyección segura de la descripción al final
    $query = "
SELECT 
    DATE_FORMAT(m_e.Fecha_Auditoria, '%Y-%m-%d') AS Fecha_Auditoria,
    IFNULL(t.nombre, 'Técnico No Registrado') AS Tecnico_Nombre,
    IFNULL(t.codigo, m_e.Tecnico_Final) AS Tecnico_Codigo,
    m_e.Orden_Plataforma AS Orden,
    m_e.Serie_Original AS Serie,
    m_e.SKU,
    IFNULL(mamo.Descripcion, 'Sin Descripción en Catálogo') AS Descripcion,
    m_e.Cantidad_Interna,
    m_e.Cantidad_Externa,
    (m_e.Cantidad_Externa - m_e.Cantidad_Interna) AS Complemento_Requerido,
    /* 🛠️ CORRECCIÓN EN LA EVALUACIÓN DE DISCREPANCIAS */
    CASE 
        WHEN m_e.Cantidad_Interna = m_e.Cantidad_Externa THEN 'Cantidades Correctas'
        WHEN m_e.Cantidad_Interna > 0 AND m_e.Cantidad_Externa = 0 THEN 'Solo en Interno (Falta reportar en ETA)'
        WHEN m_e.Cantidad_Interna = 0 AND m_e.Cantidad_Externa > 0 THEN 'Solo en Externo (Falta registrar internamente)'
        ELSE 'Discrepancia: Ajustar cantidades'
    END AS Accion_Reporte
FROM (
    /* ========================================================== */
    /* ENTRADA DE DATOS UNIFICADA Y LIMPIA                        */
    /* ========================================================== */
    SELECT 
        LEFT(REGEXP_REPLACE(TRIM(e.Orden), '[^0-9]', ''), 8) AS Orden_Plataforma,
        e.SKU,
        IF(e.serie_homologada = 'SIN_SERIE', '0', e.serie_homologada) AS Serie_Original,
        IFNULL(m.Cantidad_Interna, 0) AS Cantidad_Interna,
        e.Cantidad_Externa,
        COALESCE(e.EMPLEADO, m.Tecnico_Interno) AS Tecnico_Final,
        e.fecha_ref AS Fecha_Auditoria
    FROM (
        SELECT 
            LEFT(REGEXP_REPLACE(TRIM(Orden), '[^0-9]', ''), 8) AS Orden, 
            SKU,
            EMPLEADO,
            CASE WHEN Serie IN ('0', 0, 'N/A', 'S/N', 'SIN SERIE', '') OR Serie IS NULL THEN 'SIN_SERIE' ELSE TRIM(Serie) END AS serie_homologada,
            SUM(Cantidad) AS Cantidad_Externa,
            MIN(created_at) AS fecha_ref
        FROM ETA 
        GROUP BY LEFT(REGEXP_REPLACE(TRIM(Orden), '[^0-9]', ''), 8), SKU, EMPLEADO, serie_homologada
    ) e
    LEFT JOIN (
        SELECT 
            LEFT(REGEXP_REPLACE(TRIM(ex_sub.Orden), '[^0-9]', ''), 8) AS Orden, 
            m_sub.SKU,
            MAX(COALESCE(m_sub.fkTecnico, ex_sub.fkTecnico)) AS Tecnico_Interno,
            CASE WHEN m_sub.serie IN ('0', 0, 'N/A', 'S/N', 'SIN SERIE', '') OR m_sub.serie IS NULL THEN 'SIN_SERIE' ELSE TRIM(m_sub.serie) END AS serie_homologada,
            SUM(m_sub.cantidad) AS Cantidad_Interna
        FROM movimientomateriales m_sub
        INNER JOIN expedientetecnico ex_sub ON m_sub.fkExpediente = ex_sub.id
        GROUP BY LEFT(REGEXP_REPLACE(TRIM(ex_sub.Orden), '[^0-9]', ''), 8), m_sub.SKU, serie_homologada
    ) m ON e.Orden = m.Orden AND e.SKU = m.SKU AND e.serie_homologada = m.serie_homologada

    UNION ALL

    SELECT 
        LEFT(REGEXP_REPLACE(TRIM(m.Orden), '[^0-9]', ''), 8) AS Orden_Plataforma,
        m.SKU,
        IF(m.serie_homologada = 'SIN_SERIE', '0', m.serie_homologada) AS Serie_Original,
        m.Cantidad_Interna,
        0 AS Cantidad_Externa,
        m.Tecnico_Interno AS Tecnico_Final,
        m.fecha_ref AS Fecha_Auditoria
    FROM (
        SELECT 
            LEFT(REGEXP_REPLACE(TRIM(ex_sub.Orden), '[^0-9]', ''), 8) AS Orden, 
            m_sub.SKU,
            MAX(COALESCE(m_sub.fkTecnico, ex_sub.fkTecnico)) AS Tecnico_Interno,
            CASE WHEN m_sub.serie IN ('0', 0, 'N/A', 'S/N', 'SIN SERIE', '') OR m_sub.serie IS NULL THEN 'SIN_SERIE' ELSE TRIM(m_sub.serie) END AS serie_homologada,
            SUM(m_sub.cantidad) AS Cantidad_Interna,
            MIN(COALESCE(ex_sub.FECHAINSTALACION, m_sub.created_at)) AS fecha_ref
        FROM movimientomateriales m_sub
        INNER JOIN expedientetecnico ex_sub ON m_sub.fkExpediente = ex_sub.id
        GROUP BY LEFT(REGEXP_REPLACE(TRIM(ex_sub.Orden), '[^0-9]', ''), 8), m_sub.SKU, serie_homologada
    ) m
    LEFT JOIN (
        SELECT 
            LEFT(REGEXP_REPLACE(TRIM(Orden), '[^0-9]', ''), 8) AS Orden, 
            SKU,
            CASE WHEN Serie IN ('0', 0, 'N/A', 'S/N', 'SIN SERIE', '') OR Serie IS NULL THEN 'SIN_SERIE' ELSE TRIM(Serie) END AS serie_homologada
        FROM ETA
        GROUP BY LEFT(REGEXP_REPLACE(TRIM(Orden), '[^0-9]', ''), 8), SKU, serie_homologada
    ) e ON m.Orden = e.Orden AND m.SKU = e.SKU AND m.serie_homologada = e.serie_homologada
    WHERE e.SKU IS NULL
) m_e
LEFT JOIN tecnico t ON (m_e.Tecnico_Final = t.id OR m_e.Tecnico_Final = t.codigo)

LEFT JOIN (
    SELECT SKU, MAX(Descripcion) AS Descripcion 
    FROM MaterialManoObra 
    GROUP BY SKU
) mamo ON m_e.SKU = mamo.SKU
        WHERE m_e.Fecha_Auditoria BETWEEN :fecha_inicio AND :fecha_fin
          AND m_e.Cantidad_Interna != m_e.Cantidad_Externa and (m_e.Cantidad_Externa - m_e.Cantidad_Interna)<>0
        ORDER BY Accion_Reporte ASC, m_e.Orden_Plataforma ASC
    ";

    $resultados = DB::select($query, [
        'fecha_inicio' => $fechaInicio,
        'fecha_fin'    => $fechaFin
    ]);

    // 3. Generar la respuesta en formato de archivo CSV descargable
    $fileName = 'Reporte_Discrepancias_Materiales_' . date('Ymd_His') . '.csv';
    
    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8",
        "Content-Disposition" => "attachment; filename=$fileName",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    $callback = function() use($resultados) {
        $file = fopen('php://output', 'w');
        
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
        
        fputcsv($file, [
            'Técnico Nombre', 'Técnico Código', 'Orden', 'Serie', 'SKU', 'Descripcion',
            'Cantidad Interna', 'Cantidad Externa', 'Complemento Requerido', 'Acción Reporte'
        ]);

        foreach ($resultados as $fila) {
            fputcsv($file, [
                $fila->Fecha_Auditoria,
                $fila->Tecnico_Nombre,
                $fila->Tecnico_Codigo,
                $fila->Orden,
                $fila->Serie,
                $fila->SKU,
                $fila->Descripcion, // Agregado correctamente a las columnas del CSV
                $fila->Cantidad_Interna,
                $fila->Cantidad_Externa,
                $fila->Complemento_Requerido,
                $fila->Accion_Reporte
            ]);
        }
        
        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}


/**
 * VALOR = cantidad asociada al depende_SKU pivote.
 * - maximo == 10000 → Σ hermanos(depende_SKU) + depende_SKU
 * - cualquier otro  → Σ depende_SKU específico
 */
private function calcularValorEnRam(string $dependeSkuPivote, float $minimo, float $maximo, array $ctx): float
{
    $sku = trim($dependeSkuPivote);

    $sumar = function (array $skus) use ($ctx): float {
        $t = 0.0;
        foreach ($skus as $s) {
            $s = trim((string)$s);
            if (isset($ctx['etaPorSku'][$s])) {
                foreach ($ctx['etaPorSku'][$s] as $row) {
                    $t += (float)$row->Cantidad;
                }
            }
        }
        return $t;
    };

    // Expansión a hermanos SOLO si maximo == 10000
    if ($maximo == 10000.0) {
        $nodo = $ctx['mapaNodo'][$sku] ?? null;
        if (!$nodo || $nodo->padre_id === null) {
            return $sumar([$sku]);
        }
        $hermanos = $ctx['mapaHermanos'][$nodo->padre_id] ?? [];
        if (!in_array($sku, $hermanos, true)) {
            $hermanos[] = $sku;
        }
        return $sumar($hermanos);
    }

    // Cualquier otro caso → solo el SKU específico
    return $sumar([$sku]);
}

/**
 * Suma cantidades de una lista de SKUs consultando etaPorSku.
 * Helper usado por calcularValorEnRam y calcularUsadoEnRam.
 */


    public function exportarExcel(Request $request)
{
    // 1. Capturar exactamente los mismos filtros que tienes en tu consulta de la tabla
    $fkTienda = session('user_fkTienda');
    $fechain = $request->input('fechain', now()->subDays(3)->format('Y-m-d'));
    $fechafin = $request->input('fechafin', now()->addDay()->format('Y-m-d'));
    $search = $request->input('search');
    $idTecnico = $request->input('id');

    // 2. Consulta idéntica sin paginar (Trae todos los filtrados de golpe)
    $query = Eta::where('fkTienda', $fkTienda)
        ->whereBetween('created_at', [$fechain . ' 00:00:00', $fechafin . ' 23:59:59']);

    if ($idTecnico) {
        $query->where('EMPLEADO', $idTecnico);
    }

    if (!empty($search)) {
        $query->where(function($q) use ($search) {
            $q->where('Orden', 'LIKE', "%{$search}%")
              ->orWhere('SKU', 'LIKE', "%{$search}%")
              ->orWhere('Descripcion', 'LIKE', "%{$search}%")
              ->orWhere('Serie', 'LIKE', "%{$search}%")
              ->orWhere('EMPLEADO', 'LIKE', "%{$search}%");
        });
    }

    // 3. Configurar cabeceras de descarga HTTP para Excel/CSV
    $fileName = 'Reporte_ETA_' . date('Y-m-d_H-i') . '.csv';
    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8",
        "Content-Disposition" => "attachment; filename=$fileName",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    // 4. Generar el archivo en streaming línea por línea para cuidar la RAM
    $callback = function() use($query) {
        $file = fopen('php://output', 'w');
        
        // Agregar BOM UTF-8 para que Excel reconozca correctamente las tildes y caracteres especiales
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

        // Cabeceras del Excel columnas
        fputcsv($file, ['Orden', 'SKU', 'Descripcion', 'Cantidad', 'Serie', 'MAC1', 'MAC2', 'MAC3', 'Centro', 'Empleado', 'Fecha']);

        // Procesar los registros en bloques de 1000 para no agotar memoria (Chunking)
        $query->chunk(1000, function($registros) use($file) {
            foreach ($registros as $row) {
                fputcsv($file, [
                    $row->Orden,
                    $row->SKU,
                    $row->Descripcion,
                    $row->Cantidad,
                    $row->Serie,
                    $row->MAC1,
                    $row->MAC2,
                    $row->MAC3,
                    $row->CENTRO,
                    $row->EMPLEADO,
                    date('d-m-Y', strtotime($row->created_at))
                ]);
            }
        });

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}


public function fetchrelacionEta(Request $request)
{
      DB::connection()->disableQueryLog();
      
    try {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $fechain = $request->input('fechain', now()->subDays(3)->format('Y-m-d'));
        $fechafin = $request->input('fechafin', now()->addDay()->format('Y-m-d'));
        
        // NUEVO: Capturar el parámetro de búsqueda
        $search = $request->input('search'); 

        // Consulta base con la relación de la tienda
        $query = Eta::with('tienda')
            ->where('fkTienda', $fkTienda)
            ->whereBetween('created_at', [$fechain . ' 00:00:00', $fechafin . ' 23:59:59']);

        if ($request->has('id') && !empty($request->input('id'))) {
            $query->where('EMPLEADO', $request->input('id'));
        }

        // NUEVO: Si el usuario escribió algo, filtramos de manera global en la Base de Datos
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('Orden', 'LIKE', "%{$search}%")
                  ->orWhere('SKU', 'LIKE', "%{$search}%")
                  ->orWhere('Descripcion', 'LIKE', "%{$search}%")
                  ->orWhere('MAC1', 'LIKE', "%{$search}%")
                  ->orWhere('MAC2', 'LIKE', "%{$search}%")    
                ->orWhere('MAC3', 'LIKE', "%{$search}%")    
                  ->orWhere('Serie', 'LIKE', "%{$search}%")
                  ->orWhere('EMPLEADO', 'LIKE', "%{$search}%");
            });
        }

        // Paginamos los resultados ya filtrados de forma limpia
        $eta = $query->paginate(15);

        if ($request->ajax()) {
            return view('ETA.tabla.etatable', compact('eta'))->render();
        }

        return view('ETA.index', compact('eta'));

    } catch (\Exception $e) {
        return response()->json(['error' => 'Error al filtrar: ' . $e->getMessage()], 500);
    }
}



public function reporteTecnicos()
{
    return DB::table('movimiento_materiales')
        ->select(
            'contrata as tecnico',
            'fkMateriales',
            DB::raw('SUM(CASE WHEN clase_movimiento = "251" THEN cantidad ELSE -cantidad END) as saldo_pendiente'),
            DB::raw('MIN(created_at) as fecha_entrega_mas_antigua')
        )
        ->whereIn('clase_movimiento', ['261','251', '252', '221','311','641','101']) // Salida, Devolución, Consumo
        ->where('fkTienda', session('user_fkTienda'))
        ->groupBy('contrata', 'fkMateriales')
        ->having('saldo_pendiente', '>', 0)
        ->get();
}

    public function create()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $materialmanoobra = Materialmanoobra::all();
        return view('materialmanoobra.create', compact('materialmanoobra'));
    }

public function show(){
                    if(!Auth::check()){
            return redirect()->route('login');
        }

    $materialmanoobra = Materialmanoobra::all();
}


public function importarMAMO(Request $request)
{
    DB::connection()->disableQueryLog();
    if(!Auth::check()){
        return redirect()->route('login');
    }

    $fkTienda = session('user_fkTienda');
    
    set_time_limit(0); 
    ini_set('memory_limit', '512M');

    $request->validate([
        'archivo' => 'required|file|mimes:csv,txt',
    ]);

    $file = fopen($request->file('archivo')->getRealPath(), 'r');
    
    $delimiter = ","; // Cambiar a "\t" si tu archivo usa tabulaciones
    $encabezado = fgetcsv($file, 0, $delimiter);

    // 1. 🧹 LIMPIEZA INMEDIATA DE ENCABEZADOS (Remueve BOM UTF-8 y espacios)
    if (!empty($encabezado)) {
        $encabezado = preg_replace('/[\x{00EF}\x{00BB}\x{00BF}\x{FEFF}]/u', '', $encabezado);
        $encabezado = array_map('trim', $encabezado);
    }

    $insertados = 0;
    $omitidos = 0;
    
    $batchSize = 500; 
    $batchData = [];
    $now = now();

    // Función interna para estandarizar strings vacíos y codificación
    $limpiarTexto = function($valor) {
        if ($valor === null) return '';
        $valor = trim($valor);
        if ($valor === "'" || $valor === "") {
            return '';
        }
        return mb_convert_encoding($valor, 'UTF-8', 'ISO-8859-1');
    };

    try {
        while (($linea = fgetcsv($file, 0, $delimiter)) !== false) {
            if (count($encabezado) !== count($linea)) {
                $omitidos++;
                continue;
            }

            $data = array_combine($encabezado, $linea);

            if (empty($data['Cantidad']) || empty($data['Orden']) || empty($data['SKU'])) {
                $omitidos++;
                continue;
            }

            // 2. 🗓️ VALIDACIÓN DE FECHA ULTRA-FLEXIBLE
            $fechaRaw = isset($data['created_at']) ? trim($data['created_at']) : null;
            $fecha = null;

            if ($fechaRaw) {
                try {
                    $fechaRawLimpia = str_replace("'", "", $fechaRaw); 
                    $fecha = \Carbon\Carbon::createFromFormat('d/m/Y', trim($fechaRawLimpia))->format('Y-m-d');
                } catch (\Exception $e) {
                    $fecha = null;
                }
            }

            if (!$fecha) {
                $fecha = \Carbon\Carbon::now()->format('Y-m-d');
            }

            $orden    = trim($data['Orden']);
            $sku      = trim($data['SKU']);
            $cantidad = trim($data['Cantidad']);
            $serie    = $limpiarTexto($data['Serie']);
            $mac1     = $limpiarTexto($data['MAC1']);
            $mac2     = $limpiarTexto($data['MAC2']);
            $mac3     = $limpiarTexto($data['MAC3']);

            // 3. 🔑 LLAVE ÚNICA ABSOLUTA DE LA FILA (Convertida a MD5 para evitar fallos de formato)
            $stringLlave = "{$orden}|{$sku}|{$cantidad}|{$fecha}|{$serie}|{$mac1}|{$mac2}|{$mac3}";
            $uniqueKey = md5($stringLlave);

            // Evitar duplicados idénticos dentro del mismo archivo
            if (isset($batchData[$uniqueKey])) {
                $omitidos++;
                continue;
            }

            $batchData[$uniqueKey] = [
                'Orden'            => $orden,
                'SKU'              => $sku,
                'Descripcion'      => $limpiarTexto($data['Descripcion']),
                'Cantidad'         => $cantidad,
                'Serie'            => $serie,
                'MAC1'             => $mac1,
                'MAC2'             => $mac2,
                'MAC3'             => $mac3,
                'TIPO_DE_SERVICIO' => $limpiarTexto($data['TIPO_DE_SERVICIO']),
                'TIPO_DE_ORDEN'    => $limpiarTexto($data['TIPO_DE_ORDEN']),
                'CENTRO'           => $limpiarTexto($data['CENTRO']),
                'EMPLEADO'         => $limpiarTexto($data['EMPLEADO']),
                'Naturaleza'       => 'S',
                'Status'           => 'Pe',
                'fkTienda'         => $fkTienda,
                'created_at'       => $fecha,
                'updated_at'       => $now,
            ];

            // 4. PROCESAMIENTO CUANDO SE ALCANZA EL BATCH SIZE
            if (count($batchData) >= $batchSize) {
                $insertados += $this->procesarYFiltrarLote($batchData, $limpiarTexto);
                $batchData = [];
                gc_collect_cycles(); 
            }
        }

        // 5. 🎯 PROCESAR EL RESIDUO FINAL (Aquí es donde entran tus archivos de menos de 500 filas)
        if (!empty($batchData)) {
            $insertados += $this->procesarYFiltrarLote($batchData, $limpiarTexto);
        }

        fclose($file);

        // Calculamos las filas omitidas reales
        $totalLineasProcesadas = $insertados + $omitidos;

        return back()->with('success', "Importación finalizada con éxito: Se guardaron {$insertados} registros nuevos. Se omitieron duplicados.");

    } catch (\Exception $e) {
        if (is_resource($file)) {
            fclose($file);
        }
        return back()->with('error', 'Error crítico en Cloud: ' . $e->getMessage());
    }
}



/**
 * 🛡️ Compara el lote actual con los registros reales de la base de datos
 */
/**
 * Helper para procesar, consultar BD e insertar el lote de forma limpia
 */
private function procesarYFiltrarLote(array $batchData, callable $limpiarTexto): int
{
    $enviarABD = [];
    $ordenesLote = array_column($batchData, 'Orden');

    // 💡 SOLUCIÓN: Cambiado al nombre real de tu tabla 'ETA'
    $existentesBD = DB::table('ETA')
        ->whereIn('Orden', $ordenesLote)
        ->get(['Orden', 'SKU', 'Cantidad', 'created_at', 'Serie', 'MAC1', 'MAC2', 'MAC3']);

    // Mapeamos lo que ya existe en la base de datos usando el formato MD5
    $mapaBD = [];
    foreach ($existentesBD as $reg) {
        $fechaBD = \Carbon\Carbon::parse($reg->created_at)->format('Y-m-d');
        
        // Formateamos igual que la memoria para comparar de forma idéntica
        $llaveBD = md5("{$reg->Orden}|{$reg->SKU}|{$reg->Cantidad}|{$fechaBD}|" . $limpiarTexto($reg->Serie) . "|" . $limpiarTexto($reg->MAC1) . "|" . $limpiarTexto($reg->MAC2) . "|" . $limpiarTexto($reg->MAC3));
        $mapaBD[$llaveBD] = true;
    }

    // Comparamos el lote contra la BD
    foreach ($batchData as $keyMemoria => $valoresFila) {
        if (!isset($mapaBD[$keyMemoria])) {
            $enviarABD[] = $valoresFila;
        }
    }

    // Insertamos únicamente lo que pasó el filtro de duplicados
    if (!empty($enviarABD)) {
        DB::transaction(function () use ($enviarABD) {
            $this->insertOrUpdateBatch($enviarABD);
        });
        return count($enviarABD);
    }

    return 0;
}




private function ejecutarLogicaInternaVista($orden, $item, &$procesados, &$rastro, array $itemsSimulados, $tipoOrden)
{
    $centrosEspeciales = ["'MGG845", "'MGG830", "'G888", "'MGG840","'MJG845", "'MJG830", "'MJG840","'M7G845", "'M7G830", "'M7G840"];
    $patronG8 = "'G8";

    // 💡 CORRECCIÓN DE SINTAXIS: Accedemos como array usando las llaves del Front-end
    $centroLimpio = $tipoOrden . ($item['centro'] ?? $item['CENTRO'] ?? "'G888");
    $itemSKU      = trim($item['sku'] ?? $item['SKU'] ?? '');
    $itemCantidad = (float)($item['cantidad'] ?? $item['Cantidad'] ?? 0);

    // Forzamos la detección de centros especiales
    $esEspecial = false;
    if (strpos($centroLimpio, $patronG8) !== false) {
        $esEspecial = true;
    }

    if ($esEspecial) {
        // CONSULTA ESPECÍFICA (Prioridad 1)
        $especifica = Material_relaciones::selectRaw("*, 1 as prioridad")
            ->where('skufinal', 'like', '%' . trim($centroLimpio) . $itemSKU . '%')
            ->where('fkTienda', session('user_fkTienda'))
            ->where('minimo', '>=', 1);

        // CONSULTA GENERAL (Prioridad 2)
        $general = Material_relaciones::selectRaw("*, 2 as prioridad")
            ->where('depende_SKU', $itemSKU)
            ->where('fkTienda', session('user_fkTienda'))
            ->where('minimo', '>=', 1)
            ->where(function($q) use ($centrosEspeciales, $patronG8) {
                $q->where('skufinal', 'like', '%' . $patronG8 . '%');
                foreach ($centrosEspeciales as $ce) {
                    $q->orWhere('skufinal', 'like', '%' . $ce . '%');
                }
            });

        $generalTOTAL = Material_relaciones::selectRaw("*, 2 as prioridad")
            ->where('depende_SKU', $itemSKU)
            ->where('fkTienda', session('user_fkTienda'))
            ->where('minimo', '>=', 1)
            ->where(function($q) use ($patronG8, $itemSKU) {
                $q->where('skufinal', 'not like', $patronG8 . '%');
                $q->where('skufinal', 'not like', $itemSKU . '%');
            });

        $relaciones = $especifica->unionAll($general)->unionAll($generalTOTAL)
            ->orderBy('prioridad', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();

    } else {
        // Centros normales
        $relaciones = Material_relaciones::where('depende_SKU', $itemSKU)
            ->where('fkTienda', session('user_fkTienda'))
            ->where('minimo', '>=', 1)
            ->where(function($q) use ($centrosEspeciales, $patronG8) {
                foreach ($centrosEspeciales as $ce) {
                    $q->where('skufinal', 'not like', '%' . $ce . '%');
                }
                $q->where('skufinal', 'not like', '%' . $patronG8 . '%');
            })
            ->orderBy('id', 'ASC')
            ->get();
    }

    if ($relaciones->isEmpty()) {
        return;
    }

    // Normalización de la colección virtual
    $coleccionVirtual = collect($itemsSimulados)->map(function($i) {
        $obj = (array)$i;
        return (object)[
            'SKU'      => trim($obj['SKU'] ?? $obj['sku'] ?? $obj['arraysku'] ?? ''),
            'Cantidad' => (float)($obj['Cantidad'] ?? $obj['cantidad'] ?? $obj['arraycantidad'] ?? 0),
            'CENTRO'   => $obj['CENTRO'] ?? $obj['centro'] ?? "'G888"
        ];
    });

    foreach ($relaciones as $relacion) {
        
        $conteo = $coleccionVirtual->where('SKU', $relacion->SKU)->count();

        // Acumulado de categoría (Máximo 10000)
        // CORRECCIÓN 4: Acumulado de categoría (Máximo 10000) resuelto con el envío real de la vista
        if ($relacion->maximo == 10000) {
            // 1. Buscamos los SKUs que pertenecen al mismo nodo jerárquico (Categoría común)
            $skusEnMismaCategoria = DB::table('treematerialescategoria as tm')
                ->join('treematerialescategoria as tmc', 'tm.padre_id', '=', 'tmc.id')
                ->where('tmc.fkTienda', session('user_fkTienda'))
                ->whereIn('tmc.SKU', function($q) use ($itemSKU) {
                    $q->select('tmc2.SKU')
                      ->from('treematerialescategoria as tm2')
                      ->join('treematerialescategoria as tmc2', 'tm2.padre_id', '=', 'tmc2.id')
                      ->where('tm2.SKU', $itemSKU)
                      ->where('tmc2.fkTienda', session('user_fkTienda'));
                })->pluck('tm.SKU')->toArray();

            // 2. 🎯 SUMA REAL DE LA VISTA: 
            // Sumamos lo que ya estaba en la memoria virtual para esa categoría, asegurando
            // que incluya el valor del nuevo ítem que el técnico está intentando agregar
            $itemCantidad = $coleccionVirtual->whereIn('SKU', $skusEnMismaCategoria)->sum('Cantidad');
            
            // Si por alguna razón la colección virtual aún no tenía el ítem integrado en el conteo,
            // garantizamos que el objeto del bucle mantenga el peso de la cantidad enviada:
            if ($itemCantidad == 0) {
                $itemCantidad = (float)($item['cantidad'] ?? $item['Cantidad'] ?? 0);
            }

        }

        $padre = DB::table('treematerialescategoria as tm')
            ->join('treematerialescategoria as tmc', 'tm.padre_id', '=', 'tmc.id')
            ->where('tm.SKU', $relacion->SKU)
            ->where('tmc.fkTienda', session('user_fkTienda'))
            ->select('tmc.SKU', 'tmc.nombre', 'tmc.minimo', 'tmc.limite', 'tmc.tipo', 'tmc.valor')
            ->first();

        if ($padre) {
            // Creamos un objeto limpio para pasar a la recursión y que no rompa la firma técnica
            $itemObjeto = (object)[
                'CENTRO'   => $centroLimpio,
                'SKU'      => $itemSKU,
                'Cantidad' => $itemCantidad
            ];

            $this->AutomataRecursivoVista(
                $relacion->SKU, $orden, $conteo, $itemCantidad, $relacion->maximo ?? 0, $relacion->minimo ?? 0, $relacion->formula ?? '',
                $procesados, $relacion->tipo_relacion, $itemCantidad, $rastro, $itemSKU, $relacion->SKU, 0, $relacion->skufinal, $padre, $centroLimpio, $relacion->nombre,
                $coleccionVirtual->toArray(),
                $itemObjeto // ← Enviamos el ítem actual normalizado como objeto
            );
        }
    }
}

public function AutomataRecursivoVista(
    string $skuActual,
    string $orden,
    int $recuento,
    float $valor,
    float $maximo,
    float $minimo,
    string $formula,
    array &$procesados,
    string $tipoRelacion,
    float $val,
    array &$rastro,
    string $skuOrigen,
    string $skuOrigenraiz,
    int $nivel = 0,
    string $skufinal,
    ?object &$padre,
    string $Centro,
    string $mensaj = '',
    array $itemsSimulados = [],
    object $itemActual = null
) {
    try {
       $clave = $orden . '_' . $skuActual . '_' . $skuOrigen . '_' . $skufinal . '_' . $tipoRelacion;

        if (isset($procesados[$clave])) {
            return; 
        }

        if (in_array($clave, $rastro)) {
            return; 
        }

        $rastro[] = $clave;

        if ($nivel > ($recuento + 1) && $tipoRelacion == 'calculo') {
            return;
        }
        // Convertimos el arreglo dinámico de la vista en una colección de Laravel
        // Agrupamos por SKU para emular el "SELECT DISTINCT e.id, e.Cantidad" de tu query original
        $colVirtual = collect($itemsSimulados)->groupBy(function($item) {
            $obj = (array)$item;
            return trim($obj['SKU'] ?? $obj['sku'] ?? $obj['arraysku'] ?? '');
        })->map(function($grupo) {
            // Tomamos el primer registro de cada SKU o sumamos según la lógica de tu negocio
            return (object)[
                'SKU'      => trim($grupo->first()->SKU ?? $grupo->first()->sku ?? $grupo->first()->arraysku ?? ''),
                'Cantidad' => (float)($grupo->first()->Cantidad ?? $grupo->first()->cantidad ?? $grupo->first()->arraycantidad ?? 0)
            ];
        });

        // =========================================================================
        // 🔄 TRADUCCIÓN EXACTA DE $valor (COPIA FIEL DE TU QUERY ORIGINAL)
        // =========================================================================
        $cantidadOrigen = substr_count($skuOrigen, ".");

        if ($cantidadOrigen >= 1) {
            // Tu query original pasaba obligatoriamente [$skuActual, $orden]
            $skusJerarquiaValor = DB::table('treematerialescategoria as tm')
                ->join('treematerialescategoria as tmc', 'tm.padre_id', '=', 'tmc.id')
                ->where('tmc.fkTienda', session('user_fkTienda'))
                ->whereIn('tmc.SKU', function($q) use ($skuActual) {
                    $q->select('tmc2.SKU')
                      ->from('treematerialescategoria as tm2')
                      ->join('treematerialescategoria as tmc2', 'tm2.padre_id', '=', 'tmc2.id')
                      ->where('tmc2.SKU', trim($skuActual)) // Mantiene tmc2.SKU original
                      ->where('tmc2.fkTienda', session('user_fkTienda'));   
                })->pluck('tm.SKU')->map(function($sku) {
                    return trim($sku);
                })->toArray();

            $valor = $colVirtual->filter(function($item) use ($skusJerarquiaValor) {
                return in_array($item->SKU, $skusJerarquiaValor);
            })->sum('Cantidad');
        } else {
            // Tu query original filtraba estrictamente por [$orden, $skuOrigen]
            $valor = $colVirtual->filter(function($item) use ($skuOrigen) {
                return $item->SKU === trim($skuOrigen);
            })->sum('Cantidad');
        }

        // =========================================================================
        // 🔄 TRADUCCIÓN EXACTA DE $usado (COPIA FIEL Y CORREGIDA DE TU QUERY ORIGINAL)
        // =========================================================================
        $cantidadActual = substr_count($skuActual, ".");

        if ($cantidadActual >= 1) {
            // Tu query original pasaba obligatoriamente [$skuActual, $orden]
            $skusJerarquiaUsado = DB::table('treematerialescategoria as tm')
                ->join('treematerialescategoria as tmc', 'tm.padre_id', '=', 'tmc.id')
                ->where('tmc.fkTienda', session('user_fkTienda'))
                ->whereIn('tmc.SKU', function($q) use ($skuActual) {
                    $q->select('tmc2.SKU')
                      ->from('treematerialescategoria as tm2')
                      ->join('treematerialescategoria as tmc2', 'tm2.padre_id', '=', 'tmc2.id')
                      ->where('tmc2.fkTienda', session('user_fkTienda'))
                      // 💡 CORRECCIÓN CRÍTICA: Cambiado de tmc2.SKU a tm2.SKU para calzar con tu query
                      ->where('tmc2.SKU', trim($skuActual))
                      ->where('tmc2.fkTienda', session('user_fkTienda'));
                })->pluck('tm.SKU')->map(function($sku) {
                    return trim($sku);
                })->toArray();

            $usado = $colVirtual->filter(function($item) use ($skusJerarquiaUsado) {
                return in_array($item->SKU, $skusJerarquiaUsado);
            })->sum('Cantidad');
        } else {
            // Tu query original filtraba estrictamente por [$orden, $skuActual]
            $usado = $colVirtual->filter(function($item) use ($skuActual) {
                return $item->SKU === trim($skuActual);
            })->sum('Cantidad');
        }
if($skuActual=="34006334")  {
    logger()->info("SKU Actual: $skuActual, SKU Origen: $skuOrigen, Valor Calculado: $valor, Usado Calculado: $usado");
}
        // Inyección de variables intacta al motor de Symfony ExpressionLanguage
        $variables = [
            'minimo' => $minimo ?? 0,
            'maximo' => $maximo ?? 0,
            'valor'  => $valor ?? 0,
            'usado'  => $usado ?? 0,
            'total'  => $nivel ?? 0,
            'valant' => $val ?? 0,
        ];


        $resultado = $this->evaluarFormulaexp($formula, $variables);
        $resultadoMostrar = $resultado;
        $resultado = $resultado == 20000 ? 0 : $resultado;

        $cambiarvalant=$this->contarDecimales($resultado);

if ($cambiarvalant === 6) {
    $resultadoMostrar = $resultado * 1000000;
    $valor=$resultadoMostrar;
    $val=$resultadoMostrar;
} 

        if ($resultado > 0 || $resultado < 0) {
            if ($tipoRelacion == 'requiere' || $tipoRelacion == 'incompatible') {
                $existePadreRelacion = $colVirtual->filter(function($item) use ($skuActual) {
                    return trim($item->SKU ?? $item->sku ?? '') === trim($skuActual);
                })->isNotEmpty();
                
                if ($resultado <> 0 || $existePadreRelacion) {
                    $procesados[$clave] = (object)[
                        'Orden'          => $orden,
                        'SKU_Origen'     => $skuActual,
                        'SKU_Destino'    => $skuOrigen,
                        'msj'            => $mensaj,
                        'ValorEntrada'   => $valor,
                        'Resultado'      => $resultado == 10000 ? $val : $resultado,
                        'TipoRelacion'   => $resultado < 0 ? $tipoRelacion . " - Exceso" : $tipoRelacion,
                        'formula'        => $formula,
                        'Nivel'          => $nivel,
                        'children'       => [],
                        'skuOrigenraiz'  => $skufinal,
                        'CENTRO'         => $Centro,
                        'claveunica'     => $clave,
                        'NOMBRE_Destino' => $padre->nombre ?? "SKU materia analizado " . $tipoRelacion . " " . $skuActual,
                        
                        // 🆕 AGREGAMOS LAS VARIABLES PARA DEBUG
                        'usado'          => $usado,
                        'valor'          => $valor,
                        'valant'         => $val,
                    ];
                }
            }
        }

        $relaciones = Material_relaciones::where('skufinal', $skufinal)
        ->where('fkTienda', session('user_fkTienda'))
        ->orderBy('id', 'ASC')->get();
        foreach ($relaciones as $relacion) {
            if (in_array($orden . '_' . $relacion->SKU . '_' . $relacion->depende_SKU . '_' . $relacion->skufinal . '_' . $relacion->tipo_relacion, $rastro)) { 
                continue; 
            }

            if ($relacion->tipo_relacion == "calculo") {
                $existePadreCalculo = $colVirtual->filter(function($item) use ($relacion) {
                    return trim($item->SKU ?? $item->sku ?? '') === trim($relacion->SKU);
                })->isNotEmpty();

                if (!$existePadreCalculo && substr_count($relacion->depende_SKU, ".") == 0 && substr_count($relacion->SKU, ".") == 0) { 
                    continue; 
                }
            }

            $padreCat = DB::table('treematerialescategoria as tm')->join('treematerialescategoria as tmc', 'tm.padre_id', '=', 'tmc.id')
                ->where('tm.SKU', $relacion->SKU)
                ->where('tmc.fkTienda', session('user_fkTienda'))
                ->select('tmc.SKU', 'tmc.nombre', 'tmc.minimo', 'tmc.limite', 'tmc.tipo', 'tmc.valor')->first();
            
            if (!$padreCat) { 
                continue; 
            }

            // 🔁 RECURSIÓN CASCADA: Mantenemos las referencias dinámicas de memoria puras
            $this->AutomataRecursivoVista(
                $relacion->SKU, $orden, $recuento, $resultadoMostrar == 20000 ? $val : $resultadoMostrar, $relacion->maximo ?? 0, $relacion->minimo ?? 0, $relacion->formula ?? '',
                $procesados, $relacion->tipo_relacion, $resultadoMostrar == 20000 ? $val : $resultadoMostrar, $rastro, $skuOrigen, $skuOrigen, $nivel + 1, $relacion->skufinal, $padreCat, $Centro, $relacion->nombre, 
                $itemsSimulados,
                $relacion // ← Inyectamos el objeto actual de la relación de forma segura
            );
        }
    } catch (\Exception $e) { 
        logger()->error('Error en Autómata Recursivo Vista Puro: ' . $e->getMessage()); 
    }
}


public function AutomataValidarMamoOrdenTecnico(Request $request)
{
    try {
    if(!Auth::check()) return response()->json(['error' => 'No autorizado'], 401);
    $procesados = []; 
    $rastro = [];
    $orden = $request->input('Orden');
    $skuNuevo = trim($request->input('SKU_Nuevo', ''));
    $cantidadNueva = (float)$request->input('Cantidad_Nueva', 0);
    $idTienda = session('user_fkTienda');

    $itemsMemoria = collect($request->input('Items_Memoria', []))
    ->groupBy('sku')
    ->map(function ($group) {
        // Mantiene los datos del primer item y actualiza la cantidad total
        $firstItem = $group->first();
        $firstItem['cantidad'] = $group->sum('cantidad'); 
        return $firstItem;
    })
    ->values()
    ->all();

    $serieNueva = strtoupper(trim((string) $request->input('Serie_Nueva', '')));
if (!in_array($serieNueva, ['', 'N/A', 'S/N', '-', '0'], true)) {
    $instaladaPrevia = DB::table('movimientomateriales as mm')
        ->leftJoin('expedientetecnico as et', 'et.id', '=', 'mm.fkExpediente')
        ->where('mm.fkTienda', session('user_fkTienda'))
        ->where('mm.serie', $serieNueva)
        ->where('et.Orden', '!=', $orden)
        ->whereIn('mm.ESTATUS', ['INSTALADO', 'INSTALADO_CERRADO'])
        ->select('mm.CENTRO', 'et.Orden as orden_previa')
        ->first();

    if ($instaladaPrevia) {
        return response()->json([
            'status'   => 'exceso',
            'mensajes' => [
                "La serie {$serieNueva} ya figura como INSTALADA en la orden " . ($instaladaPrevia->orden_previa ?? 'N/A') . " (Centro: {$instaladaPrevia->CENTRO})."
            ]
        ], 200);
    }
}


    $itemnuevo = $request->input('ItemVirtual');
    
    if (!is_array($itemsMemoria)) { 
        $itemsMemoria = []; 
    }

    // 💡 TU LÓGICA PRINCIPAL: Si ya existen elementos en la lista de memoria (allItems)
    if ($itemsMemoria) {
        foreach ($itemsMemoria as $item) {
            $this->ejecutarLogicaInternaVista($orden, $item, $procesados, $rastro, $itemsMemoria, $request->input('Tipo_Orden', ''));
        }
    } else {
        // 🎯 TU LÓGICA DEL PRIMER REGISTRO: Cuando Items_Memoria está vacío
        if (!is_array($itemnuevo)) {
            $itemsMemoria = [];
        }

        // Estructuramos el arreglo plano tal como lo definiste
        $itemFormateado = [
            'index'    => trim($itemnuevo['index'] ?? '1'),
            'sku'      => trim($itemnuevo['sku'] ?? $skuNuevo),
            'cantidad' => (float)($itemnuevo['cantidad'] ?? $cantidadNueva),
            'centro'   => trim($itemnuevo['CENTRO'] ?? $itemnuevo['centro'] ?? "'G888")
        ];
        
        // 💡 CORRECCIÓN DE MATRIZ: Envolvemos el ítem para que finja ser una tabla de 1 fila
        // Esto evita que las funciones ->where() y ->sum() devuelvan cero o lancen errores
        $tablaVirtual = [$itemFormateado];
        
        // Ejecutamos pasando el registro individual y la lista simulada de una fila
        $this->ejecutarLogicaInternaVista($orden, $itemFormateado, $procesados, $rastro, $tablaVirtual, $request->input('Tipo_Orden', ''));
        
    }

    // Consolidación de mermas e incompatibles procesados en la memoria RAM
 $validaciones = $this->quitarDuplicadosPorOrdenYSKU($procesados);

// 1. Arreglo para acumular todos los problemas detectados
$alertasDetectadas = [];
$tieneExceso = false;
$tieneFalta = false;

foreach ($validaciones as $val) {
    if ($val) {
        $skuNodo = trim($val->SKU_Origen ?? $val->SKU ?? $skuNuevo);

        $categoriaData = DB::table('treematerialescategoria')
            ->where('SKU', $skuNodo)
            ->where('fkTienda', $idTienda)
            ->select('limite', 'minimo', 'nombre')
            ->first();

        $calculado = (float)($val->valor_calculado ?? $val->Resultado ?? $val->cantidad ?? 0);
        
        $maximo = $categoriaData ? (float)$categoriaData->limite : (float)($val->maximo_calculado ?? $val->maximo ?? 0);
        $minimo = $categoriaData ? (float)$categoriaData->minimo : (float)($val->minimo_calculado ?? $val->minimo ?? 0);
        
        $nombreBase = $categoriaData ? $categoriaData->nombre : ($val->NOMBRE_Destino ?? $val->nombre_material ?? "Material técnico");
        $nombreMaterial = $nombreBase . ' - ' . ($val->msj ?? '');

        // 🚫 Evaluación de Exceso: Acumulamos en lugar de retornar inmediatamente
        if ($calculado > 0) {
            $diffExceso = $calculado - $maximo;
            $tieneExceso = true;
            $alertasDetectadas[] = "Regla ('{$val->skuOrigenraiz}')⚠️ LÍMITE SUPERADO: Requerimiento insatisfecho para '{$nombreMaterial}'. Tipo: {$val->TipoRelacion} - Resultado: {$val->Resultado}";
        }

        // 💡 Evaluación de Faltante: Acumulamos en lugar de retornar inmediatamente
        if ($calculado < 0) {
            $diffFalta = $minimo - $calculado;
            $tieneFalta = true;
            $alertasDetectadas[] = "Regla ('{$val->skuOrigenraiz}')💡 FALTA MATERIAL: Requerimiento insatisfecho para '{$nombreMaterial}'. Tipo: {$val->TipoRelacion} - Resultado: {$val->Resultado}";
        }
    }
}

// 2. Evaluamos los resultados una vez terminado el bucle foreach
if (!empty($alertasDetectadas)) {
    // Definimos un estado jerárquico (si hay excesos, priorizamos mandar 'exceso')
    $statusFinal = $tieneExceso ? 'exceso' : 'falta';

    return response()->json([
        'status' => $statusFinal,
        'mensajes' => $alertasDetectadas // Enviamos el arreglo completo de alertas
    ], 200);
}


    return response()->json(['status' => 'ok', 'mensaje' => 'Validación correcta.'], 200);

    }catch (\Exception $e) {
        logger()->error('Error en AutomataValidarMamoOrdenTecnico: ' . $e->getMessage());
        return response()->json(['error' => 'Error en la validación: ' . $e->getMessage()], 500);
    }
}


public function AutomataValidarMamo(Request $request)
{
    if(!Auth::check()) return redirect()->route('login');

    ini_set('max_execution_time', 300); 
    ini_set('memory_limit', '1024M');
    DB::connection()->disableQueryLog();

    $ordenesAExcluir = [];

    if ($request->input('obtener_total') == 1) {
        if ($request->hasFile('csv_excluidas') && $request->file('csv_excluidas')->isValid()) {
            $path = $request->file('csv_excluidas')->getRealPath();
            if (($handle = fopen($path, 'r')) !== false) {
                $primeraLinea = fgets($handle);
                $delimitador = ",";
                if ($primeraLinea !== false) {
                    if (substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',')) $delimitador = ";";
                }
                rewind($handle);
                while (($data = fgetcsv($handle, 0, $delimitador)) !== false) {
                    if (isset($data[0])) {
                        $ordenLimpia = trim($data[0]); 
                        if ($ordenLimpia !== '') $ordenesAExcluir[] = $ordenLimpia;
                    }
                }
                fclose($handle);
            }
        }
        session(['mamo_ordenes_excluidas_historico' => $ordenesAExcluir]);
    } else {
        $ordenesAExcluir = session('mamo_ordenes_excluidas_historico', []);
    }

    $queryOrdenes = DB::table('ETA')
        ->whereBetween('created_at', [
            Carbon::parse($request->fechaincio)->startOfDay(),
            Carbon::parse($request->fechafin)->endOfDay()
        ])
        ->where('fkTienda', session('user_fkTienda'))
        ->when(!empty($ordenesAExcluir), function($query) use ($ordenesAExcluir) {
            return $query->whereNotIn('Orden', $ordenesAExcluir);
        })
        ->select('Orden')
        ->groupBy('Orden')
        ->orderBy('Orden', 'asc'); 

    if ($request->input('obtener_total') == 1) {
        return response()->json([
            'status' => 'inicio',
            'total_ordenes' => $queryOrdenes->get()->count()
        ]);
    }

    $mamoorden = $queryOrdenes->get();
    $totalOrdenes = $mamoorden->count();

    if ($mamoorden->isEmpty()) {
        return response()->json([
            'status' => 'completado',
            'total' => 0
        ]);
    }

    $progressFile = storage_path('app/mamo_progress.json');
    file_put_contents($progressFile, json_encode([
        'procesadas' => 0, 
        'total' => $totalOrdenes,
        'estado' => 'procesando'
    ]));

    $procesados = []; 
    $rastro = []; 
    $ordenesProcesadas = [];
    $tiempoInicio = microtime(true);
    $limiteSeguridad = 285; 
    $procesadasCount = 0;

    $tempDir = storage_path('app/temp_mamo_' . uniqid());
    if (!file_exists($tempDir)) mkdir($tempDir, 0777, true);

    $fileVal = $tempDir . '/validaciones_parcial.csv';
    $handleVal = fopen($fileVal, 'w');
    fprintf($handleVal, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($handleVal, ['Orden', 'SKU_Origen', 'SKU_Destino', 'msj', 'ValorEntrada', 'Resultado', 'TipoRelacion', 'formula', 'Nivel', 'skuOrigenraiz', 'CENTRO', 'claveunica', 'NOMBRE_Destino']);

    $fileAnalizadas = $tempDir . '/ordenes_analizadas_totales_parcial.csv';
    $handleAnalizadas = fopen($fileAnalizadas, 'w');
    fprintf($handleAnalizadas, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($handleAnalizadas, ['Orden']);

    $fileProcesadas = $tempDir . '/ordenes_procesadas_totales_parcial.csv';
    $handleProcesadas = fopen($fileProcesadas, 'w');
    fprintf($handleProcesadas, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($handleProcesadas, ['Orden']);

    foreach($mamoorden as $ordenitem) {
        
        if ((microtime(true) - $tiempoInicio) >= $limiteSeguridad) {
            break; 
        }

        $ordenesProcesadas[] = ['Orden' => $ordenitem->Orden];
        fputcsv($handleAnalizadas, [$ordenitem->Orden]);

        $ctx = $this->precargarContextoOrden($ordenitem->Orden, session('user_fkTienda'));

        $rastroVacio = [];
        $this->ejecutarLogicaInterna($ordenitem->Orden, null, $procesados, $rastroVacio, [], true);

        $skufinalesRelevantes = array_keys($ctx['relacionesPorSkufinalSinFiltro'] ?? []);

        // ============================================================
        // 🔁 BUCLE SOBRE skufinales CON AJUSTES ESTRICTOS (Igual a MamoOrden)
        // ============================================================
        foreach ($skufinalesRelevantes as $skf) {
            
            // 🚨 FILTRO ANTI-GENÉRICOS DINÁMICO
            // 1. Primero, identificamos si el skf actual es una regla "especial" o "base"
            $esGenéricaActual = str_contains($skf, 'G888') || str_contains($skf, "'G8");

            if (!$esGenéricaActual) {
                // 2. Si es base, revisamos si existe una versión genérica que la cubra
                foreach ($skufinalesRelevantes as $skfComparar) {
                    if ($skfComparar === $skf) continue;

                    $esGenéricaComparar = str_contains($skfComparar, 'G888') || str_contains($skfComparar, "'G8");

                    // 3. Si el comparar es genérico, verificamos si comparten el mismo "origen"
                    if ($esGenéricaComparar) {
                        // Quitamos los prefijos y sufijos para comparar la "raíz"
                        $raizBase = str_replace('VALIDAR', '', $skf);
                        $raizGenérica = str_replace(['G888', "'G8", 'VALIDAR'], '', $skfComparar);

                        // Si la raíz de la genérica está contenida en la base (o viceversa), es la misma regla
                        if (str_contains($raizBase, $raizGenérica) || str_contains($raizGenérica, $raizBase)) {
                            continue 2; // 🚨 IMPORTANTE: Salta a la siguiente iteración del foreach exterior
                        }
                    }
                }
            }

            // ... A partir de aquí, el código de siempre (relaciones, for de reglas, etc.)

            $reglas = array_values($ctx['relacionesPorSkufinalSinFiltro'][$skf] ?? []);
            $totalReglas = count($reglas);

            for ($i = 0; $i < $totalReglas; $i++) {
                $regla = $reglas[$i];
                
                $skuRegla = trim((string)$regla->SKU);
                $depRegla = trim((string)$regla->depende_SKU);
                $minimoRegla = (float)($regla->minimo ?? 0);
                $tipoRelacion = (string)$regla->tipo_relacion;

                // 🚨 CANDADO 1: Solo el nodo con minimo == 1 puede iniciar la regla.
                if ($minimoRegla != 1.0) {
                    continue; 
                }

                // 🚨 CANDADO 2: El depende_SKU DEBE ESTAR REPORTADO (o sus hermanos si maximo=10000)
                if (!$this->relacionActivaPorDependeSku($regla, $ctx)) {
                    continue;
                }

                // Evitar duplicados
                $claveRegla = $ordenitem->Orden . '_' . $skuRegla . '_' . $depRegla . '_' . $skf . '_' . $tipoRelacion;
                if (isset($procesados[$claveRegla])) {
                    continue;
                }

                $maximoRegla = (float)($regla->maximo ?? 0);

                // 🚨 CANDADO 3: SIN FALLBACK. El valor de entrada DEBE venir del depende_SKU.
                $valorEntrada = $this->calcularValorNivelCero($depRegla, $maximoRegla, $ctx);
                
                if ($valorEntrada <= 0) {
                    continue;
                }

                // Buscar el ítem real o usar el centro general de la orden
                $itemReal = $ctx['itemsEta']->firstWhere('SKU', $skuRegla);
                $centro = $itemReal->CENTRO ?? $ctx['centroOrden'];
                
                $padreObj = $ctx['padreCategoriaPorSku'][$skuRegla] ?? null;
                $conteo   = (int)($ctx['conteoSinFiltroPorSkufinal'][$skf] ?? 0);

                $rastroLocal = [];
                
                $this->AutomataRecursivo(
                    $skuRegla, (int)$ordenitem->Orden, $conteo, (float)$valorEntrada,
                    $maximoRegla, $minimoRegla, (string)($regla->formula ?? ''),
                    $procesados, $tipoRelacion, 0, $rastroLocal, $depRegla, $skuRegla,
                    0, $skf, $padreObj, $centro, (string)($regla->nombre ?? ''), $ctx
                );
            }
        }
        
        $validacionesOrden = $this->quitarDuplicadosPorOrdenYSKU($procesados);

        // Ordenar por Nivel antes de escribir al CSV
        usort($validacionesOrden, function($a, $b) {
            return ($a->Nivel ?? 0) <=> ($b->Nivel ?? 0);
        });

        foreach ($validacionesOrden as $val) {
            if ($val->Orden == $ordenitem->Orden) {
                fputcsv($handleVal, [
                    $val->Orden, $val->SKU_Origen, $val->SKU_Destino, $val->msj,
                    $val->ValorEntrada, $val->Resultado, $val->TipoRelacion,
                    $val->formula, $val->Nivel, $val->skuOrigenraiz, $val->CENTRO,
                    $val->claveunica, $val->NOMBRE_Destino
                ]);
            }
        }
        fputcsv($handleProcesadas, [$ordenitem->Orden]);
        $procesados = []; 

        $procesadasCount++;
        file_put_contents($progressFile, json_encode([
            'procesadas' => $procesadasCount,
            'total' => $totalOrdenes,
            'estado' => 'procesando'
        ]));
        usleep(10000); 
    }

    fclose($handleVal);
    fclose($handleAnalizadas);
    fclose($handleProcesadas);

    $zipName = 'resultados_mamo_' . date('Ymd_His') . '.zip';
    $zipPath = storage_path('app/' . $zipName);

    $fileAuditoria = $tempDir . '/auditoria_arboles.csv';
    $handleAuditoria = fopen($fileAuditoria, 'w');
    fprintf($handleAuditoria, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
    fputcsv($handleAuditoria, ['SKU', 'Descripcion', 'Tipo', 'Categoria', 'En Maestro (Material/Mano Obra)', 'En Arbol Mano Obra (Paso 1)', 'En Arbol Categorias (Paso 2)']);

    // Obtenemos todos los SKUs de todas las órdenes en las fechas
    $skusRangoCompleto = DB::table('ETA')
        ->whereBetween('created_at', [
            Carbon::parse($request->fechaincio)->startOfDay(),
            Carbon::parse($request->fechafin)->endOfDay()
        ])
        ->where('fkTienda', session('user_fkTienda'))
        ->when(!empty($ordenesAExcluir), function($query) use ($ordenesAExcluir) {
            return $query->whereNotIn('Orden', $ordenesAExcluir);
        })
        ->select('SKU')
        ->distinct()
        ->pluck('SKU')
        ->map(fn($s) => trim((string)$s))
        ->toArray();

    $auditoria = $this->auditarExistenciaEnArboles($skusRangoCompleto, session('user_fkTienda'));

    foreach ($auditoria as $fila) {
        fputcsv($handleAuditoria, $fila);
    }
    fclose($handleAuditoria);
    
    $zip = new \ZipArchive();
    if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
        $zip->addFile($fileVal, 'validaciones_parcial.csv');
        $zip->addFile($fileAnalizadas, 'ordenes_analizadas_totales_parcial.csv');
        $zip->addFile($fileProcesadas, 'ordenes_procesadas_totales_parcial.csv');
        
        if (file_exists($fileAuditoria) && filesize($fileAuditoria) > 100) { 
            $zip->addFile($fileAuditoria, 'auditoria_arboles_faltantes.csv');
        }
        
        $zip->close();
    }

    array_map('unlink', glob("$tempDir/*.*"));
    rmdir($tempDir);

    file_put_contents($progressFile, json_encode([
        'procesadas' => $totalOrdenes,
        'total' => $totalOrdenes,
        'estado' => 'completado'
    ]));

    return response()->download($zipPath)->deleteFileAfterSend(true);
}

/**
 * Endpoint para consultar el progreso desde el frontend.
 */
public function consultarProgresoMamo()
{
    $path = storage_path('app/mamo_progress.json');
    if (file_exists($path)) {
        return response()->json(json_decode(file_get_contents($path), true));
    }
    return response()->json(['procesadas' => 0, 'total' => 0]);
}

public function AutomataValidarMamogg(Request $request)
{
    if(!Auth::check()) return redirect()->route('login');

    // Blindaje básico para micro-lotes
    ini_set('max_execution_time', 300);
    ini_set('memory_limit', '512M');
    DB::connection()->disableQueryLog();

    // --- NUEVO: CARGAR ÓRDENES A OMITIR DESDE EL CSV EN MEMORIA ---

// --- CARGAR ÓRDENES A OMITIR CON DETECTOR DINÁMICO DE DELIMITADOR (;,\t) ---
$ordenesAExcluir = [];
if ($request->hasFile('csv_excluidas') && $request->file('csv_excluidas')->isValid()) {
    $path = $request->file('csv_excluidas')->getRealPath();
    
    if (($handle = fopen($path, 'r')) !== false) {
        // 🔍 PASO 1: Leer la primera línea para detectar el delimitador de la PC
        $primeraLinea = fgets($handle);
        $delimitador = ","; // Por defecto
        
        if ($primeraLinea !== false) {
            // Contamos cuántas comas y cuántos puntos y comas hay en la línea
            $conteoComas = substr_count($primeraLinea, ',');
            $conteoPuntosComas = substr_count($primeraLinea, ';');
            $conteoTabuladores = substr_count($primeraLinea, "\t");

            if ($conteoPuntosComas > $conteoComas) {
                $delimitador = ";";
            } elseif ($conteoTabuladores > $conteoComas && $conteoTabuladores > $conteoPuntosComas) {
                $delimitador = "\t"; // Soporte para archivos separados por pestañas
            }
        }
        
        // 🔄 PASO 2: Resetear el puntero para leer el archivo desde el principio
        rewind($handle);

        // 🚗 PASO 3: Leer el archivo con el delimitador correcto detectado
        while (($data = fgetcsv($handle, 0, $delimitador)) !== false) {
            if (isset($data[0])) {
                $ordenLimpia = trim($data[0]); 
                if ($ordenLimpia !== '') {
                    $ordenesAExcluir[] = $ordenLimpia;
                }
            }
        }
        fclose($handle);
    }
}



    // 1. Obtener los IDs de las órdenes que entran en el rango de fechas
    $queryOrdenes = DB::table('ETA')
        ->whereBetween('created_at', [
            Carbon::parse($request->fechaincio)->startOfDay(),
            Carbon::parse($request->fechafin)->endOfDay()
        ])
        ->where('fkTienda', session('user_fkTienda'))
        // --- NUEVO: SI HAY ÓRDENES EN EL CSV, LAS FILTRAMOS DIRECTAMENTE DESDE SQL ---
        ->when(!empty($ordenesAExcluir), function($query) use ($ordenesAExcluir) {
            return $query->whereNotIn('Orden', $ordenesAExcluir);
        })
        ->select('Orden')
        ->groupBy('Orden');

    // Si es la primera llamada (bloque = 0), devolvemos solo el conteo total restando las excluidas
    if ($request->input('obtener_total') == 1) {
        return response()->json([
            'status' => 'inicio',
            'total_ordenes' => $queryOrdenes->get()->count()
        ]);
    }

    // 2. Control de paginación enviado desde JavaScript
    $offset = (int) $request->input('offset', 0);
    $limiteLote = 2; // Procesamos estrictamente de 2 en 2

    $mamoorden = $queryOrdenes->skip($offset)->take($limiteLote)->get();

    if ($mamoorden->isEmpty()) {
        return response()->json(['status' => 'completado']);
    }

    $procesados = []; 
    $rastro = []; 
    $ordenesProcesadasEnEsteLote = [];

    // 3. Procesar únicamente las 2 órdenes de este turno
    foreach($mamoorden as $ordenitem) {
        
        $ordenesProcesadasEnEsteLote[] = ['Orden' => $ordenitem->Orden];

        // Limpieza de caché estática interna
        $itemFalso = new \stdClass();
        $itemFalso->CENTRO = ''; $itemFalso->SKU = ''; $itemFalso->TIPO_DE_SERVICIO = '';
        $this->ejecutarLogicaInterna('RESET_CACHE', $itemFalso, $procesados, $rastro, true);
        $this->AutomataRecursivo('RESET_CACHE', 0, 0, 0, 0, 0, '', $procesados, '', 0, $rastro, '', '', 0, '', $padre, '');

        // Consulta de ítems
        $items = DB::table('ETA')
            ->select('TIPO_DE_SERVICIO', 'CENTRO', 'SKU', DB::raw('SUM(cantidad) as Cantidad'))
            ->where('fkTienda', session('user_fkTienda'))
            ->where('Orden', $ordenitem->Orden)
            ->groupBy('TIPO_DE_SERVICIO', 'SKU', 'CENTRO')
            ->get();

        foreach ($items as $item) {
            $this->ejecutarLogicaInterna($ordenitem->Orden, $item, $procesados, $rastro);
        }

        unset($items);
    }

    // 4. Retornar los resultados de estas 2 órdenes específicas
    return response()->json([
        'status' => 'progreso',
        'datos_lote' => $this->quitarDuplicadosPorOrdenYSKU($procesados),
        'ordenes_lote' => $ordenesProcesadasEnEsteLote
    ]);
}

public function AutomataValidarMamoFF(Request $request)
{
    if(!Auth::check()) return redirect()->route('login');

    // 1. BLINDAJE MÁXIMO DE TIEMPO Y MEMORIA RAM (Para soportar las 3,000 órdenes de golpe)
    ini_set('max_execution_time', 3000); // 8 horas de tolerancia máxima en el servidor
    ini_set('memory_limit', '2048M');     // 2 GB de RAM para almacenar el mapa global acumulado
    set_time_limit(3000);

    DB::connection()->disableQueryLog();

    $procesados = []; 
    $rastro = []; // Mantiene el historial acumulativo global intacto durante todo el universo de órdenes

    Log::info("=== INICIANDO PROCESAMIENTO TOTAL SUPREMO ===");

    // 2. 🚀 OPTIMIZACIÓN: OBTENER ABSOLUTAMENTE TODAS LAS ÓRDENES SIN LÍMITES
    $mamoorden = Eta::whereBetween('created_at', [
            Carbon::parse($request->fechaincio)->startOfDay(),
            Carbon::parse($request->fechafin)->endOfDay()
        ])
        ->where('fkTienda', session('user_fkTienda'))
        ->select('Orden')
        ->groupBy('Orden')
        // El ->limit() ha sido removido para procesar todo lo que encuentre en el rango
        ->get();

    if ($mamoorden->isEmpty()) {
        Log::warning("AutomataValidarMamo: No se encontraron órdenes en las fechas indicadas.");
        return redirect()->back()->with('error', 'No se encontraron órdenes en este rango de fechas.');
    }

    Log::info("Universo total de órdenes detectadas para procesar: " . $mamoorden->count());

    // 3. PROCESAMIENTO LINEAL EN MEMORIA CON REINICIO DE CACHÉ DE CONSULTAS SQL
    foreach($mamoorden as $ordenitem) {
        
        // Objeto simulado para vaciar las cachés estáticas de queries de la orden anterior.
        // El $rastro y los $procesados NO se borran, se mantienen acumulativos a nivel global.
        $itemFalso = new \stdClass();
        $itemFalso->CENTRO = ''; 
        $itemFalso->SKU = ''; 
        $itemFalso->TIPO_DE_SERVICIO = '';
        Log::info("👉 Procesando Orden en lote: [ {$ordenitem->Orden} ]");

        $this->ejecutarLogicaInterna('RESET_CACHE', $itemFalso, $procesados, $rastro, true);
        $this->AutomataRecursivo('RESET_CACHE', 0, 0, 0, 0, 0, '', $procesados, '', 0, $rastro, '', '', 0, '', $padre, '');

        // Consultamos los ítems específicos de esta orden (Tu consulta original infalible)
        $items = DB::table('ETA')
            ->select('TIPO_DE_SERVICIO', 'CENTRO', 'SKU', DB::raw('SUM(cantidad) as Cantidad'))
            ->where('fkTienda', session('user_fkTienda'))
            ->where('Orden', $ordenitem->Orden)
            ->groupBy('TIPO_DE_SERVICIO', 'SKU', 'CENTRO')
            ->get();

        foreach ($items as $item) {
            $this->ejecutarLogicaInterna($ordenitem->Orden, $item, $procesados, $rastro);
        }

        // Liberación preventiva de memoria intermedia al terminar cada orden
        unset($items);
        gc_collect_cycles(); 
    }

    Log::info("=== UNIVERSO COMPLETADO CON ÉXITO, GENERANDO DESCARGA ===");
    
    // Generamos el CSV final con todo el universo consolidado de registros
    return $this->descargarCSV($this->quitarDuplicadosPorOrdenYSKU($procesados), 'validaciones_universo_completo.csv');
}


public function AutomataValidarMamoSS(Request $request)
{
    if(!Auth::check()) return redirect()->route('login');

    ini_set('max_execution_time', 100); // Elevamos a 10 minutos para soportar 100 órdenes juntas
    ini_set('memory_limit', '1024M');    
    set_time_limit(100);
    DB::connection()->disableQueryLog();

    $procesados = []; $rastro = [];
    
    // 📦 REGLA DE PAGINACIÓN: Tamaño de bloque fijo de 100
    $limite = 100; 
    
    // Leemos el bloque/página actual desde la petición (lote 1, lote 2, lote 3...). Si no viene, por defecto es 1.
    $paginaActual = (int) $request->input('lote', 1); 
    $offset = ($paginaActual - 1) * $limite;
    
    // 1. Obtener el segmento de órdenes que corresponden a ESTE lote específico
    $mamoorden = Eta::whereBetween('created_at', [
            Carbon::parse($request->fechaincio)->startOfDay(),
            Carbon::parse($request->fechafin)->endOfDay()
        ])
        ->where('fkTienda', session('user_fkTienda'))
        ->select('Orden')
        ->groupBy('Orden')
        ->skip($offset)       
        ->take($limite)       
        ->get();

    if ($mamoorden->isEmpty()) {
        return response()->json(['message' => 'No hay más órdenes para procesar en este rango o lote.'], 200);
    }

    //Log::info("=== INICIANDO PROCESO MASIVO SEGURO ===");
    //Log::info("Procesando Lote N°: {$paginaActual} | Órdenes en este bloque: " . $mamoorden->count() . " | Saltando previas: {$offset}");

    foreach($mamoorden as $ordenitem) {
        
        // 🚀 LIMPIEZA BLINDADA: Vaciamos la memoria RAM estática antes de evaluar la orden actual
        $itemFalso = new \stdClass();
        $itemFalso->CENTRO = '';
        $itemFalso->SKU = '';
        $itemFalso->TIPO_DE_SERVICIO = '';
        
        $this->ejecutarLogicaInterna('RESET_CACHE', $itemFalso, $procesados, $rastro);

        Log::info("👉 Procesando Orden en lote: [ {$ordenitem->Orden} ]");

        $items = DB::table('ETA')
            ->select('TIPO_DE_SERVICIO', 'CENTRO', 'SKU', DB::raw('SUM(cantidad) as Cantidad'))
            ->where('fkTienda', session('user_fkTienda'))
            ->where('Orden', $ordenitem->Orden)
            ->groupBy('TIPO_DE_SERVICIO', 'SKU', 'CENTRO')
            ->get();

        foreach ($items as $item) {
            $this->ejecutarLogicaInterna($ordenitem->Orden, $item, $procesados, $rastro);
        }

        unset($items);
        gc_collect_cycles();
    }

    Log::info("=== PROCESO TERMINADO CON ÉXITO PARA EL LOTE {$paginaActual} ===");
    
    // El archivo de descarga ahora incluirá de forma dinámica el número de bloque para no sobreescribirse
    $nombreArchivo = 'validaciones_lote_' . $paginaActual . '_ordenes_' . ($offset + 1) . '_al_' . ($offset + $mamoorden->count()) . '.csv';
    
    return $this->descargarCSV($this->quitarDuplicadosPorOrdenYSKU($procesados), $nombreArchivo);
}




public function AutomataValidarMamoOrden(Request $request)
{
    if (!Auth::check()) return response()->json(['error' => 'No autorizado'], 401);
    
    ini_set('max_execution_time', 300);
    ini_set('memory_limit', '256M');
    DB::connection()->disableQueryLog();

    $orden  = (string)$request->input('Orden');
    $lote   = (int)$request->input('lote', 1);
    $tamano = 10;
    $offset = ($lote - 1) * $tamano;
    $fkTienda = session('user_fkTienda');

    if (!$orden) return response()->json(['error' => 'Orden requerida'], 400);

    $t0 = microtime(true);

    $procesados = [];
    $ctx = $this->precargarContextoOrden($orden, $fkTienda);

    // Limpiar cachés
    $rastroVacio = [];
    $this->ejecutarLogicaInterna($orden, null, $procesados, $rastroVacio, [], true);

    // 1. Obtener todos los skufinales relevantes que ya vienen filtrados de la precarga
    $skufinalesRelevantes = array_keys($ctx['relacionesPorSkufinalSinFiltro'] ?? []);

    // 2. Iterar sobre cada skufinal respetando el orden de la BD
        foreach ($skufinalesRelevantes as $skf) {
            
            // 🚨 FILTRO ANTI-GENÉRICOS DINÁMICO
            // 1. Primero, identificamos si el skf actual es una regla "especial" o "base"
            $esGenéricaActual = str_contains($skf, 'G888') || str_contains($skf, "'G8");

            if (!$esGenéricaActual) {
                // 2. Si es base, revisamos si existe una versión genérica que la cubra
                foreach ($skufinalesRelevantes as $skfComparar) {
                    if ($skfComparar === $skf) continue;

                    $esGenéricaComparar = str_contains($skfComparar, 'G888') || str_contains($skfComparar, "'G8");

                    // 3. Si el comparar es genérico, verificamos si comparten el mismo "origen"
                    if ($esGenéricaComparar) {
                        // Quitamos los prefijos y sufijos para comparar la "raíz"
                        $raizBase = str_replace('VALIDAR', '', $skf);
                        $raizGenérica = str_replace(['G888', "'G8", 'VALIDAR'], '', $skfComparar);

                        // Si la raíz de la genérica está contenida en la base (o viceversa), es la misma regla
                        if (str_contains($raizBase, $raizGenérica) || str_contains($raizGenérica, $raizBase)) {
                            continue 2; // 🚨 IMPORTANTE: Salta a la siguiente iteración del foreach exterior
                        }
                    }
                }
            }

            // ... A partir de aquí, el código de siempre (relaciones, for de reglas, etc.)
        $reglas = array_values($ctx['relacionesPorSkufinalSinFiltro'][$skf] ?? []);
        $totalReglas = count($reglas);

        for ($i = 0; $i < $totalReglas; $i++) {
            $regla = $reglas[$i];
            
            $skuRegla = trim((string)$regla->SKU);
            $depRegla = trim((string)$regla->depende_SKU);
            $minimoRegla = (float)($regla->minimo ?? 0);
            $tipoRelacion = (string)$regla->tipo_relacion;

            // 🚨 CANDADO 1: Solo el nodo con minimo == 1 puede iniciar la regla.
            if ($minimoRegla != 1.0) {
                continue; 
            }

            // 🚨 CANDADO 2: El depende_SKU DEBE ESTAR REPORTADO (Validación estricta)
            if (!$this->relacionActivaPorDependeSku($regla, $ctx)) {
                continue;
            }

            // Evitar duplicados
            $claveRegla = $orden . '_' . $skuRegla . '_' . $depRegla . '_' . $skf . '_' . $tipoRelacion;
            if (isset($procesados[$claveRegla])) {
                continue;
            }

            $maximoRegla = (float)($regla->maximo ?? 0);

            if($skf =="1005388VALIDAR"){
                $ver=0;
            }

            // 🚨 CANDADO 3: SIN FALLBACK. El valor de entrada DEBE venir del depende_SKU.
            // Si el depende_SKU no está en la orden, su valor es 0 y la regla muere.
            
            $valorEntrada = $this->calcularValorNivelCero($depRegla, $maximoRegla, $ctx);

Log::info("Evaluando Regla #820", [
    'valorEntrada' => $valorEntrada,
    'depRegla' => $depRegla,
    'hermanos_en_orden' => array_filter($ctx['mapaHermanos'][$ctx['mapaNodo'][$depRegla]->padre_id ?? ''] ?? [], function($h) use ($ctx) {
        return isset($ctx['itemsReportados'][$h]);
    })
]);
            
            if ($valorEntrada <= 0) {
                continue;
            }

            // Buscar el ítem real o crear virtual
            $itemReal = $ctx['itemsEta']->firstWhere('SKU', $skuRegla);
            $centro = $itemReal->CENTRO ?? $ctx['centroOrden'];
            
            $padreObj = $ctx['padreCategoriaPorSku'][$skuRegla] ?? null;
            $conteo   = (int)($ctx['conteoSinFiltroPorSkufinal'][$skf] ?? 0);

            $rastroLocal = [];

            // Disparar (Nivel 0)
            $this->AutomataRecursivo(
                $skuRegla,
                (int)$orden,
                $conteo,
                (float)$valorEntrada,
                $maximoRegla,
                $minimoRegla,
                (string)($regla->formula ?? ''),
                $procesados,
                $tipoRelacion,
                0,
                $rastroLocal,
                $depRegla,
                $skuRegla,
                0, // Nivel 0
                $skf,
                $padreObj,
                $centro,
                (string)($regla->nombre ?? ''),
                $ctx
            );
        }
    }

    // Ordenar por Nivel antes de devolver
    $validaciones = $this->quitarDuplicadosPorOrdenYSKU($procesados);
    usort($validaciones, function($a, $b) {
        return ($a->Nivel ?? 0) <=> ($b->Nivel ?? 0);
    });

    Log::info(sprintf(
        'Orden %s procesada en %.2fs (%d items, %d nodos)',
        $orden, microtime(true) - $t0,
        count($ctx['itemsEta']), count($validaciones)
    ));

    $nombreArchivo = 'validaciones_lote_'.$lote.'_ordenes_'.($offset + 1).'.csv';

    $skusDeEstaOrden = $ctx['itemsEta']->map(fn($item) => trim((string)$item->SKU))->unique()->values()->toArray();
    $auditoriaArboles = $this->auditarExistenciaEnArboles($skusDeEstaOrden, $fkTienda);

    return response()->json([
        'validaciones' => $validaciones,
        'auditoria_arboles' => $auditoriaArboles,
        'meta' => [
            'orden'   => $orden,
            'items'   => count($ctx['itemsEta']),
            'nodos'   => count($validaciones),
            'ms'      => round((microtime(true) - $t0) * 1000, 1),
            'archivo' => $nombreArchivo,
        ],
    ], 200, [], JSON_PRETTY_PRINT);
}

private function auditarExistenciaEnArboles(array $skusOrden, $fkTienda)
{
    if (empty($skusOrden)) return [];

    // 1. Buscar qué SKUs están en el Árbol de Materiales/Categorías (Paso 2)
    $enCategorias = DB::table('treematerialescategoria')
        ->where('fkTienda', $fkTienda)
        ->whereIn('SKU', $skusOrden)
        ->pluck('SKU')
        ->map(fn($s) => trim((string)$s))
        ->toArray();

    // 2. Buscar qué SKUs están en el Árbol de Mano de Obra (Paso 1)
    $enMamo = DB::table('arbolmanoobra')
        ->where('fkTienda', $fkTienda)
        ->whereIn('SKU', $skusOrden)
        ->pluck('SKU')
        ->map(fn($s) => trim((string)$s))
        ->toArray();

    // 3. Buscar los datos base en la tabla maestra de materiales
    $materiales = DB::table('MaterialManoObra')
        ->where('fkTienda', $fkTienda)
        ->whereIn('SKU', $skusOrden)
        ->get()
        ->keyBy('SKU');

    $resultado = [];

    foreach ($skusOrden as $sku) {
        $sku = trim((string)$sku);
        
        $existeCat = in_array($sku, $enCategorias);
        $existeMamo = in_array($sku, $enMamo);
        
        $info = $materiales->get($sku);

        // Si falta en alguno de los dos, lo agregamos al reporte
        if (!$existeCat || !$existeMamo) {
            $resultado[] = [
                'SKU' => $sku,
                'Descripcion' => $info ? $info->Descripcion : '⚠️ NO EXISTE EN MAESTRO MATERIAL/MANO OBRA',
                'Tipo' => $info ? $info->TIPO : 'N/A',
                'Categoria' => $info ? $info->CATEGORIA : 'N/A',
                'En_Maestro_Material' => $info ? 'SÍ' : '❌ NO (Debe crearse aquí)',
                'En_Arbol_Mano_Obra'  => $existeMamo ? 'SÍ' : '❌ NO (Debe crearse en Paso 1)',
                'En_Arbol_Categorias' => $existeCat ? 'SÍ' : '❌ NO (Debe crearse en Paso 2)',
            ];
        }
    }

    return $resultado;
}

private function calcularValorEntrada(string $sku, float $minimo, float $maximo, array $ctx): float
{
    // Si el SKU está en ETA, su cantidad directa es el valor
    if (isset($ctx['etaPorSku'][$sku])) {
        $total = 0.0;
        foreach ($ctx['etaPorSku'][$sku] as $row) {
            $total += (float)$row->Cantidad;
        }
        return $total;
    }

    // Si no está en ETA pero la regla exige analizar hermanos (minimo/maximo == 10000)
    if ($minimo == 10000.0 || $maximo == 10000.0) {
        $nodo = $ctx['mapaNodo'][$sku] ?? null;
        if ($nodo && $nodo->padre_id !== null) {
            $hermanos = $ctx['mapaHermanos'][$nodo->padre_id] ?? [];
            $total = 0.0;
            foreach ($hermanos as $h) {
                if (isset($ctx['etaPorSku'][trim((string)$h)])) {
                    foreach ($ctx['etaPorSku'][trim((string)$h)] as $row) {
                        $total += (float)$row->Cantidad;
                    }
                }
            }
            return $total;
        }
    }

    return 0.0;
}
    // =========================================================================
// 2) EJECUTAR LÓGICA INTERNA — debe aceptar $ctx
// =========================================================================
private function ejecutarLogicaInterna(
    string $orden,
    $item,
    array &$procesados,
    array &$rastro,
    array $ctx = [], // 👈 Importante: Agregamos el contexto como parámetro opcional
    bool $limpiarCache = false
): void {
    static $cacheNormales = [];
    static $cacheEspeciales = [];
    static $cachePadres = [];
    static $cacheExpansionSkus = [];

    if ($limpiarCache === true || $orden === 'RESET_CACHE' || $item === null) {
        $cacheNormales = [];
        $cacheEspeciales = [];
        $cachePadres = [];
        $cacheExpansionSkus = [];
        return;
    }

    // 🚫 ELIMINADO: Ya no dispara AutomataRecursivo. 
    // Esta función solo debe usarse si necesitas calcular algo extra, pero no para validar.
    // Si no la usas para nada más, puedes dejarla vacía.
}
/**
 * Sustituye las 3 queries (específica + general + generalTOTAL) por un filtro en PHP
 * sobre $ctx ya precargado. Mantiene la misma matriz de prioridades 1/2/3.
 */
private function filtrarRelacionesDesdeContexto(
    array $ctx, string $sku, array $listaSkusActivos,
    bool $esEspecial, string $centro, string $tipoServicio,
    array $centrosEspeciales
): \Illuminate\Support\Collection {
    
    $resultado = collect();
    $vistos = [];

    // 1. Buscar skufinales del SKU
    $skufinalesDelSku = [];
    foreach ($ctx['relPorSku'][$sku] ?? [] as $r) {
        $skufinalesDelSku[] = trim((string)$r->skufinal);
    }
    $skufinalesDelSku = array_unique($skufinalesDelSku);

    // 🆕 FILTRO POR TIPO DE SKUFINAL
    // Si es especial, solo usar skufinales que contengan 'G888' o el centro
    // Si no, solo usar skufinales que NO tengan 'G888'
    $skufinalesFiltrados = [];
    foreach ($skufinalesDelSku as $skf) {
        $tieneCentro = str_contains($skf, 'G888') || str_contains($skf, $centro);
        
        if ($esEspecial && $tieneCentro) {
            $skufinalesFiltrados[] = $skf;
        } elseif (!$esEspecial && !$tieneCentro) {
            $skufinalesFiltrados[] = $skf;
        }
    }
    
    // Fallback: si no hay ninguno del tipo esperado, usar todos
    // (por si acaso no hay reglas especiales para este SKU)
    $skufinalesDelSku = !empty($skufinalesFiltrados) 
        ? $skufinalesFiltrados 
        : $skufinalesDelSku;

    // 2. Traer reglas de los skufinales filtrados
    foreach ($skufinalesDelSku as $skf) {
        foreach ($ctx['relacionesPorSkufinalSinFiltro'][$skf] ?? [] as $regla) {
            if (!isset($vistos[$regla->id])) {
                $vistos[$regla->id] = true;
                $resultado->push($regla);
            }
        }
    }

    return $resultado->sortBy('id')->values();
}

private function relacionActivaPorDependeSku(object $relacion, array $ctx): bool
{
    $depRel = trim((string)($relacion->depende_SKU ?? ''));
    $minimo = (float)($relacion->minimo ?? 0);
    $maximo = (float)($relacion->maximo ?? 0);

    // 1. Solo minimo == 1 puede disparar en Nivel 0
    if ($minimo != 1.0) {
        return false;
    }

    $reportados = array_map(fn($k) => trim((string)$k), array_keys($ctx['itemsReportados'] ?? []));

    // 2. Si el depende_SKU está reportado, pasa directo.
    if (in_array($depRel, $reportados, true)) {
        return true;
    }

    // 3. Si el depende_SKU NO está, pero maximo=10000, buscamos a sus HERMANOS.
    if ($maximo == 10000.0) {
        $nodoDep = $ctx['mapaNodo'][$depRel] ?? null;
        if ($nodoDep && $nodoDep->padre_id !== null) {
            foreach ($ctx['mapaHermanos'][$nodoDep->padre_id] ?? [] as $h) {
                if (in_array(trim((string)$h), $reportados, true)) {
                    return true; // Hay un hermano reportado, la regla puede pasar.
                }
            }
        }
    }

    return false;
}
// =========================================================================
// 3) AUTÓMATA RECURSIVO — firma con $ctx al final
// =========================================================================
public function AutomataRecursivo(
    string $skuActual,
    int $orden,
    int $recuento,
    float $valor,
    float $maximo,
    float $minimo,
    string $formula,
    array &$procesados,
    string $tipoRelacion,
    float $val,
    array &$rastro,
    string $skuOrigen,
    string $skuOrigenraiz,
    int $nivel = 0,
    string $skufinal = '',
    ?object &$padre = null,
    string $Centro = '',
    string $mensaj = '',
    array $ctx = []
): void {
    static $cacheTotalesRecursivo = [];
    static $cachePadresCalculo    = [];
    static $cachePadresCategoria  = [];
    static $cacheRelacionesNodo   = [];
    static $nodosEvaluados = [];

    if ($skuActual === 'RESET_CACHE' || $orden === 0) {
        $cacheTotalesRecursivo = [];
        $cachePadresCalculo    = [];
        $cachePadresCategoria  = [];
        $cacheRelacionesNodo   = [];
        $nodosEvaluados = [];
        return;
    }
    if($skufinal==="'G888UNIDADPRINCIPAL"){
        $ver="";
    }

    $llaveNodoUnico = $orden . '_' . $skuActual . '_' . $skufinal . '_' . $tipoRelacion;
        if (isset($nodosEvaluados[$llaveNodoUnico])) {
            return; // 🚫 Ya se evaluó este nodo exacto en este árbol. No repetir.
        }
        $nodosEvaluados[$llaveNodoUnico] = true;
    
    $esNivelCero = ($nivel === 0);

    //if ($valor <= 0 && $nivel == 0) return;
        //if ($valor <= 0 && $nivel == 0) return;
    $clave = $orden.'_'.$skuActual.'_'.$skuOrigen.'_'.$skufinal.'_'.$tipoRelacion;

    if (isset($procesados[$clave])) return;
    if (isset($rastro[$clave]))     return;
    $rastro[$clave] = true;


    //if ($nivel > ($recuento + 1) && $tipoRelacion === 'calculo') return;

$llaveValorRAM = "valor_{$orden}_{$skuActual}_{$skuOrigen}_{$maximo}_{$minimo}_{$nivel}";
if (!isset($cacheTotalesRecursivo[$llaveValorRAM])) {
    if ($esNivelCero) {
        // Nivel 0: intentamos calcular el valor del depende_SKU (skuOrigen)
        $valCalculado = $this->calcularValorNivelCero($skuOrigen, $maximo, $ctx);
        
        // 🆕 FALLBACK: Si el depende_SKU no está reportado (da 0), 
        // usamos el valor del SKU principal de la regla (skuActual)
        if ($valCalculado <= 0) {
            $valCalculado = $this->calcularValorNivelCero($skuActual, $maximo, $ctx);
        }
        
        $cacheTotalesRecursivo[$llaveValorRAM] = $valCalculado;
    } else {
        // Nivel > 0: se mantiene igual
        $cacheTotalesRecursivo[$llaveValorRAM] = $this->calcularValorEnRam($skuOrigen, $minimo, $maximo, $ctx);
    }
}
$valor = $cacheTotalesRecursivo[$llaveValorRAM];

// 2. USADO (Pivote: SKU)
$llaveUsadoRAM = "usado_{$orden}_{$skuActual}_{$maximo}_{$minimo}_{$nivel}";
if (!isset($cacheTotalesRecursivo[$llaveUsadoRAM])) {
    if ($esNivelCero) {
        // 👇 Quitamos el 'true' para que expanda a hermanos si maximo=10000
        $cacheTotalesRecursivo[$llaveUsadoRAM] = $this->calcularUsadoNivelCero($skuActual, $maximo, $ctx);
    } else {
        // En Nivel > 0, la función calcularUsadoEnRam ya sabe si expande o no basado en el minimo.
        $cacheTotalesRecursivo[$llaveUsadoRAM] = $this->calcularUsadoEnRam($skuActual, $minimo, $maximo, $ctx);
    }
}
$usado = $cacheTotalesRecursivo[$llaveUsadoRAM];

    $variables = [
        'minimo' => $minimo ?? 0, 'maximo' => $maximo ?? 0,
        'valor'  => $valor  ?? 0, 'usado'  => $usado  ?? 0,
        'total'  => $nivel  ?? 0, 'valant' => $val    ?? 0,
    ];

    // 1. Evaluamos la fórmula
    $resultado = $this->evaluarFormulaexp($formula, $variables);    

    $cambiarvalant = $this->contarDecimales($resultado);


   if ($resultado == 20000) {
        // 🚨 FIX: Si da 20000, el nodo se salta pero la memoria ($val) NO SE TOCA.
        $valParaHijo = $val; 
        $resultado = 0; // Para que no se imprima como alerta en el reporte
        $valor=$val;
    } else {
        // Si da cualquier otro número (incluido 0), ese es el nuevo valant.
        // Si la fórmula usó 'valant+usado', el resultado ya trae la suma.
        $valParaHijo = $resultado;
    }

    // Mantenemos esto por seguridad para el Nivel 0
    if ($resultado === 20000 && $nivel === 0) {
        $val = $valor;
    }
    $resultadoMostrar = $resultado;    
    
    //$valParaHijo = ($resultadoMostrar == 20000) ? $val : $resultadoMostrar;

    if ($cambiarvalant === 6) {
    $resultadoMostrar = $resultado * 1000000;
    $resultado=0;
    $valor = $resultadoMostrar;
    $val   = $resultadoMostrar;
    $valParaHijo=$resultadoMostrar;
}



    

            $cambiarvalant=$this->contarDecimales($resultado);

    Log::info('EJECUTANDO_CALCULO', [
        'sku' => $skuActual,
        'formula' => $formula,
        'valant_entrada' => $val,
        'resultado' => $resultado,
        'valant_salida' => $valParaHijo,
        'regla'=>$skufinal
    ]);



    if (env('APP_DEBUG_MAMO', false)) {
        Log::debug('MAMO', [
            'clave' => $clave, 'SKU' => $skuActual, 'depende' => $skuOrigen,
            'minimo' => $minimo, 'maximo' => $maximo,
            'valor' => $valor, 'usado' => $usado, 'formula' => $formula,
            'resultado' => $resultado, 'nivel' => $nivel,
        ]);
    }

   
    // ---- Registro de nodo (if/elseif EXACTO) ----
    if ($resultado > 0 || $resultado < 0) {
        if ($tipoRelacion === 'requiere' || $tipoRelacion === 'incompatible') {
            $padrerel = isset($ctx['etaPorSku'][trim($skuActual)]);

            if ($resultado <> 0) {
                $procesados[$clave] = (object)[
                    'Orden' => $orden, 'SKU_Origen' => $skuActual,
                    'SKU_Destino' => $skuOrigen, 'msj' => $mensaj,
                    'ValorEntrada' => $valor,
                    'Resultado' => $resultado == 10000 ? $val : $resultado,
                    'TipoRelacion' => $resultado < 0 ? $tipoRelacion.' - Exceso' : $tipoRelacion,
                    'formula' => $formula, 'Nivel' => $nivel, 'children' => [],
                    'skuOrigenraiz' => $skufinal, 'CENTRO' => $Centro,
                    'claveunica' => $clave,
                    'NOMBRE_Destino' => $padre->nombre ?? 'SKU materia analizado '.$tipoRelacion.' '.$skuActual,
                    
                    // 🆕 Variables de auditoría para el CSV
                    'usado'  => $usado,
                    'valor'  => $valor,
                    'valant' => $val
                ];
            } elseif ($padrerel) {
                $procesados[$clave] = (object)[
                    'Orden' => $orden, 'SKU_Origen' => $skuActual,
                    'SKU_Destino' => $skuOrigen, 'msj' => $mensaj,
                    'ValorEntrada' => $valor,
                    'Resultado' => $resultado == 10000 ? $val : $resultado,
                    'TipoRelacion' => $resultado < 0 ? $tipoRelacion.' - Exceso' : $tipoRelacion,
                    'formula' => $formula, 'Nivel' => $nivel, 'children' => [],
                    'skuOrigenraiz' => $skufinal, 'CENTRO' => $Centro,
                    'claveunica' => $clave,
                    'NOMBRE_Destino' => $padre->nombre ?? 'SKU materia analizado '.$tipoRelacion.' '.$skuActual,
                    
                    // 🆕 Variables de auditoría para el CSV
                    'usado'  => $usado,
                    'valor'  => $valor,
                    'valant' => $val
                ];
            }
        }
    }

    // ---- Relaciones del nodo final ----
    $llaveNodoFinal = 'nodo_'.$skufinal;
    if (!isset($cacheRelacionesNodo[$llaveNodoFinal])) {
        $cacheRelacionesNodo[$llaveNodoFinal] = [
            'relaciones' => $ctx['relacionesPorSkufinalSinFiltro'][$skufinal] ?? [],
            'conteo'     => $ctx['conteoSinFiltroPorSkufinal'][$skufinal]   ?? 0,
        ];
    }
    $relaciones = $cacheRelacionesNodo[$llaveNodoFinal]['relaciones'];
    $conteo     = $cacheRelacionesNodo[$llaveNodoFinal]['conteo'];
    if ($conteo === 0) return;

    $itemsReportados = $ctx['itemsReportados'] ?? [];
    $iteracionActual = 0;

foreach ($relaciones as $relacion) {
    $iteracionActual++;
    $esUltimoNodo = ($iteracionActual === (int)$conteo);
    $tipoRelHijo = (string)$relacion->tipo_relacion;

    $skuHijo = trim((string)$relacion->SKU);
    $depHijo = trim((string)$relacion->depende_SKU);
    $maxHijo = (float)($relacion->maximo ?? 0);
    $minHijo = (float)($relacion->minimo ?? 0);



    if (trim((string)$relacion->skufinal) !== trim((string)$skufinal)) {
        continue;
    }

    // 🚀 COMPUERTA ESTRICTA (MAXIMO o MINIMO)
    $matchMax = isset($itemsReportados[$depHijo]);
    if (!$matchMax && $maxHijo == 10000.0) {
        $nodoDep = $ctx['mapaNodo'][$depHijo] ?? null;
        if ($nodoDep && $nodoDep->padre_id !== null) {
            foreach ($ctx['mapaHermanos'][$nodoDep->padre_id] ?? [] as $h) {
                if (isset($itemsReportados[trim((string)$h)])) { $matchMax = true; break; }
            }
        }
    }

    $matchMin = isset($itemsReportados[$skuHijo]);
    if (!$matchMin && $minHijo == 10000.0) {
        $nodoSku = $ctx['mapaNodo'][$skuHijo] ?? null;
        if ($nodoSku && $nodoSku->padre_id !== null) {
            foreach ($ctx['mapaHermanos'][$nodoSku->padre_id] ?? [] as $h) {
                if (isset($itemsReportados[trim((string)$h)])) { $matchMin = true; break; }
            }
        }
    }

        if (trim((string)$skuHijo) === '34025712' && trim((string)$depHijo) === '4018238') {
    Log::info("Compuerta Regla 939 en Orden {$orden}", [
        'matchMax' => $matchMax,
        'matchMin' => $matchMin,
        'itemsReportados_keys' => array_keys($itemsReportados),
        'nodoDep_existe' => isset($ctx['mapaNodo'][$depHijo]),
        'padre_id_dep' => $ctx['mapaNodo'][$depHijo]->padre_id ?? 'N/A'
    ]);
}

    // Si NINGUNO está reportado, se salta (valant se hereda intacto)
    if (!$matchMax && !$matchMin) {
        continue;
    }

    // Clave hijo + ciclos
    $claveHijo = $orden.'_'.$relacion->SKU.'_'.$relacion->depende_SKU.'_'.$relacion->skufinal.'_'.$relacion->tipo_relacion;
    if (isset($rastro[$claveHijo])) continue;

    $padreObj = $ctx['padreCategoriaPorSku'][$skuHijo] ?? null;
    
    // Recursión
    $this->AutomataRecursivo(
        $relacion->SKU,
        $orden,
        $conteo,
        $valParaHijo,
        $relacion->maximo ?? 0,
        $relacion->minimo ?? 0,
        $relacion->formula,
        $procesados,
        $relacion->tipo_relacion,
        $valParaHijo,
        $rastro,
        $relacion->depende_SKU,
        $skuOrigenraiz,
        $nivel + 1,
        $relacion->skufinal,
        $padreObj,
        $Centro,
        $relacion->nombre,
        $ctx
    );
}
}

private function calcularValorNivelCero(string $sku, float $maximo, array $ctx): float
{

if($sku==="1026553"){
    $ver="";
    }
    $sku = trim($sku);
    $sumar = fn(array $skus): float => $this->sumarCantidades($skus, $ctx);

    if ($maximo == 10000.0) {
        $nodo = $ctx['mapaNodo'][$sku] ?? null;
        
        if (!$nodo || $nodo->padre_id === null) {
            return $sumar([$sku]);
        }
        
        $hermanos = $ctx['mapaHermanos'][$nodo->padre_id] ?? [];
        if (!in_array($sku, $hermanos, true)) {
            $hermanos[] = $sku;
        }
        
        return $sumar($hermanos);
    }

    return $sumar([$sku]);
}

private function calcularUsadoNivelCero(string $sku, float $maximo, array $ctx): float
{
    $sku = trim($sku);
    $sumar = fn(array $skus): float => $this->sumarCantidades($skus, $ctx);

    // 🚀 Si el maximo es 10000, expandimos a los hermanos
    if ($maximo == 10000.0) {
        $nodo = $ctx['mapaNodo'][$sku] ?? null;
        
        if (!$nodo || $nodo->padre_id === null) {
            return $sumar([$sku]);
        }
        
        $hermanos = $ctx['mapaHermanos'][$nodo->padre_id] ?? [];
        if (!in_array($sku, $hermanos, true)) {
            $hermanos[] = $sku;
        }
        
        return $sumar($hermanos);
    }

    // Si el maximo NO es 10000, solo sumamos el SKU específico
    return $sumar([$sku]);
}

public function AutomataValidarMamoOrdenExcel(Request $request)
{
    if(!Auth::check()) return response()->json(['error' => 'No autorizado'], 401);
    
    ini_set('max_execution_time', 300); 
    ini_set('memory_limit', '512M');
    set_time_limit(300);
    DB::connection()->disableQueryLog();

    $procesados = []; 
    $rastro = [];
    $orden = $request->input('Orden');
    $fkTienda = session('user_fkTienda');

    if (!$orden) {
        return response()->json(['error' => 'El número de orden es requerido o inválido.'], 400);
    }

    // 1. Precargar el contexto (igual que en la función masiva)
    $ctx = $this->precargarContextoOrden($orden, $fkTienda);

    // Limpiar cachés
    $rastroVacio = [];
    $this->ejecutarLogicaInterna($orden, null, $procesados, $rastroVacio, [], true);

    // 2. Obtener los skufinales relevantes para esta orden
    $skufinalesRelevantes = [];
    foreach ($ctx['itemsEta'] as $item) {
        $sku = trim((string)$item->SKU);
        foreach ($ctx['relPorSku'][$sku] ?? [] as $r) {
            $skufinalesRelevantes[trim((string)$r->skufinal)] = true;
        }
    }

    // 3. Iterar sobre las reglas y disparar el motor
    foreach (array_keys($skufinalesRelevantes) as $skf) {
        
        // Filtro anti-genéricos
        if (!str_contains($skf, 'G888') && !str_contains($skf, "'G8")) {
            if (isset($skufinalesRelevantes["'G888" . $skf]) || isset($skufinalesRelevantes["G888" . $skf])) {
                continue;
            }
        }

        $reglas = array_values($ctx['relacionesPorSkufinalSinFiltro'][$skf] ?? []);
        $totalReglas = count($reglas);

        for ($i = 0; $i < $totalReglas; $i++) {
            $regla = $reglas[$i];
            
            $skuRegla = trim((string)$regla->SKU);
            $depRegla = trim((string)$regla->depende_SKU);
            $minimoRegla = (float)($regla->minimo ?? 0);
            $tipoRelacion = (string)$regla->tipo_relacion;

            // Solo el nodo con minimo == 1 puede iniciar la regla
            if ($minimoRegla != 1.0) {
                continue; 
            }

            // Validar que su depende_SKU esté reportado
            if (!$this->relacionActivaPorDependeSku($regla, $ctx)) {
                continue;
            }

            // Evitar duplicados
            $claveRegla = $orden . '_' . $skuRegla . '_' . $depRegla . '_' . $skf . '_' . $tipoRelacion;
            if (isset($procesados[$claveRegla])) {
                continue;
            }

            // Calcular valor inicial
            $maximoRegla = (float)($regla->maximo ?? 0);
            $valorEntrada = $this->calcularValorNivelCero($skuRegla, $maximoRegla, $ctx);
            
            if ($valorEntrada <= 0) {
                continue;
            }

            $itemReal = $ctx['itemsEta']->firstWhere('SKU', $skuRegla);
            $centro = $itemReal->CENTRO ?? $ctx['centroOrden'];
            
            $padreObj = $ctx['padreCategoriaPorSku'][$skuRegla] ?? null;
            $conteo   = (int)($ctx['conteoSinFiltroPorSkufinal'][$skf] ?? 0);

            $rastroLocal = [];
            
            // Disparar el motor (igual que en la función masiva)
            $this->AutomataRecursivo(
                $skuRegla,
                (int)$orden,
                $conteo,
                (float)$valorEntrada,
                $maximoRegla,
                $minimoRegla,
                (string)($regla->formula ?? ''),
                $procesados,
                $tipoRelacion,
                0,
                $rastroLocal,
                $depRegla,
                $skuRegla,
                0,
                $skf,
                $padreObj,
                $centro,
                (string)($regla->nombre ?? ''),
                $ctx
            );
        }
    }

    // 4. Removemos duplicados (Aquí es donde tu archivo dejó de estar vacío)
    $validaciones = $this->quitarDuplicadosPorOrdenYSKU($procesados);
    
    // 5. Auditoría de árboles
    $skusDeEstaOrden = $ctx['itemsEta']->map(fn($item) => trim((string)$item->SKU))->unique()->values()->toArray();
    $auditoriaArboles = $this->auditarExistenciaEnArboles($skusDeEstaOrden, $fkTienda);

    $nombreArchivo = "validaciones_orden_{$orden}_" . time() . ".csv";

    // 6. Generar el CSV
    return response()->streamDownload(function () use ($validaciones, $auditoriaArboles) {
        $file = fopen('php://output', 'w');
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8

        // SECCIÓN 1: VALIDACIONES
        fputcsv($file, ['Orden', 'SKU_Origen', 'SKU_Destino', 'msj', 'ValorEntrada', 'Resultado', 'TipoRelacion', 'formula', 'Nivel', 'skuOrigenraiz', 'CENTRO', 'claveunica', 'NOMBRE_Destino']);

        if (!empty($validaciones) && is_array($validaciones)) {
            foreach ($validaciones as $val) {
                fputcsv($file, [
                    $val->Orden ?? '',
                    $val->SKU_Origen ?? '',
                    $val->SKU_Destino ?? '',
                    $val->msj ?? '',
                    $val->ValorEntrada ?? 0,
                    $val->Resultado ?? 0,
                    $val->TipoRelacion ?? '',
                    $val->formula ?? '',
                    $val->Nivel ?? 0,
                    $val->skuOrigenraiz ?? '',
                    $val->CENTRO ?? '',
                    $val->claveunica ?? '',
                    $val->NOMBRE_Destino ?? ''
                ]);
            }
        }

        // SECCIÓN 2: AUDITORÍA DE ÁRBOLES
        fputcsv($file, []); // Fila vacía
        fputcsv($file, ['--- AUDITORÍA DE ÁRBOLES (SKUs FALTANTES) ---']);
        
        if (!empty($auditoriaArboles)) {
            fputcsv($file, [
                'SKU', 'Descripcion', 'Tipo', 'Categoria', 
                'En Maestro (Material/Mano Obra)', 
                'En Arbol Mano Obra (Paso 1)', 
                'En Arbol Categorias (Paso 2)'
            ]);

            foreach ($auditoriaArboles as $auditoria) {
                fputcsv($file, [
                    $auditoria['SKU'],
                    $auditoria['Descripcion'],
                    $auditoria['Tipo'],
                    $auditoria['Categoria'],
                    $auditoria['En_Maestro_Material'],
                    $auditoria['En_Arbol_Mano_Obra'],
                    $auditoria['En_Arbol_Categorias']
                ]);
            }
        } else {
            fputcsv($file, ['Todos los SKUs de la orden existen correctamente en los árboles y en el maestro.']);
        }

        fclose($file);
    }, $nombreArchivo, [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
        'Pragma' => 'no-cache',
        'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        'Expires' => '0',
    ]);
}
private function descargarCSV($validaciones, $nombreArchivo)
{
    // 🛡️ Blindaje defensivo contra datos vacíos o corruptos
    if (empty($validaciones)) {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
            fputcsv($handle, ['Resultado'], ';');
            fputcsv($handle, ['No se encontraron registros validos para exportar'], ';');
            fclose($handle);
        }, $nombreArchivo, ['Content-Type' => 'text/csv']);
    }

    // 🚀 STREAMING SEGURO DIRECTO A DISCO
    return response()->streamDownload(function () use ($validaciones) {
        $handle = fopen('php://output', 'w');
        
        // 🌟 Corrección 1: Agregar el BOM UTF-8 indispensable para que Excel muestre acentos y eñes
        fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados limpios utilizando el separador estándar ';'
        fputcsv($handle, [
            'Orden', 'SKU_Origen', 'SKU_Destino', 'msj', 'ValorEntrada', 
            'Resultado', 'TipoRelacion', 'formula', 'Nivel', 'skuOrigenraiz', 
            'CENTRO', 'NOMBRE_Destino'
        ], ';');

        foreach ($validaciones as $f) {
            // 🌟 Corrección 2: Protección total contra propiedades no definidas en PHP 8.2
            // Usamos el operador de fusión nula (??) para que si la propiedad no existe, ponga un texto vacío en su lugar
            fputcsv($handle, [
                $f->Orden ?? '',
                $f->SKU_Origen ?? '',
                $f->SKU_Destino ?? '',
                $f->msj ?? '',
                $f->ValorEntrada ?? 0,
                $f->Resultado ?? 0,
                $f->TipoRelacion ?? '',
                $f->formula ?? '',
                $f->Nivel ?? 0,
                $f->skuOrigenraiz ?? '',
                $f->CENTRO ?? '',
                $f->NOMBRE_Destino ?? ($f->Nombre_Destino ?? '') // Maneja ambas variaciones de mayúsculas/minúsculas
            ], ';');
        }
        
        fclose($handle);
    }, $nombreArchivo, [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
        'Pragma' => 'no-cache',
        'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        'Expires' => '0',
    ]);
}

private function quitarDuplicadosPorOrdenYSKU(array $procesados): array
{
    $unicos = [];
    
    foreach ($procesados as $clave => $item) {
        if (!isset($unicos[$clave])) {
            $unicos[$clave] = $item;
            continue;
        }
        
        $actualCumple = ($unicos[$clave]->Resultado ?? 0) > 0;
        $nuevoCumple  = ($item->Resultado ?? 0) > 0;
        
        if (!$actualCumple && $nuevoCumple) {
            $unicos[$clave] = $item;
        }
    }
    
    // 🆕 Ordenar por Nivel ascendente (Nivel 0 primero, luego 1, 2...)
    // Si empatan en nivel, mantener el orden de inserción original.
    usort($unicos, function($a, $b) {
        return ($a->Nivel ?? 0) <=> ($b->Nivel ?? 0);
    });
    
    return array_values($unicos);
}


private function contarDecimales($numero): int
{
    // Convertimos a string con formato fijo para evitar notación científica como 2E-6
    // Usamos 14 decimales como máximo de inspección estándar en PHP
    $numStr = sprintf('%.14f', $arg = (float)$numero);
    
    // Eliminamos los ceros sobrantes a la derecha del decimal
    $numStr = rtrim($numStr, '0');
    
    // Si contiene un punto decimal, contamos cuántos caracteres hay después de él
    if (strpos($numStr, '.') !== false) {
        return strlen(explode('.', $numStr)[1]);
    }
    
    return 0; // Si es un número entero
}





private function construirArbol(array $nodosPlano)
{
    $arbol = [];
    $referencias = [];

    // 1️⃣ Clonar nodos para evitar referencias compartidas
    foreach ($nodosPlano as $nodo) {

        $nuevoNodo = clone $nodo; // CLAVE 🔥
        $nuevoNodo->children = [];

        $referencias[$nuevoNodo->SKU_Destino] = $nuevoNodo;
    }

    // 2️⃣ Construir jerarquía
    foreach ($referencias as $nodo) {

        if ($nodo->Nivel == 0) {
            $arbol[] = $nodo;
        } else {
            if (isset($referencias[$nodo->SKU_Origen])) {

                $padre = $referencias[$nodo->SKU_Origen];

                // ⚠️ Evitar auto-referencia directa
                if ($padre->SKU_Destino !== $nodo->SKU_Destino) {
                    $padre->children[] = $nodo;
                }
            }
        }
    }

    return array_values($arbol);
}

function evaluarFormula(string $formula, array $variables)
{
    $parser = new StdMathParser();
    $ast = $parser->parse($formula);

    $evaluator = new Evaluator();

    // ✅ AQUÍ está la corrección
    $evaluator->setVariables(
        array_map('floatval', $variables)
    );

    return $ast->accept($evaluator);
}

function JoboCommand(){
    try {
        Eta::orderBy('Orden')->where('fkTienda', session('user_fkTienda'))->where('Status', 'Pe')

   ->chunk(500, function ($rows) {

      // Agrupar por orden dentro del lote
      $ordenes = $rows->where('Status', 'Pe')
      ->groupBy('Orden');

      foreach ($ordenes as $orden => $items) {

         $tipo = $items->first()->TIPO_DE_SERVICIO.$items->first()->TIPO_DE_ORDEN;

         // 1️⃣ Familias usadas en la orden
         $familias = $items->map(function ($item) {
            return DB::table('treematerialescategoria')
                     ->where('SKU', $item->SKU)
                     ->where('fkTienda', session('user_fkTienda'))
                     ->value('padre_id');
         })->filter()->unique()->values();

         // 2️⃣ Guardar aprendizaje por familia
         foreach ($familias as $familia) {
            DB::table('aprendizaje_familia')->updateOrInsert(
               ['tipo_servicio' => $tipo, 'familia_id' => $familia],
               ['fkTienda' => session('user_fkTienda'), 'veces_usado' => DB::raw('veces_usado + 1')]
            );
         }

         // 3️⃣ Guardar combinaciones
         $count = count($familias);
         for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
               DB::table('combinacion_familia')->updateOrInsert(
                  [
                    'tipo_servicio' => $tipo,
                    'familia_a' => $familias[$i],
                    'familia_b' => $familias[$j]
                  ],
                  ['fkTienda' => session('user_fkTienda'), 'veces_juntos' => DB::raw('veces_juntos + 1')]
               );
            }
         }

DB::table('ETA')
    ->where('Orden', $orden)
    ->update(['Status' => 'Ok']);

         DB::table('aprendizaje_ordenes')->updateOrInsert(
   ['tipo_servicio' => $tipo, 'fkTienda' => session('user_fkTienda')],
   ['total_ordenes' => DB::raw('total_ordenes + 1')]
);

      }
   });


    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Error al importar: ' . $e->getMessage());
    }
}
/**
 * Método para inserción/actualización masiva
 */
private function insertOrUpdateBatch(array $batchData)
{
    // Opción 1: INSERT IGNORE (si no necesitas actualizar)
    // DB::table('ETA')->insertOrIgnore($batchData);

    // Opción 2: UPSERT (Laravel 8.10+)
    DB::table('ETA')->upsert(
        $batchData,
        ['Orden', 'SKU', 'Cantidad', 'Serie'], // Claves únicas
        ['Descripcion', 'MAC1', 'MAC2', 'MAC3', 'TIPO_DE_SERVICIO',
         'TIPO_DE_ORDEN', 'CENTRO', 'EMPLEADO', 'fkTienda', 'updated_at']
    );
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

    public function descargarFormeta()
{
    $headers = [
        "Content-type"        => "text/csv",
        "Content-Disposition" => "attachment; filename=Formato ETA.csv",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    $columnas = ['Orden','SKU','Descripcion','Cantidad','Serie','MAC1','MAC2','MAC3','TIPO_DE_SERVICIO','TIPO_DE_ORDEN','CENTRO','EMPLEADO','created_at'];

    $callback = function () use ($columnas) {
        $file = fopen('php://output', 'w');
        fputcsv($file, $columnas); // encabezado

        $fkTienda = session('user_fkTienda') ?? 0;
        // Línea de ejemplo opcional:
        fputcsv($file, [23450285,1005749,'SMART CARD DE NAGRAVISI¿¿N',1,"'142878214761",'','',"'NAGRAVISI¿¿N",'DF','DA',"'G817",'D087018','2/12/2024']);

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}

public function exportar(Request $request)
{

            $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

            $request->validate([
        'fechaincio' => 'required|date',
        'fechafin' => 'required|date|after_or_equal:fechaincio',
        'fkTienda' => 'required|exists:tienda,idTienda',
    ]);

    $inicio = Carbon::parse($request->fechaincio)->startOfDay();
$fin = Carbon::parse($request->fechafin)->endOfDay();

$datos = Eta::where('fkTienda', $request->fkTienda)
    ->whereBetween('created_at', [$inicio, $fin])
    ->get();

    // Encabezado del CSV
    $csv = "Orden,SKU,Descripcion,Cantidad,Serie,MAC1,MAC2,MAC3,TIPO_DE_SERVICIO,TIPO_DE_ORDEN,CENTRO,EMPLEADO,created_at\n";

    // Agregar datos
    foreach ($datos as $item) {

        $csv .= implode(",", [
            $item->Orden,
            $item->SKU,
            '"' . str_replace('"', '""', $item->Descripcion) . '"', // Escapar comillas dobles
            $item->Cantidad,
            $item->Serie,
            $item->MAC1,
            $item->MAC2,
            $item->MAC3,
            $item->TIPO_DE_SERVICIO,
            $item->TIPO_DE_ORDEN,
            $item->CENTRO,
            $item->EMPLEADO,
            $item->created_at
        ]) . "\n";
    }

    // Retornar respuesta para descarga
    $nombreArchivo = 'etadirect_export_' . now()->format('Ymd_His') . '.csv';

    return Response::make($csv, 200, [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"$nombreArchivo\"",
    ]);
}

    public function destroy(string $id)
    {
        try {

                        if(!Auth::check()){
            return redirect()->route('login');
        }

            Eta::destroy('id',$id);

            return redirect()->route('materialmanoobra.index')->with('success', 'Eliminado Exitosamente');
        } catch (Exception $e) {
            Log::error('Error al cambiar estado del MAMO - ID: ' . $id . ' - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al cambiar el estado del cliente.');
        }
    }
}
