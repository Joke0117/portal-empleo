<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controlador genérico para obtener listas de tablas maestras 
 * (Cargos, Contratos, Municipios, etc.) desde la conexión 'base'.
 */
class ItemsController extends Controller
{
    /**
     * Obtiene una lista de ítems de cualquier tabla maestra con la estructura codigo/nombre.
     * La conexión 'base' se utiliza para evitar problemas de prefijo de base de datos.
     * * @param string $tableName El nombre de la tabla (ej: tbl_items_cargos)
     * @return \Illuminate\Http\JsonResponse
     */
    public function getGenericItems(string $tableName)
    {
        // Lista blanca de tablas permitidas para prevenir ataques de inyección SQL
        $allowedTables = [
            'tbl_items_cargos',
            'tbl_items_tipo_contrato',
            'tbl_items_municipios',
            'tbl_items_sectores_economicos',
            'tbl_items_nivel_estudio',
            'tbl_academico_programas',
            // Añadir aquí cualquier otra tabla maestra que necesites
        ];

        if (!in_array($tableName, $allowedTables)) {
            return response()->json([
                'resultado' => 0,
                'mensaje' => "Tabla no permitida: {$tableName}"
            ], Response::HTTP_NOT_FOUND);
        }

        try {
            // Usamos la conexión 'base' (la que no tiene el prefijo 'lrvl_')
            $items = DB::connection('base')
                ->table($tableName)
                ->select([
                    DB::raw("codigo as value"), // Se mapea a 'value' para el frontend
                    DB::raw("nombre as text"),  // Se mapea a 'text' para el frontend
                ])
                ->orderBy('text')
                ->get();

            // Respuesta en el formato esperado por el Frontend
            return response()->json([
                'resultado' => 1,
                'data' => $items
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            // Error en la consulta a la BD
            return response()->json([
                'resultado' => 0,
                'mensaje' => "Error al obtener ítems de {$tableName}",
                'detalles' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
