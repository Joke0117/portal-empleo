<?php

namespace Modules\PortalEmpleo\Http\Controllers\Egresados;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Modules\PortalEmpleo\Http\Requests\Egresados\CrearPostulacionRequest;
use Modules\PortalEmpleo\Models\Empleo\EmpleoPostulacion;

class PostulacionController extends Controller
{

    public function index(Request $request)
    {
        try {
            $codigoEgresado = $request->query('codigo_egresado');

            if (!$codigoEgresado) {
                return response()->json(['message' => 'El código del egresado es requerido en la URL'], 400);
            }

            $postulaciones = DB::connection('base')
                ->table(DB::raw('tbl_empleo_postulaciones as p'))
                ->join(DB::raw('tbl_empleo_vacantes as v'), DB::raw('p.codigo_vacante'), '=', DB::raw('v.codigo_vacante'))
                ->join(DB::raw('tbl_empresas as e'), DB::raw('v.codigo_empresa'), '=', DB::raw('e.codigo_empresa'))
                ->leftJoin(DB::raw('tbl_items_estado_postulacion as ep'), DB::raw('p.codigo_estado_postulacion'), '=', DB::raw('ep.codigo'))
                ->where(DB::raw('p.codigo_egresado'), $codigoEgresado)
                ->where(DB::raw('p.codigo_estado'), '!=', 0)
                ->select(
                    DB::raw('p.codigo_postulacion'),
                    DB::raw('p.fecha_postulacion'),
                    DB::raw('p.codigo_estado_postulacion'),
                    DB::raw('v.titulo as vacante_titulo'),
                    DB::raw('e.nombre as empresa_nombre'),
                    DB::raw('ep.nombre as estado_nombre')
                )
                ->orderBy(DB::raw('p.fecha_postulacion'), 'desc')
                ->get();

            return response()->json([
                'data' => $postulaciones
            ], 200);
        } catch (Throwable $e) {
            Log::error("Error en PostulacionController@index: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al obtener las postulaciones', 'error' => $e->getMessage()], 500);
        }
    }


    public function store(Request $request)
    {
        try {
            // 1. Validación mínima (lo que realmente se requiere)
            $request->validate([
                'codigo_vacante' => 'required|integer'
            ]);

            // 2. Datos enviados por AJAX
            $codigoVacante = $request->input('codigo_vacante');
            $codigoEgresado = $request->input('codigo_egresado');
            $usuarioSistema = $request->input('usuario_sistema');

            if (!$codigoEgresado || !$usuarioSistema) {
                return response()->json([
                    'message' => 'Código egresado y usuario sistema son requeridos'
                ], 400);
            }

            // 3. Validar si ya existe una postulación activa (codigo_estado != 0)
            $existe = EmpleoPostulacion::where('codigo_vacante', $codigoVacante)
                ->where('codigo_egresado', $codigoEgresado)
                ->where('codigo_estado', '!=', 0)
                ->first();

            if ($existe) {
                return response()->json([
                    'message' => 'Ya te has postulado a esta vacante'
                ], 409);
            }

            // 4. Crear postulación
            $postulacion = EmpleoPostulacion::create([
                'codigo_vacante' => $codigoVacante,
                'codigo_egresado' => $codigoEgresado,
                'fecha_postulacion' => now(),
                'codigo_usuario_gestion' => null,
                'codigo_estado_postulacion' => 1, // 1 = Aplicada
                'codigo_estado' => 1, // 1 = Activo
                'usuario_sistema' => $usuarioSistema,
                'fecha_sistema' => now(),
            ]);

            return response()->json([
                'message' => 'Postulación registrada con éxito',
                'data' => $postulacion
            ], 201);
        } catch (\Throwable $e) {
            Log::error("Error PostulacionController@store: {$e->getMessage()}");

            return response()->json([
                'message' => 'Error interno al registrar la postulación',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    /**
     * Reactivar postulación retirada o descartada
     * Actualiza codigo_estado a 1 Y codigo_estado_postulacion a 1 (Aplicada de nuevo)
     */
    public function reactivate(Request $request, $idPostulacion)
{
    try {
        $codigoEgresado = $request->query('codigo_egresado');

        // 1. Obtener los datos de la postulación actual (la que está en 7)
        $postulacionOriginal = DB::connection('base')
            ->table('tbl_empleo_postulaciones')
            ->where('codigo_postulacion', $idPostulacion)
            ->first();

        if (!$postulacionOriginal) {
            return response()->json(['message' => 'Postulación no encontrada'], 404);
        }

        // 2. BLINDAJE: Borrar cualquier OTRA postulación activa para la MISMA vacante 
        // que este egresado pueda tener (esto evita el salto de 7 a 8)
        DB::connection('base')
            ->table('tbl_empleo_postulaciones')
            ->where('codigo_egresado', $codigoEgresado)
            ->where('codigo_vacante', $postulacionOriginal->codigo_vacante)
            ->where('codigo_postulacion', '!=', $idPostulacion)
            ->delete();

        // 3. ACTUALIZAR la postulación original
        DB::connection('base')
            ->table('tbl_empleo_postulaciones')
            ->where('codigo_postulacion', $idPostulacion)
            ->update([
                'codigo_estado' => 1,
                'codigo_estado_postulacion' => 1,
                'fecha_postulacion' => now(),
                'fecha_sistema' => now()
            ]);

        return response()->json(['resultado' => 1, 'message' => 'Reactivada'], 200);

    } catch (Throwable $e) {
        return response()->json(['message' => $e->getMessage()], 500);
    }
}

    /**
     * Retirar una postulación (Cambiar estado a 7)
     * DELETE /api/egresado/postulaciones/{id}
     */
    public function destroy(Request $request, $idPostulacion)
    {
        try {
            $codigoEgresado = $request->query('codigo_egresado');
            $usuarioSistema = $request->query('usuario_sistema');

            if (!$codigoEgresado || !$usuarioSistema) {
                return response()->json([
                    'message' => 'Código egresado y usuario sistema son requeridos'
                ], 400);
            }

            // Buscar la postulación activa del egresado
            $postulacion = EmpleoPostulacion::where('codigo_postulacion', $idPostulacion)
                ->where('codigo_egresado', $codigoEgresado)
                ->where('codigo_estado', 1) // Solo si está activa
                ->first();

            if (!$postulacion) {
                return response()->json([
                    'message' => 'Postulación no encontrada o ya se encuentra retirada'
                ], 404);
            }

            // Cambiamos el estado a 7 (Retirada por el candidato)
            // Mantener codigo_estado en 1 para que siga siendo visible en el historial
            $postulacion->update([
                'codigo_estado_postulacion' => 7,
                'usuario_sistema' => $usuarioSistema,
                'fecha_sistema' => now(),
            ]);

            return response()->json([
                'message' => 'Postulación retirada correctamente'
            ], 200);

        } catch (\Throwable $e) {
            Log::error("Error en PostulacionController@destroy: " . $e->getMessage());
            return response()->json([
                'message' => 'Error interno al retirar la postulación',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}