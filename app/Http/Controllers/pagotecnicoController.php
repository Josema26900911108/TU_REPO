<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller; // Asegúrate de que esta línea esté presente

use App\Models\Materialmanoobra;
use Illuminate\Http\Request;
use App\Http\Requests\StorePersonaRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Http\Requests\StoreClienteExistenteRequest;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Documento;
use App\Models\Persona;
use App\Jobs\GenerarExpedientePdfJob;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Pagotecnico;
use App\Models\Expedientetecnico;
use App\Models\Expedientefotograficotecnico;
use Illuminate\Support\Facades\Storage;
use App\Models\Liquidaciontecnico;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Carbon\Carbon;
use ZipArchive;

class pagotecnicoController  extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:operar-liquidacion', ['only' => ['procesarExcelLiquidacion', 'descargarFormatoLiquidacion']]);
        $this->middleware('permission:firmar-liquidacion', ['only' => ['misPagosTecnico', 'aceptarPagoTecnico']]);
        $this->middleware('permission:contabilizar-liquidacion', ['only' => ['contabilizarYGenerarPago']]);
        $this->middleware('permission:ver-liquidacion|firmar-liquidacion', ['only' => ['imprimirPdfPago']]);
    }

           public function generarExpedientePdf(Request $request)
    {
        // 1. Validar archivo de entrada con órdenes
        if (!$request->hasFile('excel_ordenes')) {
            return back()->with('error', 'No se recibió ningún archivo de órdenes.');
        }

        $file = $request->file('excel_ordenes');
        $path = $file->getRealPath();
        $ordenesRaw = [];
        
        try {
            $spreadsheetInput = IOFactory::load($path);
            $worksheetInput = $spreadsheetInput->getActiveSheet();
            $highestRow = $worksheetInput->getHighestRow();

            for ($row = 2; $row <= $highestRow; $row++) {
                $valorCelda = $worksheetInput->getCell('A' . $row)->getCalculatedValue();
                $valorCelda = trim(preg_replace('/[\s\x{00a0}]+/u', ' ', $valorCelda));
                if ($valorCelda !== '' && !is_null($valorCelda)) {
                    $ordenesRaw[] = (string)$valorCelda;
                }
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Error al leer el archivo de órdenes: ' . $e->getMessage());
        }

        $ordenes = array_values(array_unique($ordenesRaw));
        if (empty($ordenes)) {
            return back()->with('error', 'El archivo Excel no contiene órdenes legibles.');
        }

        $tiendaId = session('user_fkTienda');

        // 2. Extraer el logotipo que ya está guardado como Base64 puro en la tabla tienda local
        $tienda = DB::table('tienda')->where('idTienda', $tiendaId)->first();
        $logoBase64Completo = null;
        if ($tienda && !empty($tienda->logo)) {
            $logoBase64Completo = 'data:image/png;base64,' . trim($tienda->logo);
        }

        // 3. Extraer expedientes e información general cruzados con técnicos
        $expedientesRaw = DB::table('expedientetecnico as ex')
            ->leftJoin('tecnico as t', 'ex.fkTecnico', '=', 't.id')
            ->whereIn( DB::raw('SUBSTRING(ex.Orden, 1, 8)'), $ordenes)
            ->where('ex.fkTienda', $tiendaId)
            ->select([
                'ex.id',  DB::raw('SUBSTRING(ex.Orden, 1, 8) as Orden'), 'ex.virtual', 'ex.Tipo_orden', 'ex.Tipo_servicio',
                'ex.NOMBRECLIENTE', 'ex.DIRECCION', 'ex.FECHAINSTALACION', 'ex.OBS',
                'ex.firma_cliente', 'ex.SIGLASCENTRAL', 'ex.AREA',
                't.nombre as tecnico_nombre', 't.codigo as tecnico_codigo'
            ])
            ->get();

        if ($expedientesRaw->isEmpty()) {
            return back()->with('error', 'No se encontraron expedientes válidos.');
        }

        $expedientesIds = $expedientesRaw->pluck('id')->toArray();
        $nombreBucket = 'sistema-pv-imagenes-tienda';

        // 4. Extraer movimientos haciendo LEFT JOIN con arbolmaterial mediante fkTecnologiaarbol
        $todosMateriales = DB::table('movimientomateriales as mm')
            ->join('MaterialManoObra as mamo', 'mm.SKU', '=', 'mamo.SKU')
            ->leftJoin('arbolmaterial as abmamo', 'mm.fkTecnologiaarbol', '=', 'abmamo.id')
            ->whereIn('mm.fkExpediente', $expedientesIds)
            ->select([
                'mm.fkExpediente', 'mm.SKU', 'mm.cantidad', 'mm.serie', 
                'mamo.Descripcion', 'mamo.TIPO', 'mamo.CATEGORIA', 'mamo.unidadmedida',
                'abmamo.nombre as TecnologiaCatalogo',
                DB::raw("CAST(mamo.CATEGORIACOBRO AS DECIMAL(10,2)) as precio_unitario")
            ])
            ->get();

        // 5. Agrupar la información por cada Tecnología ÚNICA obtenida del Árbol de Materiales
        $tecnologiasAgrupadas = [];
        $materialesPorTecnologia = $todosMateriales->groupBy(function($item) {
            return empty($item->TecnologiaCatalogo) ? 'OTRAS_TECNOLOGIAS' : $item->TecnologiaCatalogo;
        });

        foreach ($materialesPorTecnologia as $nombreTecnologia => $materialesTec) {
            // Obtener qué IDs de expedientes tienen movimientos asignados a ESTA tecnología
            $idsDeEstaTecnologia = $materialesTec->pluck('fkExpediente')->unique()->toArray();
            $listaExpedientes = $expedientesRaw->whereIn('id', $idsDeEstaTecnologia);

            if ($listaExpedientes->isEmpty()) {
                continue;
            }

            // Separar insumos físicos de Mano de Obra
            $materialesFisicosTec = $materialesTec->where('CATEGORIA', '!=', 'MANO DE OBRA');
            $manoObraTec = $materialesTec->where('CATEGORIA', '==', 'MANO DE OBRA');

            // Procesar Cuadro Financiero de Mano de Obra para ESTA tecnología
            $resumenMO = [];
            $totalMO = 0;
            foreach ($manoObraTec->groupBy('Descripcion') as $desc => $itemsMO) {
                $cantTotal = $itemsMO->sum('cantidad');
                $precio = $itemsMO->first()->precio_unitario ?? 0;
                $subtotal = $cantTotal * $precio;
                $totalMO += $subtotal;

                $resumenMO[] = [
                    'descripcion' => $desc,
                    'unidad' => empty($itemsMO->first()->unidadmedida) ? 'UNIDAD' : $itemsMO->first()->unidadmedida,
                    'cantidad' => $cantTotal,
                    'precio' => $precio,
                    'total' => $subtotal
                ];
            }

            $iva = $totalMO * 0.12;
            $totalConIva = $totalMO + $iva;

            // Consolidador global de materiales físicos de esta tecnología
            $materialesGlobales = [];
            foreach ($materialesFisicosTec->groupBy('SKU') as $sku => $itemsMat) {
                $materialesGlobales[] = [
                    'sku' => $sku,
                    'descripcion' => $itemsMat->first()->Descripcion,
                    'cantidad' => $itemsMat->sum('cantidad')
                ];
            }

            // Procesar los expedientes e inyectar firmas digitales de GCS
            $expedientesProcesados = [];
            foreach ($listaExpedientes as $exp) {
                $firmaBase64 = null;
                if (!empty($exp->firma_cliente)) {
                    $urlFirma = $exp->firma_cliente;
                    $pathBucketFirma = $urlFirma;

                    if (str_contains($urlFirma, $nombreBucket)) {
                        $posBucket = strpos($urlFirma, $nombreBucket);
                        $pathBucketFirma = substr($urlFirma, $posBucket + strlen($nombreBucket));
                        $pathBucketFirma = ltrim($pathBucketFirma, '/');
                    } else {
                        $pathBucketFirma = ltrim(parse_url($urlFirma, PHP_URL_PATH), '/');
                    }

                    if (Storage::disk('gcs_images')->exists($pathBucketFirma)) {
                        $binaryFirma = Storage::disk('gcs_images')->get($pathBucketFirma);
                        $type = pathinfo($pathBucketFirma, PATHINFO_EXTENSION);
                        $type = empty($type) ? 'png' : $type;
                        $firmaBase64 = 'data:image/' . $type . ';base64,' . base64_encode($binaryFirma);
                    }
                }

                $expedientesProcesados[] = [
                    'id' => $exp->id,
                    'Orden' => $exp->Orden,
                    'virtual' => $exp->virtual,
                    'Tipo_orden' => $exp->Tipo_orden,
                    'Tipo_servicio' => $exp->Tipo_servicio,
                    'NOMBRECLIENTE' => $exp->NOMBRECLIENTE,
                    'DIRECCION' => $exp->DIRECCION,
                    'FECHAINSTALACION' => $exp->FECHAINSTALACION ? Carbon::parse($exp->FECHAINSTALACION)->format('d/m/Y H:i') : 'N/A',
                    'tecnico_nombre' => $exp->tecnico_nombre,
                    'tecnico_codigo' => $exp->tecnico_codigo,
                    'firma_base64' => $firmaBase64,
                    'materiales' => $materialesFisicosTec->where('fkExpediente', $exp->id)
                ];
            }

            $tecnologiasAgrupadas[$nombreTecnologia] = [
                'nombre' => $nombreTecnologia,
                'resumenManoObra' => $resumenMO,
                'totalManoObra' => $totalMO,
                'iva' => $iva,
                'totalConIva' => $totalConIva,
                'materialesGlobales' => $materialesGlobales,
                'expedientes' => $expedientesProcesados
            ];
        }

        // 6. Configurar y compilar los datos estructurados en DomPDF
        $dataReporte = [
            'fecha_reporte' => Carbon::now()->format('d/m/Y'),
            'periodo_mes' => 'DEL 01 AL 31 DE MAYO del 2026',
            'logo_tienda' => $logoBase64Completo,
            'nombre_tienda' => $tienda->Nombre ?? 'Distribuidor Autorizado',
            'tecnologias' => $tecnologiasAgrupadas
        ];

        $pdf = Pdf::loadView('reportes.expediente_completo_pdf', $dataReporte);
        $pdf->setPaper('letter', 'portrait'); 

        return $pdf->download('Expediente_Masivo_Tecnologias_' . date('Ymd_His') . '.pdf');
    }

public function index(Request $request)
{
    // Obtener el ID de la tienda desde la sesión con un valor por defecto seguro (0)
    $tiendaId = session('user_fkTienda', 0);

    // 1. Iniciar la consulta base aplicando el filtro obligatorio de la tienda del usuario
    $query = Pagotecnico::with('tienda')->where('fkTienda', $tiendaId);
    
    $orden = $request->input('Status');

    // 2. Aplicar Filtro por Orden/Expediente si se proporciona y no está vacío
    if ($request->has('orden') && $request->input('orden') !== null && $request->input('orden') !== '') {
        $query->where('Orden', 'LIKE', '%' . trim($request->input('orden')) . '%');
    }

    // 3. Aplicar Filtro por Técnico (ID o Código)
    if ($request->has('tecnico_id') && $request->input('tecnico_id') !== null && $request->input('tecnico_id') !== '') {
        $query->where('fkTecnico', $request->input('tecnico_id'));
    }

    // 4. Filtro por Estatus de Pago (Validación estricta de presencia)
    if ($request->has('Status') && $request->input('Status') !== null && $request->input('Status') !== '') {
        $query->where('Status', $request->input('Status'));
    }

    // 5. Aplicar Filtro por Rango de Fechas
    if ($request->has('fecha_inicio') && $request->input('fecha_inicio') !== null && $request->input('fecha_inicio') !== '') {
        $query->whereDate('updated_at', '>=', $request->input('fecha_inicio'));
    }
    if ($request->has('fecha_fin') && $request->input('fecha_fin') !== null && $request->input('fecha_fin') !== '') {
        $query->whereDate('updated_at', '<=', $request->input('fecha_fin'));
    }

    // 6. Ordenar por ID descendente y ejecutar la consulta filtrada por tienda
    $pagostecnico = $query->orderBy('id', 'desc')->get();

    // 7. LOGICA DE BALANCES ALGEBRAICOS (Suma 'H' y Resta 'D')
    $calcularBalance = function ($coleccion) {
        return $coleccion->reduce(function ($carry, $pago) {
            $monto = floatval($pago->COSTOPAGO);
            return $pago->Naturaleza === 'D' ? $carry - $monto : $carry + $monto;
        }, 0);
    };

    // Balance General (Todo lo que arrojó el filtro actual de la tienda)
    $totalBalance = $calcularBalance($pagostecnico);

    // Balances específicos filtrados desde la colección en memoria
    $balanceC = $calcularBalance($pagostecnico->where('Status', 'C'));
    $balanceS = $calcularBalance($pagostecnico->where('Status', 'S'));
    $balanceB = $calcularBalance($pagostecnico->where('Status', 'B'));

    // Obtener lista de técnicos filtrados para la tienda actual
    $tecnicos = DB::table('tecnico')
        ->select('id', 'nombre')
        ->where('fkTienda', $tiendaId)
        ->orderBy('nombre', 'asc')
        ->get();
  
    // Cargar liquidaciones generadas y comprobantes contables disponibles para el módulo de pago
    $liquidaciones = DB::table('liquidacion_tecnicos as lt')
        ->join('tecnico as t', 't.id', '=', 'lt.fkTecnico')
        ->leftJoin('users as u', 'u.id', '=', 't.fkuser')
        ->leftJoin('Folio as f', 'f.idFolio', '=', 'lt.fkFolio')
        ->where('lt.fkTienda', $tiendaId)
        ->select(
            'lt.*',
            't.nombre as tecnico_nombre',
            't.codigo as tecnico_codigo',
            'u.logo as foto_user',
            'f.cabecera as folio_cabecera'
        )
        ->orderBy('lt.id', 'desc')
        ->get();

    // Comprobantes de Pago a Técnicos (ClaveVista = 'PT' o tipo_comprobante relacionado)
    $comprobantes = DB::table('comprobantes')
        ->where('fkTienda', $tiendaId)
        ->where('estado', 1)
        ->where(function ($q) {
            $q->where('ClaveVista', 'PT')
              ->orWhere('tipo_comprobante', 'LIKE', '%Técnico%')
              ->orWhere('tipo_comprobante', 'LIKE', '%Tecnico%');
        })
        ->get();

    // Si aún no hay con ClaveVista PT, cargamos todos los activos de la tienda
    if ($comprobantes->isEmpty()) {
        $comprobantes = DB::table('comprobantes')
            ->where('fkTienda', $tiendaId)
            ->where('estado', 1)
            ->get();
    }

    $cuentasContables = DB::table('cuentas_contables')
        ->where('fkTienda', $tiendaId)
        ->orderBy('id')
        ->get();

    $turnoActivo = DB::table('ArqueoCaja')
        ->where('fkTienda', $tiendaId)
        ->where('Estatus', 'A')
        ->orderBy('idArqueoCaja', 'desc')
        ->first();

    return view('pagotecnicos.index', compact(
        'pagostecnico', 
        'totalBalance', 
        'balanceC', 
        'balanceS', 
        'balanceB', 
        'tecnicos',
        'liquidaciones',
        'comprobantes',
        'cuentasContables',
        'turnoActivo'
    ));
}

private function obtenerDatosPorTecnologia(array $ordenes, int $tiendaId)
{
    // 1. Obtener expedientes base vinculando los primeros 8 caracteres de la Orden
    $expedientesRaw = DB::table('expedientetecnico as ex')
        ->leftJoin('tecnico as t', 'ex.fkTecnico', '=', 't.id')
        ->whereIn(DB::raw('SUBSTRING(ex.Orden, 1, 8)'), $ordenes)
        ->where('ex.fkTienda', $tiendaId)
        ->select([
            'ex.id', DB::raw('SUBSTRING(ex.Orden, 1, 8) as Orden'), 'ex.Orden as OrdenCompleta',
            'ex.virtual', 'ex.Tipo_orden', 'ex.Tipo_servicio', 'ex.NOMBRECLIENTE',
            'ex.DIRECCION', 'ex.FECHAINSTALACION', 'ex.OBS', 'ex.firma_cliente',
            'ex.SIGLASCENTRAL', 'ex.AREA', 'ex.fkTecnico',
            't.nombre as tecnico_nombre', 't.codigo as tecnico_codigo'
        ])
        ->get();

    if ($expedientesRaw->isEmpty()) {
        return collect();
    }

    $expedientesIds = $expedientesRaw->pluck('id')->toArray();
    $mapaExpedienteOrden = $expedientesRaw->pluck('Orden', 'id')->toArray(); // [id => Orden8]

    // 2. Cargar todo el árbol de categorías de la tienda para resolver nodos raíz en memoria
    $arbolCategorias = DB::table('treematerialescategoria')
        ->where('fkTienda', $tiendaId)
        ->get()
        ->keyBy('id');

    // Función auxiliar para subir hasta el nodo raíz (padre_id null o 0)
    $obtenerNodoRaiz = function ($nodoId) use ($arbolCategorias) {
        $actual = $arbolCategorias->get($nodoId);
        $visitados = [];
        while ($actual && !empty($actual->padre_id) && $actual->padre_id > 0) {
            if (in_array($actual->id, $visitados)) break; // Evitar ciclos infinitos
            $visitados[] = $actual->id;
            $padre = $arbolCategorias->get($actual->padre_id);
            if (!$padre) break;
            $actual = $padre;
        }
        return $actual; // Retorna el objeto nodo raíz (id, nombre)
    };

    // Mapa rápido de SKU -> Nodo Raíz en treematerialescategoria
    $mapaSkuRaizArbol = [];
    foreach ($arbolCategorias as $nodo) {
        if (!empty($nodo->SKU)) {
            $skuKey = trim($nodo->SKU);
            if (!isset($mapaSkuRaizArbol[$skuKey])) {
                $mapaSkuRaizArbol[$skuKey] = $obtenerNodoRaiz($nodo->id);
            }
        }
    }

    // 3. MATERIALES: Desde movimientomateriales donde TIPO != 'MO'
    $materialesRaw = DB::table('movimientomateriales as mm')
        ->leftJoin('MaterialManoObra as mamo', 'mm.SKU', '=', 'mamo.SKU')
        ->leftJoin('treematerialescategoria as tmc', 'mm.fkTecnologiaarbol', '=', 'tmc.id')
        ->whereIn('mm.fkExpediente', $expedientesIds)
        ->where('mm.fkTienda', $tiendaId)
        ->where(function ($q) {
            $q->whereNull('mm.TIPO')
              ->orWhere(DB::raw("UPPER(TRIM(mm.TIPO))"), '!=', 'MO');
        })
        ->select([
            'mm.fkExpediente', 'mm.SKU', 'mm.cantidad', 'mm.COSTO', 'mm.serie',
            'mm.fkTecnologiaarbol', 'tmc.nombre as tecnologia_nombre',
            'mamo.Descripcion', 'mamo.unidadmedida'
        ])
        ->get();

    // 4. MANO DE OBRA: Desde pagotecnico + 3 Prioridades
    $pagosRaw = DB::table('pagotecnico')
        ->whereIn(DB::raw('SUBSTRING(Orden, 1, 8)'), $ordenes)
        ->where('fkTienda', $tiendaId)
        ->get();

    $skusPagos = $pagosRaw->pluck('SKU')->filter()->unique()->toArray();

    // Prioridad 1: Movimientos actuales de estos expedientes (para hacer match por expediente y SKU)
    $movimientosActuales = DB::table('movimientomateriales')
        ->whereIn('fkExpediente', $expedientesIds)
        ->where('fkTienda', $tiendaId)
        ->whereNotNull('fkTecnologiaarbol')
        ->select('fkExpediente', 'SKU', 'fkTecnologiaarbol')
        ->get();

    // Indexar match exacto: "Orden8|SKU" => fkTecnologiaarbol
    $mapaMatchExacto = [];
    foreach ($movimientosActuales as $mov) {
        $ord8 = $mapaExpedienteOrden[$mov->fkExpediente] ?? '';
        if ($ord8 !== '') {
            $llave = $ord8 . '|' . trim($mov->SKU);
            $mapaMatchExacto[$llave] = $mov->fkTecnologiaarbol;
        }
    }

    // Prioridad 2: Histórico más reciente por SKU en movimientomateriales
    $mapaHistoricoReciente = [];
    if (!empty($skusPagos)) {
        $historicos = DB::table('movimientomateriales')
            ->where('fkTienda', $tiendaId)
            ->whereIn('SKU', $skusPagos)
            ->whereNotNull('fkTecnologiaarbol')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->select('SKU', 'fkTecnologiaarbol')
            ->get();

        foreach ($historicos as $hist) {
            $skuKey = trim($hist->SKU);
            if (!isset($mapaHistoricoReciente[$skuKey])) {
                $mapaHistoricoReciente[$skuKey] = $hist->fkTecnologiaarbol;
            }
        }
    }

    // 5. Estructurar resultados agrupados por Tecnología
    $grupos = [];

    $inicializarTecnologia = function ($tecId, $tecNombre) use (&$grupos) {
        $clave = empty($tecNombre) ? 'SIN_TECNOLOGIA' : strtoupper(trim($tecNombre));
        if (!isset($grupos[$clave])) {
            $grupos[$clave] = [
                'id' => $tecId,
                'nombre' => $clave,
                'mano_obra' => collect(),
                'materiales' => collect(),
                'expedientes_ids' => []
            ];
        }
        return $clave;
    };

    // Procesar Materiales
    foreach ($materialesRaw as $mat) {
        $tecNombre = $mat->tecnologia_nombre;
        if (empty($tecNombre) && !empty($mat->fkTecnologiaarbol) && $arbolCategorias->has($mat->fkTecnologiaarbol)) {
            $tecNombre = $arbolCategorias->get($mat->fkTecnologiaarbol)->nombre;
        }
        $clave = $inicializarTecnologia($mat->fkTecnologiaarbol, $tecNombre);
        $ordenStr = $mapaExpedienteOrden[$mat->fkExpediente] ?? '';

        $grupos[$clave]['materiales']->push((object)[
            'orden'       => $ordenStr,
            'expediente_id' => $mat->fkExpediente,
            'sku'         => $mat->SKU,
            'descripcion' => $mat->Descripcion ?? 'Material sin descripción',
            'unidad'      => $mat->unidadmedida ?? 'UNIDAD',
            'serie'       => $mat->serie,
            'cantidad'    => floatval($mat->cantidad),
            'costo'       => floatval($mat->COSTO),
            'subtotal'    => floatval($mat->cantidad) * floatval($mat->COSTO),
        ]);
        $grupos[$clave]['expedientes_ids'][] = $mat->fkExpediente;
    }

    // Procesar Mano de Obra con las 3 prioridades
    foreach ($pagosRaw as $pago) {
        $ord8 = substr(trim($pago->Orden), 0, 8);
        $skuKey = trim($pago->SKU);
        $llaveMatch = $ord8 . '|' . $skuKey;

        $tecIdFinal = null;
        $tecNombreFinal = null;

        // PRIORIDAD 1: Match entre pagotecnico y movimientomateriales
        if (isset($mapaMatchExacto[$llaveMatch])) {
            $tecIdFinal = $mapaMatchExacto[$llaveMatch];
            $tecNombreFinal = $arbolCategorias->get($tecIdFinal)->nombre ?? null;
        }
        // PRIORIDAD 2: Histórico más reciente en movimientomateriales por SKU
        elseif (isset($mapaHistoricoReciente[$skuKey])) {
            $tecIdFinal = $mapaHistoricoReciente[$skuKey];
            $tecNombreFinal = $arbolCategorias->get($tecIdFinal)->nombre ?? null;
        }
        // PRIORIDAD 3: Nodo raíz en treematerialescategoria por SKU
        elseif (isset($mapaSkuRaizArbol[$skuKey])) {
            $nodoRaiz = $mapaSkuRaizArbol[$skuKey];
            $tecIdFinal = $nodoRaiz->id;
            $tecNombreFinal = $nodoRaiz->nombre;
        }

        $clave = $inicializarTecnologia($tecIdFinal, $tecNombreFinal);
        $expObj = $expedientesRaw->firstWhere('Orden', $ord8);

        $grupos[$clave]['mano_obra']->push((object)[
            'orden'         => $ord8,
            'expediente_id' => $expObj->id ?? null,
            'sku'           => $pago->SKU,
            'descripcion'   => $pago->Descripcion,
            'unidad'        => 'UNIDAD',
            'cantidad'      => floatval($pago->Cantidad),
            'costo'         => floatval($pago->COSTOPAGO),
            'subtotal'      => floatval($pago->Cantidad) * floatval($pago->COSTOPAGO),
        ]);

        if ($expObj) {
            $grupos[$clave]['expedientes_ids'][] = $expObj->id;
        }
    }

    // Adjuntar los objetos completos de expedientes únicos a cada tecnología
    foreach ($grupos as $clave => &$grupo) {
        $idsUnicos = array_unique($grupo['expedientes_ids']);
        $grupo['expedientes'] = $expedientesRaw->whereIn('id', $idsUnicos)->values();
    }

    return collect($grupos);
}


public function movimiento(Request $request)
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    try {
        DB::beginTransaction();

        // Registrar el movimiento en la tabla 'movimientomateriales'
        DB::table('movimientomateriales')->insert([
            'fkTienda' => session('user_fkTienda'),
             'fkTecnico' => $request->fkTecnico,
             'Orden' => $request->Orden,
             'SKU' => $request->SKU,
             'Descripcion' => $request->Descripcion,
             'OBS' => $request->OBS,
             'clase_movimiento' => '311', // Código estándar para traslados
             'tipo_movimiento' => 'TRASLADO',
             'origen_uso' => 'traslado_entre_bodegas',
             'cantidad' => $request->cantidad,
             'fecha_contabilizacion' => now(),
             'created_at' => now(),
             'updated_at' => now(),
            // Agrega aquí los campos de 'centro' o 'almacen' según tus modelos de Centros
        ]);

        // Registrar el pago técnico en la tabla 'pagotecnico'
        DB::table('pagotecnico')->insert([
            'fkTienda' => session('user_fkTienda'),
            'fkTecnico' => $request->fkTecnico,
            'Orden' => $request->Orden,
            'SKU' => $request->SKU,
            'Descripcion' => $request->Descripcion,
            'OBS' => $request->OBS,
            'Naturaleza' => $request->Naturaleza,
            'COSTOPAGO' => $request->COSTOPAGO,
            'Status' => $request->Status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::commit();
        return redirect()->back()->with('success', 'Movimiento registrado exitosamente.');
    } catch (\Exception $e) {
        DB::rollback();
        return redirect()->back()->with('error', 'Error al registrar el movimiento.');
    }
}
public function generarMemoriaFotografica(Request $request)
{
    if (!$request->hasFile('excel_ordenes')) {
        return back()->with('error', 'No se recibió ningún archivo de órdenes.');
    }

    $file = $request->file('excel_ordenes');
    $path = $file->getRealPath();
    $ordenesRaw = [];
    
    try {
        $spreadsheetLoad = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $worksheetLoad = $spreadsheetLoad->getActiveSheet();
        $highestRow = $worksheetLoad->getHighestRow();

        for ($row = 2; $row <= $highestRow; $row++) {
            $valorCelda = $worksheetLoad->getCell('A' . $row)->getCalculatedValue();
            $valorCelda = trim(preg_replace('/[\s\x{00a0}]+/u', ' ', $valorCelda));
            if ($valorCelda !== '' && !is_null($valorCelda)) {
                $ordenesRaw[] = (string)$valorCelda;
            }
        }
    } catch (\Exception $e) {
        return back()->with('error', 'Error al leer el archivo de órdenes: ' . $e->getMessage());
    }

    $ordenes = array_values(array_unique($ordenesRaw));
    if (empty($ordenes)) {
        return back()->with('error', 'El archivo no contiene órdenes legibles.');
    }

    // Palabras reservadas solicitadas
    $palabrasClave = ['antena', 'conectividad', 'mastil', 'switch', 'poste antes', 'poste despues', 'anillo postes'];

    // Consultar el universo fotográfico cruzando con el árbol de tecnología
    $fotografiasUniverso = DB::table('expedientefotograficotecnico as ef')
        ->leftJoin('arbolmanoobra as am', 'ef.fkTecnologia', '=', 'am.id')
        ->whereIn('ef.Orden', $ordenes)
        ->select(['ef.*', 'am.nombre as nombre_tecnologia'])
        ->get();

    if ($fotografiasUniverso->isEmpty()) {
        return back()->with('error', 'No se encontraron evidencias fotográficas para las órdenes suministradas.');
    }

    $fotosPorTecnologia = $fotografiasUniverso->groupBy('nombre_tecnologia');

    $zipFileName = 'Memorias_Fotograficas_' . date('Ymd_His') . '.zip';
    $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipFileName;
    $zip = new ZipArchive;
    $imagenesTemporalesABorrar = [];

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return back()->with('error', 'No se pudo inicializar el empaquetador ZIP.');
    }
        $nombreBucket = 'sistema-pv-imagenes-tienda';

    foreach ($fotosPorTecnologia as $tecnologiaNombre => $fotosTecnologia) {
        
        $techClean = empty($tecnologiaNombre) ? 'OTRAS_TECNOLOGIAS' : str_replace(['/', '\\', '?', '*', ':', '[', ']'], '_', $tecnologiaNombre);
        $spreadsheet = new Spreadsheet();
        $sheetIndex = 0;

        foreach ($palabrasClave as $palabra) {
            
            // Filtrar las fotos por coincidencia con la palabra clave
            $fotosFiltradas = $fotosTecnologia->filter(function ($f) use ($palabra) {
                return str_contains(strtolower($f->fotografia), strtolower($palabra));
            });

            if ($fotosFiltradas->isEmpty()) {
                continue;
            }

            if ($sheetIndex === 0) {
                $sheet = $spreadsheet->getActiveSheet();
            } else {
                $sheet = $spreadsheet->createSheet();
            }

            $tituloPestana = substr(ucwords($palabra) . ' ' . strtoupper($techClean), 0, 31);
            $sheet->setTitle($tituloPestana);

            // --- DISEÑO DE ENCABEZADOS SUPERIORES ---
            $sheet->mergeCells('B2:I2');
            $sheet->setCellValue('B2', 'MEMORIA FOTOGRAFICA');
            $sheet->getStyle('B2')->getFont()->setBold(true)->setSize(14);
            $sheet->getStyle('B2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->mergeCells('B3:I3');
            $sheet->setCellValue('B3', strtoupper($palabra) . ' - SERVICIOS ' . strtoupper($techClean));
            $sheet->getStyle('B3')->getFont()->setBold(true)->setSize(11);
            $sheet->getStyle('B3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->setCellValue('B5', 'DATOS DE LA OBRA:');
            $sheet->getStyle('B5')->getFont()->setBold(true)->setSize(10);
            $sheet->getStyle('B5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('000000');
            $sheet->getStyle('B5')->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE));

            $sheet->setCellValue('B6', 'DIVISION:');      $sheet->setCellValue('C6', strtoupper($techClean));
            $sheet->setCellValue('B7', 'NOMBRE DEL COORDINADOR:'); $sheet->setCellValue('C7', 'Carlos Oliva');
            $sheet->setCellValue('B8', 'NOMBRE DEL CONTRATISTA:'); $sheet->setCellValue('C8', 'SIC');
            
            $sheet->setCellValue('E6', 'AREA:');          $sheet->setCellValue('F6', 'OCCIDENTE');
            $sheet->setCellValue('E7', 'FECHA INICIO:');   $sheet->setCellValue('F7', '01/05/2026');
            $sheet->setCellValue('E8', 'FECHA TERMINACION:'); $sheet->setCellValue('F8', '31/05/2026');
            
            $sheet->getStyle('B6:B8')->getFont()->setBold(true);
            $sheet->getStyle('E6:E8')->getFont()->setBold(true);
            $sheet->getStyle('B6:I8')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
            // --- DISTRIBUCIÓN DE IMÁGENES EN 3 COLUMNAS ---
            $columnaLetras = ['B', 'E', 'H']; 
            $fotoIndex = 0;
            $filaBaseFotos = 11; 

            foreach ($fotosFiltradas as $fotoItem) {
                
                $subColIndex = $fotoIndex % 3;
                $lineaMultiplo = floor($fotoIndex / 3);
                
                $filaImagenInicio = $filaBaseFotos + ($lineaMultiplo * 16);
                $filaImagenFin    = $filaImagenInicio + 11;
                $filaOrdenTexto   = $filaImagenFin + 1;

                $colLetra = $columnaLetras[$subColIndex];
                $colSiguiente = $subColIndex == 0 ? 'C' : ($subColIndex == 1 ? 'F' : 'S');

                $urlCompleta = $fotoItem->fotografia;
                $pathBucket = $urlCompleta;

                if (str_contains($urlCompleta, $nombreBucket)) {
                    $posicionBucket = strpos($urlCompleta, $nombreBucket);
                    $pathBucket = substr($urlCompleta, $posicionBucket + strlen($nombreBucket));
                    $pathBucket = ltrim($pathBucket, '/');
                } else {
                    $pathBucket = ltrim(parse_url($urlCompleta, PHP_URL_PATH), '/');
                }

                if (Storage::disk('gcs_images')->exists($pathBucket)) {
                    
                    $imageBinary = Storage::disk('gcs_images')->get($pathBucket);
                    $tempImageName = 'temp_img_' . uniqid() . '.jpg';
                    $tempImagePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $tempImageName;
                    
                    file_put_contents($tempImagePath, $imageBinary);

                    $drawing = new Drawing();
                    $drawing->setName('Evidencia_' . $fotoItem->Orden);
                    $drawing->setPath($tempImagePath);
                    $drawing->setHeight(190); // Alto fijo para mantener el recuadro simétrico
                    $drawing->setCoordinates($colLetra . $filaImagenInicio);
                    $drawing->setOffsetX(10);
                    $drawing->setOffsetY(5);
                    $drawing->setWorksheet($sheet);

                    $imagenesTemporalesABorrar[] = $tempImagePath;
                }

                // Dibujar marco e información de la Orden técnica
                $sheet->getStyle("{$colLetra}{$filaImagenInicio}:{$colSiguiente}{$filaImagenFin}")
                      ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                $sheet->setCellValue($colLetra . $filaOrdenTexto, 'ORDEN');
                $sheet->getStyle($colLetra . $filaOrdenTexto)->getFont()->setBold(true);
                
                $sheet->setCellValue($colSiguiente . $filaOrdenTexto, $fotoItem->Orden);
                $sheet->getStyle($colSiguiente . $filaOrdenTexto)->getFont()->setName('Courier New');
                $sheet->getStyle("{$colLetra}{$filaOrdenTexto}:{$colSiguiente}{$filaOrdenTexto}")
                      ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                $fotoIndex++;
            }

            // Ancho simétrico de columnas
            $sheet->getColumnDimension('B')->setWidth(16); $sheet->getColumnDimension('C')->setWidth(16);
            $sheet->getColumnDimension('E')->setWidth(16); $sheet->getColumnDimension('F')->setWidth(16);
            $sheet->getColumnDimension('H')->setWidth(16); $sheet->getColumnDimension('S')->setWidth(16);
            
            $sheetIndex++;
        }

        // Si el libro acumuló evidencias válidas, se integra a la raíz del ZIP
        if ($sheetIndex > 0) {
            $writer = new Xlsx($spreadsheet);
            $excelPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'Memoria_Fotografica_' . $techClean . '.xlsx';
            $writer->save($excelPath);
            $zip->addFile($excelPath, 'Memoria_Fotografica_' . $techClean . '.xlsx');
        }
    }
    $zip->close();

    // Eliminar del almacenamiento local los archivos temporales utilizados para dibujar en las celdas
    if (!empty($imagenesTemporalesABorrar)) {
        foreach ($imagenesTemporalesABorrar as $p) {
            if (file_exists($p)) { 
                @unlink($p); 
            }
        }
    }

    if (!file_exists($zipPath) || filesize($zipPath) <= 22) {
        @unlink($zipPath);
        return back()->with('error', 'No se generaron memorias fotográficas. Ninguna imagen cumplió las condiciones.');
    }

    // Iniciar transmisión del ZIP y destruirlo tras completarse la descarga
    return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
}


public function exportarFotosZip(Request $request)
{
    // 1. Recoger los filtros desde el Request
    $fkTienda    = session('user_fkTienda') ?? 0;
    $orden       = $request->input('orden');
    $tecnicoId   = $request->input('tecnico_id');
    $fechaInicio = $request->input('fecha_inicio');
    $fechaFin    = $request->input('fecha_fin');

    // 2. Filtrar los expedientes en la base de datos
    $queryExpedientes = Expedientetecnico::query();

    if ($fkTienda) {
        $queryExpedientes->where('fkTienda', $fkTienda);
    }
    if (!empty($orden)) {
        $queryExpedientes->where('Orden', 'LIKE', '%' . trim($orden) . '%');
    }
    if (!empty($tecnicoId)) {
        $queryExpedientes->where('fkTecnico', $tecnicoId);
    }
    if (!empty($fechaInicio)) {
        $queryExpedientes->whereDate('FECHAINSTALACION', '>=', $fechaInicio);
    }
    if (!empty($fechaFin)) {
        $queryExpedientes->whereDate('FECHAINSTALACION', '<=', $fechaFin);
    }

    $ordenesFiltradas = $queryExpedientes->pluck('Orden')->toArray();

    if (empty($ordenesFiltradas)) {
        return back()->with('error', 'No se encontraron expedientes bajo los filtros seleccionados.');
    }

    // 3. Buscar las fotografías ligadas a esas órdenes
    $fotografias = Expedientefotograficotecnico::whereIn('Orden', $ordenesFiltradas)->get();

    if ($fotografias->isEmpty()) {
        return back()->with('error', 'Los expedientes filtrados no cuentan con evidencias fotográficas.');
    }

    // 4. Configurar el archivo ZIP en el directorio temporal del sistema operativo (XAMPP)
    $zipFileName = 'Evidencias_Bucket_' . date('Ymd_His') . '.zip';
    $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipFileName; 
    
    $zip = new ZipArchive;

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        foreach ($fotografias as $foto) {
            
            $urlCompleta = $foto->fotografia;
            $pathBucket = $urlCompleta;

            // =================================================================
            // LIMPIEZA ABSOLUTA DE RUTA PARA EL DISCO: gcs_images
            // =================================================================
            $nombreBucket = 'sistema-pv-imagenes-tienda';

            if (str_contains($urlCompleta, $nombreBucket)) {
                // Cortar la cadena justo después de que termine el nombre del bucket
                $posicionBucket = strpos($urlCompleta, $nombreBucket);
                $pathBucket = substr($urlCompleta, $posicionBucket + strlen($nombreBucket));
                $pathBucket = ltrim($pathBucket, '/'); // Remueve diagonales iniciales (ej: "/productos/123.jpg" -> "productos/123.jpg")
            } else {
                // Si ya es una ruta relativa, limpiamos protocolo y dominios usando parse_url
                $pathBucket = ltrim(parse_url($urlCompleta, PHP_URL_PATH), '/');
            }

            // =================================================================
            // EXTRACCIÓN CONECTADA DIRECTAMENTE A TU DISCO GOOGLE BUCKET
            // =================================================================
            // Laravel busca la ruta $pathBucket (ej: "productos/1779159067_62055.jpg") dentro del bucket asignado a gcs_images
            if (Storage::disk('gcs_images')->exists($pathBucket)) {
                
                // Descarga el binario del servidor de Google al servidor local de XAMPP de forma interna
                $imageContent = Storage::disk('gcs_images')->get($pathBucket);
                
                // Obtener el nombre del archivo con su extensión original
                $nombreArchivoOriginal = pathinfo($pathBucket, PATHINFO_BASENAME);
                
                // Clasificar el ZIP creando una subcarpeta interna por cada Número de Orden Técnica
                $nombreArchivoInterno = "Orden_{$foto->Orden}/" . $nombreArchivoOriginal;
                
                $zip->addFromString($nombreArchivoInterno, $imageContent);
            }
        }
        $zip->close();
    } else {
        return back()->with('error', 'No se pudo inicializar el motor de compresión ZIP en el servidor.');
    }

    // 5. Validación final del peso y existencia del ZIP armado
    if (!file_exists($zipPath) || filesize($zipPath) <= 22) { 
        @unlink($zipPath);
        return back()->with('error', 'El archivo comprimido se generó vacío. Comprueba que las columnas apunten a los archivos existentes en tu disco gcs_images.');
    }

    // Iniciar transferencia masiva al navegador y purgar el archivo de XAMPP automáticamente
    return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
}


public function descargarFormatoPago(Request $request)
{
    // 🚀 RECUPERAR DE SESIÓN: Obtenemos la tienda activa del usuario para la fila de ejemplo
    $tiendaId = session('user_fkTienda', 5); // 5 por defecto si no hay sesión activa

    // 🔍 DETECTOR DINÁMICO DE DELIMITADOR DE SALIDA (Evita datos amontonados en Windows)
    $lang = $request->server('HTTP_ACCEPT_LANGUAGE');
    $delimitadorSalida = (strpos($lang, 'es') !== false) ? ";" : ",";

    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8",
        "Content-Disposition" => "attachment; filename=Formato_Desglose_Pagos_Tecnicos.csv",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    $columnas = [
        'Orden', 'SKU', 'Descripcion', 'OBS', 'Cantidad',
        'COSTOPAGO', 'Status', 'Naturaleza', 'fkTecnico', 'fkTienda'
    ];

    $callback = function () use ($columnas, $delimitadorSalida, $tiendaId) {
        $file = fopen('php://output', 'w');
        
        // Añadir el BOM UTF-8 para que Excel reconozca los acentos y eñes correctamente en Windows
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // === CONFIGURACIÓN DINÁMICA DE SEPARADORES ===
        // Usamos el delimitador adaptado a la PC del usuario (, o ;)
        fputcsv($file, $columnas, $delimitadorSalida, '"'); 

        // Escribimos la fila de ejemplo con datos limpios y el delimitador correcto
        fputcsv($file, [
            'ORD-100254',
            'SKU-MO-001',
            'INSTALACION TRIPLE PLAY TV VOZ Y DATOS', 
            'Instalación Caja Adicional Servicio Técnico',            
            1,
            250.00,
            'C', 
            'H', 
            12,
            $tiendaId // 🚀 Dinámico: Muestra al usuario su número de tienda asignada actual
        ], $delimitadorSalida, '"'); 

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}


public function descargarFormatoModificacionPago()
{
    // Limpiar cualquier residuo en el búfer de salida para evitar que XAMPP rompa el CSV
    if (ob_get_level()) {
        ob_end_clean();
    }

    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8",
        "Content-Disposition" => "attachment; filename=Formato_Modificacion_Pagos_Tecnicos.csv",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    $columnas = [
        'id',
        'Orden',
        'SKU',
        'Descripcion',
        'OBS',
        'Cantidad',
        'COSTOPAGO',
        'Status',
        'Naturaleza',
        'fkTecnico'
    ];

    $callback = function () use ($columnas) {
        $file = fopen('php://output', 'w');
        
        // BOM UTF-8 para que Excel en Windows abra los acentos sin problemas
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
        
        fputcsv($file, $columnas);

        // Fila de ejemplo
        fputcsv($file, [
            '1548', 'ORD-100254', 'SKU-MO-001', 'INSTALACION TOMA DE LINEA RJ11', 
            'Actualizacion', '1.00', '275.50', 'C', 'H', '12'
        ]);

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}


public function descargarinventariopago()
{
    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8",
        "Content-Disposition" => "attachment; filename=Formato_Expediente_Pago_Tecnico.csv",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    // Columnas ordenadas de acuerdo a la estructura de tu tabla 'pagotecnico'
    $columnas = [
        'Orden',
        'SKU',
        'Descripcion',
        'OBS',
        'Cantidad',
        'COSTOPAGO',
        'fkTienda',
        'fkTecnico',
        'Naturaleza',
        'Status'
    ];

    $callback = function () use ($columnas) {
        $file = fopen('php://output', 'w');
        
        // Inyectar BOM UTF-8 para evitar errores de codificación en Excel
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
        
        fputcsv($file, $columnas); // encabezado

        $fkTienda = session('user_fkTienda') ?? 1;

        // Línea de ejemplo adaptada fielmente a los tipos de columnas de tu base de datos:
        fputcsv($file, [
            'ORD-23450285',                // Orden (varchar)
            '4013896',                     // SKU (varchar)
            'Mano de Obra Instalación',    // Descripcion (text)
            'Pago correspondiente a cajas adicionales', // OBS (text)
            1.00,                          // Cantidad (double)
            350.00,                        // COSTOPAGO (double)
            $fkTienda,                     // fkTienda (bigint)
            12,                            // fkTecnico (bigint)
            'D',                           // Naturaleza (char 1 - ej: D o H)
            'S'                            // Status (char 2)
        ]);

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}


public function exportarExcel(Request $request)
{
    set_time_limit(0);
    ini_set('memory_limit', '512M');

    try {
        $fkTienda    = session('user_fkTienda') ?? 0;
        $orden       = $request->input('orden');
        $tecnicoId   = $request->input('tecnico_id');
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');
        $status      = $request->input('Status');

        $query = Pagotecnico::query();

        if ($fkTienda) {
            $query->where('fkTienda', $fkTienda);
        }

        // 🚀 CORREGIDO: Cambiado 'Ordens' por 'Orden'
        if ($request->filled('orden')) {
            $query->where('Orden', 'LIKE', '%' . trim($orden) . '%');
        }
        
        if ($request->filled('Status')) {
            $query->where('Status', $status);
        }

        if ($request->filled('tecnico_id')) {
            $query->where('fkTecnico', $tecnicoId);
        }

        if ($request->filled('fecha_inicio')) {
            $inicioTimestamp = (strlen($fechaInicio) > 10) ? $fechaInicio : date('Y-m-d 00:00:00', strtotime($fechaInicio));
            $query->where('updated_at', '>=', $inicioTimestamp);
        }

        if ($request->filled('fecha_fin')) {
            $finTimestamp = (strlen($fechaFin) > 10) ? $fechaFin : date('Y-m-d 23:59:59', strtotime($fechaFin));
            $query->where('updated_at', '<=', $finTimestamp);
        }

        $file = fopen('php://temp', 'r+');
        if (!$file) {
            throw new Exception("No se pudo inicializar el búfer de memoria para generar el reporte.");
        }
        
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

        fputcsv($file, ['ID Pago', 'Orden / Expediente', 'SKU', 'Descripcion', 'Cantidad', 'Costo Pago ($)', 'Naturaleza', 'Estatus', 'ID Tienda', 'ID Técnico', 'Fecha Registro']);

        $totalBalance = 0;

        foreach ($query->cursor() as $row) {
            $monto = floatval($row->COSTOPAGO);
            $naturaleza = strtoupper(trim($row->Naturaleza));

            if ($naturaleza === 'D') {
                $totalBalance -= $monto;
            } elseif ($naturaleza === 'H') {
                $totalBalance += $monto;
            }

            fputcsv($file, [
                $row->id ?? '', 
                $row->Orden ?? '',
                $row->SKU ?? '',
                $row->Descripcion ?? '',
                $row->Cantidad ?? '',
                number_format($monto, 2, '.', ''),
                $naturaleza,
                $row->Status ?? '',
                $row->fkTienda ?? '',
                $row->fkTecnico ?? '',
                $row->created_at ? date('d-m-Y H:i:s', strtotime($row->created_at)) : ''
            ]);
        }

        fputcsv($file, []); 
        fputcsv($file, [
            'RESULTADO GENERAL BALANCEADO:', 
            '', '', '', '', 
            number_format($totalBalance, 2, '.', ''), 
            'Suma total (Abonos H menos Cargos D)', 
            '', '', ''
        ]);

        rewind($file);
        $csvContent = stream_get_contents($file);
        fclose($file);

        $fileName = 'Reporte_Desglose_Pagos_' . date('Y-m-d_H-i') . '.csv';
        
        return response($csvContent, 200, [
            "Content-Type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"$fileName\"",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ]);

    } catch (Exception $e) {
        dd([
            'Mensaje de Error' => $e->getMessage(),
            'Línea del Fallo'  => $e->getLine(),
            'Archivo del Código' => $e->getFile(),
            'Consulta SQL'     => isset($query) ? $query->toSql() : 'No definida'
        ]);
    }
}


public function importarPagosTecnico(Request $request)
{
    // Desactivar logs de consultas inmediatamente para proteger la memoria RAM
    DB::connection()->disableQueryLog(); 

    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $fkTienda = session('user_fkTienda') ?? 0;
    
    // Configuraciones de alto rendimiento para procesamiento masivo
    set_time_limit(0); 
    ini_set('memory_limit', '512M');

    $request->validate([
        'archivo' => 'required|file|mimes:csv,txt,xlsx',
    ]);

    $path = $request->file('archivo')->getRealPath();
    $file = fopen($path, 'r');
    
    // 1. DETECCIÓN AUTOMÁTICA MEJORADA (Soporta Tabuladores, Comas y Puntos y comas)
    $primeraLinea = fgets($file);
    
    // Si contiene un tabulador, asignamos "\t". Si contiene ';', asignamos ';'. De lo contrario ','
    if (strpos($primeraLinea, "\t") !== false) {
        $delimitador = "\t";
    } elseif (strpos($primeraLinea, ';') !== false) {
        $delimitador = ';';
    } else {
        $delimitador = ',';
    }
    
    $enclosure = '"';
    
    // Volver al inicio del archivo para procesar formalmente
    rewind($file);

    // 2. LEER EL ENCABEZADO CON EL DELIMITADOR DETECTADO
    $encabezadoRaw = fgetcsv($file, 0, $delimitador, $enclosure);
    
    // Limpiar el posible carácter invisible BOM UTF-8 del inicio si existe
    if ($encabezadoRaw && isset($encabezadoRaw[0]) && str_contains($encabezadoRaw[0], chr(0xEF).chr(0xBB).chr(0xBF))) {
        $encabezadoRaw[0] = str_replace(chr(0xEF).chr(0xBB).chr(0xBF), '', $encabezadoRaw[0]);
    }
    
    // Sanitizar nombres de columnas (Quitar espacios, comillas accidentales y normalizar a UTF-8)
    $encabezado = array_map(function($col) {
        $colClean = trim(str_replace(['"', "'"], '', $col));
        return mb_convert_encoding($colClean, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
    }, $encabezadoRaw);


    $insertados = 0;
    $omitidos = 0;
    $batchSize = 200; // Bloques óptimos para evitar bloqueos en el servidor
    $batchData = [];
    $now = now();

    try {
        // 3. CICLO PRINCIPAL DE LECTURA
        while (($lineaRaw = fgetcsv($file, 0, $delimitador, $enclosure)) !== false) {
            
            // Omitir de forma segura líneas que resulten completamente vacías
            if (empty($lineaRaw) || (count($lineaRaw) === 1 && $lineaRaw[0] === null)) {
                continue;
            }

            // Sanitizar y reparar la codificación corrupta (Acentos/Eñes) de la fila antes de procesar
            $lineaLimpia = array_map(function($campo) {
                if ($campo === null || $campo === '') return '';
                return mb_convert_encoding(trim($campo), 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
            }, $lineaRaw);

            // Validar consistencia estructural de columnas
            if (count($encabezado) !== count($lineaLimpia)) {
                // Registra la fila en storage/logs/laravel.log para auditoría si llega a fallar
                Log::warning("Fila omitida por discrepancia de columnas. Cabecera: " . count($encabezado) . " | Fila: " . count($lineaLimpia), [
                    'fila_datos' => $lineaLimpia
                ]);
                $omitidos++;
                continue;
            }

            // Combinar la cabecera limpia con los datos limpios de la fila
            $data = array_combine($encabezado, $lineaLimpia);

            // Validaciones estrictas de campos obligatorios
            $orden = trim($data['Orden'] ?? '');
            $sku = trim($data['SKU'] ?? '');

            if (empty($orden) || empty($sku)) {
                $omitidos++;
                continue;
            }

            // Normalización del campo Naturaleza (D / H)
            $naturaleza = strtoupper(trim($data['Naturaleza'] ?? 'D'));
            if (!in_array($naturaleza, ['D', 'H'])) {
                $naturaleza = 'D'; 
            }

            // Procesamiento dinámico de costos contables
            $valorcosto = isset($data['COSTOPAGO']) ? floatval(trim($data['COSTOPAGO'])) : 0.00;

            if ($valorcosto == 0) {
                $tecnicoId = intval($data['fkTecnico'] ?? 0);
                $tecnicoCodigo = '';
                
                if ($tecnicoId > 0) {
                    $tecnicoCodigo = DB::table('tecnico')->where('id', $tecnicoId)->value('codigo') ?? '';
                }

                // Búsqueda jerárquica en el catálogo de materiales y mano de obra
                $obtenervalor = Materialmanoobra::where('SKU', $sku)
                    ->where(function ($query) use ($fkTienda, $tecnicoCodigo) {
                        $query->where('centrocostoespecifico', '=', $tecnicoCodigo)
                              ->orWhere('centrocostoespecifico', '=', $fkTienda)
                              ->orWhereNull('centrocostoespecifico')
                              ->orWhere('centrocostoespecifico', '=', '');
                    })
                    ->select('CATEGORIACOBRO', 'COSTOPAGO', 'CATEGORIA', 'TIPO')
                    ->orderByRaw("CASE 
                        WHEN centrocostoespecifico = ? AND ? != '' THEN 1
                        WHEN centrocostoespecifico = ? THEN 2
                        ELSE 3 
                    END ASC", [$tecnicoCodigo, $tecnicoCodigo, $fkTienda])
                    ->latest()
                    ->first();

                if ($obtenervalor) {
                    if ($obtenervalor->CATEGORIA === 'MANO DE OBRA' || $obtenervalor->TIPO === 'MANO DE OBRA') {
                        $valorcosto = floatval($obtenervalor->COSTOPAGO);
                    } elseif ($obtenervalor->CATEGORIA === 'MATERIAL' || $obtenervalor->TIPO === 'MATERIAL') {
                        $valorcosto = floatval($obtenervalor->CATEGORIACOBRO);
                    } else {
                        $valorcosto = floatval($obtenervalor->COSTOPAGO ?? 0.00);
                    }
                }
            }

            $status = substr(trim($data['Status'] ?? 'S'), 0, 2);

            // Estructuración del registro para el lote
            $batchData[] = [
                'Orden'       => $orden,
                'SKU'         => $sku,
                'Descripcion' => $data['Descripcion'] ?? '', 
                'OBS'         => $data['OBS'] ?? 'Importacion masiva', 
                'Cantidad'    => isset($data['Cantidad']) ? floatval($data['Cantidad']) : 1.00,
                'COSTOPAGO'   => $valorcosto,
                'fkTienda'    => $fkTienda,
                'fkTecnico'   => intval($data['fkTecnico'] ?? 0),
                'Naturaleza'  => $naturaleza,
                'Status'      => $status,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];

            $insertados++;

            // Ejecución segura por bloques usando Sincronización updateOrInsert
            if (count($batchData) >= $batchSize) {
                DB::transaction(function () use ($batchData) {
                    foreach ($batchData as $row) {
                        DB::table('pagotecnico')->updateOrInsert(
                            ['Orden' => $row['Orden'], 'SKU' => $row['SKU']], 
                            $row 
                        );
                    }
                });
                $batchData = [];
                gc_collect_cycles(); // Liberación de memoria interna de PHP
            }
        }

        // 4. PROCESAR REGISTROS REMANENTES FINALES
        if (!empty($batchData)) {
            DB::transaction(function () use ($batchData) {
                foreach ($batchData as $row) {
                    DB::table('pagotecnico')->updateOrInsert(
                        ['Orden' => $row['Orden'], 'SKU' => $row['SKU']],
                        $row
                    );
                }
            });
        }

        fclose($file);

        return back()->with('success', "Importación de pagos exitosa: {$insertados} filas procesadas y sincronizadas, {$omitidos} omitidas por inconsistencias.");

    } catch (\Exception $e) {
        if (is_resource($file)) {
            fclose($file);
        }
        return back()->with('error', 'Error crítico en procesamiento de archivo: ' . $e->getMessage());
    }
}

public function modificarPagosTecnicoMasivo(Request $request)
{
    DB::connection()->disableQueryLog(); 
    
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $fkTienda = session('user_fkTienda') ?? 0;    
    
    set_time_limit(0); 
    ini_set('memory_limit', '512M');    

    $request->validate([
        'archivo' => 'required|file|mimes:csv,txt',
    ]);

    $path = $request->file('archivo')->getRealPath();

    // =================================================================
    // DETECTOR AUTOMÁTICO Y DINÁMICO DE DELIMITADORES
    // =================================================================
    $delimitador = ","; // Por defecto
    $delimitadoresPosibles = [",", ";", "\t", "|"];
    $fileCheck = fopen($path, 'r');
    if ($fileCheck) {
        $primeraLinea = fgets($fileCheck);
        fclose($fileCheck);
        
        if ($primeraLinea !== false) {
            $conteos = [];
            foreach ($delimitadoresPosibles as $del) {
                // Cuenta cuántas veces aparece cada delimitador en la primera línea
                $conteos[$del] = substr_count($primeraLinea, $del);
            }
            // Selecciona el delimitador que más veces aparezca
            arsort($conteos);
            $delimitador = key($conteos);
            
            // Si el archivo no tiene delimitadores válidos, regresa al fallback
            if ($conteos[$delimitador] === 0) {
                $delimitador = ",";
            }
        }
    }
    // =================================================================

    $file = fopen($path, 'r');    
    
    // Leer encabezado usando el delimitador autodetectado
    $encabezadoRaw = fgetcsv($file, 0, $delimitador);
    if ($encabezadoRaw && str_contains($encabezadoRaw[0], chr(0xEF).chr(0xBB).chr(0xBF))) {
        $encabezadoRaw[0] = str_replace(chr(0xEF).chr(0xBB).chr(0xBF), '', $encabezadoRaw[0]);
    }
    
    // Limpieza estricta de caracteres invisibles en el encabezado
    $encabezado = array_map(function($val) {
        return trim(preg_replace('/[\x00-\x1F\x7F-\x9F\xA0]/u', '', $val));
    }, $encabezadoRaw);

    $actualizados = 0;
    $omitidos = 0;   
    $batchSize = 500; 
    $batchData = [];
    $now = now();

    try {
        // Leer cada línea usando el delimitador autodetectado
        while (($linea = fgetcsv($file, 0, $delimitador)) !== false) {
            
            // Ignorar líneas completamente vacías
            if (count($linea) === 1 && empty(trim($linea[0]))) {
                continue;
            }

            if (count($encabezado) !== count($linea)) {
                $omitidos++;
                continue;
            }

            $data = array_combine($encabezado, $linea);

            // Limpiar el ID de espacios antes de validarlo
            $idLimpio = isset($data['id']) ? trim($data['id']) : '';

            // SOPORTE DE ENCABEZADO MULTI-CASO (id u Orden en Automa)
            if (empty($idLimpio) && isset($data['Orden'])) {
                $idLimpio = trim($data['Orden']);
            }

            if (empty($idLimpio)) {
                $omitidos++;
                continue;
            }

            $naturaleza = strtoupper(trim($data['Naturaleza'] ?? 'D'));
            if (!in_array($naturaleza, ['D', 'H'])) {
                $naturaleza = 'D'; 
            }

            $valorcosto = floatval($data['COSTOPAGO'] ?? 0.00);

            if ($valorcosto == 0 && !empty($data['SKU'])) {
                $tecnicoId = intval($data['fkTecnico'] ?? 0);
                $tecnicoCodigo = '';
                
                if ($tecnicoId > 0) {
                    $tecnicoCodigo = DB::table('tecnico')->where('id', $tecnicoId)->value('codigo') ?? '';
                }

                $obtenervalor = DB::table('MaterialManoObra')
                    ->where('SKU', $data['SKU'])
                    ->where(function ($query) use ($fkTienda, $tecnicoCodigo) {
                        $query->where('centrocostoespecifico', '=', $tecnicoCodigo)
                              ->orWhere('centrocostoespecifico', '=', $fkTienda)
                              ->orWhereNull('centrocostoespecifico')
                              ->orWhere('centrocostoespecifico', '=', '');
                    })
                    ->select('CATEGORIACOBRO', 'COSTOPAGO', 'CATEGORIA', 'TIPO', 'centrocostoespecifico')
                    ->orderByRaw("CASE 
                        WHEN centrocostoespecifico = ? AND ? != '' THEN 1
                        WHEN centrocostoespecifico = ? THEN 2
                        ELSE 3 
                    END ASC", [$tecnicoCodigo, $tecnicoCodigo, $fkTienda])
                    ->latest()
                    ->first();

                if ($obtenervalor) {
                    if ($obtenervalor->CATEGORIA === 'MANO DE OBRA' || $obtenervalor->TIPO === 'MANO DE OBRA') {
                        $data['COSTOPAGO'] = floatval($obtenervalor->COSTOPAGO);
                    } elseif ($obtenervalor->CATEGORIA === 'MATERIAL' || $obtenervalor->TIPO === 'MATERIAL') {
                        $data['COSTOPAGO'] = floatval($obtenervalor->CATEGORIACOBRO);
                    } else {
                        $data['COSTOPAGO'] = floatval($obtenervalor->COSTOPAGO ?? 0.00);
                    }
                } else {
                    $data['COSTOPAGO'] = 0.00;
                }
            } else {
                $data['COSTOPAGO'] = $valorcosto;
            }

            $status = substr(trim($data['Status'] ?? 'S'), 0, 2);

            $batchData[] = [
                'id'          => intval($idLimpio), 
                'Orden'       => $data['Orden'] ?? null,
                'SKU'         => $data['SKU'] ?? null,
                'Descripcion' => mb_convert_encoding($data['Descripcion'] ?? '', 'UTF-8', 'ISO-8859-1'),
                'OBS'         => mb_convert_encoding($data['OBS'] ?? 'Modificación masiva por CSV', 'UTF-8', 'ISO-8859-1'),
                'Cantidad'    => isset($data['Cantidad']) ? floatval($data['Cantidad']) : 1.00,
                'COSTOPAGO'   => floatval($data['COSTOPAGO']),
                'Naturaleza'  => $naturaleza,
                'Status'      => $status,
                'updated_at'  => $now,
            ];

            $actualizados++;

            if (count($batchData) >= $batchSize) {
                DB::transaction(function () use ($batchData) {
                    foreach ($batchData as $row) {
                        DB::table('pagotecnico')
                            ->where('id', $row['id'])
                            ->update([
                                'Orden'       => $row['Orden'],
                                'SKU'         => $row['SKU'],
                                'Descripcion' => $row['Descripcion'],
                                'OBS'         => $row['OBS'],
                                'Cantidad'    => $row['Cantidad'],
                                'COSTOPAGO'   => $row['COSTOPAGO'],
                                'Naturaleza'  => $row['Naturaleza'],
                                'Status'      => $row['Status'],
                                'updated_at'  => $row['updated_at']
                            ]);
                    }
                });
                $batchData = [];
                gc_collect_cycles(); 
            }
        }

        if (!empty($batchData)) {
            DB::transaction(function () use ($batchData) {
                foreach ($batchData as $row) {
                    DB::table('pagotecnico')
                        ->where('id', $row['id'])
                        ->update([
                            'Orden'       => $row['Orden'],
                            'SKU'         => $row['SKU'],
                            'Descripcion' => $row['Descripcion'],
                            'OBS'         => $row['OBS'],
                            'Cantidad'    => $row['Cantidad'],
                            'COSTOPAGO'   => $row['COSTOPAGO'],
                            'Naturaleza'  => $row['Naturaleza'],
                            'Status'      => $row['Status'],
                            'updated_at'  => $row['updated_at']
                        ]);
                }
            });
        }

        fclose($file);

        return back()->with('success', "Modificación masiva exitosa: {$actualizados} registros procesados (Usando delimitador '{$delimitador}'), {$omitidos} filas omitidas.");

    } catch (\Exception $e) {
        if (is_resource($file)) {
            fclose($file);
        }
        return back()->with('error', 'Error crítico en la modificación masiva: ' . $e->getMessage());
    }
}




    public function show($id)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }
        $cliente = Cliente::find($id);
        return redirect()->route('clientes.index')->with('success', 'Cliente registrado');
    }
    public function create()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }
        $pagostecnico = Pagotecnico::all();
        return view('pagotecnicos.create', compact('pagostecnico'));
    }

    public function store(StorePersonaRequest $request)
    {
        try {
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

    public function exist(StoreClienteExistenteRequest $request)
    {
        try {
            DB::beginTransaction();

            // Buscar la persona existente
            $persona = Persona::findOrFail($request->persona_id);

            // Verificar si ya existe en clientes
            if ($persona->cliente) {
                return redirect()->back()->with('error', 'La persona ya está registrada como cliente.');
            }

            // Registrar como cliente
            $persona->cliente()->create(['persona_id' => $persona->id]);
            DB::commit();

            return redirect()->route('clientes.index')->with('success', 'Cliente registrado exitosamente.');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al registrar cliente existente - Persona ID: ' . $request->persona_id . ' - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al registrar el cliente.');
        }
    }

    public function edit(Cliente $cliente)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $cliente->load('persona.documento');
        $documentos = Documento::all();
        return view('cliente.edit', compact('cliente', 'documentos'));
    }

    public function update(UpdateClienteRequest $request, Cliente $cliente)
    {
        try {
            DB::beginTransaction();
            Persona::where('id', $cliente->persona->id)
                ->update($request->validated());
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar cliente: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al actualizar el cliente.');
        }

        return redirect()->route('clientes.index')->with('success', 'Cliente editado');
    }

public function obtenerClientes()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    // Trae solo personas activas que aún no existen en la tabla 'clientes'
    // y agrupa por numero_documento para evitar mostrar duplicados
    $personas = Persona::where('estado', 1)
        ->whereNotIn('id', function ($query) {
            $query->select('persona_id')
                  ->from('clientes')
                  ->whereNotNull('persona_id');
        })
        ->select('id', 'numero_documento', 'razon_social')
        ->groupBy('numero_documento', 'id', 'razon_social')
        ->orderBy('razon_social')
        ->get()
        ->unique('numero_documento')
        ->values();

    return response()->json($personas);
}


    public function listaClientes(Request $request)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }
        
        $query = Cliente::with('persona')->orderBy('persona.nombre', 'asc');

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->whereHas('persona', function ($q) use ($search) {
                $q->where('nombre', 'like', "%$search%");
            });
        }

        $clientes = $query->paginate(10); // Paginar los resultados
        return response()->json($clientes);
    }

    public function destroy(string $id)
    {
        try {
            $persona = Persona::findOrFail($id);
            $nuevoEstado = $persona->estado == 1 ? 0 : 1;
            $mensaje = $nuevoEstado == 0 ? 'Cliente desactivado' : 'Cliente reactivado';

            $persona->update(['estado' => $nuevoEstado]);

            return redirect()->route('clientes.index')->with('success', $mensaje);
        } catch (Exception $e) {
            Log::error('Error al cambiar estado del cliente - ID: ' . $id . ' - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al cambiar el estado del cliente.');
        }
    }

        /**
     * PASO 1: Procesar archivo CSV exportado desde exportarExcel() para generar liquidaciones
     * - Ignora registros en Estatus B o C
     * - Procesa únicamente Estatus S (identificando Naturaleza H o D)
     * - Agrupa por técnico, crea liquidación 'PE' y cambia pagotecnico.Status a 'C' (contador S queda en 0)
     */
        public function procesarExcelLiquidacion(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Sesión expirada.'], 401);
        }

        $request->validate([
            'archivo_liquidacion' => 'required|file|mimes:csv,txt,xlsx,xls',
            'observaciones'       => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda  = session('user_fkTienda');
            $fkUsuario = Auth::id();
            $ahora     = now();
            $archivo   = $request->file('archivo_liquidacion');
            $path      = $archivo->getRealPath();
            $ext       = strtolower($archivo->getClientOriginalExtension());

            $filasLeidas = [];

            if (in_array($ext, ['xlsx', 'xls'], true)) {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
                $hoja        = $spreadsheet->getActiveSheet();
                $maxFila     = $hoja->getHighestRow();

                for ($r = 2; $r <= $maxFila; $r++) {
                    $filasLeidas[] = [
                        $hoja->getCell('A' . $r)->getCalculatedValue(),
                        $hoja->getCell('B' . $r)->getCalculatedValue(),
                        $hoja->getCell('C' . $r)->getCalculatedValue(),
                        $hoja->getCell('D' . $r)->getCalculatedValue(),
                        $hoja->getCell('E' . $r)->getCalculatedValue(),
                        $hoja->getCell('F' . $r)->getCalculatedValue(),
                        $hoja->getCell('G' . $r)->getCalculatedValue(),
                        $hoja->getCell('H' . $r)->getCalculatedValue(),
                        $hoja->getCell('I' . $r)->getCalculatedValue(),
                        $hoja->getCell('J' . $r)->getCalculatedValue(),
                    ];
                }
                        } else {
                $contenidoRaw = file_get_contents($path);
                if ($contenidoRaw === false) {
                    throw new \Exception("No se pudo leer el archivo cargado.");
                }
                if (!mb_check_encoding($contenidoRaw, 'UTF-8')) {
                    $contenidoRaw = mb_convert_encoding($contenidoRaw, 'UTF-8', 'Windows-1252');
                }
                $contenidoRaw = preg_replace('/^\xEF\xBB\xBF/', '', $contenidoRaw);

                $handle = fopen('php://temp', 'r+');
                fwrite($handle, $contenidoRaw);
                rewind($handle);

                $primeraLinea = fgets($handle) ?: '';
                $tabs         = substr_count($primeraLinea, chr(9));
                $puntoComas   = substr_count($primeraLinea, ';');

                if ($tabs >= 5) {
                    $delimitador = chr(9);
                } elseif ($puntoComas >= 5) {
                    $delimitador = ';';
                } else {
                    $delimitador = ',';
                }
                rewind($handle);
                fgetcsv($handle, 0, $delimitador); // Saltar encabezado

                while (($fila = fgetcsv($handle, 0, $delimitador)) !== false) {
                    $filasLeidas[] = $fila;
                }
                fclose($handle);
            }


            $idsValidosExcel    = [];
            $datosExcelPorId    = [];
            $ignoradosPorEstado = 0;

            foreach ($filasLeidas as $fila) {
                if (!is_array($fila) || count($fila) < 8) {
                    continue;
                }

                $idPagoRaw = trim((string) preg_replace('/[\x00-\x1F\x80-\xFF]/', '', (string) ($fila[0] ?? '')));
                if (!ctype_digit($idPagoRaw)) {
                    continue;
                }

                $idPago     = (int) $idPagoRaw;
                $naturaleza = strtoupper(trim((string) ($fila[6] ?? 'H')));
                $estatusCsv = strtoupper(trim((string) ($fila[7] ?? '')));

                // Ignorar registros que vengan en Estatus B o C
                if ($estatusCsv !== 'S') {
                    $ignoradosPorEstado++;
                    continue;
                }

                $idsValidosExcel[] = $idPago;
                $datosExcelPorId[$idPago] = [
                    'naturaleza' => in_array($naturaleza, ['H', 'D'], true) ? $naturaleza : 'H',
                    'tienda_csv' => (int) ($fila[8] ?? 0),
                ];
            }

            if (empty($idsValidosExcel)) {
                throw new \Exception("No se encontraron registros con Estatus 'S' en el archivo (Ignorados B/C: {$ignoradosPorEstado}).");
            }

            // Consultar en BD por ID y Status = 'S' (filtrando por tienda de sesión solo si está definida)
            $queryBD = DB::table('pagotecnico')
                ->whereIn('id', $idsValidosExcel)
                ->where('Status', 'S')
                ->whereNull('fkLiquidacion');

            if (!empty($fkTienda)) {
                $queryBD->where('fkTienda', $fkTienda);
            }

            $registrosBD = $queryBD->lockForUpdate()->get();

            if ($registrosBD->isEmpty()) {
                $tiendaArchivo = collect($datosExcelPorId)->pluck('tienda_csv')->filter()->first();
                throw new \Exception("No hay registros pendientes ('S') disponibles para la tienda activa (#{$fkTienda}). El archivo contiene registros de la tienda #{$tiendaArchivo} o ya fueron liquidados.");
            }


            if (empty($idsValidosExcel)) {
                throw new \Exception("No se encontraron registros con Estatus 'S' para procesar (Ignorados B/C: {$ignoradosPorEstado}).");
            }

            $registrosBD = DB::table('pagotecnico')
                ->whereIn('id', $idsValidosExcel)
                ->where('fkTienda', $fkTienda)
                ->where('Status', 'S')
                ->whereNull('fkLiquidacion')
                ->lockForUpdate()
                ->get();

            if ($registrosBD->isEmpty()) {
                throw new \Exception("Los registros en estatus 'S' del archivo ya fueron liquidados previamente.");
            }

            $porTecnico = $registrosBD->groupBy('fkTecnico');
            $liquidacionesCreadas = [];
            $correlativoBase = Liquidaciontecnico::where('fkTienda', $fkTienda)->count();

            foreach ($porTecnico as $fkTecnico => $itemsTecnico) {
                $totalHaberes    = 0;
                $totalDescuentos = 0;

                foreach ($itemsTecnico as $item) {
                    $nat   = $datosExcelPorId[$item->id]['naturaleza'] ?? strtoupper(trim((string) $item->Naturaleza));
                    $monto = floatval($item->COSTOPAGO);

                    if ($nat === 'D') {
                        $totalDescuentos += $monto;
                    } else {
                        $totalHaberes += $monto;
                    }

                    if ($nat !== strtoupper(trim((string) $item->Naturaleza))) {
                        DB::table('pagotecnico')->where('id', $item->id)->update(['Naturaleza' => $nat]);
                    }
                }

                $totalNeto = round($totalHaberes - $totalDescuentos, 2);
                $correlativoBase++;
                $codigoLiq = 'LIQ-' . $ahora->format('Ym') . '-' . str_pad($correlativoBase, 4, '0', STR_PAD_LEFT);

                $liquidacion = Liquidaciontecnico::create([
                    'codigo_liquidacion' => $codigoLiq,
                    'fkTienda'           => $fkTienda,
                    'fkTecnico'          => (int) $fkTecnico,
                    'fkUsuarioGenera'    => $fkUsuario,
                    'total_haberes'      => $totalHaberes,
                    'total_descuentos'   => $totalDescuentos,
                    'total_neto'         => $totalNeto,
                    'estatus'            => 'PE',
                    'observaciones'      => $request->input('observaciones'),
                ]);

                DB::table('pagotecnico')
                    ->whereIn('id', $itemsTecnico->pluck('id'))
                    ->update([
                        'fkLiquidacion' => $liquidacion->id,
                        'Status'        => 'C',
                        'updated_at'    => $ahora,
                    ]);

                $liquidacionesCreadas[] = $codigoLiq;
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Liquidaciones generadas: ' . implode(', ', $liquidacionesCreadas) . " (Omitidos B/C: {$ignoradosPorEstado}).",
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * PASO 2: Vista del Técnico para revisar sus liquidaciones y aceptarlas con su firma digitalizada
     */
    public function misPagosTecnico()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $tecnico = DB::table('tecnico')->where('fkuser', Auth::id())->first();
        if (!$tecnico) {
            abort(403, 'Su usuario no está asociado a un perfil de técnico.');
        }

        $liquidaciones = DB::table('liquidacion_tecnicos as lt')
            ->leftJoin('Folio as f', 'f.idFolio', '=', 'lt.fkFolio')
            ->where('lt.fkTecnico', $tecnico->id)
            ->select('lt.*', 'f.cabecera as folio_cabecera')
            ->orderBy('lt.id', 'desc')
            ->get();

        // Contador pendiente actual (solo Status = 'S'; al liquidarse pasa a 'C' y queda en 0)
        $contadorPendiente = DB::table('pagotecnico')
            ->where('fkTecnico', $tecnico->id)
            ->where('Status', 'S')
            ->whereNull('fkLiquidacion')
            ->selectRaw("COALESCE(SUM(CASE WHEN Naturaleza = 'H' THEN COSTOPAGO ELSE -COSTOPAGO END), 0) as total")
            ->value('total');

        return view('pagotecnicos.mis_pagos', compact('tecnico', 'liquidaciones', 'contadorPendiente'));
    }

    /**
     * PASO 2B: El técnico acepta su liquidación y estampa su firma digitalizada (pasa a 'AP')
     */
    public function aceptarPagoTecnico(Request $request, $id)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Sesión expirada.'], 401);
        }

        try {
            DB::beginTransaction();

            $user    = Auth::user();
            $tecnico = DB::table('tecnico')->where('fkuser', $user->id)->first();

            if (!$tecnico) {
                throw new \Exception("No tienes un perfil de técnico vinculado.");
            }

            if (empty($user->firma)) {
                throw new \Exception("Tu usuario aún no tiene firma digitalizada registrada.");
            }

            $liquidacion = LiquidacionTecnico::where('id', $id)
                ->where('fkTecnico', $tecnico->id)
                ->where('estatus', 'PE')
                ->lockForUpdate()
                ->first();

            if (!$liquidacion) {
                throw new \Exception("La liquidación ya fue aceptada o no está disponible.");
            }

            $liquidacion->update([
                'estatus'                => 'AP', // Aceptada por técnico, lista para contabilizar
                'fecha_aceptacion'       => now(),
                'firma_tecnico_snapshot' => $user->firma,
                'ip_aceptacion'          => $request->ip(),
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Pago aceptado y firmado digitalmente correctamente.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * PASO 3: Administración contabiliza en Folio/DetalleFolio, pasa a Pagado ('P') y habilita PDF
     */
    public function contabilizarYGenerarPago(Request $request, $id)
    {
        if (!Auth::check()) {
            return response()->json(['status' => 'error', 'message' => 'Sesión expirada.'], 401);
        }

        try {
            DB::beginTransaction();

            $fkTienda      = session('user_fkTienda');
            $fkUsuario     = Auth::id();
            $tipoFolio     = strtoupper(trim((string) $request->input('TipoFolio', 'A')));
            $fkComprobante = $tipoFolio !== 'F' ? (int) $request->input('comprobante_id') : null;
            $cuentas       = $request->input('arrayidcuenta', []);
            $montos        = $request->input('arraymonto', []);
            $lados         = $request->input('arraytipomovimiento', []);
            $arqueos       = $request->input('arraytipo_arqueo', []);
            $idArqueoCaja  = $request->input('idArqueoCaja');
            $ahora         = now();

            if (empty($cuentas) || count($cuentas) < 2) {
                throw new \Exception("Debe configurar al menos dos líneas contables (Debe y Haber).");
            }

            // Validar Partida Doble en servidor
            $totalDebe  = 0;
            $totalHaber = 0;
            foreach ($cuentas as $idx => $cta) {
                $m = round(floatval($montos[$idx] ?? 0), 2);
                $l = strtoupper(trim((string) ($lados[$idx] ?? '')));
                if ($m <= 0) {
                    continue;
                }
                if ($l === 'D') $totalDebe += $m;
                if ($l === 'H') $totalHaber += $m;
            }

            if (round($totalDebe, 2) <= 0 || round($totalDebe, 2) !== round($totalHaber, 2)) {
                throw new \Exception("Asiento descuadrado: Debe (Q {$totalDebe}) debe ser igual a Haber (Q {$totalHaber}).");
            }

            $liquidacion = LiquidacionTecnico::where('id', $id)
                ->where('fkTienda', $fkTienda)
                ->where('estatus', 'AP')
                ->lockForUpdate()
                ->first();

            if (!$liquidacion) {
                throw new \Exception("La liquidación debe estar Aceptada por el técnico ('AP') antes de contabilizarse.");
            }

            $tecnico     = DB::table('tecnico')->where('id', $liquidacion->fkTecnico)->first();
            $comprobante = $fkComprobante ? DB::table('comprobantes')->where('id', $fkComprobante)->first() : null;
            $obsExtra    = !empty($liquidacion->observaciones) ? " ({$liquidacion->observaciones})" : '';

            // 1. Crear cabecera contable en Folio
            $idFolio = DB::table('Folio')->insertGetId([
                'cabecera'             => ($comprobante->tipo_comprobante ?? 'FOLIO LIBRE PAGO TEC') . ' | ' . $liquidacion->codigo_liquidacion,
                'descripcion'          => "Pago liquidación técnico {$tecnico->nombre} ({$tecnico->codigo}) - {$liquidacion->codigo_liquidacion}{$obsExtra}",
                'EstatusContable'      => 'C',
                'TipoFolio'            => $tipoFolio,
                'FechaContabilizacion' => $ahora,
                'fkComprobante'        => $fkComprobante,
                'idOrigen'             => $liquidacion->id,
                'TipoMovimiento'       => 'PGT',
                'fkTienda'             => $fkTienda,
                'fkUsuario'            => $fkUsuario,
                'created_at'           => $ahora,
                'updated_at'           => $ahora,
            ]);

            // 2. Insertar detalle en DetalleFolio y sumar a ArqueoCaja (OG) si salió de caja
            $totalSalidaCajaOG = 0;

            foreach ($cuentas as $idx => $idCuenta) {
                $montoLinea = round(floatval($montos[$idx] ?? 0), 2);
                $ladoLinea  = strtoupper(trim((string) ($lados[$idx] ?? 'D')));
                $arqLinea   = strtoupper(trim((string) ($arqueos[$idx] ?? 'NO_APLICA')));

                if (empty($idCuenta) || $montoLinea <= 0) {
                    continue;
                }

                DB::table('DetalleFolio')->insert([
                    'Monto'             => $montoLinea,
                    'Naturaleza'        => $ladoLinea,
                    'tipo_arqueo'       => $arqLinea,
                    'fkCuenetaContable' => (int) $idCuenta,
                    'fkFolio'           => $idFolio,
                    'fkTienda'          => $fkTienda,
                    'fkUsuario'         => $fkUsuario,
                    'created_at'        => $ahora,
                    'updated_at'        => $ahora,
                ]);

                if ($arqLinea === 'OG' && $ladoLinea === 'H') {
                    $totalSalidaCajaOG += $montoLinea;
                }
            }

            // Si hubo salida de efectivo de caja (OG), descontar del turno activo
            if ($totalSalidaCajaOG > 0) {
                if (empty($idArqueoCaja)) {
                    throw new \Exception("El comprobante afecta Arqueo de Caja (OG), pero no hay un turno de caja abierto seleccionado.");
                }

                $turno = DB::table('ArqueoCaja')
                    ->where('idArqueoCaja', $idArqueoCaja)
                    ->where('Estatus', 'A')
                    ->lockForUpdate()
                    ->first();

                if (!$turno) {
                    throw new \Exception("El turno de caja seleccionado ya no está abierto.");
                }

                DB::table('ArqueoCaja')
                    ->where('idArqueoCaja', $turno->idArqueoCaja)
                    ->update([
                        'OG'         => ($turno->OG ?? 0) + $totalSalidaCajaOG,
                        'updated_at' => $ahora,
                    ]);
            }

            // 3. Actualizar liquidación a 'PG' (Pagada y Contabilizada)
            $liquidacion->update([
                'fkFolio' => $idFolio,
                'estatus' => 'PG',
            ]);

            // 4. Pasar pagotecnico a estatus Contabilizado/Pagado ('C')
            DB::table('pagotecnico')
                ->where('fkLiquidacion', $liquidacion->id)
                ->update([
                    'Status'     => 'C',
                    'updated_at' => $ahora,
                ]);

            // 5. Pasar las órdenes trabajadas en expedientetecnico a estatus Contabilizado ('C')
            $ordenesPagadas = DB::table('pagotecnico')
                ->where('fkLiquidacion', $liquidacion->id)
                ->whereNotNull('Orden')
                ->pluck('Orden')
                ->unique();

            if ($ordenesPagadas->isNotEmpty()) {
                DB::table('expedientetecnico')
                    ->where('fkTienda', $fkTienda)
                    ->whereIn('Orden', $ordenesPagadas)
                    ->update([
                        'ESTATUS'    => 'C',
                        'updated_at' => $ahora,
                    ]);
            }


            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => "Pago contabilizado exitosamente (Folio #{$idFolio}).",
                'pdf_url' => route('pagotecnico.pdf', ['id' => $liquidacion->id]),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * PASO 4: Imprimir PDF Membretado (Tienda + Foto Técnico + Firma Digital + Detalle H/D + Póliza Folio)
     */
    public function imprimirPdfPago($id)
    {
        $liquidacion = DB::table('liquidacion_tecnicos as lt')
            ->join('tecnico as t', 't.id', '=', 'lt.fkTecnico')
            ->leftJoin('personas as p', 'p.id', '=', 't.fkpersona')
            ->leftJoin('users as u', 'u.id', '=', 't.fkuser')
            ->leftJoin('Folio as f', 'f.idFolio', '=', 'lt.fkFolio')
            ->where('lt.id', $id)
            ->select(
                'lt.*',
                't.nombre as tecnico_nombre',
                't.codigo as tecnico_codigo',
                't.especialidad as tecnico_especialidad',
                't.logo as tecnico_tabla_logo',
                'p.numero_documento as tecnico_dpi',
                'p.telefono as tecnico_telefono',
                'p.direccion as tecnico_direccion',
                'u.logo as tecnico_foto_blob',
                'u.firma as tecnico_firma_actual',
                'f.cabecera as folio_cabecera'
            )
            ->first();

        if (!$liquidacion) {
            abort(404, 'Liquidación no encontrada.');
        }

        $tienda = DB::table('tienda')->where('idTienda', $liquidacion->fkTienda)->first();

        // Helper interno para convertir cualquier imagen (BLOB, Base64 o ruta de archivo) a Data URI para DomPDF
        $normalizarImagen = function ($valor, $mimeDefault = 'image/png') {
            if (empty($valor)) {
                return null;
            }
            $str = trim((string) $valor);

            // 1. Ya es Data URI (data:image/...)
            if (str_starts_with($str, 'data:image')) {
                return $str;
            }

            // 2. Es ruta de archivo en public/ o storage/
            if (strlen($str) < 300 && !str_contains($str, "\0")) {
                $rutasPosibles = [
                    public_path($str),
                    public_path('storage/' . ltrim($str, '/')),
                    storage_path('app/public/' . ltrim($str, '/')),
                    storage_path('app/' . ltrim($str, '/')),
                ];
                foreach ($rutasPosibles as $ruta) {
                    if (file_exists($ruta) && is_file($ruta)) {
                        $bin  = file_get_contents($ruta);
                        $mime = mime_content_type($ruta) ?: $mimeDefault;
                        return 'data:' . $mime . ';base64,' . base64_encode($bin);
                    }
                }
            }

            // 3. Es cadena Base64 pura sin cabecera
            if (preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $str) && base64_decode($str, true) !== false) {
                return 'data:' . $mimeDefault . ';base64,' . $str;
            }

            // 4. Es binario BLOB puro
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime  = @$finfo->buffer($valor) ?: $mimeDefault;
            return 'data:' . $mime . ';base64,' . base64_encode($valor);
        };

        $logoTiendaBase64  = $normalizarImagen($tienda->logo ?? null, 'image/png');
        $fotoTecnicoBase64 = $normalizarImagen($liquidacion->tecnico_foto_blob ?: $liquidacion->tecnico_tabla_logo, 'image/jpeg');

        $firmaCrudaTecnico = $liquidacion->firma_tecnico_snapshot ?: $liquidacion->tecnico_firma_actual;
        $firmaTecnico      = $normalizarImagen($firmaCrudaTecnico, 'image/png');
        $firmaRep          = $normalizarImagen($tienda->firma_representante ?? null, 'image/png');

        $detalles = DB::table('pagotecnico')
            ->where('fkLiquidacion', $liquidacion->id)
            ->orderBy('Naturaleza', 'desc')
            ->orderBy('Orden', 'asc')
            ->get()
            ->map(function ($item) {
                $item->Descripcion = mb_convert_encoding((string) $item->Descripcion, 'UTF-8', 'UTF-8');
                $item->OBS         = mb_convert_encoding((string) $item->OBS, 'UTF-8', 'UTF-8');
                return $item;
            });

        $asientoContable = collect();
        if (!empty($liquidacion->fkFolio)) {
            $asientoContable = DB::table('DetalleFolio as df')
                ->join('cuentas_contables as cc', 'cc.id', '=', 'df.fkCuenetaContable')
                ->where('df.fkFolio', $liquidacion->fkFolio)
                ->select('cc.nombre as cuenta', 'df.Naturaleza', 'df.Monto')
                ->get();
        }

        $pdf = Pdf::loadView('pagotecnicos.pdf_comprobante', compact(
            'liquidacion',
            'tienda',
            'logoTiendaBase64',
            'fotoTecnicoBase64',
            'firmaTecnico',
            'firmaRep',
            'detalles',
            'asientoContable'
        ))->setPaper('letter', 'portrait');

        return $pdf->stream("Comprobante_Pago_{$liquidacion->codigo_liquidacion}.pdf");
    }

    /**
     * Descargar plantilla CSV de ejemplo con el orden exacto de columnas para liquidación
     */
        public function descargarFormatoLiquidacion(Request $request)
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $tiendaId    = session('user_fkTienda', 6);
        $lang        = $request->server('HTTP_ACCEPT_LANGUAGE');
        $delimitador = (strpos((string) $lang, 'es') !== false) ? ';' : ',';

        $headers = [
            "Content-Type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=Formato_Liquidacion_Tecnicos.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columnas = [
            'ID Pago',
            'Orden / Expediente',
            'SKU',
            'Descripcion',
            'Cantidad',
            'Costo Pago ($)',
            'Naturaleza',
            'Estatus',
            'ID Tienda',
            'ID Técnico',
            'Fecha Registro'
        ];

        $callback = function () use ($columnas, $delimitador, $tiendaId) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, $columnas, $delimitador, '"');

            fputcsv($file, [
                '3631',
                '26890487',
                '34028679',
                'INS METRO ADICIONAL DE CABLE DROP DE FO',
                '50',
                '50.00',
                'H',
                'S',
                $tiendaId,
                '6',
                date('d-m-Y H:i:s')
            ], $delimitador, '"');

            fputcsv($file, [
                '3632',
                '26890487',
                '34028678',
                'DESCUENTO POR MATERIAL / PENALIZACION',
                '1',
                '25.00',
                'D',
                'S',
                $tiendaId,
                '6',
                date('d-m-Y H:i:s')
            ], $delimitador, '"');

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }


}
