<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller; // Asegúrate de que esta línea esté presente

use Illuminate\Http\Request;
use App\Http\Requests\UpdateTecnicoRequest;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Documento;
use App\Models\MovimientoMaterial;
use App\Models\Expedientetecnico;
use App\Models\Persona;
use App\Models\Pagotecnico;
use App\Models\Tienda;
use App\Models\Expedientefotograficotecnico;
use App\Models\MovimientoMateriales;
use App\Models\Producto;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Spatie\Permission\Models\Role;
use Intervention\Image\ImageManager;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use App\Models\Tecnico;
use App\Models\usuariotienda;
use Illuminate\Support\Facades\Cache;
use Illuminate\Pagination\Paginator;
use PhpParser\Node\Expr\BinaryOp\Mod;
use Yajra\DataTables\DataTables;
use App\Models\Materialmanoobra;
use App\Models\CacheOrdenPendiente;

use App\Models\Arbmanoobra;
use App\Models\Treematerialescategoria;
use ZipArchive;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use App\Imports\ExpedienteImport;
use Maatwebsite\Excel\Facades\Excel; 

class TecnicoController extends Controller
{
    public function __construct()
    {
        // Aplicar middleware de permisos
        $this->middleware('permission:ver-tecnico', ['only' => ['index']]);
        $this->middleware('permission:crear-tecnico', ['only' => ['create', 'store', 'exist']]);
        $this->middleware('permission:editar-tecnico', ['only' => ['edit', 'update']]);
        $this->middleware('permission:eliminar-tecnico', ['only' => ['destroy']]);
        $this->middleware('permission:ver-produccion-tecnicos', ['only' => ['produccionGeneral']]);

    }
    public function boot(): void
{
    Paginator::useBootstrap();
}



    public function index()
    {
        DB::connection()->disableQueryLog();

                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

            $sql = "SELECT t.id,
			t.fkTienda,
            td.Nombre as Tienda,
            p.razon_social as tecnico,
            t.especialidad,
            p.telefono,
            t.codigo FROM
            tecnico as t inner join personas as p
				on p.id=t.fkpersona
            inner join tienda as td
				on td.idTienda=t.fkTienda ";

                if ($Estatus == 'ER') {

                    $sql .= "";

                } else {
                    $sql .= " where t.fkTienda= ".$fkTienda ;

                }
            $parametros=['id'=>''];
            $tecnicos=$this->obtenerdetalles($sql,$parametros);

        return view('tecnico.index', compact('tecnicos'));
    }

public function BucketOrdenes(Request $request, $usbucket = null)
{
    DB::connection()->disableQueryLog();
                  
    if(!Auth::check()){
            return redirect()->route('login');
        }
    

        return view('buckettecnico.bucketgeneral');


}

public function eliminarFoto($id)
{
    if (!auth()->user()->can('borrar_foto')) {
        return response()->json([
            'success' => false,
            'message' => 'No tienes permisos para eliminar fotografías.'
        ], 403);
    }

    try {
        $foto = Expedientefotograficotecnico::findOrFail($id);

        if ($foto->fotografia) {
            $bucket = config('filesystems.disks.gcs_images.bucket', 'sistema-pv-imagenes-tienda');
            
            // Extrae exactamente lo que sigue después de "/sistema-pv-imagenes-tienda/"
            $pathRelativo = $foto->fotografia;
            if (str_contains($pathRelativo, $bucket . '/')) {
                $pathRelativo = explode($bucket . '/', $pathRelativo, 2)[1];
            }
            $pathRelativo = ltrim(urldecode($pathRelativo), '/');

            if (Storage::disk('gcs_images')->exists($pathRelativo)) {
                Storage::disk('gcs_images')->delete($pathRelativo);
            } else {
                \Log::warning("Archivo no encontrado en GCS al intentar eliminar: {$pathRelativo}");
            }
        }

        $foto->delete();

        return response()->json([
            'success' => true,
            'message' => 'Fotografía eliminada correctamente de la nube y de la orden.'
        ]);
    } catch (\Exception $e) {
        \Log::error('Error al eliminar foto en TecnicoController: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Error al eliminar la fotografía: ' . $e->getMessage()
        ], 500);
    }
}



  public function cambiarEstatus(Request $request)
    {
        // 1. Validar los datos recibidos del formulario/modal
        $request->validate([
            'id' => 'required|exists:expedientetecnico,id',
            'estatus' => 'required|string|max:1', // Ajusta según la longitud de tus códigos de estatus
            'comentario' => 'nullable|string|max:255', // Ajusta según la longitud máxima de tu campo de comentario
        ]);

        try {
            // 2. Buscar el expediente técnico por su ID
            $expediente = Expedientetecnico::findOrFail($request->id);

            // 3. Validación de seguridad en servidor: Impedir cambios si ya está en estatus 'C'
            if ($expediente->ESTATUS === 'C') {
                return redirect()->back()->with('error', 'No es posible modificar el estatus de un expediente que ya se encuentra en estatus C.');
            }

            // 4. Asignar y guardar el nuevo estatus (mapeado a la columna exacta de tu modelo)
            $expediente->ESTATUS = $request->estatus;
            if($request->estatus === 'B') {
                $expediente->Status = 'A'; // Asignar 'A' a la columna Status si el nuevo estatus es 'B'
            } else if($request->estatus === 'I') {
                $expediente->Status = 'I';
            } else{
                $expediente->Status = 'S';
                $expediente->ESTATUS = 'I';
            }
            if(!empty($request->comentario)) {
                $expediente->OBS = $expediente->OBS . " - Comentario Administrativo: " .$request->comentario;
            }
            
            $expediente->save();

            // 5. Redireccionar con un mensaje de éxito
            return redirect()->back()->with('success', 'El estatus del expediente se actualizó correctamente.');

        } catch (\Exception $e) {
            // Manejo de errores en caso de fallo en la base de datos
            return redirect()->back()->with('error', 'Ocurrió un error al intentar actualizar el estatus: ' . $e->getMessage());
        }
    }

public function importarExpedientes(Request $request)
{
    // Validar que realmente se suba un archivo de Excel o CSV
    $request->validate([
        'archivo' => 'required|mimes:xlsx,xls,csv,txt|max:10240',
    ]);

    try {
        // 1. Instanciamos la clase de importación de forma manual
        $importador = new ExpedienteImport;

        // 2. Ejecutar la importación pasándole nuestra instancia
        Excel::import($importador, $request->file('archivo'));

        // 3. 🛠️ SI ENCONTRÓ ERRORES, GENERA Y DESCARGA EL ARCHIVO CSV DE CONTROL
        if (count($importador->erroresReportados) > 0) {
            $headers = [
                "Content-type"        => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=Errores_Masivo_Expedientes_" . date('Ymd_His') . ".csv",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ];

            $callback = function () use ($importador) {
                $output = fopen('php://output', 'w');
                // Agregar BOM UTF-8 para Excel
                fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Cabeceras del reporte
                fputcsv($output, ['No. Fila en Excel Original', 'Orden Relacionada', 'Descripción del Error']);
                
                foreach ($importador->erroresReportados as $error) {
                    fputcsv($output, [$error['fila'], $error['orden'], $error['motivo']]);
                }
                fclose($output);
            };

            return response()->stream($callback, 200, $headers);
        }

        return redirect()->back()->with('success', 'Los expedientes se importaron y asociaron a sus técnicos correctamente sin discrepancias.');

    } catch (\Exception $e) {
        Log::error('Error masivo crítico: ' . $e->getMessage());
        return redirect()->back()->with('error', 'Error al procesar el archivo masivo: ' . $e->getMessage());
    }
}


public function exportarExcel(Request $request)
{
    // 1. Capturar los mismos filtros que envía tu función de JavaScript
    $fkTienda = session('user_fkTienda');
    $fechain = $request->input('fechain');
    $fechafin = $request->input('fechafin');
    $search = $request->input('search');

    // 2. Consulta idéntica sin paginar (con el INNER JOIN correspondiente)
    $query = Expedientetecnico::join('tecnico', 'expedientetecnico.fkTecnico', '=', 'tecnico.id')
        ->where('expedientetecnico.fkTienda', $fkTienda);

    // Filtro por Técnico (Si aplica)
    if (!empty($idTecnico)) {
        $query->where('tecnico.id', $idTecnico);
    }

    // Filtro por Rango de Fechas (Si aplica)
    if (!empty($fechain) && !empty($fechafin)) {
        $query->whereBetween('expedientetecnico.FECHAINSTALACION', [$fechain . ' 00:00:00', $fechafin . ' 23:59:59']);
    }

    // Buscador General (Filtra en múltiples columnas en la Base de Datos)
    if (!empty($search)) {
        $query->where(function($q) use ($search) {
            $q->where('expedientetecnico.Orden', 'LIKE', "%{$search}%")
              ->orWhere('expedientetecnico.virtual', 'LIKE', "%{$search}%")
              ->orWhere('expedientetecnico.NOMBRECLIENTE', 'LIKE', "%{$search}%")
              ->orWhere('expedientetecnico.DIRECCION', 'LIKE', "%{$search}%")
              ->orWhere('expedientetecnico.ESTATUS',$search)
              ->orWhere('tecnico.nombre', 'LIKE', "%{$search}%")
              ->orWhere('tecnico.codigo', 'LIKE', "%{$search}%");
        });
    }

    // Seleccionamos los campos asegurando evitar colisiones de llaves duplicadas
    $query->select(
        'expedientetecnico.*', 
        'tecnico.nombre as nombre_tecnico', 
        'tecnico.codigo as codigo_tecnico'
    );

    // 3. Configurar cabeceras de descarga HTTP para Excel/CSV
    $fileName = 'Reporte_Ordenes_Bucket_' . date('Y-m-d_H-i') . '.csv';
    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8",
        "Content-Disposition" => "attachment; filename=$fileName",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    // 4. Generar el archivo en streaming línea por línea (Cuidado de la RAM)
    $callback = function() use($query) {
        $file = fopen('php://output', 'w');
        
        // Agregar BOM UTF-8 para que Excel reconozca tildes y eñes correctamente
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

        // Cabeceras de las columnas del reporte de Órdenes
        fputcsv($file, [
            'Orden', 
            'Virtual', 
            'Estatus', 
            'Tipo Servicio', 
            'Tipo Orden', 
            'Cliente', 
            'Tecnico', 
            'Codigo Tecnico', 
            'Direccion', 
            'Observaciones', 
            'Siglas Central', 
            'Area', 
            'Fecha Instalacion'
        ]);

        // Procesar los registros en bloques de 1000 (Chunking) para no colapsar el servidor
        $query->chunk(1000, function($registros) use($file) {
            foreach ($registros as $row) {
                fputcsv($file, [
                    $row->Orden ?? $row->id,
                    $row->virtual ?? 'N/A',
                    $row->ESTATUS ?? 'Pendiente',
                    $row->Tipo_servicio ?? 'N/A',
                    $row->Tipo_orden ?? 'N/A',
                    $row->NOMBRECLIENTE ?? 'N/A',
                    $row->nombre_tecnico ?? 'N/A',
                    $row->codigo_tecnico ?? 'N/A',
                    $row->DIRECCION ?? 'N/A',
                    $row->OBS ?? 'Sin observaciones',
                    $row->SIGLASCENTRAL ?? 'N/A',
                    $row->AREA ?? 'N/A',
                    $row->FECHAINSTALACION ?? 'N/A'
                ]);
            }
        });

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}

public function RelacionBucketOrdenes(Request $request, $usbucket = null)
{
    DB::connection()->disableQueryLog();
    
    // Inicializamos las variables principales
    $idtecnico = null; 

    try {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        
        // 1. Rescate de parámetros de identificación y tiempo alineados con tu vista

        $fechain = $request->input('fechain');
        $fechafin = $request->input('fechafin');
        
        // 2. Captura de los nuevos inputs de búsqueda global e individual por columna
        $searchGlobal  = $request->input('search');        

        // 3. Consulta base incorporando el INNER JOIN con la tabla de técnicos
        $query = Expedientetecnico::join('tecnico', 'expedientetecnico.fkTecnico', '=', 'tecnico.id')
            ->where('expedientetecnico.fkTienda', $fkTienda);


        // 5. Filtro base por Rango de Fechas (si se proporcionan)
        if (!empty($fechain) && !empty($fechafin)) {
            $query->whereBetween('expedientetecnico.FECHAINSTALACION', [$fechain . ' 00:00:00', $fechafin . ' 23:59:59']);
        }

     // 6. BUSCADOR GENERAL (Filtra en múltiples columnas en la Base de Datos)
if (!empty($searchGlobal)) {
    // Si el usuario escribe exactamente 1 carácter, realiza el filtro especializado por ESTATUS
    if (strlen($searchGlobal) == 1) {
        $query->where('expedientetecnico.ESTATUS', '=', $searchGlobal);
    } else {
        // Si escribe más de un carácter, busca normalmente de forma global
        $query->where(function($q) use ($searchGlobal) {
            $q->where('expedientetecnico.Orden', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('expedientetecnico.virtual', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('expedientetecnico.NOMBRECLIENTE', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('expedientetecnico.DIRECCION', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('expedientetecnico.Tipo_servicio', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('expedientetecnico.Tipo_orden', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('expedientetecnico.SIGLASCENTRAL', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('expedientetecnico.OBS', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('expedientetecnico.AREA', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('expedientetecnico.TECNOLOGIA', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('tecnico.nombre', 'LIKE', "%{$searchGlobal}%")
              ->orWhere('tecnico.codigo', 'LIKE', "%{$searchGlobal}%");
        });
    }
}


        // 8. Selección de campos evitando colisiones de llaves duplicadas e incorporando la Paginación (15 registros)
        $relacion = $query->select(
            'expedientetecnico.*', 
            'tecnico.nombre as nombre_tecnico', 
            'tecnico.codigo as codigo_tecnico'
        )
        ->paginate(15)
        ->appends($request->all()); // Mantiene todos los filtros activos al cambiar de página

        // 9. Retorno condicional si la petición es AJAX o carga inicial de vista
        if ($request->ajax()) {
            
            return view('buckettecnico.table.buckettable', compact('relacion'))->render();
        }

        return view('buckettecnico.table.buckettable', compact('relacion'));

    } catch (\Exception $e) {
        // En caso de fallo, capturamos el error en formato JSON si es AJAX o retornamos vista controlada
        if ($request->ajax()) {
            return response()->json(['error' => 'Error al filtrar: ' . $e->getMessage()], 500);
        }
        
        $relacion = collect(); 
        return view('buckettecnico.table.buckettable', compact('relacion'))->withErrors(['error' => $e->getMessage()]);
    }
}


public function InsertarMaterialesTecnico($id)
{
    // 1. Validar que el usuario esté autenticado
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    // 2. Validar que el técnico exista
    $tecnico = Tecnico::find($id);
    if (!$tecnico) {
        return back()->with('error', 'El técnico especificado no existe.');
    }

    // 3. Obtener los materiales asociados al técnico
    $materiales = MovimientoMateriales::where('contrata', $id)->get();

    // 4. Retornar la vista con los materiales del técnico
    return view('buckettecnico.trasladarmaterial', compact('tecnico', 'materiales'));

}

public function buscarMaterialesFlexibles(Request $request)
{
    if (!Auth::check()) {
        return response()->json(['error' => 'No autorizado'], 401);
    }

    $fkTienda = session('user_fkTienda');
    
    // Captura de parámetros del frontend
    $tipoOrigen = $request->input('origen'); // 'raiz' o 'bodega'
    $almacenSeleccionado = $request->input('almacen'); // Código o nombre de la bodega/almacén
    $criterioBusqueda = trim($request->input('buscar')); // Puede ser el SKU o la SERIE

    if (empty($criterioBusqueda)) {
        return response()->json(['materiales' => []], 200);
    }

    // Determinar de forma automática si es SKU o SERIE por patrón alfanumérico o longitud
    // (Si contiene letras o tiene más de 9 caracteres, asumimos que es una Serie)
    $esSerie = preg_match('/[A-Za-z]/', $criterioBusqueda) || strlen($criterioBusqueda) > 9;

    // =========================================================================
    // 🔹 ESCENARIO A: BÚSQUEDA A NIVEL RAÍZ (Tabla SAP: materialexistentesap)
    // =========================================================================
    if ($tipoOrigen === 'raiz') {
        
        $query = DB::table('materialexistentesap')
            ->where('fkTienda', $fkTienda);

        // Aplicar filtro adaptativo según el criterio detectado
        if ($esSerie) {
            $query->where('serie', $criterioBusqueda);
        } else {
            $query->where('SKU', $criterioBusqueda);
        }

        // Si el usuario especificó un almacén raíz en particular
        if (!empty($almacenSeleccionado)) {
            $query->where('almacen', $almacenSeleccionado);
        }

        $resultados = $query->select(
                'id',
                'SKU as sku',
                'serie',
                'Lote as lote',
                'almacen',
                'CENTRO as centro',
                'ESTATUS as estatus',
                'TIPO as tipo_material',
                'unidadmedida as unidad_medida',
                'COSTO as costo_unitario',
                DB::raw('COALESCE(cantidad, 1) as cantidad_disponible')
            )
            ->get();

        return response()->json(['origen' => 'raiz', 'materiales' => $resultados], 200);
    }

    // =========================================================================
    // 🔹 ESCENARIO B: BÚSQUEDA EN BODEGA ESPECÍFICA (Tabla: movimiento_materiales)
    // =========================================================================
    else {
        // En el Kardex calculamos el stock remanente real:
        // Entradas (clases de ingreso, compras, traslados positivos) sumando, y salidas restando.
        // Si el campo clase_movimiento define el signo, adaptamos con un condicional contable CASE WHEN.
        
        $query = DB::table('movimiento_materiales')
            ->join('productos', 'movimiento_materiales.fkMateriales', '=', 'productos.id')
            ->where('movimiento_materiales.fkTienda', $fkTienda);

        // Filtrar obligatoriamente por la bodega/almacén seleccionado
        if (!empty($almacenSeleccionado)) {
            $query->where('movimiento_materiales.almacen', $almacenSeleccionado);
        }

        // Aplicar el buscador híbrido SKU / SERIE conectando al catálogo o al lote
        if ($esSerie) {
            // Si es serie, buscamos la serie a través del documento o el lote asignado al movimiento
            $query->where('movimiento_materiales.documento_material', 'LIKE', '%' . $criterioBusqueda . '%')
                  ->orWhere('movimiento_materiales.referencia', 'LIKE', '%' . $criterioBusqueda . '%');
        } else {
            // Si es misceláneo, buscamos directo por el código SKU del catálogo de productos
            $query->where('productos.codigo', $criterioBusqueda)
                  ->orWhere('movimiento_materiales.fkMateriales', $criterioBusqueda);
        }

        // Agrupamos por producto y almacén para consolidar los saldos netos contables
        $resultados = $query->select(
                'movimiento_materiales.fkMateriales as id',
                'productos.codigo as sku',
                'productos.nombre as descripcion_material',
                'movimiento_materiales.almacen',
                'movimiento_materiales.centro',
                'movimiento_materiales.unidad_medida_base as unidad_medida',
                // 🔥 MATEMÁTICA KARDEX: Sumamos entradas y restamos salidas según la clase de movimiento de tu negocio
                DB::raw("SUM(
                    CASE 
                        WHEN movimiento_materiales.clase_movimiento IN ('641', '101', '501', 'saldo_inicial') THEN movimiento_materiales.cantidad
                        WHEN movimiento_materiales.clase_movimiento IN ('642', '201', '601') THEN -movimiento_materiales.cantidad
                        ELSE movimiento_materiales.cantidad 
                    END
                ) as cantidad_disponible")
            )
            ->groupBy(
                'movimiento_materiales.fkMateriales', 
                'productos.codigo', 
                'productos.nombre', 
                'movimiento_materiales.almacen', 
                'movimiento_materiales.centro',
                'movimiento_materiales.unidad_medida_base'
            )
            // Filtramos para mostrar únicamente materiales que tengan existencias reales en la bodega
            ->having('cantidad_disponible', '>', 0)
            ->get();

        return response()->json(['origen' => 'bodega', 'materiales' => $resultados], 200);
    }
}
public function generarMemoriaFotografica(Request $request)
{
    // 1. Validar la existencia del archivo cargado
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

    // Palabras reservadas solicitadas para la auditoría de nombres
    // Palabras reservadas solicitadas en MAYÚSCULAS
    $palabrasClave = ['ANTENA', 'CONECTIVIDAD', 'MASTIL', 'SWITCH', 'POSTE_ANTES', 'POSTE_DESPUES', 'ANILLO_POSTES', 'ONT', 'OTT'];


    // Consultar el universo fotográfico cruzando con el árbol de tecnología
    $fotografiasUniverso = DB::table('expedientefotograficotecnico as ef')
        ->leftJoin('arbolmaterial as am', 'ef.fkTecnologia', '=', 'am.id')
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
                    return str_contains(strtoupper($f->fotografia), $palabra);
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

            // --- TITULO SUPERIOR DE LA MEMORIA ---
            $sheet->mergeCells('B2:L2');
            $sheet->setCellValue('B2', 'MEMORIA FOTOGRAFICA');
            $sheet->getStyle('B2')->getFont()->setBold(true)->setSize(14)->setName('Arial');
            $sheet->getStyle('B2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->mergeCells('B3:L3');
            $sheet->setCellValue('B3', strtoupper($palabra) . ' - SERVICIOS ' . strtoupper($techClean));
            $sheet->getStyle('B3')->getFont()->setBold(true)->setSize(11)->setName('Arial');
            $sheet->getStyle('B3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Bloque Informativo de la Obra (Fila 5 a Fila 8)
            $sheet->mergeCells('B5:L5');
            $sheet->setCellValue('B5', 'DATOS DE LA OBRA:');
            $sheet->getStyle('B5')->getFont()->setBold(true)->setSize(10)->setName('Arial');
            $sheet->getStyle('B5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('000000');
            $sheet->getStyle('B5')->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE));

            $sheet->setCellValue('B6', 'DIVISION:');             $sheet->setCellValue('C6', strtoupper($techClean));
            $sheet->getStyle('C6')->getFont()->setUnderline(true);
            $sheet->setCellValue('B7', 'NOMBRE DEL COORDINADOR:');  $sheet->setCellValue('C7', 'ERICK RIVAS');
            $sheet->getStyle('C7')->getFont()->setUnderline(true);
            $sheet->setCellValue('B8', 'NOMBRE DEL CONTRATISTA:');  $sheet->setCellValue('C8', 'LGB OCCIDENTE');
            $sheet->getStyle('C8')->getFont()->setUnderline(true);
            
            $sheet->setCellValue('E6', 'AREA:');                 $sheet->setCellValue('F6', 'OCCIDENTE');
            $sheet->getStyle('F6')->getFont()->setUnderline(true);
            $sheet->setCellValue('G6', 'TIPO DE OBRA:');          $sheet->setCellValue('H6', 'INSTALACION DE ANTENAS');
            $sheet->getStyle('H6')->getFont()->setUnderline(true);

            $sheet->setCellValue('G7', 'FECHA INICIO:');          $sheet->setCellValue('H7', '01/04/2026');
            $sheet->getStyle('H7')->getFont()->setUnderline(true);
            $sheet->setCellValue('G8', 'FECHA TERMINACION:');     $sheet->setCellValue('H8', '30/04/2026');
            $sheet->getStyle('H8')->getFont()->setUnderline(true);
            
            $sheet->getStyle('B6:B8')->getFont()->setBold(true)->setSize(9)->setName('Arial');
            $sheet->getStyle('E6')->getFont()->setBold(true)->setSize(9)->setName('Arial');
            $sheet->getStyle('G6:G8')->getFont()->setBold(true)->setSize(9)->setName('Arial');
            
            // Aplicar contorno externo al bloque superior
            $sheet->getStyle('B5:L8')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);

                        // --- GEOMETRÍA HORIZONTAL DE LOS 3 BLOQUES FOTOGRÁFICOS ---
            $bloquesX = [
                ['inicio' => 'B', 'medio' => 'C', 'fin' => 'D'], 
                ['inicio' => 'F', 'medio' => 'G', 'fin' => 'H'], 
                ['inicio' => 'J', 'medio' => 'K', 'fin' => 'L']  
            ];
            
            $fotoIndex = 0;
            $filaBaseFotos = 11; // La primera hilera arranca en la fila 11 exacta de la imagen

            foreach ($fotosFiltradas as $fotoItem) {
                
                $subColIndex = $fotoIndex % 3;
                $lineaMultiplo = floor($fotoIndex / 3);
                
                // Cada bloque de imágenes abarca 16 celdas de alto + 2 de espacio inferior = salto de 18
                $filaImagenInicio = $filaBaseFotos + ($lineaMultiplo * 18);
                $filaImagenFin    = $filaImagenInicio + 15; 
                $filaOrdenTexto   = $filaImagenFin + 2;     // Se posiciona en la fila 28 de la primera iteración

                $colLetras = $bloquesX[$subColIndex];
                $colIni = $colLetras['inicio'];
                $colMed = $colLetras['medio'];
                $colFin = $colLetras['fin'];

                // FUSIONAR CELDAS PARA CONTENER LA IMAGEN
                $sheet->mergeCells("{$colIni}{$filaImagenInicio}:{$colFin}{$filaImagenFin}");

                // Descarga binaria desde el Bucket de Google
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

                    // Configurar el motor de dibujo e inyectarlo centrado en el merge
                    $drawing = new Drawing();
                    $drawing->setName('Evidencia_' . $fotoItem->Orden);
                    $drawing->setPath($tempImagePath);
                    $drawing->setHeight(230); // Alto idóneo para llenar las 16 filas verticales proporcionalmente
                    $drawing->setCoordinates($colIni . $filaImagenInicio);
                    $drawing->setOffsetX(15);
                    $drawing->setOffsetY(10);
                    $drawing->setWorksheet($sheet);

                    $imagenesTemporalesABorrar[] = $tempImagePath;
                }

                // Aplicar el marco de borde negro alrededor de la celda de la imagen
                $sheet->getStyle("{$colIni}{$filaImagenInicio}:{$colFin}{$filaImagenFin}")
                      ->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);

                // --- DISEÑO PIE DE FOTO: CAJA DE LA ORDEN ---
                // Celda 1: Etiqueta "ORDEN"
                $sheet->setCellValue($colIni . $filaOrdenTexto, 'ORDEN');
                $sheet->getStyle($colIni . $filaOrdenTexto)->getFont()->setBold(true)->setSize(9)->setName('Arial');
                $sheet->getStyle($colIni . $filaOrdenTexto)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle($colIni . $filaOrdenTexto)->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);

                // Celda 2 y 3 fusionadas: Número correlativo de la Orden técnica
                $sheet->mergeCells("{$colMed}{$filaOrdenTexto}:{$colFin}{$filaOrdenTexto}");
                $sheet->setCellValue("{$colMed}{$filaOrdenTexto}", $fotoItem->Orden);
                $sheet->getStyle("{$colMed}{$filaOrdenTexto}")->getFont()->setSize(9)->setName('Arial');
                $sheet->getStyle("{$colMed}{$filaOrdenTexto}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("{$colMed}{$filaOrdenTexto}:{$colFin}{$filaOrdenTexto}")
                      ->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);

                $fotoIndex++;
            }

            // --- FORMATEO EXPENDIDO DE ANCHOS DE COLUMNA (Efecto de Calles Separadoras) ---
            $sheet->getColumnDimension('A')->setWidth(4);  // Margen izquierdo
            $sheet->getColumnDimension('B')->setWidth(12); $sheet->getColumnDimension('C')->setWidth(12); $sheet->getColumnDimension('D')->setWidth(12); // Bloque 1
            $sheet->getColumnDimension('E')->setWidth(4);  // Calle intermedia
            $sheet->getColumnDimension('F')->setWidth(12); $sheet->getColumnDimension('G')->setWidth(12); $sheet->getColumnDimension('H')->setWidth(12); // Bloque 2
            $sheet->getColumnDimension('I')->setWidth(4);  // Calle intermedia
            $sheet->getColumnDimension('J')->setWidth(12); $sheet->getColumnDimension('K')->setWidth(12); $sheet->getColumnDimension('L')->setWidth(12); // Bloque 3
            $sheet->getColumnDimension('M')->setWidth(4);  // Margen derecho
            
            $sheetIndex++;
        }

        // Si la tecnología generó reportes válidos, guardar el archivo .xlsx
        if ($sheetIndex > 0) {
            $writer = new Xlsx($spreadsheet);
            $excelPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'Memoria_Fotografica_' . $techClean . '.xlsx';
            $writer->save($excelPath);
            $zip->addFile($excelPath, 'Memoria_Fotografica_' . $techClean . '.xlsx');
        }
    }
    $zip->close();

    // Eliminar de la carpeta temporal los binarios residuales de imágenes utilizados para calcular dimensiones
    if (!empty($imagenesTemporalesABorrar)) {
        foreach ($imagenesTemporalesABorrar as $p) {
            if (file_exists($p)) { 
                @unlink($p); 
            }
        }
    }

    // Validación final de existencia física del empaquetado final
    if (!file_exists($zipPath) || filesize($zipPath) <= 22) {
        @unlink($zipPath);
        return back()->with('error', 'No se generaron memorias fotográficas. Ninguna imagen cumplió con las palabras clave.');
    }

    // Enviar el archivo binario comprimido al navegador y purgarlo de XAMPP tras finalizar la transferencia
    return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
}
private function generarExcelOmitidasMasiva(array $ordenesExcel, $expedientesRaw, $pagosEncontrados, string $tiendaId): ?string
{
    // 1. Órdenes que sí se encontraron en el expediente
    $ordenesEncontradas = $expedientesRaw->pluck('Orden')->map(fn($o) => trim((string)$o))->unique()->toArray();
    
    // 2. Órdenes faltantes
    $ordenesFaltantes = array_diff(array_map('trim', $ordenesExcel), $ordenesEncontradas);
    
    if (empty($ordenesFaltantes)) {
        return null; 
    }

    $spreadsheet = new Spreadsheet();
    
    // =====================================================================
    // HOJA 1: ÓRDENES ENCONTRADAS EN PAGOTECNICO (PERO OMITIDAS)
    // =====================================================================
    $sheetPagos = $spreadsheet->getActiveSheet();
    $sheetPagos->setTitle('En Pagos (Omitidas)');
    
    $sheetPagos->setCellValue('A1', 'ORDEN');
    $sheetPagos->setCellValue('B1', 'ESTATUS');
    $sheetPagos->setCellValue('C1', 'DESCRIPCIÓN DEL ÍTEM');
    $sheetPagos->setCellValue('D1', 'CANTIDAD');
    $sheetPagos->setCellValue('E1', 'COSTO UNITARIO');
    $sheetPagos->setCellValue('F1', 'SUBTOTAL');
    $sheetPagos->setCellValue('G1', 'OBSERVACIÓN');
    
    $sheetPagos->getStyle('A1:G1')->getFont()->setBold(true);
    $sheetPagos->getStyle('A1:G1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FFC000');

    $filaPagos = 2;
    $filaNoReportadas = 2;

    // Creamos la hoja 2 de una vez
    $sheetNoReportadas = $spreadsheet->createSheet();
    $sheetNoReportadas->setTitle('No Reportadas (Materiales)');
    
    $sheetNoReportadas->setCellValue('A1', 'ORDEN');
    $sheetNoReportadas->setCellValue('B1', 'OBSERVACIÓN');
    
    $sheetNoReportadas->getStyle('A1:B1')->getFont()->setBold(true);
    $sheetNoReportadas->getStyle('A1:B1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FF9999');

    foreach ($ordenesFaltantes as $ordenFaltante) {
        $encontroEnPagoTecnico = false;
        
        // --- BUSCAR EN PAGOTECNICO ---
        $itemsPago = $pagosEncontrados->filter(function($pago) use ($ordenFaltante) {
            return str_contains(trim((string)$pago->Orden), trim((string)$ordenFaltante));
        });

        if ($itemsPago->isNotEmpty()) {
            $encontroEnPagoTecnico = true;
            
            foreach ($itemsPago as $item) {
                $sheetPagos->setCellValue('A' . $filaPagos, $item->Orden);
                $sheetPagos->setCellValue('B' . $filaPagos, $item->Status ?? 'N/A');
                $sheetPagos->setCellValue('C' . $filaPagos, $item->Descripcion ?? 'Sin descripción');
                $sheetPagos->setCellValue('D' . $filaPagos, $item->Cantidad ?? 0);
                $sheetPagos->setCellValue('E' . $filaPagos, $item->COSTOPAGO ?? 0); 
                $sheetPagos->setCellValue('F' . $filaPagos, ($item->Cantidad ?? 0) * ($item->COSTOPAGO ?? 0));
                $sheetPagos->setCellValue('G' . $filaPagos, 'Existe en Pagos, pero no cruzó con el Expediente.');
                $filaPagos++;
            }
        }

        // --- BUSCAR EN MOVIMIENTOMATERIALES ---
        $materialesEncontrados = DB::table('movimientomateriales')
            ->where('fkTienda', $tiendaId)
            ->where('fkExpediente', 'LIKE', "%{$ordenFaltante}%") // Ajusta según tu BD, a veces se busca por Orden o por Expediente
            ->count();

        // Si no se encontró en pagotecnico NI en materiales, va a la hoja de No Reportadas
        if (!$encontroEnPagoTecnico && $materialesEncontrados == 0) {
            $sheetNoReportadas->setCellValue('A' . $filaNoReportadas, $ordenFaltante);
            $sheetNoReportadas->setCellValue('B' . $filaNoReportadas, 'No reportada en pagos ni en materiales.');
            $filaNoReportadas++;
        }
    }
    
    // Formato de moneda para la hoja 1
    if ($filaPagos > 2) {
        $sheetPagos->getStyle('E2:F' . ($filaPagos - 1))->getNumberFormat()->setFormatCode('"Q"#,##0.00');
    }
    
    // Auto-ajustar columnas de ambas hojas
    foreach (range('A', 'G') as $col) {
        $sheetPagos->getColumnDimension($col)->setAutoSize(true);
    }
    $sheetNoReportadas->getColumnDimension('A')->setAutoSize(true);
    $sheetNoReportadas->getColumnDimension('B')->setAutoSize(true);
    
    $excelTemporalPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'Ordenes_Omitidas_' . time() . '.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($excelTemporalPath);
    
    return $excelTemporalPath;
}
public function extraccionMasiva(Request $request, \App\Services\ExpedienteTecnologiaService $service)
{
    set_time_limit(0);
    ini_set('memory_limit', '1024M');
    DB::connection()->disableQueryLog();

    if (!$request->hasFile('excel_ordenes')) {
        return back()->with('error', 'No se recibió ningún archivo en el servidor.');
    }

    try {
        $spreadsheetIn = IOFactory::load($request->file('excel_ordenes')->getRealPath());
        $sheetIn = $spreadsheetIn->getActiveSheet();
        $ordenesRaw = [];

        for ($row = 2; $row <= $sheetIn->getHighestRow(); $row++) {
            $val = trim(preg_replace('/[\s\x{00a0}]+/u', ' ', (string)$sheetIn->getCell('A' . $row)->getCalculatedValue()));
            if ($val !== '') {
                $ordenesRaw[] = $val;
            }
        }
        $spreadsheetIn->disconnectWorksheets();
        unset($spreadsheetIn, $sheetIn);
    } catch (\Exception $e) {
        return back()->with('error', 'Error al leer el archivo Excel: ' . $e->getMessage());
    }

    $ordenes = array_values(array_unique($ordenesRaw));
    if (empty($ordenes)) {
        return back()->with('error', 'El archivo Excel no contiene órdenes legibles.');
    }

    $tiendaId = (int)session('user_fkTienda');
    $tecnologias = $service->procesarPorTecnologia($ordenes, $tiendaId);

    if (empty($tecnologias)) {
        return back()->with('error', 'No se encontraron datos de mano de obra ni materiales para las órdenes ingresadas.');
    }

    $zipFileName = 'Extraccion_Tecnologias_' . date('Ymd_His') . '.zip';
    $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipFileName;
    $zip = new ZipArchive();

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return back()->with('error', 'No se pudo inicializar ZipArchive.');
    }

    // 1.A Libro Excel consolidado (Resumen MO + Resumen Materiales + Hoja por Tecnología)
    $spreadsheet = new Spreadsheet();

    $sheetMO = $spreadsheet->getActiveSheet();
    $sheetMO->setTitle('Resumen Mano de Obra');
    $sheetMO->fromArray(['Tecnología', 'SKU', 'Descripción', 'Cantidad', 'Costo', 'Subtotal'], null, 'A1');
    $sheetMO->getStyle('A1:F1')->getFont()->setBold(true);
    $filaMO = 2;

    $sheetMat = $spreadsheet->createSheet();
    $sheetMat->setTitle('Resumen Materiales');
    $sheetMat->fromArray(['Tecnología', 'SKU', 'Descripción', 'Cantidad', 'Costo', 'Subtotal'], null, 'A1');
    $sheetMat->getStyle('A1:F1')->getFont()->setBold(true);
    $filaMat = 2;

    foreach ($tecnologias as $tecNombre => $dataTec) {
        foreach ($dataTec['resumen_mo'] as $item) {
            $sheetMO->fromArray([
                $tecNombre, $item['sku'], $item['descripcion'],
                $item['cantidad'], round($item['costo'], 2), round($item['subtotal'], 2)
            ], null, 'A' . $filaMO++);
        }

        foreach ($dataTec['resumen_mat'] as $item) {
            $sheetMat->fromArray([
                $tecNombre, $item['sku'], $item['descripcion'],
                $item['cantidad'], round($item['costo'], 2), round($item['subtotal'], 2)
            ], null, 'A' . $filaMat++);
        }

        // Hoja individual por Tecnología (Orden, SKU, Descripción, Cantidad, Costo, Subtotal)
        $tituloHoja = substr(preg_replace('/[\\\\\/\?\*\[\]\:]/', '', $tecNombre), 0, 31) ?: 'TECNOLOGIA';
        $sheetTec = $spreadsheet->createSheet();
        $sheetTec->setTitle($tituloHoja);
        $sheetTec->fromArray(['Orden', 'SKU', 'Descripción', 'Cantidad', 'Costo', 'Subtotal'], null, 'A1');
        $sheetTec->getStyle('A1:F1')->getFont()->setBold(true);

        $filaTec = 2;
        foreach ($dataTec['detalle_items'] as $det) {
            $sheetTec->fromArray([
                $det['orden'],
                $det['sku'],
                $det['descripcion'],
                $det['cantidad'],
                round($det['costo'], 2),
                round($det['subtotal'], 2)
            ], null, 'A' . $filaTec++);
        }

        if ($filaTec > 2) {
            $sheetTec->getStyle("E2:F" . ($filaTec - 1))->getNumberFormat()->setFormatCode('"Q"#,##0.00');
        }
    }

    if ($filaMO > 2) $sheetMO->getStyle("E2:F" . ($filaMO - 1))->getNumberFormat()->setFormatCode('"Q"#,##0.00');
    if ($filaMat > 2) $sheetMat->getStyle("E2:F" . ($filaMat - 1))->getNumberFormat()->setFormatCode('"Q"#,##0.00');

    $excelTempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'Reporte_Tecnologias_' . uniqid() . '.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($excelTempPath);
    $zip->addFile($excelTempPath, 'Reporte_Expedientes_Por_Tecnologia.xlsx');

    $spreadsheet->disconnectWorksheets();
    unset($spreadsheet, $writer);
    gc_collect_cycles();

    // 1.B Generar también el Excel dinámico (Pivot) por cada Tecnología
    $metaPivot = $service->obtenerMetadatosPivot($ordenes, $tiendaId);
    $archivosPivotTemp = [];

    foreach ($tecnologias as $tecNombre => $dataTec) {
        $rutaPivot = $this->generarExcelPivotTecnologia($tecNombre, $dataTec, $metaPivot);
        $nombreLimpioTec = preg_replace('/[^A-Za-z0-9_\-]/', '_', $tecNombre);
        $zip->addFile($rutaPivot, "Reporte_Pivot_{$nombreLimpioTec}.xlsx");
        $archivosPivotTemp[] = $rutaPivot;
    }
    unset($metaPivot, $tecnologias);
    gc_collect_cycles();

    // 2. Evidencias fotográficas (usando cursor para no saturar RAM)
    $ordenes8 = array_map(fn($o) => substr(preg_replace('/[^0-9]/', '', $o), 0, 8), $ordenes);
    $nombreBucket = 'sistema-pv-imagenes-tienda';
    $fotosContador = 0;

    $cursorFotos = DB::table('expedientefotograficotecnico')
        ->where('fkTienda', $tiendaId)
        ->whereIn(DB::raw("SUBSTRING(REGEXP_REPLACE(Orden, '[^0-9]', ''), 1, 8)"), $ordenes8)
        ->select('Orden', 'fotografia')
        ->cursor();

    foreach ($cursorFotos as $foto) {
        $urlCompleta = $foto->fotografia;
        $pathBucket = str_contains($urlCompleta, $nombreBucket)
            ? ltrim(substr($urlCompleta, strpos($urlCompleta, $nombreBucket) + strlen($nombreBucket)), '/')
            : ltrim((string)parse_url($urlCompleta, PHP_URL_PATH), '/');

        if ($pathBucket !== '' && Storage::disk('gcs_images')->exists($pathBucket)) {
            $imageContent = Storage::disk('gcs_images')->get($pathBucket);
            $nombreArchivoOriginal = pathinfo($pathBucket, PATHINFO_BASENAME);
            $zip->addFromString("fotografias/Orden_{$foto->Orden}/{$nombreArchivoOriginal}", $imageContent);
            unset($imageContent);
            $fotosContador++;
        }
    }

    $zip->close();

    if (file_exists($excelTempPath)) @unlink($excelTempPath);
    foreach ($archivosPivotTemp as $tmpPivot) {
        if (file_exists($tmpPivot)) @unlink($tmpPivot);
    }

    session()->flash('notificacion_extraccion', [
        'pago'       => 'Pago Técnico OK',
        'materiales' => 'Reportes de Tecnologías Generados OK',
        'fotos'      => $fotosContador > 0 ? "Fotografías OK ({$fotosContador} descargadas)" : "Fotografías: No descargado"
    ]);

    return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
}


    private function generarExcelPivotTecnologia(string $nombreTec, array $dataTec, array $metaPivot): string
{
    $spreadsheet = new Spreadsheet();
    $expedientesMeta = $metaPivot['expedientes'];
    $unidadesMap     = $metaPivot['unidades'];
    $periodoTexto    = $metaPivot['periodo'];

    $columnasBase = [
        'No', 'Orden', 'virtual', 'Status', 'Tipo_servicio', 'Tipo_orden',
        'NOMBRECLIENTE', 'DIRECCION', 'OBS', 'SIGLASCENTRAL', 'AREA', 'FECHAINSTALACION', 'TECNICO'
    ];

    $moPorOrden = [];
    $descripcionesMO = [];
    $matPorOrden = [];
    $skusMat = [];

    foreach ($dataTec['detalle_items'] as $item) {
        $ord = $item['orden'];
        if ($item['tipo'] === 'Mano de Obra') {
            $desc = trim($item['descripcion']);
            $descripcionesMO[$desc] = true;
            $moPorOrden[$ord][$desc] = ($moPorOrden[$ord][$desc] ?? 0) + $item['cantidad'];
        } else {
            $sku = trim($item['sku']);
            $skusMat[$sku] = true;
            $matPorOrden[$ord][$sku][] = [
                'cantidad' => $item['cantidad'],
                'serie'    => trim((string)($item['serie'] ?? '')),
            ];
        }
    }

    $listaDescripcionesMO = array_keys($descripcionesMO);
    $listaSkusMat = array_keys($skusMat);
    $todasOrdenesTec = array_unique(array_merge(array_keys($moPorOrden), array_keys($matPorOrden)));

    // HOJA 1: MANO DE OBRA
    $sheetMO = $spreadsheet->getActiveSheet();
    $sheetMO->setTitle('Mano de Obra');
    $sheetMO->fromArray(array_merge($columnasBase, $listaDescripcionesMO), null, 'A1');
    $sheetMO->getStyle('A1:' . $sheetMO->getHighestColumn() . '1')->getFont()->setBold(true);

    $filaMO = 2;
    foreach ($todasOrdenesTec as $ord) {
        $exp = $expedientesMeta[$ord] ?? null;
        $tieneMO = isset($moPorOrden[$ord]);
        $obs = $exp['obs'] ?? '';
        if (!$tieneMO) {
            $obs = $obs !== '' ? "$obs | SIN ESPECIFICAR MANO DE OBRA" : 'SIN ESPECIFICAR MANO DE OBRA';
        }

        $row = [
            $filaMO - 1, $ord, $exp['virtual'] ?? '', $exp['status'] ?? 'A',
            $exp['tipo_servicio'] ?? '', $exp['tipo_orden'] ?? '', $exp['cliente'] ?? '',
            $exp['direccion'] ?? '', $obs, $exp['siglas_central'] ?? '',
            $exp['area'] ?? '', $exp['fecha_instalacion'] ?? '', $exp['tecnico'] ?? '',
        ];

        foreach ($listaDescripcionesMO as $descCol) {
            $row[] = $moPorOrden[$ord][$descCol] ?? '';
        }

        $sheetMO->fromArray($row, null, 'A' . $filaMO++);
    }

    // HOJA 2: MATERIALES (desglose de series por fila)
    $sheetMat = $spreadsheet->createSheet();
    $sheetMat->setTitle('Materiales');
    $sheetMat->fromArray(array_merge($columnasBase, $listaSkusMat), null, 'A1');
    $sheetMat->getStyle('A1:' . $sheetMat->getHighestColumn() . '1')->getFont()->setBold(true);

    $filaMat = 2;
    foreach ($todasOrdenesTec as $ord) {
        if (!isset($matPorOrden[$ord])) continue;
        $exp = $expedientesMeta[$ord] ?? null;

        $baseRow = [
            $exp['id'] ?? ($filaMat - 1), $ord, $exp['virtual'] ?? '', $exp['status'] ?? 'A',
            $exp['tipo_servicio'] ?? '', $exp['tipo_orden'] ?? '', $exp['cliente'] ?? '',
            $exp['direccion'] ?? '', $exp['obs'] ?? '', $exp['siglas_central'] ?? '',
            $exp['area'] ?? '', $exp['fecha_instalacion'] ?? '', $exp['tecnico'] ?? '',
        ];

        $seriados = [];
        $miscelaneos = [];
        $maxFilas = 1;

        foreach ($listaSkusMat as $skuCol) {
            if (!isset($matPorOrden[$ord][$skuCol])) continue;
            $seriesValidas = [];
            $sumaCant = 0;

            foreach ($matPorOrden[$ord][$skuCol] as $mov) {
                $sUpper = strtoupper($mov['serie']);
                if ($mov['serie'] !== '' && $sUpper !== 'N/A' && $sUpper !== 'S/N' && $sUpper !== '0' && $sUpper !== '-') {
                    $seriesValidas[] = $mov['serie'];
                } else {
                    $sumaCant += $mov['cantidad'];
                }
            }

            if (!empty($seriesValidas)) {
                $seriados[$skuCol] = $seriesValidas;
                $maxFilas = max($maxFilas, count($seriesValidas));
            } else {
                $miscelaneos[$skuCol] = $sumaCant;
            }
        }

        for ($i = 0; $i < $maxFilas; $i++) {
            $rowMat = $baseRow;
            foreach ($listaSkusMat as $skuCol) {
                if (isset($seriados[$skuCol])) {
                    $rowMat[] = $seriados[$skuCol][$i] ?? '';
                } elseif (isset($miscelaneos[$skuCol])) {
                    $rowMat[] = ($i === 0) ? $miscelaneos[$skuCol] : '';
                } else {
                    $rowMat[] = '';
                }
            }
            $sheetMat->fromArray($rowMat, null, 'A' . $filaMat++);
        }
    }

    // HOJA 3: RESUMEN DE COBROS
    $sheetRes = $spreadsheet->createSheet();
    $sheetRes->setTitle('Resumen de Cobros');

    $sheetRes->setCellValue('B2', 'CUADRO DE COSTOS INSTALACIONES SERVICIOS ' . strtoupper($nombreTec));
    $sheetRes->setCellValue('B3', 'REGION: OCCIDENTE');
    $sheetRes->setCellValue('B4', $periodoTexto);
    $sheetRes->getStyle('B2:B4')->getFont()->setBold(true);

    $sheetRes->mergeCells('B6:G6');
    $sheetRes->setCellValue('B6', 'REPORTE DE MANO DE OBRA');
    $sheetRes->getStyle('B6')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
    $sheetRes->getStyle('B6')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FF0000');
    $sheetRes->getStyle('B6')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

    $sheetRes->fromArray(['No', 'DESCRIPCION', 'UNIDAD', 'CANTIDAD REALIZADA', 'PRECIO MANO DE OBRA/UNIDAD', 'TOTAL DE MANO DE OBRA'], null, 'B7');
    $sheetRes->getStyle('B7:G7')->getFont()->setBold(true);

    $filaRes = 8;
    $num = 1;
    foreach ($dataTec['resumen_mo'] as $moRes) {
        $unidad = $unidadesMap[$moRes['sku']] ?? 'UNIDAD';
        $sheetRes->setCellValue('B' . $filaRes, $num++);
        $sheetRes->setCellValue('C' . $filaRes, $moRes['descripcion']);
        $sheetRes->setCellValue('D' . $filaRes, $unidad);
        $sheetRes->setCellValue('E' . $filaRes, $moRes['cantidad']);
        $sheetRes->setCellValue('F' . $filaRes, round($moRes['costo'], 2));
        $sheetRes->setCellValue('G' . $filaRes, "=E{$filaRes}*F{$filaRes}");
        $filaRes++;
    }

    $fTotalMO  = $filaRes + 2;
    $fTotalMes = $fTotalMO + 2;
    $fIva      = $fTotalMes + 1;
    $fConIva   = $fIva + 1;
    $ultimaFilaTabla = max(8, $filaRes - 1);

    $sheetRes->setCellValue("E{$fTotalMO}", 'TOTAL MANO DE OBRA');
    $sheetRes->setCellValue("G{$fTotalMO}", "=SUM(G8:G{$ultimaFilaTabla})");

    $sheetRes->setCellValue("E{$fTotalMes}", 'TOTAL DEL MES');
    $sheetRes->setCellValue("G{$fTotalMes}", "=G{$fTotalMO}");

    $sheetRes->setCellValue("E{$fIva}", 'IVA 12%');
    $sheetRes->setCellValue("G{$fIva}", "=G{$fTotalMes}*0.12");

    $sheetRes->setCellValue("E{$fConIva}", 'TOTAL CON IVA');
    $sheetRes->setCellValue("G{$fConIva}", "=G{$fTotalMes}+G{$fIva}");

    $sheetRes->getStyle("E{$fTotalMO}:G{$fConIva}")->getFont()->setBold(true);

    $tempPivotPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'Pivot_' . uniqid() . '.xlsx';
    $writer = new Xlsx($spreadsheet);
    $writer->save($tempPivotPath);

    $spreadsheet->disconnectWorksheets();
    unset($spreadsheet, $writer);
    gc_collect_cycles();

    return $tempPivotPath;
}



public function extraccionMasiva1(Request $request)
{
    // 1. Validar la existencia del archivo cargado
    if (!$request->hasFile('excel_ordenes')) {
        return back()->with('error', 'No se recibió ningún archivo en el servidor.');
    }

    $file = $request->file('excel_ordenes');
    $path = $file->getRealPath();
    $ordenesRaw = [];
    
    try {
        // 2. Cargar el lector de PhpSpreadsheet para abrir el archivo .xlsx nativo
        $spreadsheet = IOFactory::load($path);
        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();

        // Recorrer TODAS las filas de la columna A (desde la fila 2 hasta la última)
        for ($row = 2; $row <= $highestRow; $row++) {
            // getCalculatedValue garantiza leer el valor real aunque la celda tenga formato numérico o de texto
            $valorCelda = $worksheet->getCell('A' . $row)->getCalculatedValue();
            
            // Limpieza absoluta de espacios en blanco normales e invisibles (caracteres no-rompibles)
            $valorCelda = trim(preg_replace('/[\s\x{00a0}]+/u', ' ', $valorCelda));

            if ($valorCelda !== '' && !is_null($valorCelda)) {
                $ordenesRaw[] = (string)$valorCelda; // Forzar a tipo String para evitar fallos en base de datos
            }
        }
    } catch (\Exception $e) {
        return back()->with('error', 'Error al leer el formato del archivo Excel: ' . $e->getMessage());
    }

    // Quitar duplicados y limpiar el índice del arreglo
    $ordenes = array_values(array_unique($ordenesRaw));

    if (empty($ordenes)) {
        return back()->with('error', 'El archivo Excel no contiene ninguna orden legible en la primera columna.');
    }

    // 3. Consultar Base de Datos mediante el Triple Cruce de Tablas usando la lista completa
    $registrosPagos = DB::table('pagotecnico')->whereIn('Orden', $ordenes)->get();
    
    if ($registrosPagos->isEmpty()) {
        return back()->with('error', 'Ninguna de las órdenes ingresadas en tu archivo existe en la tabla pagotecnico.');
    }

    // Volver a mapear las órdenes que sí se encontraron para amarrar los expedientes y fotos
    $ordenesEncontradas = $registrosPagos->pluck('Orden')->unique()->toArray();

    // Obtener los IDs de la tabla puente 'expedientetecnico' usando las órdenes validadas
// Extraer materiales incluyendo la Orden del expediente y el ID del árbol de materiales (tecnología)
$movimientos = DB::table('movimientomateriales as mm')
    ->join('expedientetecnico as ex', 'ex.id', '=', 'mm.fkExpediente')
    ->leftJoin('MaterialManoObra as mamo', 'mm.SKU', '=', 'mamo.SKU')
    ->leftJoin('arbolmaterial as abmamo', 'mm.fkTecnologiaarbol', '=', 'abmamo.id')
    ->leftJoin('tecnico as t', 'mm.fkTecnico', '=', 't.id')
    ->where('mm.fkTienda', session('user_fkTienda'))
    ->whereIn('ex.Orden', $ordenesEncontradas)
    // 1. Añadimos distinct() para obligar a MySQL a limpiar los duplicados del JOIN
    ->distinct() 
    ->select([
        'ex.id as expediente_id',
        'ex.Orden as orden_tecnica',
        'ex.virtual',
        'ex.Status as expediente_status',
        'ex.Tipo_servicio',
        'ex.Tipo_orden',
        'ex.NOMBRECLIENTE',
        'ex.DIRECCION',
        'ex.OBS as expediente_obs',
        'ex.SIGLASCENTRAL',
        'ex.AREA',
        'ex.FECHAINSTALACION',
        'abmamo.nombre as Tecnologia',
        'mm.ESTATUS as movimiento_estatus',
        'mm.SKU',
        'mamo.Descripcion',
        'mamo.TIPO',
        'mamo.CATEGORIA',
        // 2. IMPORTANTE: Si la duplicación persiste, remueve 'mm.id' o aplica un MAX(mm.id)
        'mm.id as movimiento_id', 
        'mm.serie',
        'mm.MAC1',
        'mm.MAC2',
        't.nombre as tecnico_nombre', 't.codigo as tecnico_codigo', 't.especialidad as tecnico_esp', // Datos adicionales del técnico para enriquecer el reporte
        'mm.MAC3',
        // COSTO basado en la auditoría
        DB::raw("CASE 
            WHEN mamo.SKU IS NULL THEN NULL 
            WHEN mamo.CATEGORIA = 'MANO DE OBRA' THEN mamo.CATEGORIACOBRO 
            ELSE mamo.CATEGORIACOBRO 
        END AS COSTO"),
        // EVALUACIÓN DE UNIDAD DE MEDIDA DESDE EL CATÁLOGO MAESTRO (mamo)
        DB::raw("CASE 
            WHEN mamo.SKU IS NULL THEN NULL 
            WHEN mamo.unidadmedida = '' OR mamo.unidadmedida IS NULL THEN 'UNIDAD' 
            ELSE mamo.unidadmedida 
        END AS unidadmedida_auditada")
    ])
    ->get();





    
    // Obtener TODAS las evidencias fotográficas del grupo de órdenes
    $fotografias = DB::table('expedientefotograficotecnico')->whereIn('Orden', $ordenesEncontradas)->get();

    // Variables de control de estados para la notificación Flash
    $pagoTecnicoStatus = 'Pago Técnico OK';
    $movimientosStatus = $movimientos->count() > 0 ? 'Movimiento Materiales OK' : 'Movimiento Materiales: No descargado (Sin registros)';
    $fotosContador = 0;

    // 4. Crear el archivo ZIP temporal
    $zipFileName = 'Extraccion_Masiva_GCS_' . date('Ymd_His') . '.zip';
    $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipFileName; 

    $zip = new ZipArchive;

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        
        // --- ARCHIVO 1: CSV de Reporte Órdenes de Pago ---
        $csvPagosHandle = fopen('php://memory', 'r+');
        fprintf($csvPagosHandle, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($csvPagosHandle, ['id', 'Orden', 'SKU', 'Descripcion', 'Cantidad', 'COSTOPAGO', 'Naturaleza', 'Status']);
        foreach ($registrosPagos as $p) {
            fputcsv($csvPagosHandle, [$p->id, $p->Orden, $p->SKU, $p->Descripcion, $p->Cantidad, $p->COSTOPAGO, $p->Naturaleza, $p->Status]);
        }
        rewind($csvPagosHandle);
        $zip->addFromString('reporte_ordenes.csv', stream_get_contents($csvPagosHandle));
        fclose($csvPagosHandle);

        // --- ARCHIVO 2: CSV de Reporte de Materiales ---
            if ($movimientos->count() > 0) {
            $csvMatHandle = fopen('php://memory', 'r+');
             fprintf($csvMatHandle, chr(0xEF).chr(0xBB).chr(0xBF));
   // 1. Cabecera expandida con toda la estructura de columnas solicitada
   // 1. Cabecera incluyendo las nuevas columnas del Técnico
    fputcsv($csvMatHandle, [
        'id_expediente', 'Orden', 'virtual', 'Status', 'Tipo_servicio', 'Tipo_orden', 
        'NOMBRECLIENTE', 'DIRECCION', 'OBS', 'SIGLASCENTRAL', 'AREA', 'FECHAINSTALACION', 
        'Tecnologia', 'Estatus_Mov', 'SKU', 'Descripcion', 'TIPO', 'COSTO', 
        'CATEGORIA', 'id_movimiento', 'serie', 'MAC1', 'MAC2', 'MAC3',
        'Tecnico_Nombre', 'Tecnico_Codigo', 'Tecnico_Especialidad', 'unidadmedida' // Nuevas columnas en cabecera
    ]);
    
    // 2. Volcado de datos mapeando los nuevos alias del Técnico
    foreach ($movimientos as $m) {
        fputcsv($csvMatHandle, [
            $m->expediente_id,
            $m->orden_tecnica,
            $m->virtual,
            $m->expediente_status,
            $m->Tipo_servicio,
            $m->Tipo_orden,
            $m->NOMBRECLIENTE,
            $m->DIRECCION,
            $m->expediente_obs,
            $m->SIGLASCENTRAL,
            $m->AREA,
            $m->FECHAINSTALACION,
            $m->Tecnologia,
            $m->movimiento_estatus,
            $m->SKU,
            $m->Descripcion,
            $m->TIPO,
            $m->COSTO,
            $m->CATEGORIA,
            $m->movimiento_id,
            $m->serie,
            $m->MAC1,
            $m->MAC2,
            $m->MAC3,
            $m->tecnico_nombre, // Variable agregada
            $m->tecnico_codigo, // Variable agregada
            $m->tecnico_esp,    // Variable agregada
            $m->unidadmedida_auditada
        ]);
    }
    
            rewind($csvMatHandle);
            $zip->addFromString('reporte_movimientos.csv', stream_get_contents($csvMatHandle));
            fclose($csvMatHandle);
        }

        // --- SECCIÓN 3: Descarga de Evidencias desde Google Cloud Storage (gcs_images) ---
        $nombreBucket = 'sistema-pv-imagenes-tienda';

        foreach ($fotografias as $foto) {
            $urlCompleta = $foto->fotografia;
            $pathBucket = $urlCompleta;

            if (str_contains($urlCompleta, $nombreBucket)) {
                $posicionBucket = strpos($urlCompleta, $nombreBucket);
                $pathBucket = substr($urlCompleta, $posicionBucket + strlen($nombreBucket));
                $pathBucket = ltrim($pathBucket, '/');
            } else {
                $pathBucket = ltrim(parse_url($urlCompleta, PHP_URL_PATH), '/');
            }

            if (Storage::disk('gcs_images')->exists($pathBucket)) {
                $imageContent = Storage::disk('gcs_images')->get($pathBucket);
                $nombreArchivoOriginal = pathinfo($pathBucket, PATHINFO_BASENAME);
                
                // Clasificación interna organizada en subcarpetas por número de Orden
                $nombreArchivoInterno = "fotografias/Orden_{$foto->Orden}/" . $nombreArchivoOriginal;
                
                $zip->addFromString($nombreArchivoInterno, $imageContent);
                $fotosContador++;
            }
        }

        $zip->close();
    } else {
        return back()->with('error', 'Error del sistema: No se pudo inicializar la librería de compresión ZipArchive.');
    }

    if (!file_exists($zipPath) || filesize($zipPath) <= 22) { 
        @unlink($zipPath);
        return back()->with('error', 'El archivo final se generó vacío.');
    }

    $fotosStatus = $fotosContador > 0 ? "Fotografías OK ({$fotosContador} descargadas)" : "Fotografías: No descargado";
    
    session()->flash('notificacion_extraccion', [
        'pago' => $pagoTecnicoStatus,
        'materiales' => $movimientosStatus,
        'fotos' => $fotosStatus
    ]);

    return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
}




        public function bucket($id)
    {
        DB::connection()->disableQueryLog();
        try {
                            if(!Auth::check()){
            return redirect()->route('login');
        }

            DB::beginTransaction();

            $fkTienda = session('user_fkTienda');
            $tecnicos=Tecnico::where('id',$id)->get();
            $expediente=Expedientetecnico::where('fkTienda',$fkTienda)->where('fkTecnico',$id)->get();

            DB::commit();

            return view('buckettecnico.index', compact('tecnicos','expediente'));
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar tecnico: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al actualizar el tecnico.');
        }


    }

    
    public function show($id)
    {
        // Lógica para mostrar un cliente específico
        $cliente = Cliente::find($id);
        return redirect()->route('clientes.index')->with('success', 'Cliente registrado');
    }
    public function edit($id){
                try{
                                    if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');
        $rol = Role::all();
        $documentos=Documento::all();
        $tecnico=Tecnico::where('id',$id)
        ->first();

$tienda = DB::table('usuario_tienda as us')
    ->select('ti.Nombre', 'ti.idTienda')
    ->join('users as u', 'u.id', '=', 'us.fkUsuario')
    ->join('tecnico as t', 't.fkTienda', '=', 'us.fkTienda')
    ->join('tienda as ti', 'ti.idTienda', '=', 't.fkTienda')
    ->where('t.id', $id)
    ->distinct()
    ->get();

// Verificar si hay resultados
if ($tienda->isEmpty()) {
    // Manejar el caso cuando no hay tiendas
    $tienda = collect(); // Crear colección vacía
}


    $users=DB::table('users as u')
    ->join('usuario_tienda as ut', 'ut.fkUsuario','=','u.id','left')
    ->where('fkTienda',$fkTienda)
    ->get();


        return view('tecnico.edit', compact('tecnico','rol','documentos','users','tienda','id'));
                }catch(Exception $e){
                return response()->json(['error' => $e->getMessage()], 400);

        }
    }
    public function create()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');
        $rol = Role::all();
        $documentos=Documento::all();


    $users=DB::table('users as u')
    ->join('usuario_tienda as ut', 'ut.fkUsuario','=','u.id','left')
    ->where('fkTienda',$fkTienda)
    ->get();


        if ($Estatus == 'ER') {
                    $tecnico = Tienda::all();
                } else {
                    $tecnico = Tienda::where('idTienda',$fkTienda)->get();
                };



        return view('tecnico.create', compact('tecnico','rol','documentos','users'));
    }

public function prepararimagen($request){

    $request->validate([
        'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
    ]);
    
    $file = $request->file('image');
    $manager = new ImageManager(new Driver());

    $image = $manager->read($file->getPathname())
                     ->resize(800, 800, function ($constraint) {
                         $constraint->aspectRatio();
                         $constraint->upsize();
                     });

    // Convert to WebP y definir la ruta virtual del bucket
    $filename = 'tecnico_' . time() . '.webp';
    $path = 'tecnicos/' . $filename; // Se guardará en gs://sistema-pv-imagenes-tienda/tecnicos/
    $webpEncoder = new WebpEncoder(quality: 80);

    // 1. Guardar la imagen procesada directamente en Google Cloud Storage
    Storage::disk('gcs_images')->put($path, (string) $image->encode($webpEncoder));

    // 2. OBLIGATORIO: Retornamos la ruta para que tu controlador la guarde en la BD
    return $path;
}


    public function store(Request $request)
    {
$lockKey = 'tecnico_create' . auth()->id();
    if (!Cache::add($lockKey, true, 10)) {
        return redirect()->back()->with('error', 'La venta ya se está procesando. Por favor, espera.');
    }

        try {

 DB::beginTransaction();

$fkTienda      = session('user_fkTienda');
$tiendaDestino = $request->tienda ?? $fkTienda;

// Procesar imagen y convertir a BLOB
$file    = $request->file('image');
$manager = new ImageManager(new Driver());

$image = $manager->read($file->getPathname())
    ->resize(800, 800, function ($constraint) {
        $constraint->aspectRatio();
        $constraint->upsize();
    });

$webpEncoder = new WebpEncoder(quality: 80);
$imageBlob   = $image->encode($webpEncoder);

// 1. Crear persona
$persona = Persona::create([
    'razon_social'     => $request->razon_social,
    'direccion'        => $request->direccion,
    'tipo_persona'     => $request->tipo_persona,
    'estado'           => 1,
    'documento_id'     => $request->documento_id,
    'numero_documento' => $request->numero_documento,
    'telefono'         => $request->telefono,
    'created_at'       => now(),
]);

// 2. Crear usuario
$fieldHash = Hash::make($request->password);
$request->merge(['password' => $fieldHash]);

$user = User::create([
    'fkTienda'   => $tiendaDestino,
    'logo'       => $imageBase64 ?? null,
    'name'       => $request->razon_social,
    'email'      => $request->email,
    'password'   => $fieldHash,
    'created_at' => now(),
]);

$user->assignRole($request->role);

// 3. Crear técnico guardando la instancia en $tecnico y vinculando fkuser + en_planilla
$enPlanilla = $request->boolean('en_planilla') ? 1 : 0;

$tecnico = $persona->tecnico()->create([
    'fkpersona'    => $persona->id,
    'fkuser'       => $user->id,
    'nombre'       => $persona->razon_social,
    'fkTienda'     => $tiendaDestino,
    'codigo'       => $request->numero_eta,
    'especialidad' => $request->especialidad,
    'logo'         => $imageBlob,
    'en_planilla'  => $enPlanilla,
]);

// 4. Si ingresa a planilla, registrar en empleados
if ($enPlanilla === 1) {
    DB::table('empleados')->updateOrInsert(
        [
            'fkpersona' => $persona->id,
            'fkTienda'  => $tiendaDestino,
        ],
        [
            'fkuser'                     => $user->id,
            'fktecnico'                  => $tecnico->id,
            'codigo_empleado'            => $tecnico->codigo ?: ('EMP-' . str_pad($persona->id, 4, '0', STR_PAD_LEFT)),
            'puesto'                     => 'Técnico ' . ($tecnico->especialidad ?: 'General'),
            'fecha_ingreso'              => $request->input('fecha_ingreso', now()->toDateString()),
            'numero_afiliacion_igss'     => $request->input('numero_afiliacion_igss'),
            'salario_base_mensual'       => $request->input('salario_base_mensual', 3500.00),
            'bonificacion_incentivo'     => $request->input('bonificacion_incentivo', 250.00),
            'aplica_igss'                => 1,
            'tipo_pago'                  => 'QUINCENAL',
            'dias_vacaciones_acumulados' => 15.00,
            'estado'                     => 1,
            'updated_at'                 => now(),
            'created_at'                 => now(),
        ]
    );
}



            usuariotienda::create(array_merge([
                'fkUsuario'=>$user->id,
                'fkTienda'=>$request->tienda,
                'Estatus'=>$request->Estatus,
                'FechaIngreso'=>now(),
                'created_at'=>now()
            ]));

            DB::commit();
            Cache::forget($lockKey);
            return redirect()->route('tecnico.lista')->with('success', 'Tecnico registrado');

        } catch (Exception $e) {
            Cache::forget($lockKey);
            DB::rollBack();
            Log::error('Error al registrar cliente: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al registrar el cliente.');
        }

        

    }

    public function exist(Request $request)
{
    if (!Auth::check()) {
        return response()->json(['error' => 'Sesión expirada.'], 401);
    }

    // 1. Validación correcta de Laravel antes de abrir transacciones
    $request->validate([
        'idtecnico' => 'required',
        'tienda'    => 'required',
        'email'     => 'nullable|email|unique:users,email,' . $request->user, // Evita colisiones de correo
    ], [
        'email.unique' => 'El correo electrónico ya existe en el sistema, por favor elige uno nuevo.'
    ]);

    try {
        DB::beginTransaction();

        // 2. Buscar la Persona (esta sí debe existir obligatoriamente)
        $idpersona = Tecnico::where('id', $request->idtecnico)->value('fkpersona');
        $persona = Persona::findOrFail($idpersona);

        $persona->update([
            'telefono' => $request->telefono,
            'updated_at' => now()
        ]);

        // 3. BUSCAR O CREAR el técnico vinculado a esa persona
        $tecnico = Tecnico::updateOrCreate(
            ['fkpersona' => $persona->id], 
            [
                'nombre'       => $persona->razon_social, 
                'fkTienda'     => $request->tienda,
                'codigo'       => $request->numero_eta,
                'especialidad' => $request->especialidad,
                'fkuser'       => $request->user,
                'updated_at'   => now()
            ]
        );

        // 4. PROCESAR IMAGEN: Únicamente si el archivo fue enviado y es válido
        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            
            $file = $request->file('image');
            $manager = new ImageManager(new Driver());

            // Lectura mediante RealPath e Intervention Image V3 API
            $image = $manager->read($file->getRealPath());
            
            // Redimensionar proporcionalmente a 300x300 (Reemplaza de forma nativa a upsize y aspectRatio)
            $image->resizeDown(300, 300);

            // Codificación a WebP con calidad al 50%
            $encoded = $image->toWebp(50);

            // Convertimos el buffer codificado de Intervention V3 a Base64 para guardarlo en la columna 'logo'
            $imageBase64 = 'data:image/webp;base64,' . base64_encode((string)$encoded);

            // Actualizamos el campo logo con el nuevo WebP Base64 optimizado
            $tecnico->update(['logo' => $imageBase64]);
        }
        // 💡 ELSE SILENCIOSO: Si no se envía imagen, el campo 'logo' conserva intacto su valor previo en la DB.

        DB::commit();

        return redirect()->route('tecnico.lista')->with('success', 'Técnico registrado correctamente.');

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error en Exist: ' . $e->getMessage());
        return response()->json(['error' => 'Error interno en el servidor: ' . $e->getMessage()], 500);
    }
}


public function obtenerdetalless(Request $request)
{
    try {
        DB::connection()->disableQueryLog();

        if (!Auth::check()) {
            return response()->json(['error' => 'Sesión expirada'], 401);
        }

        $fkTienda     = session('user_fkTienda');
        $param        = (int) $request->input('parametros'); // ID de expedientetecnico
        $modo         = $request->input('modo', 'inicial');
        $storageVacio = $request->boolean('storage_vacio', false);

        $expediente = DB::table('expedientetecnico')->where('id', $param)->first();
        if (!$expediente) {
            return response()->json(['items' => [], 'fuente' => 'vacio']);
        }

        $estatusOrden = strtoupper(trim($expediente->Status ?? ''));
        $tiendaId     = $expediente->fkTienda ?? $fkTienda;
        $orden8       = null;

        if (!empty($expediente->Orden)) {
            preg_match('/^(\d{8})/', $expediente->Orden, $matches);
            $orden8 = $matches[1] ?? substr(preg_replace('/\D/', '', $expediente->Orden), 0, 8);
        }

        // REGLA 1: Si la orden está CERRADA ('C'), solo lee movimientomateriales del expediente
        if ($estatusOrden === 'C') {
            $materiales = $this->consultarMovimientosOficiales($expediente->id);
            return response()->json([
                'items'  => $materiales->toArray(),
                'fuente' => 'movimientos_cerrada'
            ]);
        }

        // REGLA 2: Botón manual "Recuperar Materiales del Servidor" -> Busca por fkExpediente
        if ($modo === 'cache_bd') {
            $cacheBD = CacheOrdenPendiente::where('fkExpediente', $expediente->id)
                ->where('fkTienda', $tiendaId)
                ->first();

            if ($cacheBD && !empty($cacheBD->items_json)) {
                $cacheBD->touch();
                return response()->json([
                    'items'  => $cacheBD->items_json,
                    'fuente' => 'cache_bd'
                ]);
            }
            return response()->json(['items' => [], 'fuente' => 'vacio']);
        }

        // REGLA 3: Consultar siempre primero la tabla oficial por fkExpediente
        $materiales = $this->consultarMovimientosOficiales($expediente->id);

        if ($modo === 'movimientos') {
            if ($materiales->isNotEmpty()) {
                $centro = DB::table('movimientomateriales')
                    ->where('fkExpediente', $expediente->id)
                    ->whereNotNull('CENTRO')
                    ->where('CENTRO', '<>', '')
                    ->orderBy('id', 'desc')
                    ->value('CENTRO');

                CacheOrdenPendiente::updateOrCreate(
                    ['fkExpediente' => $expediente->id, 'fkTienda' => $tiendaId],
                    [
                        'orden_8'    => $orden8,
                        'centro'     => $centro,
                        'fkTecnico'  => $expediente->fkTecnico ?? Auth::id(),
                        'items_json' => $materiales->toArray(),
                    ]
                );
            } else {
                CacheOrdenPendiente::where('fkExpediente', $expediente->id)
                    ->where('fkTienda', $tiendaId)
                    ->delete();
            }

            return response()->json([
                'items'  => $materiales->toArray(),
                'fuente' => 'movimientos'
            ]);
        }

        if ($materiales->isNotEmpty()) {
            return response()->json([
                'items'  => $materiales->toArray(),
                'fuente' => 'movimientos'
            ]);
        }

        // REGLA 4: Fallback automático si no hay movimientos oficiales ni localStorage
        if ($storageVacio) {
            $cacheBD = CacheOrdenPendiente::where('fkExpediente', $expediente->id)
                ->where('fkTienda', $tiendaId)
                ->first();

            if ($cacheBD && !empty($cacheBD->items_json)) {
                $cacheBD->touch();
                return response()->json([
                    'items'  => $cacheBD->items_json,
                    'fuente' => 'cache_bd_auto'
                ]);
            }
        }

        return response()->json([
            'items'  => [],
            'fuente' => 'vacio'
        ]);

    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}


private function consultarMovimientosOficiales($expedienteId)
{
    return MovimientoMaterial::join('treematerialescategoria as tmc', 'tmc.sku', '=', 'movimientomateriales.SKU')
        ->join('expedientetecnico as et', 'et.id', '=', 'movimientomateriales.fkExpediente')
        ->where('et.id', $expedienteId)
        ->select([
            'movimientomateriales.serie',
            'tmc.nombre as Descripcion',
            'tmc.sku as sku',
            'movimientomateriales.id as id',
            DB::raw("COALESCE(NULLIF(movimientomateriales.fkTecnologiaarbol, ''), 0) AS fkTecnologiaarbol"),
            DB::raw("IFNULL(movimientomateriales.cantidad, 1) as cantidad")
        ])
        ->get();
}




    public function AutomataValidarMamoOrdenTecnico(Request $request)
{
    DB::connection()->disableQueryLog();

    if(!Auth::check()) return response()->json(['error' => 'No autorizado'], 401);
    $procesados = []; 
    $rastro = [];
    $orden = $request->input('Orden');
    
    // Captura de datos virtuales del frontend
    $skuNuevo = trim($request->input('SKU_Nuevo'));
    $cantidadNueva = (float)$request->input('Cantidad_Nueva');

    // Carga de ítems consolidados actuales en base de datos
    $items = DB::table('ETA')->select('CENTRO', 'SKU', DB::raw('SUM(cantidad) as Cantidad'))
                             ->where('fkTienda', session('user_fkTienda'))         
                             ->where('Orden', $orden)->groupBy('SKU', 'CENTRO')->get();

    $itemsSimulados = $items->toArray();
    $skuEncontradoEnOrden = false;

    // Si el SKU ya está reportado en la orden, sumamos la cantidad temporalmente
    foreach ($itemsSimulados as $key => $item) {
        if (trim($item->SKU) == $skuNuevo) {
            $itemsSimulados[$key]->Cantidad += $cantidadNueva;
            $skuEncontradoEnOrden = true;
        }
    }

    // Si es un material nuevo que no se ha guardado en DB, simulamos su fila con el centro de la orden
    if (!$skuEncontradoEnOrden) {
        $centroBase = DB::table('ETA')
        ->where('fkTienda', session('user_fkTienda'))
        ->where('Orden', $orden)->value('CENTRO') ?? "'G888";
        $itemsSimulados[] = (object)[
            'CENTRO' => $centroBase,
            'SKU' => $skuNuevo,
            'Cantidad' => $cantidadNueva
        ];
    }

    // Ejecución del autómata con la lista combinada (DB + Simulado)
    foreach ($itemsSimulados as $item) {
        $this->ejecutarLogicaInterna($orden, $item, $procesados, $rastro);
    }

    $validaciones = $this->quitarDuplicadosPorOrdenYSKU($procesados);
    
    // Evaluamos el resultado del autómata únicamente para el SKU que se está interactuando
    foreach ($validaciones as $val) {
        if (trim($val->SKU) == $skuNuevo) {
            
            $calculado = (float)($val->valor_calculado ?? 0);
            $minimo = (float)($val->minimo_calculado ?? 0);
            $maximo = (float)($val->maximo_calculado ?? 0);
            $nombreMaterial = $val->nombre_material ?? "Material técnico";

            // Validación de Exceso
            if ($maximo > 0 && $calculado > $maximo) {
                $diff = $calculado - $maximo;
                return response()->json([
                    'sugerencia' => [
                        'status' => 'exceso',
                        'mensaje' => "El sistema detectó que estás reportando de más para '{$nombreMaterial}'. El tope máximo según la norma del centro es de {$maximo} unidades. Estás excedido por {$diff}."
                    ]
                ], 200);
            }

            // Validación de Faltante
            if ($minimo > 0 && $calculado < $minimo) {
                $diff = $minimo - $calculado;
                return response()->json([
                    'sugerencia' => [
                        'status' => 'falta',
                        'mensaje' => "Atención: Según las reglas de cubicación para '{$nombreMaterial}', faltan insumos obligatorios para cerrar la instalación. El mínimo técnico es de {$minimo} unidades (te hacen falta {$diff})."
                    ]
                ], 200);
            }
        }
    }

    // Si pasa todas las reglas del árbol jerárquico de validación
    return response()->json(['sugerencia' => null], 200);
}
    public function validarMaterialesTecnicos(Request $request) {
        
    $materialesInput = $request->input('materiales', []);
    $procesados = [];
    $rastro = [];

    foreach ($materialesInput as $item) {
        // Convertimos a objeto para que sea compatible con tu lógica de ejecutarLogicaInterna
        $objItem = (object)[
            'SKU' => $item['sku'],
            'Cantidad' => $item['cantidad'],
            'CENTRO' => 'TEMP' // Opcional si no filtras por centro aquí
        ];
        
        $this->ejecutarLogicaInterna(0, $objItem, $procesados, $rastro);
    }

    return response()->json(['validaciones' => array_values($procesados)]);
}


public function inventariotecnicoorden($tecbucket)
{
    DB::connection()->disableQueryLog();

    try {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $orden = Expedientetecnico::where('id', $tecbucket)
            ->where(function($query) {
                $query->where('Estatus', 'I')
                    ->orWhere('Estatus', 'S')
                    ->orWhere('Estatus', 'A')
                    ->orWhere('Estatus', 'O')
                    ->orWhere('Estatus', 'C');
            })
            ->first();

        if (!$orden) {
            return response()->json(['error' => 'Orden no encontrada'], 404);
        }

        $tecnico = Tecnico::where('id', $orden->fkTecnico)->first();

        // 🌟 CARGAR LAS FOTOGRAFÍAS REGISTRADAS EN LA ORDEN
        $fotosRegistradas = Expedientefotograficotecnico::where('Orden', $orden->Orden)
            ->orderBy('created_at', 'desc')
            ->get();

        // 🌟 OBTENER LA TIENDA PARA EL LOGO
        // Busca por $orden->fkTienda (o usa el fkTienda de la primera foto si $orden no lo tiene)
        $idTienda = $orden->fkTienda ?? optional($fotosRegistradas->first())->fkTienda;
        $Tienda = Tienda::where('idTienda', $idTienda)->first();

        return view('buckettecnico.edit', compact(
            'tecbucket',
            'orden',
            'tecnico',
            'fotosRegistradas',
            'Tienda' // ← Enviamos $Tienda a la vista
        ));

    } catch (Exception $e) {
        return response()->json([
            'error' => 'Es posible que esta orden ya no cuente con registro para modificar',
            'message' => $e->getMessage()
        ], 400);
    }
}
public function actualizarOverlayFoto(Request $request)
{
    $request->validate([
        'id'            => 'required|exists:expedientefotograficotecnico,id',
        'overlay'       => 'nullable|array',
        'observaciones' => 'nullable|string',
        'latitud'       => 'nullable|string',
        'longitud'      => 'nullable|string',
        'fecha_hora'    => 'nullable|string',
    ]);

    try {
        $foto = Expedientefotograficotecnico::findOrFail($request->id);

        $metaData = [
            'overlays'      => $request->overlay ?? [],
            'lineas'        => $request->lineas ?? [], // ← Se guarda en el JSON
            'observaciones' => $request->observaciones ?? '',
            'ubicacion'     => [
                'lat' => $request->latitud,
                'lng' => $request->longitud,
            ],
            'fecha_hora'    => $request->fecha_hora ?? now()->toDateTimeString(),
        ];


        $foto->meta_data = $metaData;
        $foto->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Datos de la fotografía guardados correctamente.',
            'data'    => $foto,
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status'  => 'error',
            'message' => 'No se pudo guardar la configuración: ' . $e->getMessage(),
        ], 500);
    }
}


public function obtenerFotoBase64($id)
{
    $foto = Expedientefotograficotecnico::findOrFail($id);

    if (!$foto->fotografia) {
        return response()->json(['error' => 'Registro sin fotografía'], 404);
    }

    // Extrae la ruta relativa dentro del bucket si viene como URL completa
    $prefix = 'https://googleapis.com';
    $pathRelativo = str_replace($prefix, '', $foto->fotografia);
    $pathRelativo = ltrim($pathRelativo, '/');

    if (!Storage::disk('gcs_images')->exists($pathRelativo)) {
        return response()->json(['error' => 'Imagen no encontrada en GCS', 'path' => $pathRelativo], 404);
    }

    $contenido = Storage::disk('gcs_images')->get($pathRelativo);
    $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contenido) ?: 'image/jpeg';

    return response()->json([
        'base64' => 'data:' . $mime . ';base64,' . base64_encode($contenido)
    ]);
}




            public function fillEstructura()
    {
try {
        $fkTienda = session('user_fkTienda');
        $pdo = DB::getPdo();
        $sqlll='
        SELECT DISTINCT am.nombre, am.id, am.SKU FROM arbolmaterial as amo
        inner join (select ams.id, ams.SKU, ams.nombre from arbolmaterial as ams where isnull(ams.padre_id)) AS am on am.id=amo.padre_id
        where fkTienda=:id
        ';
        $stmt = $pdo->prepare($sqlll);

        $stmt->execute(['id' => $fkTienda]);


        $detallecomprobante = $stmt->fetchAll(\PDO::FETCH_ASSOC);


    return response()->json($detallecomprobante);

            } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
            DB::rollBack();
        }

    }
    public function fetch2(Request $request)
    {
        $id = $request->input('id');
        // Inicializamos el ID de la categoría padre como NULL para empezar desde el nodo raíz.
        $data = $this->get_node_data($id);

        // Codificamos los datos en formato JSON para enviarlos al frontend.
        echo json_encode(array_values($data));
    }

function get_node_data($parent_category_id)
{
    $result = DB::table('arbolmaterial')
        ->where('padre_id', $parent_category_id) 
        ->where('fkTienda', session('user_fkTienda'))        
        ->orderBy('nombre', 'asc') // <-- NUEVO: Desempata por nombre de material
        ->orderBy('SKU', 'asc') 
        ->get();

    $output = []; 

    foreach ($result as $row) {
        $sub_array = [];
        $sub_array['nodeId'] = $row->id; 
        $sub_array['Cid'] = $row->id; 
        $sub_array['padre_id'] = $row->padre_id; 
        $sub_array['cuenta_id'] = $row->SKU; 
        $sub_array['text'] = $row->SKU."-".$row->nombre; 
        $sub_array['nombre'] = $row->nombre; 
        $sub_array['aplicafotografia'] = $row->aplicafotografia; 
        $sub_array['Tipo_servicio'] = $row->Tipo_servicio; 
        $sub_array['nodes'] = $this->get_node_data($row->id); 
        $sub_array['idpivote'] = $row->idpivote; 
        $output[] = $sub_array; 
    }

    return $output;
}


    public function obtenerExistenciasSap(Request $request)
{
    DB::connection()->disableQueryLog();
    try {
        $fkTienda = session('user_fkTienda');

        // 🌟 1. Subconsulta para procesar, limpiar y agrupar lo que ya se extrajo en el sistema local
        $subconsultaLocal = DB::table('movimientomateriales')
            ->select(
                'SKU',
                DB::raw("
                    CASE 
                        WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie)
                        WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                        ELSE 'N/A'
                    END as serie_maestra
                "),
                // Netear las entradas ('E') y salidas ('H') locales
                DB::raw("
                    SUM(
                        CASE 
                            WHEN Naturaleza = 'E' THEN IFNULL(cantidad, 0)
                            WHEN Naturaleza = 'H' THEN -IFNULL(cantidad, 0)
                            ELSE IFNULL(cantidad, 0)
                        END
                    ) as total_local
                ")
            )
            ->where('fkTienda', $fkTienda)
            ->whereIn('Status', ['I', 'A'])
            ->groupBy('SKU', DB::raw("
                CASE 
                    WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie)
                    WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                    ELSE 'N/A'
                END
            "));

        // 🌟 2. Subconsulta para limpiar y estandarizar las series registradas en la tabla de SAP
        $subconsultaSap = DB::table('materialexistentesap')
            ->select(
                'SKU',
                'nombre as descripcion',
                'cantidad',
                DB::raw("
                    CASE 
                        WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie)
                        WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                        ELSE 'N/A'
                    END as serie_sap
                ")
            )
            ->where('fkTienda', $fkTienda);

        // 🌟 3. Consulta Principal: Restamos el histórico local al inventario inicial de SAP
        $disponibles = DB::table($subconsultaSap, 'sap')
            ->leftJoinSub($subconsultaLocal, 'local', function ($join) {
                $join->on('local.SKU', '=', 'sap.SKU')
                     ->on('local.serie_maestra', '=', 'sap.serie_sap');
            })
            ->select(
                'sap.SKU as sku',
                'sap.descripcion',
                'sap.serie_sap as serie',
                // Operación: Inventario inicial de SAP menos lo que ya se asignó localmente
                DB::raw("
                    SUM(IFNULL(sap.cantidad, 0)) - IFNULL(local.total_local, 0) as cantidad_disponible
                ")
            )
            ->groupBy('sap.SKU', 'sap.descripcion', 'sap.serie_sap', 'local.total_local')
            // Solo muestra filas donde SAP tenga más stock del que se ha asignado localmente (las diferencias)
            ->having('cantidad_disponible', '>', 0)
            ->get();

        return response()->json($disponibles);

    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

public function obtenerItemsSap(Request $request)
{
    DB::connection()->disableQueryLog();
    try {
        $fkTienda = session('user_fkTienda');

        // Subconsulta de lo extraído localmente (E suma, H resta) agrupado por SKU y Serie Maestra
        $subconsultaLocal = DB::table('movimientomateriales')
            ->select(
                'SKU',
                DB::raw("
                    CASE 
                        WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie)
                        WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                        ELSE 'N/A'
                    END as serie_maestra
                "),
                DB::raw("
                    SUM(
                        CASE 
                            WHEN Naturaleza = 'E' THEN IFNULL(cantidad, 0)
                            WHEN Naturaleza = 'H' THEN -IFNULL(cantidad, 0)
                            ELSE IFNULL(cantidad, 0)
                        END
                    ) as total_local
                ")
            )
            ->where('fkTienda', $fkTienda)
            ->whereIn('Status', ['I', 'A'])
            ->groupBy('SKU', DB::raw("
                CASE 
                    WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie)
                    WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                    ELSE 'N/A'
                END
            "));

        // Subconsulta para normalizar los registros cargados inicialmente de SAP
        $subconsultaSap = DB::table('materialexistentesap')
            ->select(
                'SKU',
                'nombre as descripcion',
                'cantidad',
                DB::raw("
                    CASE 
                        WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie)
                        WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                        ELSE 'N/A'
                    END as serie_sap
                ")
            )
            ->where('fkTienda', $fkTienda);

        // Neteo final de remanentes
        $disponibles = DB::table($subconsultaSap, 'sap')
            ->leftJoinSub($subconsultaLocal, 'local', function ($join) {
                $join->on('local.SKU', '=', 'sap.SKU')
                     ->on('local.serie_maestra', '=', 'sap.serie_sap');
            })
            ->select(
                'sap.SKU as sku',
                'sap.descripcion',
                'sap.serie_sap as serie',
                DB::raw("SUM(IFNULL(sap.cantidad, 0)) - SUM(IFNULL(local.total_local, 0)) as cantidad_disponible")
            )
            ->groupBy('sap.SKU', 'sap.descripcion', 'sap.serie_sap')
            ->having('cantidad_disponible', '>', 0)
            ->get();

        return response()->json($disponibles);

    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

public function obtenerCentrosLocales(Request $request)
{
    DB::connection()->disableQueryLog();
    try {
        $fkTienda = session('user_fkTienda');

        $centrosConMovimientos = DB::table('movimientomateriales')
            ->where('fkTienda', $fkTienda)
            ->whereNotNull('CENTRO')
            ->where('CENTRO', '<>', '')
            ->distinct()
            ->pluck('CENTRO');

        $bodegas = DB::table('centro')
            ->select('codigo', 'nombre')
            ->where('fkTienda', $fkTienda)
            ->whereIn('codigo', $centrosConMovimientos)
            ->orderBy('codigo', 'asc')
            ->get();

        return response()->json($bodegas);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

public function obtenerProductosInventario(Request $request)
{
    DB::connection()->disableQueryLog();
    try {
        $fkTienda = session('user_fkTienda');
        $tipo = $request->input('tipo');
        $centro = $request->input('centro');

        // Subconsulta catálogo base para descripciones limpias
        $subconsultaCatalogo = DB::table('treematerialescategoria')
            ->select('SKU', DB::raw('MIN(nombre) as descripcion'))
            ->where('fkTienda', $fkTienda)
            ->groupBy('SKU');

        if ($tipo === 'raiz') {
            // ==========================================
            // LÓGICA DE NEGOCIO: EXTRACCIÓN DESDE RAÍZ / SAP
            // ==========================================
            $subconsultaLocal = DB::table('movimientomateriales')
                ->select(
                    'SKU',
                    DB::raw("
                        CASE 
                            WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie)
                            WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                            ELSE 'N/A'
                        END as serie_maestra
                    "),
                    DB::raw("SUM(CASE WHEN Naturaleza = 'E' THEN IFNULL(cantidad, 0) WHEN Naturaleza = 'H' THEN -IFNULL(cantidad, 0) ELSE IFNULL(cantidad, 0) END) as total_local")
                )
                ->where('fkTienda', $fkTienda)
                ->whereIn('Status', ['I', 'A'])
                ->groupBy('SKU', DB::raw("CASE WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie) WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1) ELSE 'N/A' END"));

            $subconsultaSap = DB::table('materialexistentesap')
                ->select(
                    'SKU',
                    'nombre as descripcion',
                    'cantidad',
                    DB::raw("CASE WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie) WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1) ELSE 'N/A' END as serie_sap")
                )
                ->where('fkTienda', $fkTienda);

            $productos = DB::table($subconsultaSap, 'sap')
                ->leftJoinSub($subconsultaLocal, 'local', function ($join) {
                    $join->on('local.SKU', '=', 'sap.SKU')->on('local.serie_maestra', '=', 'sap.serie_sap');
                })
                ->select(
                    'sap.SKU as sku',
                    'sap.descripcion',
                    'sap.serie_sap as serie',
                    DB::raw("SUM(IFNULL(sap.cantidad, 0)) - SUM(IFNULL(local.total_local, 0)) as cantidad")
                )
                ->groupBy('sap.SKU', 'sap.descripcion', 'sap.serie_sap')
                ->having('cantidad', '>', 0)
                ->get();

            return response()->json($productos);

        } else {
            // ==========================================
            // LÓGICA DE NEGOCIO: BODEGA FÍSICA ESPECÍFICA (Filtra por CENTRO)
            // ==========================================
            $subconsultaMovimientos = DB::table('movimientomateriales')
                ->select(
                    'SKU',
                    'Naturaleza',
                    'cantidad',
                    // Prioridad absoluta a columna serie, si no MAC1, de lo contrario 'N/A'
                    DB::raw("
                        CASE 
                            WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie)
                            WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                            ELSE 'N/A'
                        END as serie_maestra
                    ")
                )
                ->where('fkTienda', $fkTienda)
                ->where('CENTRO', $centro) // Filtro dinámico según la bodega seleccionada
                ->whereIn('Status', ['I', 'A']);

            $productos = DB::table($subconsultaMovimientos, 'mov')
                ->leftJoinSub($subconsultaCatalogo, 'tmc_unica', function ($join) {
                    $join->on('tmc_unica.SKU', '=', 'mov.SKU');
                })
                ->select(
                    'mov.SKU as sku',
                    'tmc_unica.descripcion',
                    'mov.serie_maestra as serie',
                    DB::raw("
                        SUM(
                            CASE 
                                WHEN mov.Naturaleza = 'E' THEN IFNULL(mov.cantidad, 0)
                                WHEN mov.Naturaleza = 'H' THEN -IFNULL(mov.cantidad, 0)
                                ELSE IFNULL(mov.cantidad, 0)
                            END
                        ) as cantidad
                    ")
                )
                ->groupBy('mov.SKU', 'tmc_unica.descripcion', 'mov.serie_maestra')
                ->having('cantidad', '>', 0)
                ->get();

            return response()->json($productos);
        }
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}


public function fillEstructuraMO($id)
{
    DB::connection()->disableQueryLog();

    try {
        $fkTienda = session('user_fkTienda');
        $pdo = DB::getPdo();
        
        // 🌟 Usamos GROUP BY en lugar de DISTINCT para fusionar los SKUs duplicados 
        // de este ID tecnológico específico (:id)
        $sqlll = '
            SELECT 
                TRIM(am.nombre) as nombre, 
                MAX(am.id) as id, 
                TRIM(am.SKU) as SKU 
            FROM arbolmaterial as am 
            WHERE am.padre_id = :id 
              AND am.fkTienda = :id2
            GROUP BY 
                TRIM(am.nombre), 
                TRIM(am.SKU)
        ';
        
        $stmt = $pdo->prepare($sqlll);
        $stmt->execute(['id' => $id, 'id2' => $fkTienda]);
        $detallecomprobante = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return response()->json($detallecomprobante);

    } catch (\Exception $e) { 
        return response()->json(['error' => $e->getMessage()], 400);
    }
}

public function scanMaterialGlobal(Request $request, $sku)
{
    DB::connection()->disableQueryLog();

    try {
        $fkTienda = session('user_fkTienda');
        $pdo = DB::getPdo();
        
        $idManoObra = $request->input('id_manoobra'); 
        $idtecnico = $request->input('id_tecnico');   
        $codigoEscaneado = trim($sku);

        if (empty($idManoObra) || empty($codigoEscaneado)) {
            return response()->json(['error' => 'Parámetros incompletos. Seleccione Mano de Obra.'], 400);
        }

        // =================================================================
        // PASO 1: BUSQUEDA PRIORITARIA POR SERIE FISICA
        // =================================================================
        $subconsultaCatalogoSerie = DB::table('treematerialescategoria')
            ->select('SKU', DB::raw('MIN(nombre) as nombre'))
            ->where('fkTienda', $fkTienda)
            ->groupBy('SKU');

        $buscarPorSerie = \App\Models\MovimientoMaterial::joinSub($subconsultaCatalogoSerie, 'tmc_unica', function ($join) {
                $join->on('tmc_unica.SKU', '=', 'movimientomateriales.SKU');
            })
            ->where('movimientomateriales.fkTienda', $fkTienda)
            ->where('movimientomateriales.fkTecnico', $idtecnico)
            ->where('movimientomateriales.serie', $codigoEscaneado) // Filtro estricto por Serie
            ->where('movimientomateriales.STATUS', 'I')
            ->select(
                'movimientomateriales.id',
                'movimientomateriales.serie',
                'movimientomateriales.CENTRO',
                'tmc_unica.nombre as categoria_nombre',
                'movimientomateriales.SKU as sku',
                'movimientomateriales.cantidad'
            )
            ->first();

        // Si se encuentra por SERIE, se retorna inmediatamente con bandera de pase directo
// Si se encuentra por SERIE en el técnico actual, pase directo
if ($buscarPorSerie) {
    return response()->json([
        'tipo' => 'serie',
        'data' => $buscarPorSerie
    ]);
}

// =================================================================
// NUEVO: VERIFICAR SI LA SERIE EXISTE EN OTRO CENTRO / TÉCNICO O YA FUE INSTALADA
// =================================================================
$serieEnOtroLado = DB::table('movimientomateriales as mm')
    ->leftJoin('tecnico as t', 't.id', '=', 'mm.fkTecnico')
    ->leftJoin('expedientetecnico as et', 'et.id', '=', 'mm.fkExpediente')
    ->where('mm.fkTienda', $fkTienda)
    ->where('mm.serie', $codigoEscaneado)
    ->orderBy('mm.id', 'desc')
    ->select(
        'mm.SKU',
        'mm.CENTRO',
        'mm.ESTATUS',
        'mm.Status',
        'mm.fkTecnico',
        't.nombre as tecnico_nombre',
        't.codigo as tecnico_codigo',
        'et.Orden as orden_instalada'
    )
    ->first();

if ($serieEnOtroLado) {
    // Caso 1: La serie ya fue instalada en una orden
    if (in_array(strtoupper($serieEnOtroLado->ESTATUS), ['INSTALADO', 'INSTALADO_CERRADO'])) {
        return response()->json([
            'status'  => 'otro_centro',
            'mensaje' => "La serie {$codigoEscaneado} (SKU: {$serieEnOtroLado->SKU}) ya figura como INSTALADA en la orden " . ($serieEnOtroLado->orden_instalada ?? 'N/A') . " (Centro: {$serieEnOtroLado->CENTRO})."
        ]);
    }

    // Caso 2: La serie está disponible, pero asignada a otro técnico / centro
    if ((int) $serieEnOtroLado->fkTecnico !== (int) $idtecnico) {
        $dueno = $serieEnOtroLado->tecnico_nombre
            ? "{$serieEnOtroLado->tecnico_nombre} ({$serieEnOtroLado->tecnico_codigo})"
            : "Centro {$serieEnOtroLado->CENTRO}";

        return response()->json([
            'status'  => 'otro_centro',
            'mensaje' => "Este equipo (Serie: {$codigoEscaneado} | SKU: {$serieEnOtroLado->SKU}) pertenece actualmente a {$dueno} (Centro: {$serieEnOtroLado->CENTRO}). Debe solicitarse su traslado antes de utilizarlo."
        ]);
    }
}


// 1. Verificar PRIMERO si la serie ya fue instalada en algún momento en la tienda
$historialInstalado = DB::table('movimientomateriales as mm')
    ->leftJoin('expedientetecnico as et', 'et.id', '=', 'mm.fkExpediente')
    ->leftJoin('tecnico as t', 't.id', '=', 'mm.fkTecnico')
    ->where('mm.fkTienda', $fkTienda)
    ->where('mm.serie', $codigoEscaneado)
    ->whereIn('mm.ESTATUS', ['INSTALADO', 'INSTALADO_CERRADO'])
    ->orderBy('mm.id', 'desc')
    ->select('mm.id', 'mm.CENTRO', 'mm.ESTATUS', 'et.Orden as orden_previa', 't.nombre as tecnico_previo')
    ->first();

if ($historialInstalado) {
    return response()->json([
        'status'  => 'otro_centro',
        'mensaje' => "ALERTA DE AUDITORÍA: La serie {$codigoEscaneado} ya fue instalada anteriormente en la orden "
            . ($historialInstalado->orden_previa ?? 'N/A')
            . " (Centro: {$historialInstalado->CENTRO}, Estatus: {$historialInstalado->ESTATUS}). No debe reinstalarse sin liberación."
    ]);
}


        // =================================================================
        // PASO 2: SI NO ES SERIE, BUSCAR COINCIDENCIAS POR SKU EN TU ARBOL
        // =================================================================
        $sqlArbol = "
            SELECT amo.id, amo.nombre, TRIM(amo.SKU) as sku, amo.aplicafotografia 
            FROM arbolmaterial mat
            INNER JOIN arbolmanoobra am ON mat.idpivote = am.id
            INNER JOIN arbolmanoobra amo ON am.id = amo.padre_id
            WHERE mat.fkTienda = ? AND mat.padre_id = ? AND TRIM(amo.SKU) = ?;";

        $stmt = $pdo->prepare($sqlArbol);
        $stmt->execute([$fkTienda, $idManoObra, $codigoEscaneado]);
        $autorizadoEnArbol = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($autorizadoEnArbol)) {
            return response()->json(['status' => 'no_permitido']); 
        }

        // Consultar todos los materiales físicos en bodega que tengan este SKU
        $subconsultaCatalogoSku = DB::table('treematerialescategoria')
            ->select('SKU', DB::raw('MIN(nombre) as nombre'))
            ->where('fkTienda', $fkTienda)
            ->where('SKU', $codigoEscaneado)
            ->groupBy('SKU');

        $materialesPorSku = \App\Models\MovimientoMaterial::joinSub($subconsultaCatalogoSku, 'tmc_unica', function ($join) {
                $join->on('tmc_unica.SKU', '=', 'movimientomateriales.SKU');
            })
            ->where('movimientomateriales.fkTienda', $fkTienda)
            ->where('movimientomateriales.fkTecnico', $idtecnico)
            ->where('movimientomateriales.SKU', $codigoEscaneado)
            ->where('movimientomateriales.STATUS', 'I')
            ->select(
                'movimientomateriales.id',
                'movimientomateriales.serie',
                'movimientomateriales.CENTRO',
                'tmc_unica.nombre as categoria_nombre',
                'movimientomateriales.SKU as sku',
                'movimientomateriales.cantidad'
            )
            ->get();

        if ($materialesPorSku->isEmpty()) {
            return response()->json(['status' => 'sin_stock', 'sku' => $codigoEscaneado]);
        }

        // Retornar lista completa de opciones encontradas para el SKU
        return response()->json([
            'tipo' => 'sku',
            'data' => $materialesPorSku
        ]);

    } catch (\Exception $e) { 
        return response()->json(['error' => $e->getMessage()], 500);
    }
}


public function InventarioLista(Request $request) 
{
    DB::connection()->disableQueryLog();

    try {
        $fkTienda = session('user_fkTienda');
        $pdo = DB::getPdo();
        $idPadre = $request->input('id1'); 
        $idtecnico = $request->input('id2');
        
        $idTecnoligiaSelect = $request->input('id_tecnologia'); 

        // Consulta SQL recursiva original para extraer el árbol de categorías
        $sqlll = "
WITH RECURSIVE nodo_padre AS (
    SELECT id, padre_id, nombre, SKU, aplicafotografia as apf, Tipo_servicio as TP
    FROM arbolmanoobra
    WHERE id = ? AND fkTienda = ?    
    UNION ALL    
    SELECT a.id, a.padre_id, a.nombre, a.SKU, a.aplicafotografia as apf, a.Tipo_servicio as TP
    FROM arbolmanoobra a
    INNER JOIN nodo_padre np ON a.padre_id = np.id
    WHERE a.fkTienda = ?
),
cte_hijos AS ( 
    SELECT id, padre_id, TRIM(nombre) as nombre, TRIM(SKU) as sku_hijo, apf, TP 
    FROM nodo_padre 
    WHERE id <> ?
)
SELECT DISTINCT
    am.nombre, 
    am.SKU AS sku, 
    am.limite, 
    am.minimo, 
    am.fkTienda, 
    am.padre_id, 
    r.apf, 
    r.TP, 
    am_padre.nombre AS categoria_nombre
FROM cte_hijos AS r
JOIN treematerialescategoria AS am 
    ON TRIM(am.SKU) = r.sku_hijo 
    AND am.fkTienda = ?
LEFT JOIN treematerialescategoria AS am_padre 
    ON am.padre_id = am_padre.id;";

        $stmt = $pdo->prepare($sqlll);
        $stmt->execute([$idPadre, $fkTienda, $fkTienda, $idPadre, $fkTienda]);
        $detallecomprobante = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $contieneMO = collect($detallecomprobante)->contains('TP', 'MO');

        if ($contieneMO) {
            $final = [];
            $skusProcesadosMO = [];

            foreach ($detallecomprobante as $value) {
                if (in_array($value['sku'], $skusProcesadosMO)) {
                    continue; 
                }
                $skusProcesadosMO[] = $value['sku'];

                $final[] = [
                    'id'               => 0,
                    'serie'            => '',
                    'categoria_nombre' => $value['nombre'], 
                    'sku'              => $value['sku'],
                    'cantidad'         => $value['limite']
                ];
            }
        } else {
            $skusValidos = array_values(array_unique(collect($detallecomprobante)->pluck('sku')->filter()->toArray()));
            
            if (empty($skusValidos)) {
                return response()->json([]);
            }

            $subconsultaCatalogo = DB::table('treematerialescategoria')
                ->select('SKU', DB::raw('MIN(nombre) as nombre'))
                ->where('fkTienda', $fkTienda)
                ->groupBy('SKU');

            // 🌟 1. Subconsulta Maestra: Mantiene tu lógica de unificación de series intacta
            $subconsultaMovimientos = DB::table('movimientomateriales')
                ->select(
                    'id',
                    'fkTienda',
                    'fkTecnico',
                    'SKU',
                    'Status',
                    'CENTRO',
                    'cantidad',
                    // 🌟 MANTENEMOS TU LÓGICA DE SERIES ORIGINAL: Omite y agrupa de forma correcta
                    DB::raw("
                        CASE 
                            WHEN TRIM(serie) IN ('', '-', '0', 'N/A') AND TRIM(MAC1) IN ('', '-', '0', 'N/A') THEN 'N/A'
                            WHEN TRIM(serie) IN ('', '-', '0', 'N/A') AND TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                            ELSE TRIM(serie)
                        END as serie_unificada
                    ")
                )
                ->where('movimientomateriales.fkTienda', $fkTienda)
                ->where('movimientomateriales.fkTecnico', $idtecnico)
                ->whereIn('movimientomateriales.SKU', $skusValidos)
                ->where('movimientomateriales.Status', 'I') 
                ->where('movimientomateriales.ESTATUS', 'DISPONIBLE');

            // 🌟 2. Consulta Final: Agrupa por la serie unificada aplicando la suma directa sin Naturaleza
            $final = DB::table($subconsultaMovimientos, 'mov')
                ->leftJoinSub($subconsultaCatalogo, 'tmc_unica', function ($join) {
                    $join->on('tmc_unica.SKU', '=', 'mov.SKU');
                })
                ->select(
                    DB::raw('MAX(mov.id) as id'),
                    'mov.serie_unificada as serie', // Mantiene la serie agrupada/filtrada para el Blade
                    DB::raw('MAX(mov.CENTRO) as CENTRO'),
                    'tmc_unica.nombre as categoria_nombre',
                    'mov.SKU as sku',
                    // 🌟 LA CORRECCIÓN SOLICITADA: Suma directa limpia del campo cantidad rebajado
                    DB::raw("SUM(IFNULL(mov.cantidad, 0)) as cantidad")
                )
                ->groupBy(
                    'tmc_unica.nombre',
                    'mov.SKU',
                    'mov.serie_unificada' // Agrupa de forma estricta por la serie unificada
                )
                ->having('cantidad', '>', 0) 
                ->get();
        }

        return response()->json(is_array($final) ? $final : $final->toArray());

    } catch (\Exception $e) { 
        return response()->json(['error' => $e->getMessage()], 500);
    }
}




    public function update(UpdateTecnicoRequest $request, Tecnico $tecnico)
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            DB::beginTransaction();
            $tecnico->load('persona');

            $id = $tecnico->fkpersona;
            Persona::where('id', $id)
                ->update([
                    'razon_social' => $request->name,
                    'telefono' => $request->telefono
                ]);

            Tecnico::where('id', $tecnico->id)
                ->update(array_merge($request->validated(), ['nombre' => $request->name]));

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar tecnico: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al actualizar el tecnico.');
        }

        return redirect()->route('tecnico.lista')->with('success', 'Tecnico editado');
    }

public function operartrabajo(Request $request, Tecnico $tecnico, Expedientetecnico $expediente)
{
    try {
        DB::connection()->disableQueryLog();

        if (!Auth::check()) {
            return redirect()->route('login');
        }

        DB::beginTransaction();

        // 1. RECUPERACIÓN DE ARRAYS DEL FORMULARIO
        $iditemsInput      = $request->input('arrayiditem', []);
        $skusInput         = $request->input('arraysku', []);
        $cantidadesInput   = $request->input('arraycantidad', []);
        $seriesInput       = $request->input('arrayserie', []);
        $nombresInput      = $request->input('arraynameProducto', []);
        $id_tecnico        = $request->input('id_tecnico');
        $eliminadosInput   = $request->input('arrayEliminados', []); 
        $iditemsTecnologia = $request->input('arrayidTecnologia', []);
        $estatusSolicitado = strtoupper(trim((string) $request->input('estatus', 'I')));
        $fkTienda          = session('user_fkTienda') ?? $expediente->fkTienda;
        $nombreUsuario     = session('nombreUsuario') ?? Auth::user()->name ?? 'SISTEMA';
        $ahora             = now();
        $centroTecnico     = Tecnico::where('id', $id_tecnico)->value('codigo') ?? 'N/A';
        $tecnicoCodigo     = DB::table('tecnico')->where('id', $id_tecnico)->value('codigo') ?? '';

        // =================================================================
        // SECCIÓN A: PROCESAR ELEMENTOS BORRADOS (DEVOLUCIÓN FIFO Y LIMPIEZA)
        // =================================================================
        if (!empty($eliminadosInput)) {
            $salidasAEliminar = MovimientoMaterial::whereIn('id', $eliminadosInput)
                ->where('fkExpediente', $expediente->id)
                ->get();

            foreach ($salidasAEliminar as $salida) {
                $tipoSalida  = strtoupper(trim((string) $salida->TIPO));
                $skuSalida   = strtoupper(trim((string) $salida->SKU));
                $serieLimpia = preg_replace('/\s+/', '', strtoupper((string) $salida->serie));

                $esManoDeObra = (
                    $tipoSalida === 'MO' ||
                    str_starts_with($skuSalida, '340') ||
                    $salida->CENTRO === 'CF'
                );

                $esSeriadoEliminado = !$esManoDeObra && !in_array($serieLimpia, ['-', '0', 'N/A', 'NA', 'S/N', 'SN', ''], true);

                if ($esManoDeObra) {
                    // CASO 0: MANO DE OBRA -> Solo se elimina de la orden (no devuelve stock físico)
                    DB::table('movimientomateriales')
                        ->where('id', $salida->id)
                        ->where('fkExpediente', $expediente->id)
                        ->delete();

                } elseif ($esSeriadoEliminado) {
                    // CASO A: EQUIPO SERIADO -> Se devuelve la misma fila única a DISPONIBLE en el bucket del técnico
                    DB::table('movimientomateriales')
                        ->where('id', $salida->id)
                        ->where('fkTienda', $fkTienda)
                        ->update([
                            'cantidad'       => 1,
                            'Status'         => 'I',
                            'ESTATUS'        => 'DISPONIBLE',
                            'almacen'        => $centroTecnico,
                            'TIPOMOVIMIENTO' => 'ENTRADA',
                            'Naturaleza'     => 'E',
                            'fkExpediente'   => null,
                            'fkTecnico'      => $id_tecnico,
                            'Modificado_el'  => $ahora,
                            'Modificado_por' => $nombreUsuario,
                            'updated_at'     => $ahora
                        ]);

                } else {
                    // CASO B: MISCELÁNEO -> Devuelve la cantidad al pozo activo del técnico y borra el consumo
                    if ($salida->TIPOMOVIMIENTO !== 'CONSUMO_INSTALACION_SIN_STOCK') {
                        $origenMiscelaneo = DB::table('movimientomateriales')
                            ->where('SKU', $skuSalida)
                            ->where('fkTienda', $fkTienda)
                            ->where('fkTecnico', $id_tecnico)
                            ->where('Naturaleza', 'E')
                            ->where('id', '!=', $salida->id)
                            ->orderBy('id', 'desc')
                            ->first();

                        if ($origenMiscelaneo) {
                            DB::table('movimientomateriales')
                                ->where('id', $origenMiscelaneo->id)
                                ->update([
                                    'cantidad'       => $origenMiscelaneo->cantidad + floatval($salida->cantidad),
                                    'ESTATUS'        => 'DISPONIBLE',
                                    'TIPOMOVIMIENTO' => 'ENTRADA',
                                    'Status'         => 'I',
                                    'fkExpediente'   => null,
                                    'Modificado_el'  => $ahora,
                                    'Modificado_por' => $nombreUsuario,
                                    'updated_at'     => $ahora
                                ]);
                        }
                    }

                    DB::table('movimientomateriales')
                        ->where('id', $salida->id)
                        ->where('fkExpediente', $expediente->id)
                        ->delete();
                }

                // Si existiera algún pago preliminar de ese SKU en la orden, se limpia
                DB::table('pagotecnico')
                    ->where('Orden', $expediente->Orden)
                    ->where('fkTecnico', $id_tecnico)
                    ->where('SKU', $skuSalida)
                    ->delete();
            }
        }

        // Si el técnico dejó la orden vacía y solo presionó Actualizar ('I')
        if (empty($skusInput) && $estatusSolicitado !== 'S') {
            CacheOrdenPendiente::where('fkExpediente', $expediente->id)
                ->where('fkTienda', $fkTienda)
                ->delete();

            if ($request->filled('obs') && trim($request->input('obs')) !== '') {
                $nuevaObs = 'OBS TECNICO: ' . trim($request->input('obs'));
                $expediente->update([
                    'OBS'        => !empty($expediente->OBS) ? $expediente->OBS . ' || ' . $nuevaObs : $nuevaObs,
                    'updated_at' => $ahora
                ]);
            }

            DB::commit();

            return response()->json([
                'status'   => 'success', 
                'message'  => 'Devoluciones de inventario procesadas y cuadradas correctamente.',
                'redirect' => route('tecnico.bucket', ['usbucket' => intval($id_tecnico)])
            ]);
        }

        // =================================================================
        // SECCIÓN B: CUADRE NETO OPERATIVO EN movimientomateriales (BUCKET)
        // =================================================================
        foreach ($skusInput as $contar => $sku) {
            $cantidadRequerida = floatval($cantidadesInput[$contar] ?? 1);
            $serie             = ($seriesInput[$contar] ?? null) ?: '-';
            $iditem            = $iditemsInput[$contar] ?? 0;
            $skuActual         = strtoupper(trim((string) $sku));
            $serieBusqueda     = trim((string) $serie); 
            $nombreProducto    = $nombresInput[$contar] ?? $skuActual;

            if (empty($skuActual) || $cantidadRequerida <= 0) {
                continue; 
            }

            // B.1. Procesamiento de fotografías / evidencias por ítem
            $photos = $request->input("items.{$contar}.photos", []);
            $names  = $request->input("items.{$contar}.names", []);
            $iditemsTecnologiaFoto = $request->input("items.{$contar}.fkTecnologia", []);

            if (!empty($photos) && is_array($photos)) {
                foreach ($photos as $i => $photoBase64) {
                    if (preg_match('/^data:image\/(\w+);base64,/', $photoBase64, $typeMatch)) {
                        $extension = strtolower($typeMatch[1]); 
                        $fileData  = base64_decode(substr($photoBase64, strpos($photoBase64, ',') + 1));

                        if ($fileData) {
                            $nombreFotoLetras     = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $names[$i] ?? 'foto');
                            $nombreProductoLetras = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nombreProducto);
                            $idtec = is_array($iditemsTecnologiaFoto) ? ($iditemsTecnologiaFoto[$i] ?? '0') : ($iditemsTecnologiaFoto ?: '0');

                            $nombreLimpio         = preg_replace('/_+/', '_', preg_replace('/[^A-Za-z0-9\-]/', '_', $nombreFotoLetras));
                            $productoNombreLimpio = preg_replace('/_+/', '_', preg_replace('/[^A-Za-z0-9\-]/', '_', $nombreProductoLetras));

                            $fileName = trim($nombreLimpio, '_') . "_" . trim($productoNombreLimpio, '_') . "_" . uniqid() . ".{$extension}";
                            $gcsPath  = "fotos/ordenes/{$expediente->Orden}/{$fileName}";

                            $subido = Storage::disk('gcs_images')->put($gcsPath, $fileData);
                            if (!$subido) {
                                throw new \Exception("Google Cloud Storage rechazó la subida del archivo: {$gcsPath}");
                            }

                            Expedientefotograficotecnico::create([
                                'fkTienda'     => $fkTienda,
                                'Orden'        => $expediente->Orden,
                                'fotografia'   => Storage::disk('gcs_images')->url($gcsPath), 
                                'fkTecnologia' => $idtec,
                            ]);
                            unset($fileData); 
                        }
                    }
                }
            }

            // Clasificación: ¿Mano de Obra o Material?
            $maestroItem = DB::table('MaterialManoObra')
                ->where('SKU', $skuActual)
                ->where('fkTienda', $fkTienda)
                ->first();

            $esMOEnArbol = DB::table('arbolmanoobra')
                ->where('fkTienda', $fkTienda)
                ->where('SKU', $skuActual)
                ->where('Tipo_servicio', 'MO')
                ->exists();

            $tipoItem = $maestroItem ? strtoupper(trim((string) $maestroItem->CATEGORIA)) : ($esMOEnArbol ? 'MO' : 'MATERIAL');

            if ($tipoItem === 'MANO DE OBRA' || $tipoItem === 'MANO OBRA' || $esMOEnArbol || str_starts_with($skuActual, '340') || intval($iditem) === 0) {
                $tipoItem = 'MO';
            }

            $costoUnidad = Materialmanoobra::where('SKU', $skuActual)
                ->where('fkTienda', $fkTienda)
                ->where(function ($query) use ($fkTienda, $tecnicoCodigo) {
                    $query->where('centrocostoespecifico', '=', $tecnicoCodigo) 
                          ->orWhere('centrocostoespecifico', '=', $fkTienda)    
                          ->orWhereNull('centrocostoespecifico')               
                          ->orWhere('centrocostoespecifico', '=', '');         
                })
                ->select('id', 'SKU', 'Descripcion', 'CATEGORIA', 'CATEGORIACOBRO', 'COSTOPAGO', 'TIPO', 'unidadmedida', 'centrocostoespecifico')
                ->orderByRaw("CASE 
                    WHEN centrocostoespecifico = ? AND ? != '' THEN 1
                    WHEN centrocostoespecifico IS NULL OR centrocostoespecifico = '' THEN 2
                    WHEN centrocostoespecifico = ? THEN 3
                    ELSE 4 
                END ASC", [$tecnicoCodigo, $tecnicoCodigo, $fkTienda])
                ->first();

            $costoFinal = 0;
            $unidadMedidaFinal = 'PZA';
            if ($costoUnidad) {
                $costoFinal = ($costoUnidad->CATEGORIA === 'MANO DE OBRA' || $costoUnidad->TIPO === 'MO') 
                    ? ($costoUnidad->COSTOPAGO ?? 0) 
                    : ($costoUnidad->CATEGORIACOBRO ?? 0);
                $unidadMedidaFinal = $costoUnidad->unidadmedida ?? 'PZA';
            }

            $serieLimpia = preg_replace('/\s+/', '', strtoupper($serie));
            $esSeriado   = ($tipoItem !== 'MO') && !in_array($serieLimpia, ['-', '0', 'N/A', 'NA', 'S/N', 'SN', ''], true);

            // -------------------------------------------------------------
            // B.2. CASO A: MANO DE OBRA (No toca inventario físico)
            // -------------------------------------------------------------
            if ($tipoItem === 'MO') {
                $manoObraInstalada = MovimientoMaterial::firstOrNew([
                    'fkExpediente' => $expediente->id,
                    'SKU'          => $skuActual,
                    'serie'        => 'S/N',
                ]);

                if (!$manoObraInstalada->exists) {
                    $manoObraInstalada->Creado_el      = $ahora;
                    $manoObraInstalada->Creado_por     = $nombreUsuario;
                    $manoObraInstalada->TIPO           = 'MO';
                    $manoObraInstalada->TIPOMOVIMIENTO = 'INSTALADO';
                }

                $manoObraInstalada->fill([
                    'fkTecnico'         => $id_tecnico,
                    'fkTienda'          => $fkTienda,
                    'cantidad'          => $cantidadRequerida,
                    'CENTRO'            => 'CF',
                    'ESTATUS'           => 'INSTALADO',
                    'almacen'           => 'TRANSITO_INSTALACION',
                    'Naturaleza'        => 'H',
                    'Status'            => 'S', 
                    'Lote'              => 'A000',
                    'MAC1'              => '-', 
                    'MAC2'              => '-', 
                    'MAC3'              => '-', 
                    'COSTO'             => $costoFinal,
                    'unidadmedida'      => $unidadMedidaFinal,
                    'Modificado_el'     => $ahora,
                    'Modificado_por'    => $nombreUsuario,
                    'fkTecnologiaarbol' => $iditemsTecnologia[$contar] ?? null,
                ]);

                $manoObraInstalada->save();
                continue; 
            } 

            // -------------------------------------------------------------
            // B.3. CASO B: MATERIALES (CUADRE NETO DELTA Y ESTADO ÚNICO)
            // -------------------------------------------------------------
            $consumoPrevio = MovimientoMaterial::where('fkExpediente', $expediente->id)
                ->where('SKU', $skuActual)
                ->where('serie', $serieBusqueda)
                ->whereIn('TIPOMOVIMIENTO', ['INSTALADO', 'CONSUMO_INSTALACION', 'CONSUMO_INSTALACION_SIN_STOCK'])
                ->first();

            // Si es serie y ya está asignada a este expediente, no hacemos nada más
            if ($esSeriado && $consumoPrevio) {
                continue;
            }

            // Si es serie nueva, verificamos que no esté ya instalada en otro expediente
            if ($esSeriado) {
                $yaInstaladaEnOtroExp = MovimientoMaterial::where('fkTienda', $fkTienda)
                    ->where('serie', $serieBusqueda)
                    ->where('fkExpediente', '!=', $expediente->id)
                    ->whereIn('ESTATUS', ['INSTALADO', 'INSTALADO_CERRADO'])
                    ->exists();

                if ($yaInstaladaEnOtroExp) {
                    Log::warning("Serie {$serieBusqueda} (SKU {$skuActual}) omitida en orden {$expediente->Orden}: ya instalada en otro expediente.");
                    continue;
                }
            }

            // CUADRE NETO PARA MISCELÁNEOS (Si el técnico editó cantidad: ej. 50 -> 40 -> 60 -> 30)
            $cantidadPrevia = $consumoPrevio ? floatval($consumoPrevio->cantidad) : 0;
            $delta          = $cantidadRequerida - $cantidadPrevia;

            if ($consumoPrevio && abs($delta) < 0.0001) {
                continue;
            }

            // Si el técnico REDUJO la cantidad (ej. tenía 60m y ahora puso 30m -> delta = -30m):
            if (!$esSeriado && $consumoPrevio && $delta < 0) {
                $cantidadADevolver = abs($delta);

                if ($consumoPrevio->TIPOMOVIMIENTO !== 'CONSUMO_INSTALACION_SIN_STOCK') {
                    $origenMiscelaneo = DB::table('movimientomateriales')
                        ->where('SKU', $skuActual)
                        ->where('fkTienda', $fkTienda)
                        ->where('fkTecnico', $id_tecnico)
                        ->where('Naturaleza', 'E')
                        ->where('id', '!=', $consumoPrevio->id)
                        ->orderBy('id', 'desc')
                        ->first();

                    if ($origenMiscelaneo) {
                        DB::table('movimientomateriales')
                            ->where('id', $origenMiscelaneo->id)
                            ->update([
                                'cantidad'       => $origenMiscelaneo->cantidad + $cantidadADevolver,
                                'ESTATUS'        => 'DISPONIBLE',
                                'TIPOMOVIMIENTO' => 'ENTRADA',
                                'Status'         => 'I',
                                'Modificado_el'  => $ahora,
                                'Modificado_por' => $nombreUsuario,
                                'updated_at'     => $ahora
                            ]);
                    }
                }

                $consumoPrevio->update([
                    'cantidad'       => $cantidadRequerida,
                    'Modificado_el'  => $ahora->format('Y-m-d'),
                    'Modificado_por' => $nombreUsuario,
                    'updated_at'     => $ahora
                ]);
                continue;
            }

            // Si es consumo nuevo ($delta = $cantidadRequerida) o incremento ($delta > 0):
            $porDescontar = $esSeriado ? 1 : $delta;

            $entradasDisponibles = MovimientoMaterial::where('fkTecnico', $id_tecnico)
                ->where('SKU', $skuActual)
                ->where('TIPOMOVIMIENTO', '!=', 'INSTALADO')
                ->where('ESTATUS', '!=', 'INSTALADO')
                ->where('cantidad', '>', 0)
                ->where('Status', 'I')
                ->when($esSeriado, function ($query) use ($serieBusqueda) {
                    return $query->where('serie', $serieBusqueda);
                })
                ->orderBy('created_at', 'asc')
                ->get();

            foreach ($entradasDisponibles as $entrada) {
                if ($porDescontar <= 0) {
                    break;
                }

                $cantidadAExtraer    = min($entrada->cantidad, $porDescontar);
                $costoSeguroCliente  = 0;
                $tipoSeguroCliente   = $entrada->TIPO ?? ($maestroItem->TIPO ?? 'MATERIAL');
                $unidadSeguraCliente = $costoUnidad->unidadmedida ?? $entrada->unidadmedida ?? 'PZA';

                if ($costoUnidad) {
                    $costoSeguroCliente = (isset($costoUnidad->TIPO) && $costoUnidad->TIPO === 'MANO DE OBRA') 
                        ? ($costoUnidad->COSTOPAGO ?? 0) 
                        : ($costoUnidad->CATEGORIACOBRO ?? 0);
                }

                if ($esSeriado) {
                    // EQUIPO SERIADO: Cambia de estado la misma fila única (nunca inserta duplicados)
                    DB::table('movimientomateriales')
                        ->where('id', $entrada->id)
                        ->update([
                            'fkExpediente'      => $expediente->id,
                            'fkTecnico'         => $id_tecnico,
                            'fkTienda'          => $fkTienda,
                            'fkTecnologiaarbol' => $iditemsTecnologia[$contar] ?? null,
                            'almacen'           => 'CLIENTE_FINAL',
                            'Lote'              => $entrada->Lote ?? 'VALORADO',
                            'COSTO'             => $costoSeguroCliente,
                            'TIPO'              => $tipoSeguroCliente,
                            'ESTATUS'           => 'INSTALADO',
                            'Status'            => 'S', 
                            'Naturaleza'        => 'H', 
                            'CENTRO'            => $centroTecnico ?? 'CF',
                            'cantidad'          => $cantidadAExtraer,
                            'unidadmedida'      => $unidadSeguraCliente,
                            'TIPOMOVIMIENTO'    => 'CONSUMO_INSTALACION',
                            'MAC1'              => $entrada->MAC1 ?? '0',
                            'MAC2'              => $entrada->MAC2 ?? '0',
                            'MAC3'              => $entrada->MAC3 ?? '0',
                            'Modificado_el'     => $ahora->format('Y-m-d'),
                            'Modificado_por'    => $nombreUsuario,
                            'updated_at'        => $ahora
                        ]);
                } else {
                    // MISCELÁNEO: Descuenta del pozo FIFO y consolida en una sola fila de consumo
                    if ($entrada->cantidad > $cantidadAExtraer) {
                        $entrada->decrement('cantidad', $cantidadAExtraer, [
                            'Modificado_el'  => $ahora,
                            'Modificado_por' => $nombreUsuario
                        ]);
                    } else {
                        $entrada->decrement('cantidad', $cantidadAExtraer);
                        $entrada->refresh();
                        $entrada->update([
                            'Status'         => 'A',
                            'ESTATUS'        => 'AGOTADO',
                            'Modificado_el'  => $ahora,
                            'Modificado_por' => $nombreUsuario
                        ]);
                    }

                    if ($consumoPrevio) {
                        $consumoPrevio->increment('cantidad', $cantidadAExtraer, [
                            'Modificado_el'  => $ahora->format('Y-m-d'),
                            'Modificado_por' => $nombreUsuario
                        ]);
                    } else {
                        $nuevoIdConsumo = DB::table('movimientomateriales')->insertGetId([
                            'fkExpediente'      => $expediente->id,
                            'serie'             => $serieBusqueda,
                            'SKU'               => $skuActual,
                            'fkTienda'          => $fkTienda,
                            'fkTecnico'         => $id_tecnico,
                            'fkTecnologiaarbol' => $iditemsTecnologia[$contar] ?? null,
                            'almacen'           => 'CLIENTE_FINAL',
                            'Lote'              => 'VALORADO',
                            'COSTO'             => $costoSeguroCliente, 
                            'TIPO'              => $tipoSeguroCliente,
                            'ESTATUS'           => 'INSTALADO',
                            'Status'            => 'S',
                            'Naturaleza'        => 'H',
                            'CENTRO'            => $centroTecnico ?? 'CF',
                            'cantidad'          => $cantidadAExtraer,
                            'unidadmedida'      => $unidadSeguraCliente, 
                            'TIPOMOVIMIENTO'    => 'CONSUMO_INSTALACION',
                            'MAC1'              => $entrada->MAC1 ?? '0',
                            'MAC2'              => $entrada->MAC2 ?? '0',
                            'MAC3'              => $entrada->MAC3 ?? '0',
                            'Creado_el'         => $ahora,
                            'Creado_por'        => $nombreUsuario,
                            'Modificado_el'     => $ahora->format('Y-m-d'),
                            'Modificado_por'    => $nombreUsuario,
                            'created_at'        => $ahora,
                            'updated_at'        => $ahora
                        ]);
                        $consumoPrevio = MovimientoMaterial::find($nuevoIdConsumo);
                    }
                }

                $porDescontar -= $cantidadAExtraer;
            }

            // FAILSAFE AUTOMÁTICO (SOLO SI FALTÓ STOCK EN EL BUCKET DEL TÉCNICO)
            if ($porDescontar > 0) {
                $tipoSeguroFailsafe   = ($costoUnidad && isset($costoUnidad->TIPO)) ? $costoUnidad->TIPO : 'CARGAR EN CATALOGO MAESTRO';
                $costoSeguroFailsafe  = $costoFinal ?? 0;
                $unidadSeguraFailsafe = $unidadMedidaFinal ?? 'PZA';

                if ($consumoPrevio) {
                    $consumoPrevio->increment('cantidad', $porDescontar, [
                        'Modificado_el'  => $ahora->format('Y-m-d'),
                        'Modificado_por' => $nombreUsuario
                    ]);
                } else {
                    DB::table('movimientomateriales')->insert([
                        'fkExpediente'      => $expediente->id,
                        'serie'             => $serieBusqueda,
                        'SKU'               => $skuActual,
                        'fkTienda'          => $fkTienda,
                        'fkTecnico'         => $id_tecnico,
                        'fkTecnologiaarbol' => $iditemsTecnologia[$contar] ?? null,
                        'almacen'           => 'CLIENTE_FINAL',
                        'Lote'              => 'VALORADO',
                        'COSTO'             => $costoSeguroFailsafe,
                        'TIPO'              => $tipoSeguroFailsafe, 
                        'ESTATUS'           => 'INSTALADO',
                        'Status'            => 'S',
                        'Naturaleza'        => 'H',
                        'CENTRO'            => $centroTecnico ?? 'CF',
                        'cantidad'          => $porDescontar,
                        'unidadmedida'      => $unidadSeguraFailsafe,
                        'TIPOMOVIMIENTO'    => 'CONSUMO_INSTALACION_SIN_STOCK',
                        'MAC1'              => '0',
                        'MAC2'              => '0',
                        'MAC3'              => '0',
                        'Creado_el'         => $ahora,         
                        'Creado_por'        => $nombreUsuario, 
                        'Modificado_el'     => $ahora->format('Y-m-d'),
                        'Modificado_por'    => $nombreUsuario,
                        'created_at'        => $ahora,
                        'updated_at'        => $ahora
                    ]);
                }
            }
        } // <<< FIN SECCIÓN B >>>

        // =================================================================
        // SECCIÓN C: CONTABILIZACIÓN ('S' = Cerrar y Guardar) vs ACTUALIZACIÓN ('I')
        // =================================================================
        if ($estatusSolicitado === 'S') {
            // Salvaguarda: evitar reprocesar si la orden ya estaba cerrada y contabilizada
            if (strtoupper(trim((string) $expediente->Status)) === 'A') {
                throw new \Exception("Esta orden ya se encuentra cerrada y contabilizada.");
            }

            // Consolidamos por (SKU + serie) para garantizar un único asiento neto por ítem
            $itemsConsolidados = [];
            foreach ($skusInput as $contar => $sku) {
                $skuActual = strtoupper(trim((string) $sku));
                if (empty($skuActual)) {
                    continue;
                }
                $serieActual       = trim((string) (($seriesInput[$contar] ?? null) ?: '-'));
                $cantidadRequerida = floatval($cantidadesInput[$contar] ?? 1);
                $llaveItem         = $skuActual . '|' . $serieActual;

                if (!isset($itemsConsolidados[$llaveItem])) {
                    $itemsConsolidados[$llaveItem] = [
                        'sku'      => $skuActual,
                        'serie'    => $serieActual,
                        'cantidad' => 0,
                        'iditem'   => $iditemsInput[$contar] ?? 0,
                        'nombre'   => $nombresInput[$contar] ?? "Servicio $skuActual",
                    ];
                }
                $itemsConsolidados[$llaveItem]['cantidad'] += $cantidadRequerida;
            }

            $posicionContador = 1;
            foreach ($itemsConsolidados as $itemNeto) {
                $skuActual         = $itemNeto['sku'];
                $serie             = $itemNeto['serie'];
                $cantidadRequerida = $itemNeto['cantidad'];
                $iditem            = $itemNeto['iditem'];
                $nombreItem        = $itemNeto['nombre'];

                $docRef   = 'INS-' . $expediente->Orden . ';' . $skuActual . ';' . $ahora->format('dmY:H:i:s') . ';' . $serie;
                $POSICION = str_pad($posicionContador++, 4, '0', STR_PAD_LEFT);

                $costoUnidad = Materialmanoobra::where('SKU', $skuActual)
                    ->where('fkTienda', $fkTienda)
                    ->where(function ($query) use ($fkTienda, $tecnicoCodigo) {
                        $query->where('centrocostoespecifico', '=', $tecnicoCodigo) 
                              ->orWhere('centrocostoespecifico', '=', $fkTienda)    
                              ->orWhereNull('centrocostoespecifico')               
                              ->orWhere('centrocostoespecifico', '=', '');         
                    })
                    ->select('id', 'SKU', 'Descripcion', 'CATEGORIA', 'CATEGORIACOBRO', 'COSTOPAGO', 'TIPO', 'unidadmedida', 'centrocostoespecifico')
                    ->orderByRaw("CASE 
                        WHEN centrocostoespecifico = ? AND ? != '' THEN 1
                        WHEN centrocostoespecifico IS NULL OR centrocostoespecifico = '' THEN 2
                        WHEN centrocostoespecifico = ? THEN 3
                        ELSE 4 
                    END ASC", [$tecnicoCodigo, $tecnicoCodigo, $fkTienda])
                    ->first();

                $nodoArbolMO = DB::table('arbolmanoobra')
                    ->where('fkTienda', $fkTienda)
                    ->where('SKU', $skuActual)
                    ->select('nombre', 'Tipo_servicio')
                    ->first();

                $tipoMov = DB::table('movimientomateriales')
                    ->where('SKU', $skuActual)
                    ->where('fkTecnico', $id_tecnico)
                    ->where('fkTienda', $fkTienda)
                    ->where('fkExpediente', $expediente->id)
                    ->value('TIPO');

                $categoriaCatalogo = $costoUnidad ? strtoupper(trim((string) $costoUnidad->CATEGORIA)) : '';
                $tipoCatalogo      = $costoUnidad ? strtoupper(trim((string) $costoUnidad->TIPO)) : '';
                $tipoArbol         = $nodoArbolMO ? strtoupper(trim((string) $nodoArbolMO->Tipo_servicio)) : '';
                $tipoItem          = strtoupper(trim((string) $tipoMov));

                // 1. MANO DE OBRA -> Genera monto en pagotecnico y NO toca Kardex ni productos
                $esManoDeObra = (
                    intval($iditem) === 0 ||
                    str_starts_with($skuActual, '340') ||
                    $tipoArbol === 'MO' ||
                    $categoriaCatalogo === 'MANO DE OBRA' ||
                    $categoriaCatalogo === 'MANO OBRA' ||
                    $tipoCatalogo === 'MO' ||
                    $tipoItem === 'MO'
                ) && $categoriaCatalogo !== 'MATERIAL' && $tipoCatalogo !== 'TE04';

                if ($esManoDeObra) {
                    $precioUnitario = $costoUnidad ? ($costoUnidad->COSTOPAGO ?? $costoUnidad->CATEGORIACOBRO ?? 0) : 0;

                    Pagotecnico::updateOrCreate(
                        [
                            'Orden'      => $expediente->Orden,
                            'SKU'        => $skuActual,
                            'fkTienda'   => $fkTienda,
                            'fkTecnico'  => $id_tecnico,
                            'Naturaleza' => 'H',
                        ], 
                        [
                            'Descripcion' => $costoUnidad->Descripcion ?? ($nodoArbolMO->nombre ?? $nombreItem),
                            'OBS'         => 'Pago por servicio tecnico (Mano de Obra)',
                            'Cantidad'    => $cantidadRequerida,
                            'COSTOPAGO'   => $cantidadRequerida * $precioUnitario,
                            'Status'      => 'S',
                        ]
                    );  

                    continue;
                }

                // 2. MATERIAL FÍSICO -> Asiento contable en movimiento_materiales (Clase 221)
                $esMaterialConfirmado = (
                    in_array($categoriaCatalogo, ['MATERIAL', 'MATERIALES'], true) ||
                    in_array($tipoCatalogo, ['MA', 'MATERIAL', 'TE04'], true) ||
                    in_array($tipoItem, ['MA', 'MATERIAL', 'TE04'], true) ||
                    DB::table('materialexistentesap')->where('fkTienda', $fkTienda)->where('SKU', $skuActual)->exists()
                );

                $producto = Producto::where('codigo', $skuActual)->where('fkTienda', $fkTienda)->first();

                if (!$producto) {
                    if (!$esMaterialConfirmado) {
                        Log::warning("SKU {$skuActual} omitido de tabla productos en orden {$expediente->Orden}: sin clasificación física.");
                        continue;
                    }

                    $nombreProducto      = mb_substr($costoUnidad->Descripcion ?? "Producto SKU $skuActual", 0, 80);
                    
                    $marcaDefault        = DB::table('marcas')->where('nombre', 'LIKE', '%GENER%')->value('id') ?? DB::table('marcas')->value('id') ?? 1;
                    $presentacionDefault = DB::table('presentaciones')->where('nombre', 'LIKE', '%UNIDAD%')->value('id') ?? DB::table('presentaciones')->value('id') ?? 1;



                    $producto = Producto::create([
                        'codigo'           => $skuActual,
                        'nombre'           => $nombreProducto,
                        'precio_base'      => $costoUnidad ? ($costoUnidad->CATEGORIACOBRO ?? 0) : 0,
                        'stock'            => 0,
                        'descripcion'      => mb_substr($nombreProducto, 0, 255),
                        'estado'           => 1,
                        'fkTienda'         => $fkTienda,
                        'perecedero'       => 0,
                        'stock_minimo'     => 0,
                        'marca_id'         => $marcaDefault,
                        'presentacione_id' => $presentacionDefault,
                    ]);
                }

                if ($producto) {
                    $referenciaKardex = "CONSUMO INSTALACION | EXPEDIENTE: " . $expediente->id . " | SERIE: $serie";

                    MovimientoMateriales::updateOrCreate(
                        [
                            'fkTienda'         => $fkTienda,
                            'fkMateriales'     => $producto->id,
                            'clase_movimiento' => '221',
                            'referencia'       => $referenciaKardex,
                        ],
                        [
                            'contrata'               => $id_tecnico,
                            'cantidad'               => $cantidadRequerida * -1,
                            'tipo_movimiento'        => 'CONSUMO_INSTALACION',
                            'documento_material'     => $docRef,
                            'posicion_documento'     => $POSICION,
                            'fecha_contabilizacion'  => $ahora->format('Y-m-d'),
                            'almacen'                => 'CLIENTE_FINAL',
                            'centro'                 => $centroTecnico,
                            'unidad_medida_base'     => $costoUnidad->unidadmedida ?? 'UNIDAD',
                            'centro_sap'             => session('centro'),
                            'origen_uso'             => 'consumo_instalacion',
                            'texto_clase_movimiento' => 'Salida por instalación a cliente final por ' . $nombreUsuario
                        ]
                    );                   
                }    
            }

            // Cierre definitivo del expediente ('A' / 'C')
            $updateData = [
                'Status'     => 'A',
                'ESTATUS'    => 'C',
                'AUTORIZA'   => $id_tecnico,
                'updated_at' => $ahora
            ];      

            // 1. Cerrar materiales físicos en CLIENTE_FINAL
            DB::table('movimientomateriales')
                ->where('fkExpediente', $expediente->id)
                ->where('fkTecnico', $id_tecnico)
                ->where(function ($q) {
                    $q->whereNull('TIPO')->orWhere('TIPO', '!=', 'MO');
                })
                ->update([
                    'ESTATUS'        => 'INSTALADO_CERRADO',
                    'Status'         => 'A',
                    'ALMACEN'        => 'CLIENTE_FINAL',
                    'Modificado_el'  => $ahora,
                    'Modificado_por' => $nombreUsuario,
                    'updated_at'     => $ahora
                ]);

            // 2. Cerrar manos de obra manteniendo su almacén de servicio (sin moverlas a CLIENTE_FINAL)
            DB::table('movimientomateriales')
                ->where('fkExpediente', $expediente->id)
                ->where('fkTecnico', $id_tecnico)
                ->where('TIPO', 'MO')
                ->update([
                    'ESTATUS'        => 'INSTALADO_CERRADO',
                    'Status'         => 'A',
                    'Modificado_el'  => $ahora,
                    'Modificado_por' => $nombreUsuario,
                    'updated_at'     => $ahora
                ]);

        } else {
            // Actualización preliminar ('I'): Pasa el expediente a 'S' (habilita "Cerrar y Guardar") sin contabilizar aún
            $updateData = [
                'Status'     => 'S',
                'ESTATUS'    => 'I',
                'AUTORIZA'   => $id_tecnico,
                'updated_at' => $ahora
            ];
        }

        // Limpiar caché pendiente tanto al Actualizar ('I') como al Cerrar/Contabilizar ('S')
        CacheOrdenPendiente::where('fkExpediente', $expediente->id)
            ->where('fkTienda', $fkTienda)
            ->delete();

        if ($request->filled('obs') && trim($request->input('obs')) !== '') {
            $nuevaObs = 'OBS TECNICO: ' . trim($request->input('obs'));
            
            $updateData['OBS'] = !empty($expediente->OBS) 
                ? $expediente->OBS . ' || ' . $nuevaObs 
                : $nuevaObs;
        }

        $expediente->update($updateData);

        DB::commit();

        $idBucketDestino = intval($id_tecnico); 
        $urlDestino      = route('tecnico.bucket', ['usbucket' => $idBucketDestino]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'   => 'success', 
                'message'  => $estatusSolicitado === 'S' 
                    ? 'Orden cerrada y contabilizada con éxito.' 
                    : 'Orden actualizada con éxito vía FIFO.',
                'redirect' => $urlDestino
            ], 200);
        }
        
        return redirect()->to($urlDestino)
            ->with('success', 'Orden actualizada con éxito vía FIFO.');
        
    } catch (Exception $e) {
        DB::rollBack();
        Log::error("Error en operartrabajo (Expediente #{$expediente->id}): " . $e->getMessage());
        
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'  => 'error', 
                'message' => $e->getMessage()
            ], 500);
        }
        
        return redirect()->back()
            ->withInput()
            ->with('error', 'Ocurrió un error en el proceso: ' . $e->getMessage());
    }
}


public function bajaorden(Request $request, $etadirect)
{
    // 1. Validamos que el motivo haya sido redactado de forma obligatoria
    $request->validate([
        'motivo' => 'required|string|max:500'
    ]);

    // 2. Buscamos el expediente técnico correspondiente
    $orden = Expedientetecnico::findOrFail($etadirect);
    $orden->ESTATUS = 'B';
    $orden->Status = 'A';
    
    // 3. CAPTURA DEL TEXTAREA: Guardamos el string en la columna correspondiente
    // Reemplaza 'MOTIVO_BAJA' por el nombre exacto de la columna en tu base de datos
    $orden->OBS = $request->input('motivo'); 
    
    $orden->save();

    // 4. Cargamos de nuevo el listado según hayamos configurado el sistema
    $tecnicos = Tecnico::all(); 

    return view('tecnico.index', compact('tecnicos'))
        ->with('success', 'Orden dada de baja con motivo registrado exitosamente.');
}


public function guardarFotografiaAjax(Request $request)
{
    // 1. Validación aceptando también meta_data opcional
    $request->validate([
        'photos'              => 'required|array',
        'photos.*'            => 'required|string',
        'names'               => 'required|array',
        'names.*'             => 'required|string',
        'iditemsTecnologia'   => 'required|array',
        'meta_data'           => 'nullable|array', // ← Nuevo campo recibido desde el FormData
        'orden'               => 'required|string',
    ]);

    try {
        $photosArray       = $request->input('photos', []);
        $namesArray        = $request->input('names', []);
        $iditemsTecnologia = $request->input('iditemsTecnologia', []);
        $metaDataArray     = $request->input('meta_data', []); // ← Capturamos el arreglo de metadatos

        $orden             = $request->input('orden');
        $fkTienda          = session('user_fkTienda') ?? $request->input('fkTienda');

        $fotosGuardadasContador = 0;

        // 2. Iterar el lote de imágenes mediante un foreach
        foreach ($photosArray as $i => $photoBase64) {

            if (preg_match('/^data:image\/(\w+);base64,/', $photoBase64, $typeMatch)) {
                $extension = strtolower($typeMatch[1]);
                $fileData = base64_decode(substr($photoBase64, strpos($photoBase64, ',') + 1));

                if ($fileData) {
                    $photoName = $namesArray[$i] ?? 'EVIDENCIA_FOTO';
                    $idtec     = $iditemsTecnologia[$i] ?? 0;

                    // Decodificar el JSON de meta_data correspondiente a esta foto
                    $metaRaw     = $metaDataArray[$i] ?? null;
                    $metaDecoded = is_string($metaRaw) ? json_decode($metaRaw, true) : $metaRaw;

                    // 3. Sanitizar nombres
                    $nombreFotoLetras = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $photoName);
                    $nombreLimpio = preg_replace('/[^A-Za-z0-9\-]/', '_', $nombreFotoLetras);
                    $nombreLimpio = preg_replace('/_+/', '_', $nombreLimpio);

                    // Generar nombre único para GCS
                    $fileName = trim($nombreLimpio, '_') . "_" . uniqid() . ".{$extension}";
                    $gcsPath  = "fotos/ordenes/{$orden}/{$fileName}";

                    // 4. Subir a Google Cloud Storage
                    Storage::disk('gcs_images')->put($gcsPath, $fileData);
                    $urlFotografia = Storage::disk('gcs_images')->url($gcsPath);

                    // 5. Registrar en Base de Datos incluyendo meta_data
                    Expedientefotograficotecnico::create([
                        'fkTienda'     => $fkTienda,
                        'Orden'        => $orden,
                        'fotografia'   => $urlFotografia,
                        'fkTecnologia' => $idtec,
                        'meta_data'    => $metaDecoded, // ← Se guarda en la columna meta_data
                    ]);

                    unset($fileData);
                    $fotosGuardadasContador++;
                }
            }
        }

        if ($fotosGuardadasContador > 0) {
            // Obtenemos las fotos actualizadas de la orden para refrescar la galería al instante
            $fotosActualizadas = Expedientefotograficotecnico::where('Orden', $orden)
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'message' => "Se almacenaron ({$fotosGuardadasContador}) fotografías con éxito en la nube.",
                'fotos'   => $fotosActualizadas, // ← Lista fresca lista para renderizar
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Ninguna imagen pudo ser procesada correctamente o el formato Base64 era inválido.'
        ], 400);

} catch (\Exception $e) {
    \Log::error('Error al subir foto en TecnicoController: ' . $e->getMessage(), [
        'linea' => $e->getLine(),
        'archivo' => $e->getFile()
    ]);

    return response()->json([
        'success' => false,
        'message' => 'Error al procesar: ' . $e->getMessage()
    ], 500);
}

}



    public function fetchrelacionTecnico(Request $request)
{
    try{

    DB::connection()->disableQueryLog();
    
                        if(!Auth::check()){
            return redirect()->route('login');
        }

                    $Estatus = session('user_estatus');
                    $fkTienda = session('user_fkTienda');
                     $idtecnico = Tecnico::where('fkuser', Auth()->id())->value('id');
                    $fechain=$request->input('fechain');
                    $fechafin=$request->input('fechafin');

                    if(isset($fechain) or isset($fechafin)){
                if ($Estatus == 'ER') {

            $relacion=Expedientetecnico::where('fkTienda',$fkTienda)->where('fkTecnico',$idtecnico)
            ->whereBetween('FECHAINSTALACION',[$fechain, $fechafin])
            ->where('ESTATUS','I')
            ->paginate(10);

                } else {
            $relacion=Expedientetecnico::where('fkTienda',$fkTienda)->where('fkTecnico',$idtecnico)
            ->whereBetween('FECHAINSTALACION',[$fechain, $fechafin])
            ->where('ESTATUS','I')
            ->paginate(10);
                };
                    }else{
                if ($Estatus == 'ER') {
            $relacion=Expedientetecnico::where('fkTienda',$fkTienda)->where('fkTecnico',$request->input('id'))->paginate(10);
                } else {
            $relacion=Expedientetecnico::where('fkTienda',$fkTienda)->where('fkTecnico',$idtecnico)->paginate(10);
                };
                    }





    if ($request->ajax()) {
        return view('buckettecnico.table.tabla', compact('relacion'))->render();
    }
    }catch(Exception $e){
    return view('tecnico.index', compact('relacion','Error: '.$e->getMessage()));
    }


}

public function fetchrelacionS(Request $request)
{
    DB::connection()->disableQueryLog();
    try{
                        if(!Auth::check()){
            return redirect()->route('login');
        }

                    $Estatus = session('user_estatus');
                    $fkTienda = session('user_fkTienda');
                    $idtecnico= $request->input('id');
                    $fechain=$request->input('fechainS');
                    $fechafin=$request->input('fechafinS');

                    if(isset($fechain) or isset($fechafin)){
                if ($Estatus == 'ER') {

            $relacion=Expedientetecnico::where('fkTienda',$fkTienda)->where('fkTecnico',$idtecnico)
            ->where('Status','S')
            ->whereBetween('FECHAINSTALACION',[$fechain, $fechafin])
            ->paginate(25);

                } else {
            $relacion=Expedientetecnico::where('fkTienda',$fkTienda)->where('fkTecnico',$idtecnico)
            ->where('Status','S')
            ->whereBetween('FECHAINSTALACION',[$fechain, $fechafin])
            ->paginate(25);
                };
                    }else{
                if ($Estatus == 'ER') {

            $relacion=Expedientetecnico::where('fkTienda',$fkTienda)
            ->where('Status','S')
            ->where('fkTecnico',$idtecnico)->paginate(25);

                } else {
            $relacion=Expedientetecnico::where('fkTienda',$fkTienda)
            ->where('Status','S')
            ->where('fkTecnico',$idtecnico)->paginate(25);
                };
                    }


    if ($request->ajax()) {
        return view('buckettecnico.table.tablaexpediente', compact('relacion'))->render();
    }
    }catch(Exception $e){
    return view('tecnico.index', compact('relacion','Error: '.$e->getMessage()));
    }


}

public function fetchrelacionP(Request $request)
{
    DB::connection()->disableQueryLog();
    
    try {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $Estatus   = session('user_estatus');
        $fkTienda  = session('user_fkTienda') ?? session('user_fktienda'); 
        $idtecnico = $request->input('id');
        $fechain   = $request->input('fechainP');
        $fechafin  = $request->input('fechafinP');

        $query = Pagotecnico::with(['arbolmanoobra' => function($q) {
                $q->select('SKU', 'nombre as descripcion'); 
            }])
            ->where('fkTecnico', $idtecnico)
            ->whereNotNull('fkTecnico');

        $query->where(function($q) {
            $q->where('Naturaleza', 'H')
              ->orWhere('Status', 'S');
        })
        ->whereNotIn('Status', ['B', 'C']); 

        if ($Estatus !== 'ER') {
            $query->where('fkTienda', $fkTienda);
        }

        if ($fechain && $fechafin) {
            $inicio = \Carbon\Carbon::parse($fechain)->startOfDay();
            $fin = \Carbon\Carbon::parse($fechafin)->endOfDay();
            $query->whereBetween('created_at', [$inicio, $fin]);
        }

        // 1. Calculamos los acumulados GLOBALES del técnico antes de paginar
        $totalDineroPagado = (clone $query)->sum('COSTOPAGO');
        $totalManoObra     = (clone $query)->sum('Cantidad');

        // 2. Ejecutamos la paginación e inyectamos los filtros del request en las URLs
        $relacion = $query->orderBy('created_at', 'desc')
                          ->paginate(15)
                          ->appends($request->all());

        // 3. Enviamos todo estructurado a la vista
        return view('buckettecnico.table.tablapago', compact('relacion', 'totalDineroPagado', 'totalManoObra'))->render();

    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

public function fetchrelacionC(Request $request)
{
    DB::connection()->disableQueryLog();
    try {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $Estatus   = session('user_estatus');
        $fkTienda  = session('user_fkTienda') ?? session('user_fktienda');
        $idtecnico = $request->input('id');
        $fechain   = $request->input('fechainC');
        $fechafin  = $request->input('fechafinC');

        // Consulta base optimizada
        $query = Pagotecnico::where('fkTecnico', $idtecnico)
            ->whereNotNull('fkTecnico')
            ->where('Status', 'S') 
            ->where('Naturaleza', 'D');

        if ($Estatus !== 'ER') {
            $query->where('fkTienda', $fkTienda);
        }

        if ($fechain && $fechafin) {
            $inicio = \Carbon\Carbon::parse($fechain)->startOfDay();
            $fin = \Carbon\Carbon::parse($fechafin)->endOfDay();
            $query->whereBetween('created_at', [$inicio, $fin]);
        }

        // 1. Calculamos los acumulados GLOBALES de cobros antes de paginar
        $totalDineroCobrado = (clone $query)->sum('COSTOPAGO');
        $totalManoObraCobro = (clone $query)->sum('Cantidad');

        // 2. Ejecutamos la paginación inyectando los filtros del request en las URLs
        $relacion = $query->orderBy('created_at', 'desc')
                          ->paginate(10)
                          ->appends($request->all());

        // 3. Enviamos los totales globales de forma independiente a la vista de cobros
        return view('buckettecnico.table.tablacobro', compact('relacion', 'totalDineroCobrado', 'totalManoObraCobro'))->render();

    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

public function fetchrelacioninv(Request $request)
{
    DB::connection()->disableQueryLog();
    try {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda  = session('user_fkTienda');
        $idtecnico = $request->input('id');

        // 🌟 1. Subconsulta Maestra: Solo lee el STOCK DISPONIBLE ACTUAL (Status = 'I')
        // Mantiene intacta la lógica de unificación y prioridad de tus series
        $subconsultaBase = DB::table('movimientomateriales')
            ->select(
                'id',
                'SKU',
                'ESTATUS',
                'CENTRO',
                'created_at',
                'cantidad',
                // EVALUACIÓN DE PRIORIDAD DE SERIES ORIGINAL (Se mantiene al 100%)
                DB::raw("
                    CASE 
                        WHEN TRIM(serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(serie)
                        WHEN TRIM(MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(MAC1)
                        ELSE 'N/A'
                    END as serie_maestra
                ")
            )
            ->where('fkTienda', $fkTienda)
            ->where('fkTecnico', $idtecnico)
            ->where('Status', 'I') // Filtro estricto para ignorar bitácoras históricas duplicadas
            ->where('ESTATUS', 'DISPONIBLE'); // Solo lo que el técnico tiene físicamente listo para usar
        // 🌟 2. Consulta que consolida y agrupa los saldos para tu Blade
        $relacion = MovimientoMaterial::with(['treematerialcategoria' => function($query) {
                $query->select('SKU', 'nombre as descripcion');
            }])
            ->fromSub($subconsultaBase, 'mov')
            ->select(
                DB::raw('MAX(mov.id) as id'),
                'mov.SKU',
                'mov.serie_maestra as serie', // Se expone con el nombre 'serie' que tu vista Blade necesita
                DB::raw("MAX(mov.ESTATUS) as ESTATUS"),
                DB::raw("MAX(mov.CENTRO) as CENTRO"),
                DB::raw("MAX(mov.created_at) as created_at"),
                // SUMATORIA DIRECTA REPARADA: Suma limpia del campo cantidad rebajado previamente en vivo
                DB::raw("SUM(IFNULL(mov.cantidad, 0)) as cantidad")
            )
            ->groupBy(
                'mov.SKU',
                'mov.serie_maestra' // Agrupamos por la serie unificada de forma estricta
            )
            ->having('cantidad', '>', 0) // Remueve de la vista los saldos que ya queden en cero
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('count', 15));

        if ($request->ajax()) {
            return view('buckettecnico.table.tablainv', compact('relacion'))->render();
        }

        // Retorno de seguridad si no es una petición AJAX
        return view('buckettecnico.index', compact('relacion'));

    } catch (\Exception $e) {
        if ($request->ajax()) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
        return redirect()->back()->with('error', $e->getMessage());
    }
}


public function exportar(Request $request)
{
DB::connection()->disableQueryLog();
                if(!Auth::check()){
            return redirect()->route('login');
        }


        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

                $request->validate([
                    'fechaincio' => 'required|date',
                    'fechafin' => 'required|date|after_or_equal:fechaincio',
                    ]);

                $inicio = Carbon::parse($request->fechaincio)->startOfDay();
                $fin = Carbon::parse($request->fechafin)->endOfDay();

                  if ($Estatus == 'ER') {

                $datos = Expedientetecnico::whereBetween('FECHAINSTALACION', [$inicio, $fin])
                ->get();

                } else {
                $datos = Expedientetecnico::where('fkTienda', $fkTienda)
                ->whereBetween('FECHAINSTALACION', [$inicio, $fin])
                ->get();
                }



    // Encabezado del CSV
    $csv = "fkTienda,Orden,virtual,Status,Tipo_servicio,Tipo_orden,NOMBRECLIENTE,DIRECCION,OBS,SIGLASCENTRAL,AREA,FECHAINSTALACION,created_at,updated_at,fkTecnico,AUTORIZA,ESTATUS,TECNOLOGIA\n";

    // Agregar datos
    foreach ($datos as $item) {

        $csv .= implode(",", [
            $item->fkTienda,
            $item->Orden,
            $item->virtual,
            $item->Status,
            $item->Tipo_servicio,
            $item->Tipo_orden,
            $item->NOMBRECLIENTE,
            $item->DIRECCION,
            $item->OBS,
            $item->SIGLASCENTRAL,
            $item->AREA,
            $item->FECHAINSTALACION,
            $item->created_at,
            $item->updated_at,
            $item->fkTecnico,
            $item->Autoriza,
            $item->ESTATUS,
            $item->TECNOLOGIA
        ]) . "\n";
    }

    // Retornar respuesta para descarga
    $nombreArchivo = 'tecnicosordenes_export_' . now()->format('Ymd_His') . '.csv';

    return Response::make($csv, 200, [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"$nombreArchivo\"",
    ]);
}

public function exportarPagoTecnico(Request $request, $naturaleza) 
{
    DB::connection()->disableQueryLog();
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    // Validar que la naturaleza sea estrictamente D o H
    if (!in_array($naturaleza, ['D', 'H'])) {
        abort(404, 'Naturaleza no válida.');
    }

    $fkTienda = session('user_fktienda');
    $estatus = session('user_estatus');

    $request->validate([
        'fechaincio' => 'required|date',
        'fechafin' => 'required|date|after_or_equal:fechaincio',
    ]);

    $inicio = Carbon::parse($request->fechaincio)->startOfDay();
    $fin = Carbon::parse($request->fechafin)->endOfDay();

    // Construcción de la consulta para la tabla pagotecnico
    $query = DB::table('pagotecnico')
        ->select([
            'id', 'Orden', 'SKU', 'Descripcion', 'OBS', 'Cantidad', 
            'COSTOPAGO', 'created_at', 'updated_at', 'fkTienda', 
            'fkTecnico', 'Naturaleza', 'Status'
        ])
        ->where('Naturaleza', $naturaleza)
        ->whereBetween('created_at', [$inicio, $fin]); // O cambia a updated_at si es preferible

    // Filtrado por tienda si el usuario no tiene estatus 'er'
    if ($estatus !== 'er') {
        $query->where('fkTienda', $fkTienda);
    }

    $datos = $query->get();
    $nombreArchivo = 'pagotecnico_' . strtolower($naturaleza) . '_export_' . now()->format('Ymd_His') . '.csv';

    // Generar el contenido del CSV de forma segura en memoria
    $handle = fopen('php://memory', 'r+');
    
    // UTF-8 BOM para soporte de acentos en Excel
    fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

    // Encabezados del CSV
    fputcsv($handle, [
        'id', 'Orden', 'SKU', 'Descripcion', 'OBS', 'Cantidad', 
        'COSTOPAGO', 'created_at', 'updated_at', 'fkTienda', 
        'fkTecnico', 'Naturaleza', 'Status'
    ]);

// 1. Cargamos todos los códigos de técnicos en un mapa en memoria (Colección asociativa)
// Esto reduce cientos de consultas SQL a una sola consulta ultrarápida antes del bucle
$tecnicosCodigos = DB::table('tecnico')
    ->whereIn('id', collect($datos)->pluck('fkTecnico')->filter()->unique())
    ->pluck('codigo', 'id')
    ->toArray();

// 2. Procesamos e insertamos las filas en el archivo CSV
foreach ($datos as $item) {
    
    // Obtenemos el código del técnico desde nuestro mapa en memoria
    $tecnicoCodigo = $tecnicosCodigos[$item->fkTecnico] ?? '';

    // 3. Buscamos el costo aplicando de forma idéntica la jerarquía de prioridades
// Código corregido para la búsqueda jerárquica de costos
$costoUnidad = Materialmanoobra::where('SKU', $item->SKU)
    ->where(function ($query) use ($fkTienda, $tecnicoCodigo) {
        // Agrupamos con una función anónima para evitar fugas del OR global
        $query->where('centrocostoespecifico', '=', $tecnicoCodigo) 
              ->orWhere('centrocostoespecifico', '=', $fkTienda)    
              ->orWhereNull('centrocostoespecifico')               
              ->orWhere('centrocostoespecifico', '=', '');         
    })
    ->select('id', 'SKU', 'Descripcion', 'CATEGORIA', 'CATEGORIACOBRO', 'COSTOPAGO', 'TIPO', 'unidadmedida', 'centrocostoespecifico')
    // El ordenamiento ahora penaliza explícitamente a centros que pertenezcan a otros técnicos
    ->orderByRaw("CASE 
        WHEN centrocostoespecifico = ? AND ? != '' THEN 1
        WHEN centrocostoespecifico IS NULL OR centrocostoespecifico = '' THEN 2
        WHEN centrocostoespecifico = ? THEN 3
        ELSE 4 
    END ASC", [$tecnicoCodigo, $tecnicoCodigo, $fkTienda])
    ->first(); // Eliminamos latest() para que el peso del CASE sea el absoluto decisor


    // 4. Determinamos el costo final validando de forma segura contra nulos
    $costoFinal = $item->COSTOPAGO; // Valor por defecto si no existe en el catálogo
    if ($costoUnidad) {
        $costoFinal = ($costoUnidad->CATEGORIA === 'MANO DE OBRA') 
            ? $costoUnidad->COSTOPAGO 
            : ($costoUnidad->CATEGORIACOBRO ?? $item->COSTOPAGO);
    }

    // 5. Escribimos la fila directamente en el puntero del archivo CSV
    fputcsv($handle, [
        $item->id, 
        $item->Orden, 
        $item->SKU, 
        $item->Descripcion, 
        $item->OBS, 
        $item->Cantidad, 
        $costoFinal, // Costo auditado con la prioridad correcta
        $item->created_at, 
        $item->updated_at, 
        $item->fkTienda, 
        $item->fkTecnico, 
        $item->Naturaleza, 
        $item->Status
    ]);
}


    // Leer el contenido generado
    rewind($handle);
    $csv = stream_get_contents($handle);
    fclose($handle);

    // Retornar la respuesta tal como la necesitas
    return Response::make($csv, 200, [
        'Content-Type' => 'text/csv; charset=UTF-8',
        'Content-Disposition' => "attachment; filename=\"$nombreArchivo\"",
        'Pragma' => 'no-cache',
        'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        'Expires' => '0',
    ]);
}


    public function bucketlista()
    {
        DB::connection()->disableQueryLog();
            if(!Auth::check()){
                return redirect()->route('login');
            }
        try {
            DB::beginTransaction();

                    $Estatus = session('user_estatus');
                    $fkTienda = session('user_fkTienda');

            $idtecnico = Tecnico::where('fkuser', Auth()->id())
            ->value('id');
            $tecnicos = Tecnico::where('fkuser', Auth()->id())
            ->get();


                if ($Estatus == 'ER') {
                    $tecnicos=Tecnico::where('fkTienda',$fkTienda)->get();
                    $expediente=Expedientetecnico::where('fkTienda',$fkTienda)
                    ->where('ESTATUS','A')
                    ->get();
                    $tecnico=null;
                } else {
                    $tecnico=null;
                    $tecnico=Tecnico::where('fkTienda',$fkTienda)
                    ->where('id',$idtecnico)->first();
                    $expediente=Expedientetecnico::where('fkTienda',$fkTienda)
                    ->where('ESTATUS','A')
                    ->where('fkTecnico',$idtecnico)->get();
                };

            DB::commit();

            return view('buckettecnico.index', compact('tecnicos','tecnico','expediente','Estatus'));

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar tecnico: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al actualizar el tecnico.');
        }


    }

    
public function importarMAMO(Request $request)
{
    DB::connection()->disableQueryLog();

    if (!Auth::check()) return redirect()->route('login');

    // Forzamos que la tienda de la sesión sea un entero limpio
    $fkTienda = session('user_fkTienda') ? (int)session('user_fkTienda') : null;
    $idDestino = $request->input('id'); 
    $nombreUsuario = session('nombreUsuario');

    if (empty($fkTienda)) {
        Log::error('Importación MAMO rechazada: El usuario no tiene fkTienda en su sesión.');
        return back()->with('error', 'Error de seguridad: Tu sesión no tiene una tienda asignada.');
    }

    $request->validate([
        'archivo' => 'required|file|mimes:csv,txt',
    ]);

    $file = fopen($request->file('archivo')->getRealPath(), 'r');
    $encabezado = fgetcsv($file); 

    DB::beginTransaction();
    try {
        $fila = 1;
        while (($linea = fgetcsv($file)) !== false) {
            $fila++;
            
            if (count($encabezado) !== count($linea)) {
                Log::warning("Fila $fila saltada: El número de columnas no coincide con el encabezado.");
                continue;
            }
            
            $data = array_combine($encabezado, $linea);

            if (empty($data['Orden']) || empty($data['virtual'])) {
                Log::warning("Fila $fila saltada: Campo 'Orden' o 'virtual' vacío.");
                continue;
            }

            $orden = trim($data['Orden']);
            $virtual = trim($data['virtual']);
            $ahora = now();

            $fechaInst = null;
            if (!empty($data['FECHAINSTALACION'])) {
                try {
                    $fechaInst = \Carbon\Carbon::createFromFormat('d/m/Y', $data['FECHAINSTALACION'])->format('Y-m-d H:i:s');
                } catch (\Exception $e) {
                    $fechaInst = $ahora; 
                }
            }

            // 3. LOGICA DE REASIGNACIÓN Y ACTUALIZACIÓN (Filtrada por la tienda actual)
            $expedientePrevio = DB::table('expedientetecnico')
                ->where('orden', $orden)
                ->where('virtual', $virtual)
                ->where('fkTienda', $fkTienda) 
                ->where('Estatus', '!=', 'RE') 
                ->first();

            if ($expedientePrevio) {
                // Si el técnico asignado en el CSV es idéntico al actual en la misma tienda -> SE ACTUALIZA
                if ((int)$expedientePrevio->fkTecnico === (int)$idDestino) {
                    Log::info("Fila $fila: Actualizando datos de orden existente para el mismo técnico en tienda $fkTienda.");
                    
                    DB::table('expedientetecnico')
                        ->where('id', $expedientePrevio->id)
                        ->update([
                            'status'           => isset($data['Status']) ? trim($data['Status']) : $expedientePrevio->status,
                            'Estatus'          => isset($data['ESTATUS']) ? trim($data['ESTATUS']) : $expedientePrevio->status,
                            'FECHAINSTALACION' => $fechaInst,
                            'updated_at'       => $ahora
                        ]);
                        
                    continue; // Pasa a la siguiente fila del CSV sin duplicar ni insertar
                }

                // Si es un técnico diferente dentro de la MISMA tienda, se marca como reasignado (RE)
                Log::info("Fila $fila: Reasignando orden internamente dentro de la tienda $fkTienda.");
                DB::table('expedientetecnico')
                    ->where('id', $expedientePrevio->id)
                    ->update([
                        'Estatus' => 'RE',
                        'obs' => (($expedientePrevio->obs ?? '') . " | Reasignada a técnico ID: $idDestino por $nombreUsuario"),
                        'updated_at' => $ahora
                    ]);
            } else {
                Log::info("Fila $fila: No se encontró registro previo activo en la tienda $fkTienda. Se procederá a insertar.");
            }
            // 4. INSERCIÓN ABSOLUTA EN LA TIENDA DE LA SESIÓN (Si no existía o si cambió de tienda)
            DB::table('expedientetecnico')->insert([
                'orden'            => $orden,
                'virtual'          => $virtual,
                'fkTienda'         => $fkTienda,
                'fkTecnico'        => $idDestino,
                'status'           => isset($data['Status']) ? trim($data['Status']) : 'I',
                'tipo_servicio'    => mb_convert_encoding($data['Tipo_servicio'] ?? '', 'UTF-8', 'ISO-8859-1'),
                'tipo_orden'       => mb_convert_encoding($data['Tipo_orden'] ?? '', 'UTF-8', 'ISO-8859-1'),
                'nombrecliente'    => mb_convert_encoding($data['NOMBRECLIENTE'] ?? '', 'UTF-8', 'ISO-8859-1'),
                'direccion'        => mb_convert_encoding($data['DIRECCION'] ?? '', 'UTF-8', 'ISO-8859-1'),
                'obs'              => mb_convert_encoding($data['OBS'] ?? '', 'UTF-8', 'ISO-8859-1'),
                'SIGLASCENTRAL'    => $data['SIGLASCENTRAL'] ?? '',
                'area'             => $data['AREA'] ?? '',
                'FECHAINSTALACION' => $fechaInst,
                'autoriza'         => $data['AUTORIZA'] ?? '',
                'Estatus'          => isset($data['ESTATUS']) ? trim($data['ESTATUS']) : 'I',
                'TECNOLOGIA'       => $data['TECNOLOGIA'] ?? '',
                'created_at'       => $ahora,
                'updated_at'       => $ahora,
            ]);
            
            Log::info("Fila $fila: Inserción exitosa de la orden $orden en la tienda $fkTienda.");
        } // Fin del bucle while

        fclose($file);
        DB::commit();
        return back()->with('success', 'Expedientes técnicos procesados correctamente.');

    } catch (\Exception $e) {
        DB::rollBack();
        if (isset($file)) fclose($file);
        Log::error('Error crítico al importar Expediente en fila ' . $fila . ': ' . $e->getMessage());
        return back()->with('error', 'Error en fila ' . $fila . ': ' . $e->getMessage());
    }
}



public function importarInvTecnico(Request $request)
{
    DB::connection()->disableQueryLog();

    if (!Auth::check()) return redirect()->route('login');

    $fkTienda = session('user_fkTienda');
    $idDestino = $request->input('id'); 
    $nombreUsuario = session('nombreUsuario');
    $CentroDestino=Tecnico::where('id', $idDestino)->value('codigo') ?? 'N/A';
    
    $request->validate(['archivoinv' => 'required|file|mimes:csv,txt']);
    $file = fopen($request->file('archivoinv')->getRealPath(), 'r');
    $encabezado = fgetcsv($file); 

    DB::beginTransaction();
    try {
        $fila = 1;
        $instaladosContador = 0;

        while (($linea = fgetcsv($file)) !== false) {
            $fila++;
            $data = array_combine($encabezado, $linea);
            if (empty($data['SKU']) || empty($data['cantidad'])) continue;

            $sku = trim($data['SKU']);
            $serie = trim($data['serie'] ?? '');
            $cantidad = floatval($data['cantidad']);
            $docRef = 'IMP-' . $CentroDestino . ';' . now()->format('dmY:H:i:s') . ';' . $serie;
            $ahora = now();

            // 1. OBTENER O CREAR PRODUCTO
            $producto = Producto::firstOrCreate(
                ['codigo' => $sku],
                [
                    'nombre' => mb_convert_encoding($data['descripcion'] ?? "Producto $sku", 'UTF-8', 'ISO-8859-1'),
                    'fkTienda' => $fkTienda, 'estado' => 1, 'marca_id' => 1, 'presentacione_id' => 1,
                    'stock' => 0, 'precio_base' => 0, 'stock_minimo' => 1, 'perecedero' => 0
                ]
            );

            // 2. IMPEDIR TRASPASO SI ESTÁ INSTALADO
            $stockActual = DB::table('movimientomateriales')
                ->where('serie', $serie)
                ->where('SKU', $sku)
                ->where('fkTienda', $fkTienda)
                ->where('Status', 'A')
                ->first();

            if ($stockActual && $stockActual->ESTATUS == 'INSTALADO') {
                $instaladosContador++;
                continue; 
            }

            // 3. BUSCAR ÚLTIMO DUEÑO (Historial)
            $ultimoMov = MovimientoMateriales::where('fkMateriales', $producto->id)
                ->where('referencia', 'LIKE', "%$serie%")
                ->where('fkTienda', $fkTienda)
                ->orderBy('id', 'desc')->first();

            $idOrigen = $ultimoMov ? $ultimoMov->contrata : null;
            $CentroOrigen=Tecnico::where('id', $idOrigen)->value('codigo') ?? 'N/A';
            if ($idOrigen == $idDestino) continue;

            // 4. REGISTRAR SALIDA DEL ANTERIOR
            if ($idOrigen) {
                MovimientoMateriales::create([
                    'fkTienda' => $fkTienda, 'fkMateriales' => $producto->id, 'contrata' => $idOrigen,
                    'clase_movimiento' => '221', 'cantidad' => $cantidad * -1,
                    'referencia' => "SALIDA SERIE: $serie | TRASPASO A $idDestino",
                    'tipo_movimiento' => 'TRASPASO_SALIDA', 'documento_material' => $docRef,
                    'posicion_documento' => '0001', 'fecha_contabilizacion' => $ahora->format('Y-m-d'),
                    'almacen' => $CentroOrigen, 'centro' => $data['CENTRO'] ?? 'G817',
                    'unidad_medida_base' => $data['unidadmedida'] ?? 'PZA'
                ]);

                DB::table('movimientomateriales')
                    ->where('serie', $serie)
                    ->where('SKU', $sku)
                    ->where('fkTecnico', $idOrigen)
                    ->update([
                        'ESTATUS' => 'TRASLADADO',
                        'Status' => 'T',
                        'updated_at' => $ahora
                    ]);
            }

            // 5. REGISTRAR ENTRADA EN HISTORIAL (Destino)
            MovimientoMateriales::create([
                'fkTienda' => $fkTienda, 'fkMateriales' => $producto->id, 'contrata' => $idDestino,
                'clase_movimiento' => '641' ? '641' : '101', 'cantidad' => $cantidad,
                'referencia' => "ENTRADA SERIE: $serie | ORIGEN: " . ($idOrigen ?? 'BODEGA'),
                'tipo_movimiento' => 'TRASPASO_ENTRADA', 'documento_material' => $docRef,
                'posicion_documento' => '0001', 'fecha_contabilizacion' => $ahora->format('Y-m-d'),
                'centro' => $data['CENTRO'] ?? 'G817', 'almacen' => $CentroDestino,
                'unidad_medida_base' => $data['unidadmedida'] ?? 'PZA'
            ]);

                                $costoUnidad = Materialmanoobra::where('SKU', $sku)
                                    ->where('fkTienda', $fkTienda)
                                    ->select('CATEGORIACOBRO','COSTOPAGO', 'Descripcion', 'TIPO', 'unidadmedida') // Agrega aquí las columnas que ocupes
                                    ->latest()
                                    ->first();                 
            // 6. ASIGNAR STOCK AL NUEVO TÉCNICO (Blindado contra Error 1364)
            DB::table('movimientomateriales')->updateOrInsert(
                [
                    'serie' => $serie,
                    'SKU' => $sku,
                    'fkTecnico' => $idDestino,
                    'fkTienda' => $fkTienda,
                ],
                [
                    'almacen' => $data['almacen'] ?? 'A000',
                    'Lote' => $data['Lote'] ?? 'N/A',
                    'MAC1' => $data['MAC1'] ?? '', // <-- Evita error si el CSV no lo trae
                    'MAC2' => $data['MAC2'] ?? '',
                    'MAC3' => $data['MAC3'] ?? '',
                    'COSTO' =>  ($costoUnidad->TIPO === 'MANO DE OBRA') ? $costoUnidad->COSTOPAGO : ($costoUnidad->CATEGORIACOBRO ?? $data['COSTO']),
                    'TIPO' => $data['TIPO'] ?? 'MA',
                    'ESTATUS' => 'DISPONIBLE',
                    'Status' => 'I',
                    'Naturaleza'=> 'E',
                    'CENTRO' => $data['CENTRO'] ?? 'G817',
                    'cantidad' => $cantidad,
                    'unidadmedida' => $data['unidadmedida'] ?? 'PZA',
                    'TIPOMOVIMIENTO' => 'TRASPASO_ENTRADA',
                    'Modificado_el' => $ahora->format('Y-m-d'),
                    'Modificado_por' => $nombreUsuario,
                    'Creado_el' => $ahora->format('Y-m-d'),
                    'Creado_por' => $nombreUsuario,
                    'updated_at' => $ahora
                ]
            );
        }

        fclose($file);
        DB::commit();
        
        $msg = "Inventario procesado.";
        if($instaladosContador > 0) $msg .= " Se omitieron $instaladosContador series ya instaladas.";
        
        return back()->with('success', $msg);

    } catch (\Exception $e) {
        DB::rollBack();
        if (isset($file)) fclose($file);
        return back()->with('error', 'Error en fila ' . $fila . ': ' . $e->getMessage());
    }
}



        public function descargarFormeta()
{
    $headers = [
        "Content-type"        => "text/csv",
        "Content-Disposition" => "attachment; filename=Formato Expediente Ruta.csv",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    $columnas = ['Orden','virtual','Status','Tipo_servicio','Tipo_orden','NOMBRECLIENTE','DIRECCION','OBS','SIGLASCENTRAL','AREA','FECHAINSTALACION','AUTORIZA','ESTATUS','TECNOLOGIA'];

    $callback = function () use ($columnas) {
        $file = fopen('php://output', 'w');
        fputcsv($file, $columnas); // encabezado

        $fkTienda = session('user_fkTienda') ?? 0;
        // Línea de ejemplo opcional:
        fputcsv($file, [23450285,1005749,'I','DT',"DA",'JUAN PEREZ','Canton camoja, Huehuetanango, Huehuetenango',"ORDEN QUE SOLO SE AGREGAN CAJAS ADICIONALES",'HUE0301','OC3',"15/06/2025",'1T','I','WTTx']);

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}

public function descargarMasivaFormeta()
{
    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8", // 🛠️ Recomendado agregar UTF-8 para tildes y caracteres especiales
        "Content-Disposition" => "attachment; filename=Formato Masivo Expediente Ruta.csv",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    // 🛠️ Se añadió 'CENTRO/CODIGO' al final del encabezado
    $columnas = ['Orden','virtual','Status','Tipo_servicio','Tipo_orden','NOMBRECLIENTE','DIRECCION','OBS','SIGLASCENTRAL','AREA','FECHAINSTALACION','AUTORIZA','ESTATUS','TECNOLOGIA','CENTRO/CODIGO'];

    $callback = function () use ($columnas) {
        $file = fopen('php://output', 'w');
        
        // 🛠️ Esto ayuda a que Excel reconozca correctamente los caracteres en español al abrir el CSV
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); 

        fputcsv($file, $columnas); // Encabezado

        $fkTienda = session('user_fkTienda') ?? 0;
        
        // 🛠️ Se añadió el código del técnico de ejemplo 'D080817' al final de la fila
        fputcsv($file, [
            23450285,
            1005749,
            'I',
            'DT',
            "DA",
            'JUAN PEREZ',
            'Canton camoja, Huehuetanango, Huehuetenango',
            "ORDEN QUE SOLO SE AGREGAN CAJAS ADICIONALES",
            'HUE0301',
            'OC3',
            "15/06/2025",
            '1T',
            'I',
            'WTTx',
            'D080817' // 👈 Código del técnico correspondiente
        ]);

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}


        public function descargarinventario()
{
    $headers = [
        "Content-type"        => "text/csv",
        "Content-Disposition" => "attachment; filename=Formato Expediente inventario.csv",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    $columnas = ['serie','SKU','almacen','Lote','MAC1','MAC2','MAC3','ESTATUS','COSTO','CENTRO','TIPO','unidadmedida','TIPOMOVIMIENTO','Naturaleza','Status', 'cantidad'];

    $callback = function () use ($columnas) {
        $file = fopen('php://output', 'w');
        fputcsv($file, $columnas); // encabezado

        $fkTienda = session('user_fkTienda') ?? 0;
        // Línea de ejemplo opcional:
        fputcsv($file, ['fajJSJJDF4013896',4013896,'ALMA','A000',"N/A",'N/A','N/A',"A",350,'G817',"MA/MO",'UNIDAD',231,'D','I',1]);

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}

      public function pagocobro($id)
    {
        DB::connection()->disableQueryLog();
            try {
                                if(!Auth::check()){
            return redirect()->route('login');
        }

            DB::beginTransaction();


            $tecnico=Tecnico::where('id',$id)->first();

            DB::commit();
            return redirect()->route('buckettecnico.index')->with('success', 'Puede filtrar por fechas');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar tecnico: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al actualizar el tecnico.');
        }

    }

       public function produccion($id)
    {
        try {

                        if(!Auth::check()){
            return redirect()->route('login');
        }
            DB::beginTransaction();
            $tecnico=Tecnico::where('id',$id)->first();

            DB::commit();
            return redirect()->route('buckettecnico.index')->with('success', 'Puede filtrar por fechas');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar tecnico: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al actualizar el tecnico.');
        }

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

public function ejecutarconsulta(Request $request)
    {
        DB::connection()->disableQueryLog();
        try{
        $comprobanteId=$request->idcomprobante;

                $pdo = DB::getPdo();
        $stmt = $pdo->prepare("
    SELECT
        cc.id as idcuentacontable,
        dc.formula,
        cc.nombre,
        dc.Naturaleza,
        dc.valorminimo as resultado
    FROM
        dbsistemaventa.detalle_comprobantes as dc
    INNER JOIN
        cuentas_contables as cc
    ON
        cc.id = dc.fkCuentaContable
    WHERE
        dc.fkComprobante = :id
");

$stmt->execute(['id' => $comprobanteId]);


        $detallecomprobante = $stmt->fetchAll(\PDO::FETCH_ASSOC);


return response()->json($detallecomprobante);

        // Consultar los detalles del comprobante

}catch(Exception $e){

            return response()->json([
            'error' => 'Error al ejecutar la consulta',
            'detalle' => $e->getMessage()
        ], 500);
}

    }
public function fetchrelacion(Request $request)
{
    DB::connection()->disableQueryLog();
    try {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $Estatus = session('user_estatus');
        $fkTienda = session('user_fkTienda');
        $idtecnico = $request->input('id');
        
        // Capturar fechas y el nuevo término de búsqueda global
        $fechain = $request->input('fechain') ? $request->input('fechain') . ' 00:00:00' : null;
        $fechafin = $request->input('fechafin') ? $request->input('fechafin') . ' 23:59:59' : null;
        $searchTerm = $request->input('search'); // <--- NUEVO: Captura el texto de búsqueda

        // Inicializamos el query builder base aplicando los alcances obligatorios de tienda y técnico
        $fkTecnicoFiltro = ($Estatus == 'ER') ? $request->input('id') : $idtecnico;
        
        $query = Expedientetecnico::where('fkTienda', $fkTienda)
            ->where('fkTecnico', $fkTecnicoFiltro)
            ->where('ESTATUS', 'I');

        // Condición de Fechas
        if ($fechain && $fechafin) {
            $query->whereBetween('FECHAINSTALACION', [$fechain, $fechafin]);
        }

        // NUEVO: Filtro de Búsqueda Avanzada en el Servidor
        $query->when($searchTerm, function ($q) use ($searchTerm) {
            $q->where(function ($subQuery) use ($searchTerm) {
                $subQuery->where('Orden', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('virtual', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('Status', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('Tipo_servicio', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('Tipo_orden', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('NOMBRECLIENTE', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('DIRECCION', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('OBS', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('SIGLASCENTRAL', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('AREA', 'LIKE', "%{$searchTerm}%")
                         ->orWhere('AUTORIZA', 'LIKE', "%{$searchTerm}%");
            });
        });

        // Ejecutamos la paginación final estructurada
        $relacion = $query->paginate(15);

        if ($request->ajax()) {
            return view('buckettecnico.table.tabla', compact('relacion'))->render();
        }
        
    } catch (Exception $e) {
        return view('tecnico.index', ['Error' => $e->getMessage()]);
    }
}


public function guardarFirmaRapida(Request $request)
{
    try {
        $request->validate([
            'id' => 'required|exists:expedientetecnico,id',
            'firma_base64' => 'required'
        ]);

        $expediente = Expedientetecnico::findOrFail($request->input('id'));

        if ($request->has('firma_base64') && !empty($request->input('firma_base64'))) {
            
            // 1. Obtener la cadena de texto Base64 que envía el JavaScript
            $image_data = $request->input('firma_base64');
            
            // 2. Limpiar el encabezado y decodificar el texto a datos binarios de imagen
            $image_split = explode(',', $image_data);
            $image_base64 = base64_decode($image_split[1]); 

            // 3. Inicializar Intervention Image V3 igual que en tu función base
            $manager = new ImageManager(new Driver());

            // Leemos los datos binarios directamente de la memoria
            $image = $manager->read($image_base64)
                             ->resize(800, 800, function ($constraint) {
                                 $constraint->aspectRatio();
                                 $constraint->upsize();
                             });

            // 4. Definir nombre y ruta virtual Fuera de las otras carpetas
            // Esto creará una carpeta llamada "firmas" en la raíz de tu Bucket
            $filename = 'firma_orden_' . $expediente->Orden . '_' . time() . '.webp';
            $path = 'firmas/' . $filename; 
            
            $webpEncoder = new WebpEncoder(quality: 80);

            // 5. Guardar bypass directo sin pasar por la librería Intervention
            Storage::disk('gcs_images')->put($path, $image_base64);

            // 6. Obtener la URL pública del archivo en Google Cloud
            $urlPublicaGoogle = Storage::disk('gcs_images')->url($path);

            // 7. Guardar la URL final en tu base de datos y actualizar
            $expediente->firma_cliente = $urlPublicaGoogle;
            $expediente->save(); 

            return response()->json([
                'status' => 'success',
                'message' => 'Firma procesada y guardada en la carpeta firmas con éxito.',
                'url' => $urlPublicaGoogle
            ]);
        }

        return response()->json(['status' => 'error', 'message' => 'No se recibieron datos de la firma.'], 400);

    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
}


    public function obtenerdetalles(string $sql, array $parametros)
    {
        DB::connection()->disableQueryLog();
        try{

                $pdo = DB::getPdo();
        $stmt = $pdo->prepare($sql);
        if($parametros['id']==''){
        $stmt->execute();
        }else{
        $stmt->execute($parametros);
        };

        $detallecomprobante = $stmt->fetchAll(\PDO::FETCH_ASSOC);


        return $detallecomprobante;

        // Consultar los detalles del comprobante

}catch(Exception $e){

    $detallecomprobante[0]="Error: ".$e->getMessage();
}

    }

    public function listaClientes(Request $request)
    {
        DB::connection()->disableQueryLog();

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
    DB::connection()->disableQueryLog();

    if(!Auth::check()){
        return redirect()->route('login');
    }

    // Buscamos al técnico y su usuario relacionado directamente
    // Nota: $id aquí debe ser el ID del Técnico o de la Persona según tu tabla
    $tecnico = Tecnico::where('id', $id)->first();

    if (!$tecnico || !$tecnico->fkuser) {
        return back()->with('error', 'No se encontró el usuario asociado a este técnico.');
    }

    try {
        DB::beginTransaction();

        // 1. Desactivar técnico
        $tecnico->update(['especialidad' => 'INACTIVO']); 

        // 2. Desactivar usuario
        $user = User::findOrFail($tecnico->fkuser);
        $user->status = 0; 
        $user->save();

        // 3. Quitar roles (Spatie)
        $user->roles()->detach();

        DB::commit();
        return redirect()->route('tecnico.lista')->with('success', 'Técnico y usuario desactivados correctamente.');

    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Error al procesar la baja: ' . $e->getMessage());
    }
}
       public function produccionGeneral(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda    = (int) session('user_fkTienda');
        $fechaInicio = $request->input('fecha_inicio', now()->startOfMonth()->toDateString());
        $fechaFin    = $request->input('fecha_fin', now()->endOfMonth()->toDateString());
        $tecnicoId   = $request->input('tecnico_id');
        $estatusFiltro = $request->input('estatus');


        // Listado de técnicos de la tienda usando t.fkpersona -> personas.id
        $tecnicosLista = DB::table('tecnico as t')
            ->leftJoin('personas as p', 'p.id', '=', 't.fkpersona')
            ->where('t.fkTienda', $fkTienda)
            ->select(
                't.id as tecnico_id',
                't.codigo',
                DB::raw("COALESCE(NULLIF(p.razon_social, ''), CONCAT('Técnico #', t.id)) as nombre")
            )
            ->orderBy('nombre')
            ->get();

        // Centros disponibles en movimientos de la tienda
        $centrosLista = DB::table('movimientomateriales')
            ->where('fkTienda', $fkTienda)
            ->whereNotNull('CENTRO')
            ->where('CENTRO', '<>', '')
            ->distinct()
            ->pluck('CENTRO');

        // Subconsulta de materiales / mano de obra valorizada por expediente
        $subMovs = DB::table('movimientomateriales')
            ->where('fkTienda', $fkTienda)
            ->whereNotNull('fkExpediente')
            ->groupBy('fkExpediente')
            ->select(
                'fkExpediente',
                DB::raw('MAX(CENTRO) as centro'),
                DB::raw('COUNT(id) as items_count'),
                DB::raw('COALESCE(SUM(COALESCE(COSTO, 0) * COALESCE(cantidad, 1)), 0) as valor_operado')
            );

        // Consolidado de producción por técnico
        $produccionTecnicos = DB::table('expedientetecnico as et')
            ->leftJoin('tecnico as t', 't.id', '=', 'et.fkTecnico')
            ->leftJoin('personas as p', 'p.id', '=', 't.fkpersona')
            ->leftJoinSub($subMovs, 'mm', fn($j) => $j->on('mm.fkExpediente', '=', 'et.id'))
            ->where('et.fkTienda', $fkTienda)
            ->whereNotNull('et.fkTecnico')
            ->whereBetween(DB::raw('DATE(COALESCE(et.FECHAINSTALACION, et.created_at))'), [$fechaInicio, $fechaFin])
            ->when($tecnicoId, fn($q) => $q->where('et.fkTecnico', (int) $tecnicoId))
            ->when($estatusFiltro === 'cerradas', fn($q) => $q->whereRaw("UPPER(COALESCE(et.ESTATUS, '')) IN ('C','CERRADA','FINALIZADA','LIQUIDADA','COMPLETADA','1')"))
            ->when($estatusFiltro === 'pendientes', fn($q) => $q->whereRaw("UPPER(COALESCE(et.ESTATUS, '')) NOT IN ('C','CERRADA','FINALIZADA','LIQUIDADA','COMPLETADA','1')"))

            ->groupBy('et.fkTecnico')
            ->select(
                'et.fkTecnico as user_id',
                DB::raw("MAX(COALESCE(NULLIF(p.razon_social, ''), CONCAT('Técnico #', et.fkTecnico))) as tecnico_nombre"),
                DB::raw("MAX(t.codigo) as tecnico_codigo"),
                DB::raw("MAX(t.especialidad) as especialidad"),
                DB::raw("MAX(COALESCE(mm.centro, t.codigo)) as centro_asignado"),
                DB::raw("COUNT(DISTINCT et.id) as total_ordenes"),
                DB::raw("COUNT(DISTINCT CASE WHEN UPPER(COALESCE(et.ESTATUS, '')) IN ('C','CERRADA','FINALIZADA','LIQUIDADA','COMPLETADA','1') THEN et.id END) as ordenes_cerradas"),
                DB::raw("COALESCE(SUM(mm.items_count), 0) as items_operados"),
                DB::raw("COALESCE(SUM(mm.valor_operado), 0) as monto_mano_obra")
            )
            ->orderByDesc('total_ordenes')
            ->get()
            ->map(function ($row) {
                $row->eficiencia_cierre = $row->total_ordenes > 0
                    ? round(($row->ordenes_cerradas / $row->total_ordenes) * 100, 1)
                    : 0;
                $row->promedio_items = $row->total_ordenes > 0
                    ? round($row->items_operados / $row->total_ordenes, 1)
                    : 0;
                return $row;
            });

        // Últimas órdenes operadas
        $ultimasOrdenes = DB::table('expedientetecnico as et')
            ->leftJoin('tecnico as t', 't.id', '=', 'et.fkTecnico')
            ->leftJoin('personas as p', 'p.id', '=', 't.fkpersona')
            ->leftJoinSub($subMovs, 'mm', fn($j) => $j->on('mm.fkExpediente', '=', 'et.id'))
            ->where('et.fkTienda', $fkTienda)
            ->whereNotNull('et.fkTecnico')
            ->whereBetween(DB::raw('DATE(COALESCE(et.FECHAINSTALACION, et.created_at))'), [$fechaInicio, $fechaFin])
            ->when($tecnicoId, fn($q) => $q->where('et.fkTecnico', (int) $tecnicoId))
            ->when($estatusFiltro === 'cerradas', fn($q) => $q->whereRaw("UPPER(COALESCE(et.ESTATUS, '')) IN ('C','CERRADA','FINALIZADA','LIQUIDADA','COMPLETADA','1')"))
            ->when($estatusFiltro === 'pendientes', fn($q) => $q->whereRaw("UPPER(COALESCE(et.ESTATUS, '')) NOT IN ('C','CERRADA','FINALIZADA','LIQUIDADA','COMPLETADA','1')"))

            ->select(
                'et.id',
                'et.Orden',
                'et.NOMBRECLIENTE',
                DB::raw("COALESCE(NULLIF(p.razon_social, ''), CONCAT('Técnico #', et.fkTecnico)) as tecnico"),
                DB::raw("COALESCE(mm.centro, t.codigo) as centro"),
                DB::raw('COALESCE(mm.items_count, 0) as materiales_usados'),
                DB::raw("COALESCE(et.ESTATUS, 'Pendiente') as estatus"),
                DB::raw('COALESCE(et.FECHAINSTALACION, et.created_at) as ultima_actividad')
            )
            ->orderByDesc('ultima_actividad')
            ->limit(25)
            ->get();

        $totales = [
            'ordenes'   => $produccionTecnicos->sum('total_ordenes'),
            'cerradas'  => $produccionTecnicos->sum('ordenes_cerradas'),
            'mano_obra' => $produccionTecnicos->sum('monto_mano_obra'),
            'tecnicos'  => $produccionTecnicos->count(),
        ];

        return view('tecnico.produccion_general', compact(
            'produccionTecnicos', 'ultimasOrdenes', 'tecnicosLista',
            'fechaInicio', 'fechaFin', 'tecnicoId', 'estatusFiltro', 'totales'
        ));
    }

}
