<?php

namespace Modules\PortalEmpleo\Http\Controllers\Egresados;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Modules\PortalEmpleo\Http\Requests\Egresados\BusquedaVacanteRequest;
use Modules\PortalEmpleo\Models\Empleo\EmpleoVacante;

class BusquedaVacanteController extends Controller
{
    public function index(BusquedaVacanteRequest $request)
    {
        try {
            $filtros = $request->validated();
            
            // ✅ OBTENER CÓDIGO DEL EGRESADO (debe venir en la petición)
            $codigoEgresado = $request->input('codigo_egresado');

            $query = EmpleoVacante::query()
                ->from('tbl_empleo_vacantes as v');

            $query->join(
                DB::connection('base')->raw('tbl_empresas as e'),
                DB::raw('v.codigo_empresa'),
                '=',
                DB::raw('e.codigo_empresa')
            );

            $query->join(
                DB::raw('tbl_empleo_vacantes_municipios as vm'),
                DB::raw('v.codigo_vacante'),
                '=',
                DB::raw('vm.codigo_vacante')
            );

            $query->leftJoin(
                DB::connection('base')->raw('tbl_items_municipios as m'),
                DB::raw('vm.codigo_municipio'),
                '=',
                DB::raw('m.codigo_municipio')
            );

            // ✅ LEFT JOIN con postulaciones para saber si el egresado ya se postuló
            if ($codigoEgresado) {
                $query->leftJoin(
                    DB::raw('tbl_empleo_postulaciones as p'),
                    function($join) use ($codigoEgresado) {
                        $join->on(DB::raw('v.codigo_vacante'), '=', DB::raw('p.codigo_vacante'))
                             ->where(DB::raw('p.codigo_egresado'), '=', $codigoEgresado);
                    }
                );
                
                // ✅ LEFT JOIN para obtener el nombre del estado de postulación
                $query->leftJoin(
                    DB::raw('tbl_items_estado_postulacion as ep'),
                    DB::raw('p.codigo_estado_postulacion'),
                    '=',
                    DB::raw('ep.codigo')
                );
            }

            // ✅ FILTRO CRÍTICO: Solo vacantes ACEPTADAS (estado = 2)
            $estadoFiltro = $filtros['codigo_estado'] ?? 2;
            $query->where(DB::raw('v.codigo_estado'), $estadoFiltro);

            // Filtro por palabra clave
            if (!empty($filtros['palabra_clave'])) {
                $palabra = $filtros['palabra_clave'];
                $query->where(function ($q) use ($palabra) {
                    $q->where(DB::raw('v.titulo'), 'like', "%{$palabra}%")
                        ->orWhere(DB::raw('v.descripcion'), 'like', "%{$palabra}%")
                        ->orWhere(DB::raw('v.cargo'), 'like', "%{$palabra}%");
                });
            }

            // Filtro por sector económico
            if (!empty($filtros['sector'])) {
                $query->where(DB::raw('v.codigo_sector_economico'), $filtros['sector']);
            }

            // Filtro por nivel de estudio
            if (!empty($filtros['nivel_estudio'])) {
                $query->where(DB::raw('v.codigo_nivel_estudio'), $filtros['nivel_estudio']);
            }

            // Filtro por municipio
            if (!empty($filtros['municipio'])) {
                $query->where(DB::raw('vm.codigo_municipio'), $filtros['municipio']);
            }

            // Filtro por tipo de contrato
            if (!empty($filtros['tipo_contrato'])) {
                $query->where(DB::raw('v.codigo_tipo_contrato'), $filtros['tipo_contrato']);
            }

            // Filtro por teletrabajo
            if (isset($filtros['teletrabajo']) && $filtros['teletrabajo'] !== '') {
                $query->where(DB::raw('v.teletrabajo'), $filtros['teletrabajo']);
            }

            // Filtro por discapacidad
            if (isset($filtros['discapacidad']) && $filtros['discapacidad'] !== '') {
                $query->where(DB::raw('v.discapacidad'), $filtros['discapacidad']);
            }

            // Filtro por salario mínimo
            if (!empty($filtros['salario_min'])) {
                $query->where(DB::raw('v.salario_min'), '>=', $filtros['salario_min']);
            }

            // Filtro por salario máximo
            if (!empty($filtros['salario_max'])) {
                $query->where(DB::raw('v.salario_max'), '<=', $filtros['salario_max']);
            }

            // Filtro por fecha de publicación desde
            if (!empty($filtros['publicacion_desde'])) {
                $query->where(DB::raw('v.fecha_publicacion'), '>=', $filtros['publicacion_desde']);
            }

            // Filtro por fecha de publicación hasta
            if (!empty($filtros['publicacion_hasta'])) {
                $query->where(DB::raw('v.fecha_publicacion'), '<=', $filtros['publicacion_hasta']);
            }

            // ✅ Seleccionar campos incluyendo estado de postulación
            $selectFields = [
                DB::raw('v.codigo_vacante'),
                DB::raw('v.titulo'),
                DB::raw('v.cargo'),
                DB::raw('v.salario_min'),
                DB::raw('v.salario_max'),
                DB::raw('v.salario_texto'),
                DB::raw('v.fecha_cierre as vence'),
                DB::raw('v.codigo_estado'),
                DB::raw('e.nombre as nombre_empresa'),
                DB::raw('GROUP_CONCAT(DISTINCT m.nombre SEPARATOR ", ") as ubicacion')
            ];

            // ✅ Agregar campos de postulación si hay egresado
            if ($codigoEgresado) {
                $selectFields[] = DB::raw('p.codigo_postulacion');
                $selectFields[] = DB::raw('p.codigo_estado_postulacion as estado_postulacion');
                $selectFields[] = DB::raw('ep.nombre as nombre_estado_postulacion');
            }

            $vacantes = $query->select($selectFields)
                ->groupBy(
                    DB::raw('v.codigo_vacante'),
                    DB::raw('v.titulo'),
                    DB::raw('v.cargo'),
                    DB::raw('v.salario_min'),
                    DB::raw('v.salario_max'),
                    DB::raw('v.salario_texto'),
                    DB::raw('v.fecha_cierre'),
                    DB::raw('v.codigo_estado'),
                    DB::raw('e.nombre'),
                    // ✅ Agregar campos de postulación al GROUP BY
                    $codigoEgresado ? DB::raw('p.codigo_postulacion') : DB::raw('1'),
                    $codigoEgresado ? DB::raw('p.codigo_estado_postulacion') : DB::raw('1'),
                    $codigoEgresado ? DB::raw('ep.nombre') : DB::raw('1')
                )
                ->orderBy(DB::raw('v.fecha_publicacion'), 'desc')
                ->paginate(15);

            return response()->json($vacantes, 200);
        } catch (Throwable $e) {
            Log::error("Error en BusquedaVacanteController@index: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'Error interno al buscar vacantes',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}