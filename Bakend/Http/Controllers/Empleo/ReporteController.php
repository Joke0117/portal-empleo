<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empleo;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

use Modules\PortalEmpleo\Http\Requests\Empleo\GenerarReporteRequest;

class ReporteController extends Controller
{
    public function reporteColocacion(GenerarReporteRequest $request)
    {
        try {
            $filtros = $request->validated();

            $query = DB::connection('base')->table(DB::raw('tbl_empleo_postulaciones as p'))
                ->join(DB::raw('tbl_empleo_vacantes as v'), DB::raw('p.codigo_vacante'), '=', DB::raw('v.codigo_vacante'))
                ->join(DB::raw('tbl_egresados as e'), DB::raw('p.codigo_egresado'), '=', DB::raw('e.codigo_egresado'))
                ->join(DB::raw('tbl_empresas as emp'), DB::raw('v.codigo_empresa'), '=', DB::raw('emp.codigo_empresa'))
                ->leftJoin(DB::raw('tbl_items_estado_postulacion as ep'), DB::raw('p.codigo_estado_postulacion'), '=', DB::raw('ep.codigo')) 
                ->select(
                    DB::raw('e.nombres'),
                    DB::raw('e.apellidos'),
                    DB::raw('v.titulo as vacante_titulo'),
                    DB::raw('emp.nombre as empresa_nombre'), 
                    DB::raw('p.fecha_postulacion'),
                    DB::raw('ep.nombre as estado_postulacion')
                );

            if (!empty($filtros['fecha_desde'])) {
                $query->where(DB::raw('p.fecha_postulacion'), '>=', $filtros['fecha_desde']);
            }
            if (!empty($filtros['fecha_hasta'])) {
                $query->where(DB::raw('p.fecha_postulacion'), '<=', $filtros['fecha_hasta'] . ' 23:59:59');
            }
            if (!empty($filtros['empresa'])) {
                $query->where(DB::raw('v.codigo_empresa'), $filtros['empresa']);
            }
            if (!empty($filtros['estado'])) {
                $query->where(DB::raw('p.codigo_estado'), $filtros['estado']);
            }
            if (!empty($filtros['municipio'])) {
                $query->whereIn(DB::raw('v.codigo_vacante'), function($subQuery) use ($filtros) {
                    $subQuery->select(DB::raw('sub_vm.codigo_vacante'))
                             ->from(DB::raw('tbl_empleo_vacantes_municipios as sub_vm'))
                             ->where(DB::raw('sub_vm.codigo_municipio'), $filtros['municipio']); // Assuming PK is 'codigo_municipio'
                });
            }

            $reporte = $query->orderBy(DB::raw('p.fecha_postulacion'), 'desc')->get();

            // Optional: Clean UTF8 if needed
            $cleanUtf8 = function (&$data) use (&$cleanUtf8) {
                 if (is_string($data)) { $data = mb_convert_encoding($data, 'UTF-8', 'UTF-8'); }
                 elseif (is_array($data)) { foreach ($data as &$value) { $cleanUtf8($value); } unset($value); }
                 elseif (is_object($data)) { $vars = get_object_vars($data); foreach ($vars as $key => $value) { $cleanUtf8($data->$key); } }
            };
            $cleanUtf8($reporte);


            return response()->json([
                'data' => $reporte
            ], 200);

        } catch (Throwable $e) {
            Log::error("Error en ReporteController@reporteColocacion: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'Error interno al generar el reporte de colocación',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}