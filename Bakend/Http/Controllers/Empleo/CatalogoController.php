<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empleo;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;
use Modules\PortalEmpleo\Http\Requests\Empleo\GuardarCatalogoRequest;

class CatalogoController extends Controller
{
    private $allowedCatalogs = [
        'paises' => ['table' => 'tbl_items_paises', 'pk' => 'codigo_pais', 'text' => 'nombre'],
        'departamentos' => ['table' => 'tbl_items_departamentos', 'pk' => 'codigo_departamento', 'text' => 'nombre'],
        'municipios' => ['table' => 'tbl_items_municipios', 'pk' => 'codigo_municipio', 'text' => 'nombre'],
        'genero' => ['table' => 'tbl_items_genero', 'pk' => 'codigo', 'text' => 'nombre'],
        'tipo_documento' => ['table' => 'tbl_items_tipo_documento', 'pk' => 'codigo', 'text' => 'nombre'],
        'tipo_contrato' => ['table' => 'tbl_items_tipo_contrato', 'pk' => 'codigo', 'text' => 'nombre'],
        'nivel_estudio' => ['table' => 'tbl_items_nivel_estudio', 'pk' => 'codigo', 'text' => 'nombre'],
        'sector_economico' => ['table' => 'tbl_items_sector_economico', 'pk' => 'codigo', 'text' => 'nombre'],
        'estado_vacante' => ['table' => 'tbl_items_estado_vacante', 'pk' => 'codigo', 'text' => 'nombre'],
        'estado_postulacion' => ['table' => 'tbl_empleo_exportaciones_spe_estados', 'pk' => 'codigo_estado', 'text' => 'nombre'], 
        'aspiracion_salarial' => ['table' => 'tbl_egresados_aspiracion_salarial', 'pk' => 'codigo', 'text' => 'descripcion'],
        'empresas' => ['table' => 'tbl_empresas', 'pk' => 'codigo_empresa', 'text' => 'nombre'], 
    ];

    private function getCatalogConfig($catalogoKey)
    {
        if (!array_key_exists($catalogoKey, $this->allowedCatalogs)) {
            abort(404, 'El catálogo especificado no existe.');
        }
        return $this->allowedCatalogs[$catalogoKey];
    }

    public function index(Request $request, $catalogoKey)
    {
        try {
            $config = $this->getCatalogConfig($catalogoKey);
            $tableName = $config['table'];
            $pkColumn = $config['pk'];
            $textColumn = $config['text'];

            $query = DB::connection('base')->table(DB::raw($tableName));

            if ($request->has('codigo_pais')) {
                 $query->where(DB::raw('codigo_pais'), $request->query('codigo_pais'));
            }
             if ($request->has('codigo_departamento')) {
                 $query->where(DB::raw('codigo_departamento'), $request->query('codigo_departamento'));
             }
             // Añadir filtro para solo activos si la tabla tiene 'codigo_estado'
             if (DB::getSchemaBuilder()->connection('base')->hasColumn($tableName, 'codigo_estado')) {
                 $query->where(DB::raw('codigo_estado'), 1);
             }


            $items = $query->select(DB::raw("{$pkColumn} as codigo"), DB::raw("{$textColumn} as nombre"))
                           ->orderBy(DB::raw($textColumn))
                           ->get();

            return response()->json(['data' => $items], 200);
        } catch (Throwable $e) {
            Log::error("Error en CatalogoController@index ({$catalogoKey}): " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al obtener el catálogo', 'error' => $e->getMessage()], 500);
        }
    }

    public function store(GuardarCatalogoRequest $request, $catalogoKey)
    {
        try {
            $config = $this->getCatalogConfig($catalogoKey);
            $tableName = $config['table'];
            $pkColumn = $config['pk'];

            $usuarioSistema = $request->input('usuario_sistema');
            if (!$usuarioSistema) {
                return response()->json(['message' => 'El usuario del sistema es requerido en el cuerpo'], 400);
            }

            $dataToInsert = array_merge($request->validated(), [
                'usuario_sistema' => $usuarioSistema,
                'fecha_sistema' => Carbon::now(),
                'codigo_estado' => 1,
            ]);

            $id = DB::connection('base')->table(DB::raw($tableName))->insertGetId($dataToInsert, $pkColumn);
            $item = DB::connection('base')->table(DB::raw($tableName))->where(DB::raw($pkColumn), $id)->first();

            return response()->json(['message' => 'Ítem creado con éxito', 'data' => $item], 201);
        } catch (Throwable $e) {
            Log::error("Error en CatalogoController@store ({$catalogoKey}): " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al crear el ítem', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($catalogoKey, $id)
    {
        try {
            $config = $this->getCatalogConfig($catalogoKey);
            $tableName = $config['table'];
            $pkColumn = $config['pk'];
            $textColumn = $config['text'];

            $item = DB::connection('base')->table(DB::raw($tableName))
                      ->where(DB::raw($pkColumn), $id)
                      ->select(DB::raw("{$pkColumn} as codigo"), DB::raw("{$textColumn} as nombre")) // Include other fields if needed
                      ->first();

            if (!$item) {
                return response()->json(['message' => 'Ítem no encontrado'], 404);
            }
            return response()->json(['data' => $item], 200);
        } catch (Throwable $e) {
            Log::error("Error en CatalogoController@show ({$catalogoKey}, ID: {$id}): " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al obtener el ítem', 'error' => $e->getMessage()], 500);
        }
    }

    public function update(GuardarCatalogoRequest $request, $catalogoKey, $id)
    {
        try {
            $config = $this->getCatalogConfig($catalogoKey);
            $tableName = $config['table'];
            $pkColumn = $config['pk'];

            $usuarioSistema = $request->query('usuario_sistema');
             if (!$usuarioSistema) {
                 return response()->json(['message' => 'El usuario del sistema es requerido en la URL'], 400);
             }

            $dataToUpdate = array_merge($request->validated(), [
                'usuario_sistema' => $usuarioSistema,
                'fecha_sistema' => Carbon::now(),
            ]);

            $affected = DB::connection('base')->table(DB::raw($tableName))
                          ->where(DB::raw($pkColumn), $id)
                          ->update($dataToUpdate);

            if ($affected === 0) {
                 $exists = DB::connection('base')->table(DB::raw($tableName))->where(DB::raw($pkColumn), $id)->exists();
                 if (!$exists) { return response()->json(['message' => 'Ítem no encontrado'], 404); }
            }

            $item = DB::connection('base')->table(DB::raw($tableName))->where(DB::raw($pkColumn), $id)->first();
            return response()->json(['message' => 'Ítem actualizado con éxito', 'data' => $item], 200);

        } catch (Throwable $e) {
            Log::error("Error en CatalogoController@update ({$catalogoKey}, ID: {$id}): " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al actualizar el ítem', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy(Request $request, $catalogoKey, $id)
    {
        try {
            $config = $this->getCatalogConfig($catalogoKey);
            $tableName = $config['table'];
            $pkColumn = $config['pk'];

            $usuarioSistema = $request->query('usuario_sistema');
            if (!$usuarioSistema) {
                 return response()->json(['message' => 'El usuario del sistema es requerido en la URL'], 400);
            }

            $item = DB::connection('base')->table(DB::raw($tableName))->where(DB::raw($pkColumn), $id)->first();

            if (!$item) { return response()->json(['message' => 'Ítem no encontrado'], 404); }

            if (isset($item->codigo_estado) && $item->codigo_estado == 0) {
                 return response()->json(['message' => 'Este ítem ya se encuentra desactivado'], 409);
            }

            $affected = DB::connection('base')->table(DB::raw($tableName))
                          ->where(DB::raw($pkColumn), $id)
                          ->update([
                              'codigo_estado' => 0,
                              'usuario_sistema' => $usuarioSistema,
                              'fecha_sistema' => Carbon::now(),
                          ]);

            if ($affected === 0 && (!isset($item->codigo_estado))) {
                 Log::warning("Soft delete no afectó filas para {$tableName} ID: {$id}, y la tabla no parece tener codigo_estado.");
                 // Decide if you should return an error or success here. We'll return success as the item exists.
            }

            return response()->json(['message' => 'Ítem desactivado con éxito'], 200);

        } catch (Throwable $e) {
            Log::error("Error en CatalogoController@destroy ({$catalogoKey}, ID: {$id}): " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al desactivar el ítem', 'error' => $e->getMessage()], 500);
        }
    }
}