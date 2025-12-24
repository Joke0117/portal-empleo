<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empresas;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;

use Modules\PortalEmpleo\Http\Requests\Empresas\PreseleccionarPostulanteRequest;
use Modules\PortalEmpleo\Models\Empleo\EmpleoPostulacion;

class PostulanteController extends Controller
{
    /**
     * Muestra la lista de postulantes para una vacante específica de una empresa.
     */
    public function index(Request $request, $idVacante)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');

            if (!$codigoEmpresa) {
                return response()->json([
                    'message' => 'El código de la empresa es requerido en la URL'
                ], 400);
            }

            // ✅ JOIN completo para obtener toda la información del egresado
            $postulantes = DB::table('tbl_empleo_postulaciones as p')
                ->join('tbl_empleo_vacantes as v', 'p.codigo_vacante', '=', 'v.codigo_vacante')
                ->join('tbl_egresados as e', 'p.codigo_egresado', '=', 'e.codigo_egresado')
                ->leftJoin('tbl_egresados_datos_personales as edp', 'p.codigo_egresado', '=', 'edp.codigo_egresado')
                ->leftJoin('tbl_items_estado_postulacion as ep', 'p.codigo_estado_postulacion', '=', 'ep.codigo')
                ->where('v.codigo_vacante', $idVacante)
                ->where('v.codigo_empresa', $codigoEmpresa)
                ->where('p.codigo_estado', '!=', 0) // Solo postulaciones activas
                ->select(
                    'p.codigo_postulacion',
                    'p.codigo_egresado',
                    'p.fecha_postulacion',
                    'p.codigo_estado',
                    'p.codigo_estado_postulacion',
                    'ep.nombre as estado_nombre',
                    // Datos básicos
                    'e.nombres',
                    'e.apellidos',
                    'e.documento_identidad',
                    // Datos personales
                    'edp.email',
                    'edp.telefono_movil',
                    'edp.perfil_profesional',
                    'edp.aspiracion_salarial',
                    // Datos para el modal
                    'v.titulo as vacante_titulo'
                )
                ->orderBy('p.fecha_postulacion', 'desc')
                ->get();

            return response()->json(['data' => $postulantes], 200);

        } catch (Throwable $e) {
            Log::error("Error en PostulanteController@index: " . $e->getMessage());

            return response()->json([
                'message' => 'Error interno al obtener los postulantes',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualiza el estado de UNA postulación (preseleccionar o rechazar)
     */
    public function actualizarEstado(Request $request, $idPostulacion)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');
            $usuarioSistema = $request->query('usuario_sistema');
            $nuevoEstado = $request->input('codigo_estado_postulacion');

            if (!$codigoEmpresa || !$usuarioSistema || !$nuevoEstado) {
                return response()->json([
                    'message' => 'Faltan parámetros requeridos'
                ], 400);
            }

            // Validar que el estado sea válido (2=Preseleccionado, 6=Rechazado)
            if (!in_array($nuevoEstado, [2, 6])) {
                return response()->json([
                    'message' => 'Estado no válido. Use 2 (Preseleccionar) o 6 (Rechazar)'
                ], 422);
            }

            // Buscar la postulación y verificar que pertenece a la empresa
            $postulacion = EmpleoPostulacion::where('codigo_postulacion', $idPostulacion)
                ->whereHas('vacante', function ($query) use ($codigoEmpresa) {
                    $query->where('codigo_empresa', $codigoEmpresa);
                })
                ->first();

            if (!$postulacion) {
                return response()->json([
                    'message' => 'Postulación no encontrada o no pertenece a tu empresa'
                ], 404);
            }

            // Actualizar estado
            $postulacion->update([
                'codigo_estado_postulacion' => $nuevoEstado,
                'codigo_usuario_gestion' => $usuarioSistema,
                'usuario_sistema' => $usuarioSistema,
                'fecha_sistema' => Carbon::now(),
            ]);

            $mensaje = $nuevoEstado == 2 ? 'Postulante preseleccionado correctamente' : 'Postulante rechazado correctamente';

            return response()->json([
                'message' => $mensaje,
                'data' => $postulacion->fresh()
            ], 200);

        } catch (Throwable $e) {
            Log::error("Error en PostulanteController@actualizarEstado: " . $e->getMessage());

            return response()->json([
                'message' => 'Error interno al actualizar estado',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtiene el perfil completo de un egresado
     */
    public function verPerfil(Request $request, $idEgresado)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');

            if (!$codigoEmpresa) {
                return response()->json([
                    'message' => 'El código de la empresa es requerido'
                ], 400);
            }

            // Obtener datos completos del egresado
            $perfil = DB::table('tbl_egresados as e')
                ->leftJoin('tbl_egresados_datos_personales as edp', 'e.codigo_egresado', '=', 'edp.codigo_egresado')
                ->where('e.codigo_egresado', $idEgresado)
                ->select(
                    'e.codigo_egresado',
                    'e.nombres',
                    'e.apellidos',
                    'e.documento_identidad',
                    'edp.email',
                    'edp.telefono_movil',
                    'edp.telefono_fijo',
                    'edp.perfil_profesional',
                    'edp.aspiracion_salarial'
                )
                ->first();

            if (!$perfil) {
                return response()->json([
                    'message' => 'Egresado no encontrado'
                ], 404);
            }

            // Obtener experiencia laboral
            $experiencias = DB::table('tbl_egresados_experiencia_laboral')
                ->where('codigo_egresado', $idEgresado)
                ->where('codigo_estado', 1)
                ->orderBy('fecha_inicio', 'desc')
                ->get();

            // Obtener educación
            $educacion = DB::table('tbl_egresados_estudios')
                ->where('codigo_egresado', $idEgresado)
                ->where('codigo_estado', 1)
                ->orderBy('fecha_inicio', 'desc')
                ->get();

            return response()->json([
                'data' => [
                    'perfil' => $perfil,
                    'experiencias' => $experiencias,
                    'educacion' => $educacion
                ]
            ], 200);

        } catch (Throwable $e) {
            Log::error("Error en PostulanteController@verPerfil: " . $e->getMessage());

            return response()->json([
                'message' => 'Error interno al obtener el perfil',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}