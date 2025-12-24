<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empleo;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Carbon\Carbon;
use Throwable;


use Modules\PortalEmpleo\Http\Requests\Empleo\ActualizarEstadoVacanteRequest;
use Modules\PortalEmpleo\Models\Empleo\EmpleoVacante;
use Modules\PortalEmpleo\Models\Empleo\EmpleoAuditoria;

class ModeracionController extends Controller
{
    /**
     * Lista las vacantes para moderación con filtros y paginación.
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function listarVacantes(Request $request)
    {
        try {
            // Parámetros de Paginación y Filtro
            $page = $request->input('page', 1);
            $perPage = $request->input('per_page', 10);

            // ✅ CORRECCIÓN: Aceptar ambos nombres de parámetro
            $filtroEstado = $request->input('filtro_estado') ?? $request->input('filtroEstado');
            $filtroEmpresa = $request->input('filtro_empresa') ?? $request->input('filtroEmpresa');

            $query = DB::connection('base')
                ->table('tbl_empleo_vacantes as v')
                ->leftJoin('tbl_empresas as e', 'v.codigo_empresa', '=', 'e.codigo_empresa')
                ->select(
                    'v.codigo_vacante',
                    'v.titulo',
                    'v.cargo',
                    'v.descripcion',
                    'v.tipo_salario',
                    'v.salario_min',
                    'v.salario_max',
                    'v.salario_texto',
                    'v.fecha_publicacion',
                    'v.fecha_sistema',
                    'v.codigo_estado',
                    'e.nombre as nombre_empresa',
                    'e.nit'
                )
                ->orderBy('v.fecha_sistema', 'desc');

            // Filtro por estado
            if ($filtroEstado !== null && $filtroEstado !== '') {
                $query->where('v.codigo_estado', $filtroEstado);
            }

            // Filtro por empresa
            if ($filtroEmpresa && trim($filtroEmpresa) !== '') {
                $busqueda = '%' . trim($filtroEmpresa) . '%';
                $query->where(function ($q) use ($busqueda) {
                    $q->where('e.nombre', 'LIKE', $busqueda)
                        ->orWhere('e.nit', 'LIKE', $busqueda);
                });
            }

            // Paginación
            $total = $query->count();
            $vacantes = $query
                ->skip(($page - 1) * $perPage)
                ->take($perPage)
                ->get();

            $meta = [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($total / $perPage),
            ];

            return response()->json([
                'data' => $vacantes,
                'meta' => $meta
            ], 200);
        } catch (Throwable $e) {
            // ⚠️ DEBUG FORZADO: Esto mostrará el error en el campo 'debug' del intermediario PHP
            // Lo mantendremos aquí hasta que la carga funcione correctamente
            echo "ERROR_FATAL_API: " . $e->getMessage() . " | LINEA: " . $e->getLine() . " | ARCHIVO: " . $e->getFile();
            exit;
        }
    }

    /**
     * Actualiza el estado de una vacante.
     * @param ActualizarEstadoVacanteRequest $request 
     * @param int $idVacante 
     * @return \Illuminate\Http\JsonResponse
     */
    public function actualizarEstado(ActualizarEstadoVacanteRequest $request, $idVacante)
    {
        try {
            $usuarioSistema = $request->query('usuario_sistema');
            if (!$usuarioSistema) {
                return response()->json(['message' => 'El usuario del sistema es requerido en la URL'], 400);
            }

            // Obtener datos validados
            $validatedData = $request->validated();
            $codigoEstado = $validatedData['codigo_estado'];

            $vacanteActualizada = null;
            DB::connection('base')->transaction(function () use ($validatedData, $codigoEstado, $usuarioSistema, $idVacante, &$vacanteActualizada) {
                // Buscar la vacante
                $vacante = EmpleoVacante::where('codigo_vacante', $idVacante)->firstOrFail();

                // Verificar que no esté en el mismo estado
                if ($vacante->codigo_estado == $codigoEstado) {
                    throw new \Exception("La vacante ya se encuentra en ese estado.");
                }

                $datosAntes = $vacante->toJson();

                // Actualizar el estado
                $vacante->codigo_estado = $codigoEstado;
                $vacante->usuario_sistema = $usuarioSistema;
                $vacante->fecha_sistema = Carbon::now();

                // Campos opcionales
                if (isset($validatedData['confidencialidad'])) {
                    $vacante->confidencialidad = $validatedData['confidencialidad'];
                }
                if (isset($validatedData['excepcion_publicacion'])) {
                    $vacante->excepcion_publicacion = $validatedData['excepcion_publicacion'];
                }

                $vacante->save();

                // Registrar auditoría
                EmpleoAuditoria::create([
                    'codigo_vacante' => $vacante->codigo_vacante,
                    'tabla' => 'tbl_empleo_vacantes',
                    'codigo_valor' => (string) $vacante->codigo_vacante,
                    'datos_antes' => $datosAntes,
                    'datos_despues' => $vacante->toJson(),
                    'codigo_usuario' => (int) $usuarioSistema,
                    'fecha' => Carbon::now(),
                    'codigo_estado' => (int) $codigoEstado,
                    'usuario_sistema' => (int) $usuarioSistema,
                    'fecha_sistema' => Carbon::now(),
                ]);

                $vacanteActualizada = $vacante;
            });

            if ($vacanteActualizada) {
                return response()->json([
                    'message' => 'El estado de la vacante ha sido actualizado con éxito.',
                    'data' => $vacanteActualizada->fresh()
                ], 200);
            } else {
                throw new \Exception("La transacción finalizó sin errores pero no se obtuvo la vacante actualizada.");
            }
        } catch (ModelNotFoundException $e) {
            Log::warning("Intento de moderar vacante no encontrada: ID {$idVacante}");
            return response()->json(['message' => 'Vacante no encontrada.'], 404);
        } catch (\Exception $e) {
            Log::error("Error en ModeracionController@actualizarEstado para Vacante ID {$idVacante}: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'Error al actualizar el estado',
                'error' => $e->getMessage()
            ], 500);
        } catch (Throwable $e) {
            Log::error("Error crítico en ModeracionController@actualizarEstado para Vacante ID {$idVacante}: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'Error interno del servidor',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno'
            ], 500);
        }
    }
}
