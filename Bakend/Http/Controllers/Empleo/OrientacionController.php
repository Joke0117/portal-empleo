<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empleo;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;

use Modules\PortalEmpleo\Http\Requests\Empleo\CrearOrientacionRequest;
use Modules\PortalEmpleo\Models\Empleo\EmpleoOrientacion;
use Modules\PortalEmpleo\Models\Empleo\EmpleoOrientacionTipo;

class OrientacionController extends Controller
{
    public function store(CrearOrientacionRequest $request)
    {
        try {
            $validatedData = $request->validated();

            $usuarioSistema = $request->input('usuario_sistema');
            if (!$usuarioSistema) {
                return response()->json([
                    'message' => 'El usuario del sistema es requerido en el cuerpo de la petición'
                ], 400);
            }

            $orientacion = EmpleoOrientacion::create(array_merge($validatedData, [
                'codigo_asesor'   => $usuarioSistema,
                'usuario_sistema' => $usuarioSistema,
                'fecha_sistema'   => Carbon::now(),
                'codigo_estado'   => 1,
            ]));

            return response()->json([
                'message' => 'Orientación registrada con éxito.',
                'data' => $orientacion
            ], 201);
        } catch (Throwable $e) {
            Log::error("Error en OrientacionController@store: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'Error interno al registrar la orientación.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener los tipos de orientación
     */
    public function tipos()
    {
        try {
            $tipos = EmpleoOrientacionTipo::all();

            return response()->json([
                'message' => 'Tipos de orientación obtenidos con éxito.',
                'data' => $tipos
            ], 200);
        } catch (Throwable $e) {
            Log::error("Error en OrientacionController@tipos: " . $e->getMessage());
            return response()->json([
                'message' => 'Error interno al obtener los tipos de orientación.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
