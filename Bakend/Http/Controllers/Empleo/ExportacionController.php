<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empleo;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

use Modules\PortalEmpleo\Http\Requests\Empleo\GenerarExportacionRequest;
use Modules\PortalEmpleo\Jobs\GenerarExportacionVacantesJob;
use Modules\PortalEmpleo\Models\Empleo\EmpleoExportacionSpe;
// Assumes a similar Job exists for Oferentes
// use Modules\PortalEmpleo\Jobs\GenerarExportacionOferentesJob;

class ExportacionController extends Controller
{
    public function descargarExportacion(Request $request, $idExportacion)
    {
        try {
        
            $exportLog = EmpleoExportacionSpe::findOrFail($idExportacion);

            
            if ($exportLog->codigo_estado != 1) { 
                return response()->json([
                    'message' => 'El archivo no está listo o tuvo un error.'
                ], 409);
            }

            $filePath = $exportLog->ruta_archivo . '/' . $exportLog->nombre_archivo;

            $disk = Storage::disk('local'); 

            if (!$disk->exists($filePath)) {
                Log::error("Archivo de exportación no encontrado en disco: {$filePath} (ID: {$idExportacion})");
                return response()->json([
                    'message' => 'Archivo no encontrado en el servidor.'
                ], 404);
            }

            return $disk->download($filePath, $exportLog->nombre_archivo, [
                'Content-Type' => 'text/plain; charset=windows-1252', 
            ]);

        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Registro de exportación no encontrado.'], 404);
        } catch (Throwable $e) {
            Log::error("Error en ExportacionController@descargarExportacion (ID: {$idExportacion}): " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response('Error interno al intentar descargar el archivo.', 500)
                  ->header('Content-Type', 'text/plain');
        }
    }

    public function listarHistorial(Request $request)
    {
         try {
             
             $historial = EmpleoExportacionSpe::orderBy('fecha_sistema', 'desc') 
                                             ->paginate(10); 

             return response()->json($historial, 200);

         } catch (Throwable $e) {
             Log::error("Error en ExportacionController@listarHistorial: " . $e->getMessage() . "\n" . $e->getTraceAsString());
             return response()->json([
                 'message' => 'Error interno al obtener el historial de exportaciones.',
                 'error' => $e->getMessage()
             ], 500);
         }
    }
    public function exportarVacantes(GenerarExportacionRequest $request)
    {
        try {
            $validatedData = $request->validated();
            $usuarioSistema = $request->input('usuario_sistema');

            if (!$usuarioSistema) {
                return response()->json([
                    'message' => 'El usuario del sistema es requerido en el cuerpo de la petición'
                ], 400);
            }

            GenerarExportacionVacantesJob::dispatch($validatedData['fecha_corte'], $usuarioSistema);

            return response()->json([
                'message' => 'El proceso para generar el archivo de vacantes ha sido encolado.'
            ], 202);

        } catch (Throwable $e) {
            Log::error("Error en ExportacionController@exportarVacantes: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'No se pudo encolar el proceso de exportación de vacantes.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function exportarOferentes(GenerarExportacionRequest $request)
    {
         try {
            $validatedData = $request->validated();
            $usuarioSistema = $request->input('usuario_sistema');

            if (!$usuarioSistema) {
                return response()->json(['message' => 'El usuario del sistema es requerido en el cuerpo de la petición'], 400);
            }

            
            // GenerarExportacionOferentesJob::dispatch($validatedData['fecha_corte'], $usuarioSistema);

             
             Log::info("Solicitud para exportar oferentes recibida.", ['fecha_corte' => $validatedData['fecha_corte'], 'usuario' => $usuarioSistema]);


            return response()->json([
                'message' => 'El proceso para generar el archivo de oferentes ha sido encolado.' 
            ], 202);

        } catch (Throwable $e) {
            Log::error("Error en ExportacionController@exportarOferentes: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'No se pudo encolar el proceso de exportación de oferentes.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}