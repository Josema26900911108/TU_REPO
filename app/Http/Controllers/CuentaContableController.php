<?php

namespace App\Http\Controllers;

use App\Models\CuentaContable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class CuentaContableController extends Controller
{
    public function index()
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            $idTienda = session('user_fkTienda');
            $existenCuentas = DB::table('cuentas_contables')
                ->where('fkTienda', $idTienda)
                ->exists();

            if (!$existenCuentas) {
                $this->createRootCuentasIfNotExist();
            }

            return view('cuentas.index');
        } catch (Exception $e) {
            Log::error('Error al cargar el árbol contable: ' . $e->getMessage());
            return response()->json(['error' => 'Hubo un error al cargar el catálogo contable.'], 500);
        }
    }

        /**
     * Descarga el formato CSV listo para llenar, precargado con la estructura contable base.
     */
    public function descargarFormatoCuentas()
    {
        $headers = [
            "Content-Type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=Formato_Catalogo_Contable.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columnas = ['cuenta', 'nombre', 'cuenta_padre'];

        $filasBase = [
            ['01', 'ACTIVO', ''],
            ['01.01', 'CAJA', '01'],
            ['01.01.01', "Caja Grey's Farmacia", '01.01'],
            ['01.01.02', 'Sobrantes y Faltantes de Caja', '01.01'],
            ['01.01.03', 'Caja General / Gaveta', '01.01'],
            ['01.01.04', 'Caja Bóveda / Bancos', '01.01'],
            ['01.01.05', 'Caja 2', '01.01'],
            ['01.01.06', 'Efectivo en Tránsito (Empresa de Valores)', '01.01'],
            ['01.02', 'MERCADERIA', '01'],
            ['01.02.01', 'Inventario de Mercaderías', '01.02'],
            ['01.03', 'BANCO', '01'],
            ['01.03.01', 'Cuenta Banrural POS Pago', '01.03'],
            ['01.04', 'IMPUESTOS POR COBRAR', '01'],
            ['01.04.01', 'IVA Crédito Fiscal', '01.04'],
            ['02', 'PASIVO', ''],
            ['02.01', 'PROVEEDORES Y CUENTAS POR PAGAR', '02'],
            ['02.01.01', 'Proveedores Locales', '02.01'],
            ['02.02', 'IMPUESTOS POR PAGAR', '02'],
            ['02.02.01', 'IVA Débito Fiscal', '02.02'],
            ['03', 'CAPITAL', ''],
            ['03.01', 'CAPITAL CONTABLE', '03'],
            ['03.01.01', 'Capital Social / Aportaciones', '03.01'],
            ['04', 'INGRESOS', ''],
            ['04.01', 'INGRESOS POR OPERACIÓN', '04'],
            ['04.01.01', 'Ventas de Mercadería', '04.01'],
            ['05', 'GASTOS', ''],
            ['05.01', 'COSTO DE VENTAS', '05'],
            ['05.01.01', 'Costo de Mercadería Vendida', '05.01'],
            ['05.02', 'GASTOS DE OPERACIÓN', '05'],
            ['05.02.01', 'Gastos Generales / Caja Chica', '05.02'],
            ['05.02.02', 'Diferencias en Arqueo de Caja', '05.02'],
        ];

        $callback = function () use ($columnas, $filasBase) {
            $file = fopen('php://output', 'w');
            // BOM UTF-8 para que Excel abra tildes y eñes correctamente
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, $columnas);

            foreach ($filasBase as $fila) {
                fputcsv($file, $fila);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Crea las 5 cuentas raíz contables estándar si la tienda no tiene catálogo inicial.
     */
    public function createRootCuentasIfNotExist()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $idTienda = session('user_fkTienda');
        $raices = [
            ['formula' => '01', 'nombre' => 'ACTIVO'],
            ['formula' => '02', 'nombre' => 'PASIVO'],
            ['formula' => '03', 'nombre' => 'CAPITAL'],
            ['formula' => '04', 'nombre' => 'INGRESOS'],
            ['formula' => '05', 'nombre' => 'GASTOS'],
        ];

        foreach ($raices as $raiz) {
            $existe = DB::table('cuentas_contables')
                ->where('fkTienda', $idTienda)
                ->where('formula', $raiz['formula'])
                ->exists();

            if (!$existe) {
                DB::table('cuentas_contables')->insert([
                    'nombre'     => $raiz['nombre'],
                    'formula'    => $raiz['formula'],
                    'padre_id'   => null,
                    'fkTienda'   => $idTienda,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function fetch2()
    {
        $data = $this->get_node_data(null);
        return response()->json(array_values($data));
    }

    private function get_node_data($parent_category_id)
    {
        $result = DB::table('cuentas_contables')
            ->where('padre_id', $parent_category_id)
            ->where('fkTienda', session('user_fkTienda'))
            ->orderBy('formula', 'asc')
            ->get();

        $output = [];

        foreach ($result as $row) {
            $esRaiz = is_null($row->padre_id);
            $badge = $esRaiz
                ? ' <span class="badge badge-dark ml-2" style="font-size: 11px;">RAÍZ</span>'
                : '';

            $sub_array = [];
            $sub_array['nodeId']    = $row->id;
            $sub_array['Cid']       = $row->id;
            $sub_array['padre_id']  = $row->padre_id;
            $sub_array['cuenta_id'] = $row->formula;
            $sub_array['text']      = $row->formula . '-' . $row->nombre . $badge;
            $sub_array['nombre']    = $row->nombre;
            $sub_array['es_raiz']   = $esRaiz;
            $sub_array['nodes']     = $this->get_node_data($row->id);
            $output[] = $sub_array;
        }

        return $output;
    }

    public function fillParentCategory()
{
    try {
        $idTienda = session('user_fkTienda');

        $query = DB::table('cuentas_contables');

        if ($idTienda) {
            $query->where('fkTienda', $idTienda);
        }

        $cuentas = $query->orderBy('id', 'asc')->get();

        $options = [];
        foreach ($cuentas as $cuenta) {
            $codigo = $cuenta->formula ?? $cuenta->codigo ?? '';
            $etiqueta = $codigo !== '' ? "{$codigo} - {$cuenta->nombre}" : $cuenta->nombre;

            $options[] = [
                'id'     => $cuenta->id,
                'nombre' => $etiqueta,
            ];
        }

        return response()->json($options);
    } catch (\Exception $e) {
        Log::error('Error en fillParentCategory: ' . $e->getMessage());
        return response()->json([
            'error' => $e->getMessage()
        ], 500);
    }
}


    public function generarNumeroCuenta(Request $request)
    {
        $idTienda = session('user_fkTienda');
        $padreId = $request->input('padre_id');

        // Si no hay padre seleccionado, sugiere el siguiente código raíz (01, 02, 06...)
        if (empty($padreId)) {
            $totalRaices = DB::table('cuentas_contables')
                ->whereNull('padre_id')
                ->where('fkTienda', $idTienda)
                ->count();

            $nuevoCodigo = str_pad($totalRaices + 1, 2, '0', STR_PAD_LEFT);
            return response()->json(['nuevoNumeroCuenta' => $nuevoCodigo]);
        }

        $cuentaPadre = DB::table('cuentas_contables')
            ->where('id', $padreId)
            ->first();

        if ($cuentaPadre) {
            $hijos = DB::table('cuentas_contables')
                ->where('padre_id', $padreId)
                ->count();

            $nuevoNumeroHijo = str_pad($hijos + 1, 2, '0', STR_PAD_LEFT);
            $nuevoNumeroCuenta = $cuentaPadre->formula . '.' . $nuevoNumeroHijo;

            return response()->json(['nuevoNumeroCuenta' => $nuevoNumeroCuenta]);
        }

        return response()->json(['error' => 'No se encontró la cuenta padre.'], 404);
    }

    public function add(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'No autenticado'], 401);
        }

        $request->validate([
            'nombre_new'    => 'required|string|max:255',
            'cuenta_id_new' => 'required|string|max:50',
            'padre_id'      => 'nullable|integer',
        ]);

        $idTienda = session('user_fkTienda');
        $formula  = trim($request->input('cuenta_id_new'));
        $padreId  = $request->input('padre_id') ?: null;

        // Evitar códigos duplicados en la misma tienda
        $duplicado = DB::table('cuentas_contables')
            ->where('fkTienda', $idTienda)
            ->where('formula', $formula)
            ->exists();

        if ($duplicado) {
            return response()->json(['error' => "El código de cuenta {$formula} ya existe."], 422);
        }

        DB::table('cuentas_contables')->insert([
            'nombre'     => strtoupper(trim($request->input('nombre_new'))),
            'padre_id'   => $padreId,
            'formula'    => $formula,
            'fkTienda'   => $idTienda,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => 'Cuenta agregada exitosamente.']);
    }

    public function update(Request $request)
    {
        try {
            if (!Auth::check()) {
                return response()->json(['success' => false, 'message' => 'No autenticado'], 401);
            }

            $request->validate([
                'id_edit'        => 'required|integer',
                'nombre_edit'    => 'required|string|max:255',
                'cuenta_id_edit' => 'required|string|max:50',
            ]);

            DB::beginTransaction();

            DB::table('cuentas_contables')
                ->where('id', $request->input('id_edit'))
                ->update([
                    'formula'    => trim($request->input('cuenta_id_edit')),
                    'nombre'     => trim($request->input('nombre_edit')),
                    'updated_at' => now(),
                ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cuenta actualizada correctamente.'
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar: ' . $e->getMessage()
            ], 500);
        }
    }

    public function delete(Request $request)
    {
        try {
            if (!Auth::check()) {
                return response()->json(['success' => false, 'message' => 'No autenticado'], 401);
            }

            $id = $request->input('id_delete') ?? $request->input('cid');

            // Proteger contra eliminación si tiene cuentas hijas
            $tieneHijos = DB::table('cuentas_contables')->where('padre_id', $id)->exists();
            if ($tieneHijos) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar una cuenta que tiene subcuentas hijas.'
                ], 400);
            }

            DB::beginTransaction();
            DB::table('cuentas_contables')->where('id', $id)->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cuenta eliminada correctamente.'
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reubica un nodo bajo otro padre, bloqueando el movimiento de nodos raíz y ciclos.
     */
    public function moveNode(Request $request)
    {
        try {
            $request->validate([
                'node_id'       => 'required|integer',
                'new_parent_id' => 'required|integer',
            ]);

            $idNodo = (int) $request->node_id;
            $idNuevoPadre = (int) $request->new_parent_id;

            if ($idNodo === $idNuevoPadre) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede mover una cuenta dentro de sí misma.'
                ], 400);
            }

            $nodo = DB::table('cuentas_contables')->where('id', $idNodo)->first();
            if (!$nodo) {
                return response()->json(['success' => false, 'message' => 'Cuenta no encontrada.'], 404);
            }

            // REGLA: No permitir mover nodos raíz
            if (is_null($nodo->padre_id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Los nodos raíz (Activo, Pasivo, Capital, etc.) no se pueden mover dentro de otras cuentas.'
                ], 400);
            }

            // Validar que el nuevo padre no sea un descendiente del nodo actual (evitar ciclos infinitos)
            $cursor = $idNuevoPadre;
            while ($cursor !== null) {
                if ($cursor === $idNodo) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Operación inválida: no puedes mover una cuenta padre dentro de una de sus propias subcuentas.'
                    ], 400);
                }
                $parentRow = DB::table('cuentas_contables')->where('id', $cursor)->first();
                $cursor = $parentRow ? $parentRow->padre_id : null;
            }

            DB::table('cuentas_contables')
                ->where('id', $idNodo)
                ->update([
                    'padre_id'   => $idNuevoPadre,
                    'updated_at' => now(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Cuenta reubicada correctamente.'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al mover: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Carga masiva inteligente: ordena por nivel jerárquico para crear primero padres/raíces
     * y luego vincular hijos (tanto a padres nuevos del mismo CSV como a padres ya existentes).
     */
    public function importarMasivoCuentas(Request $request)
    {
        DB::connection()->disableQueryLog();

        $request->validate([
            'archivo_cuentas' => 'required|file|mimes:csv,txt',
        ]);

        $idTienda = session('user_fkTienda');
        $contenidoCrudo = file_get_contents($request->file('archivo_cuentas')->getRealPath());

        // 1. Normalizar codificación (soporta UTF-8, UTF-16LE de Excel y Windows-1252/ISO-8859-1)
        if (str_starts_with($contenidoCrudo, "\xFF\xFE")) {
            $contenidoCrudo = mb_convert_encoding(substr($contenidoCrudo, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($contenidoCrudo, "\xFE\xFF")) {
            $contenidoCrudo = mb_convert_encoding(substr($contenidoCrudo, 2), 'UTF-8', 'UTF-16BE');
        } else {
            $contenidoCrudo = preg_replace('/^\xEF\xBB\xBF/', '', $contenidoCrudo);
            if (!mb_check_encoding($contenidoCrudo, 'UTF-8')) {
                $contenidoCrudo = mb_convert_encoding($contenidoCrudo, 'UTF-8', 'Windows-1252, ISO-8859-1');
            }
        }

        $lineasTexto = preg_split('/\r\n|\r|\n/', $contenidoCrudo);
        $lineasTexto = array_values(array_filter($lineasTexto, fn($l) => trim($l) !== ''));

        if (count($lineasTexto) < 2) {
            return back()->with('error', 'El archivo CSV no contiene registros válidos.');
        }

        // 2. Detectar delimitador automáticamente (, o ; o tabulador)
        $primeraLinea = $lineasTexto[0];
        $delimitador = ',';
        if (substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',')) {
            $delimitador = ';';
        } elseif (substr_count($primeraLinea, "\t") > substr_count($primeraLinea, ',')) {
            $delimitador = "\t";
        }

        // 3. Limpiar encabezados
        $encabezadoRaw = str_getcsv($primeraLinea, $delimitador);
        $encabezado = array_map(function ($col) {
            $col = preg_replace('/[\x00-\x1F\x7F\xA0]/u', '', $col);
            return strtolower(trim($col));
        }, $encabezadoRaw);

        // Buscar índices de columnas por nombre (o usar posiciones 0, 1, 2 por defecto)
        $idxCodigo = array_search('cuenta', $encabezado);
        if ($idxCodigo === false) $idxCodigo = array_search('formula', $encabezado);
        if ($idxCodigo === false) $idxCodigo = 0;

        $idxNombre = array_search('nombre', $encabezado);
        if ($idxNombre === false) $idxNombre = 1;

        $idxPadre = array_search('cuenta_padre', $encabezado);
        if ($idxPadre === false) $idxPadre = array_search('padre', $encabezado);
        if ($idxPadre === false) $idxPadre = 2;

        $filas = [];
        for ($i = 1; $i < count($lineasTexto); $i++) {
            $cols = str_getcsv($lineasTexto[$i], $delimitador);

            $codigo = str_replace("'", "", trim($cols[$idxCodigo] ?? ''));
            $nombre = trim($cols[$idxNombre] ?? '');
            $codigoPadre = str_replace("'", "", trim($cols[$idxPadre] ?? ''));

            // Saltar filas vacías o si se coló otro encabezado
            if ($codigo === '' || $nombre === '' || strtolower($codigo) === 'cuenta') {
                continue;
            }

            // Si no trae cuenta_padre pero tiene puntos (ej. 01.01.03), deducir el padre (01.01)
            if ($codigoPadre === '' && str_contains($codigo, '.')) {
                $partes = explode('.', $codigo);
                array_pop($partes);
                $codigoPadre = implode('.', $partes);
            }

            $filas[] = [
                'codigo'       => $codigo,
                'nombre'       => $nombre,
                'codigo_padre' => (strtoupper($codigoPadre) === 'NULL') ? '' : $codigoPadre,
                'nivel'        => substr_count($codigo, '.'),
            ];
        }

        if (empty($filas)) {
            return back()->with('error', 'No se detectaron cuentas válidas. Verifica que las columnas sean: cuenta, nombre, cuenta_padre.');
        }

        // Ordenar jerárquicamente: raíces primero (nivel 0), luego nivel 1, 2, etc.
        usort($filas, fn($a, $b) => $a['nivel'] <=> $b['nivel']);

        DB::beginTransaction();
        try {
            $procesados = 0;

            foreach ($filas as $item) {
                $padreId = null;

                if ($item['codigo_padre'] !== '') {
                    $padreNode = DB::table('cuentas_contables')
                        ->where('fkTienda', $idTienda)
                        ->where('formula', $item['codigo_padre'])
                        ->first();

                    if (!$padreNode) {
                        throw new Exception("La cuenta padre '{$item['codigo_padre']}' requerida por '{$item['codigo']} - {$item['nombre']}' no existe en el archivo ni en el catálogo.");
                    }
                    $padreId = $padreNode->id;
                }

                $existente = DB::table('cuentas_contables')
                    ->where('fkTienda', $idTienda)
                    ->where('formula', $item['codigo'])
                    ->first();

                if ($existente) {
                    DB::table('cuentas_contables')
                        ->where('id', $existente->id)
                        ->update([
                            'nombre'     => $item['nombre'],
                            'padre_id'   => $padreId,
                            'parent_id'  => $padreId,
                            'depth'      => $item['nivel'],
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('cuentas_contables')->insert([
                        'fkTienda'   => $idTienda,
                        'formula'    => $item['codigo'],
                        'nombre'     => $item['nombre'],
                        'padre_id'   => $padreId,
                        'parent_id'  => $padreId,
                        'depth'      => $item['nivel'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $procesados++;
            }

            DB::commit();
            return back()->with('success', "Se importaron/actualizaron {$procesados} cuentas contables respetando la jerarquía.");
        } catch (Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error en carga masiva: ' . $e->getMessage());
        }
    }

    /**
     * Descarga plantilla CSV con ejemplos de creación de raíz, padres e hijos.
     */
    public function descargarPlantillaCuentas()
    {
        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=Plantilla_Catalogo_Contable.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columnas = ['cuenta', 'nombre', 'cuenta_padre'];

        $callback = function () use ($columnas) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8 para Excel
            fputcsv($file, $columnas);

            // Ejemplos: Raíz nueva, subcuenta nivel 2 y cuenta de detalle nivel 3
            fputcsv($file, ['04', 'INGRESOS', '']);
            fputcsv($file, ['04.01', 'INGRESOS POR OPERACIÓN', '04']);
            fputcsv($file, ['04.01.01', 'Ventas de Mercadería', '04.01']);
            fputcsv($file, ['05', 'GASTOS', '']);
            fputcsv($file, ['05.02', 'GASTOS DE OPERACIÓN', '05']);
            fputcsv($file, ['05.02.01', 'Gastos Generales / Caja Chica', '05.02']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function ReporteDiario(Request $request)
    {
        try {
            $idTienda = session('user_fkTienda');
            $query = DB::table('Folio AS f')
                ->join('DetalleFolio AS df', 'f.idFolio', '=', 'df.fkFolio')
                ->join('cuentas_contables AS cc', 'df.fkCuenetaContable', '=', 'cc.id')
                ->select(
                    DB::raw('DATE(f.FechaContabilizacion) as Fecha'),
                    'f.idFolio',
                    'f.cabecera',
                    'f.descripcion',
                    'f.idOrigen',
                    'f.TipoMovimiento',
                    'df.idDetalleFolio',
                    'df.Monto',
                    'df.Naturaleza',
                    'df.fkCuenetaContable',
                    'cc.formula',
                    'cc.nombre',
                    DB::raw("SUM(CASE WHEN df.Naturaleza = 'H' THEN df.Monto ELSE 0 END) OVER (PARTITION BY f.idFolio) AS HaberTotal"),
                    DB::raw("SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE 0 END) OVER (PARTITION BY f.idFolio) AS DebeTotal")
                )
                ->where('f.fkTienda', $idTienda);

            if ($request->inicio) {
                $query->whereDate('f.FechaContabilizacion', '>=', $request->inicio);
            }
            if ($request->fin) {
                $query->whereDate('f.FechaContabilizacion', '<=', $request->fin);
            }

            $registros = $query->orderBy('f.idFolio', 'desc')
                ->orderBy('df.idDetalleFolio', 'desc')
                ->get();

            return view('cuentas.reporteDiario', compact('registros'));
        } catch (Exception $e) {
            Log::error('Error en ReporteDiario: ' . $e->getMessage());
            return response()->json(['error' => 'Hubo un error al generar el reporte diario.'], 500);
        }
    }
}
