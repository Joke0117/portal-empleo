<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empleo;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Carbon\Carbon;
use Throwable;

use Modules\PortalEmpleo\Http\Requests\Empleo\CrearRemisionRequest;
use Modules\PortalEmpleo\Models\Empleo\EmpleoRemision;
use Modules\PortalEmpleo\Models\Empleo\EmpleoRemisionDetalle;
use Modules\PortalEmpleo\Models\Empleo\EmpleoPostulacion;
use Modules\PortalEmpleo\Models\Empleo\EmpleoVacante;

class RemisionController extends Controller
{

    public function store(CrearRemisionRequest $request)
    {
        try {
            $validatedData = $request->validated();
            $remision = null;

            $usuarioSistema = $request->input('usuario_sistema');
            if (!$usuarioSistema) {
                return response()->json(['message' => 'El usuario del sistema es requerido en el cuerpo de la petición'], 400);
            }

            DB::connection('base')->transaction(function () use ($validatedData, $usuarioSistema, &$remision) {

                $vacante = EmpleoVacante::findOrFail($validatedData['codigo_vacante']);

                $remision = EmpleoRemision::create([
                    'codigo_vacante' => $vacante->codigo_vacante,
                    'codigo_empresa' => $vacante->codigo_empresa,
                    'fecha_envio' => Carbon::now(),
                    'codigo_usuario_envio' => $usuarioSistema,
                    'observaciones' => $validatedData['observaciones'] ?? null,
                    'codigo_estado' => 1,
                    'usuario_sistema' => $usuarioSistema,
                    'fecha_sistema' => Carbon::now(),
                ]);

                foreach ($validatedData['postulaciones'] as $codigoPostulacion) {
                    EmpleoRemisionDetalle::create([
                        'codigo_remision' => $remision->codigo_remision,
                        'codigo_postulacion' => $codigoPostulacion,
                        'codigo_estado' => 1,
                        'usuario_sistema' => $usuarioSistema,
                        'fecha_sistema' => Carbon::now(),
                    ]);
                }

                EmpleoPostulacion::whereIn('codigo_postulacion', $validatedData['postulaciones'])
                    ->update([
                        'codigo_estado' => 1, 
                        'codigo_usuario_gestion' => $usuarioSistema, 
                        'usuario_sistema' => $usuarioSistema,
                        'fecha_sistema' => Carbon::now(),
                    ]);
            });

            return response()->json([
                'message' => 'Remisión creada y postulantes actualizados con éxito.',
                'data' => $remision
            ], 201);

        } catch (ModelNotFoundException $e) {
             Log::warning("Intento de crear remisión para vacante no encontrada: ID {$validatedData['codigo_vacante']}");
             return response()->json(['message' => 'La vacante especificada no fue encontrada.'], 404);
        } catch (Throwable $e) {
            Log::error("Error en RemisionController@store: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'Error interno al crear la remisión',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}