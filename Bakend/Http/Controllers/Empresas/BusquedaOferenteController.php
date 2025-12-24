<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empresas;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\PortalEmpleo\Http\Requests\Empresas\BusquedaOferenteRequest;
use Throwable;

class BusquedaOferenteController extends Controller
{
    /**
     * Muestra una lista paginada de oferentes (egresados) según los filtros de búsqueda.
     */
    public function index(BusquedaOferenteRequest $request)
    {
        try {
            $filtros = $request->validated();

            // Construye la consulta base usando Query Builder y DB::raw para nombres exactos
            $query = DB::table(DB::raw('tbl_egresados_datos_personales as p'))
                ->join(DB::raw('tbl_egresados as e'), DB::raw('p.codigo_egresado'), '=', DB::raw('e.codigo_egresado'))
                ->leftJoin(DB::raw('tbl_egresados_aspiracion_salarial as asp'), DB::raw('p.codigo_aspiracion_salarial'), '=', DB::raw('asp.codigo'))
                ->select(
                    DB::raw('e.codigo_egresado'), DB::raw('e.nombres'), DB::raw('e.apellidos'),
                    DB::raw('p.perfil_profesional'), DB::raw('p.email'), DB::raw('p.telefono_movil'),
                    DB::raw('asp.descripcion as aspiracion_salarial_desc'),
                    DB::raw('p.aspiracion_salarial as aspiracion_salarial_valor')
                    // Añade más campos si los necesitas mostrar
                );

            // Aplica filtro por palabra clave
            if (!empty($filtros['palabra_clave'])) {
                $palabra = $filtros['palabra_clave'];
                $query->where(function ($q) use ($palabra) {
                    // Usar whereRaw para asegurar compatibilidad y evitar prefijos
                    $q->whereRaw('p.perfil_profesional LIKE ?', ["%{$palabra}%"])
                      ->orWhereRaw('e.nombres LIKE ?', ["%{$palabra}%"])
                      ->orWhereRaw('e.apellidos LIKE ?', ["%{$palabra}%"]);
                });
            }

            // Aplica filtro por nivel de estudio
            if (!empty($filtros['nivel_estudio'])) {
                 $query->whereExists(function($subQuery) use ($filtros) {
                     $subQuery->select(DB::raw(1))
                              ->from(DB::raw('tbl_egresados_formacion as sub_f'))
                              ->whereColumn(DB::raw('sub_f.codigo_egresado'), '=', DB::raw('p.codigo_egresado'))
                              // --- ¡CORRECCIÓN AQUÍ! ---
                              ->where(DB::raw('sub_f.codigo_nivel_estudio'), $filtros['nivel_estudio']); // Usar el nombre correcto de columna 'id_nivel_educativo'
                              // --- FIN CORRECCIÓN ---
                 });
            }

            // Aplica filtro por profesión
            if (!empty($filtros['profesion'])) {
                 $profesion = $filtros['profesion'];
                 $query->whereExists(function($subQuery) use ($profesion) {
                     $subQuery->select(DB::raw(1))
                              ->from(DB::raw('tbl_egresados_formacion as sub_f'))
                              ->whereColumn(DB::raw('sub_f.codigo_egresado'), '=', DB::raw('p.codigo_egresado'))
                              // Usar whereRaw para el LIKE
                              ->whereRaw('sub_f.profesion LIKE ?', ["%{$profesion}%"]);
                 });
            }

            // Aplica filtro por experiencia mínima en meses
            if (!empty($filtros['experiencia_min'])) {
                  $query->whereExists(function($subQuery) use ($filtros) {
                      $subQuery->select(DB::raw(1))
                               ->from(DB::raw('tbl_egresados_experiencia as sub_exp'))
                               ->whereColumn(DB::raw('sub_exp.codigo_egresado'), '=', DB::raw('p.codigo_egresado'))
                               ->groupBy(DB::raw('sub_exp.codigo_egresado')) // Agrupar por egresado dentro de la subconsulta
                               ->havingRaw('SUM(sub_exp.total_meses) >= ?', [$filtros['experiencia_min']]); // Usar havingRaw
                  });
            }

            // Aplica filtro por municipio de residencia
            if (!empty($filtros['municipio'])) {
                // Usar whereRaw para asegurar nombre exacto de columna
                $query->whereRaw('p.codigo_municipio_residencia = ?', [$filtros['municipio']]);
            }

            
            if (!empty($filtros['aspiracion_max'])) {
                // Cuando se arregle la BD (columna p.aspiracion_salarial), esta línea debería funcionar:
                $query->whereRaw('p.aspiracion_salarial <= ?', [$filtros['aspiracion_max']]);
            }
        
            
            // FILTRO TELETRABAJO COMENTADO (HASTA AÑADIR COLUMNA EN BD)
            /*
            if (isset($filtros['teletrabajo']) && $filtros['teletrabajo'] == true) {
                 // Cuando se añada la columna (ej. p.acepta_teletrabajo), esta línea funcionará:
                 $query->whereRaw('p.acepta_teletrabajo = ?', [1]); 
            }
            */

            // Ejecuta la consulta paginada
            $oferentes = $query->paginate(15); // O el número de items por página que prefieras

            return response()->json($oferentes, 200); // 200 OK

        } catch (Throwable $e) {
            Log::error("Error en BusquedaOferenteController@index: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'Error interno al realizar la búsqueda',
                'error' => $e->getMessage() // Quitar en producción
            ], 500);
        }
    }
}