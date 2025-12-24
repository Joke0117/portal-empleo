<?php

namespace Modules\PortalEmpleo\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Throwable;

use Modules\PortalEmpleo\Models\Empleo\EmpleoExportacionSpe;
use Modules\PortalEmpleo\Models\Empleo\EmpleoConfiguracionSpe;
use App\Models\User; 

class GenerarExportacionVacantesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $fechaCorte;
    protected $usuarioId; // --- CAMBIO 1: Guardamos el ID, no el objeto

    
    /**
     * CAMBIO 2: Aceptamos el ID (int) en lugar del objeto (User)
     */
    public function __construct($fechaCorte, int $usuarioId)
    {
        $this->fechaCorte = $fechaCorte;
        $this->usuarioId = $usuarioId;
    }

    
    public function handle(): void
    {
        $exportLog = null;
        
        // --- INICIO DE CAMBIO 3 ---
        // Buscamos el objeto User DENTRO del job
        $usuario = User::find($this->usuarioId);

        if (!$usuario) {
             // Si el usuario no se encuentra, no podemos continuar.
             // Creamos un log rápido si es posible, o simplemente fallamos.
             throw new \Exception("Usuario ID {$this->usuarioId} no encontrado al ejecutar el Job.");
        }
        // --- FIN DE CAMBIO 3 ---

        try {
            // 1. OBTENER LA CONFIGURACIÓN ACTIVA DEL SPE
            // *** CORREGIDO: Usando 'codigo_estado' como dijiste ***
            $config = EmpleoConfiguracionSpe::where('codigo_estado', 1)->firstOrFail();
            
            // 2. CONSTRUIR EL NOMBRE DEL ARCHIVO SEGÚN LA NORMATIVA
            $nombreArchivo = $config->codigo_plataforma . $config->codigo_punto_atencion . Carbon::parse($this->fechaCorte)->format('Ymd') . '.txt';
            $rutaDirectorio = 'exportaciones_spe';

            // 3. CREAR REGISTRO DE LOG INICIAL
            $exportLog = EmpleoExportacionSpe::create([
                'tipo_exportacion' => 'VACANTES',
                'fecha_corte' => $this->fechaCorte,
                'nombre_archivo' => $nombreArchivo,
                'ruta_archivo' => $rutaDirectorio,
                'total_registros' => 0,
                'medio' => $config->medio_transmision,
                'log_mensaje' => 'Proceso de exportación iniciado.',
                'codigo_estado' => 1, // 1 = Activo (Iniciado)
                'usuario_sistema' => $usuario->usuario, // Ahora $usuario existe
                'fecha_sistema' => Carbon::now(),
            ]);

            // 4. OBTENER DATOS DESDE LA VISTA DE EXPORTACIÓN
            $vacantesParaExportar = DB::table('vw_export_vacantes')->get();
            
            $contenidoArchivo = "";
            
            // 5. FORMATEAR CONTENIDO DEL ARCHIVO
            foreach ($vacantesParaExportar as $vacante) {
                $lineaArray = (array) $vacante; 
                $linea = implode('|$$|', $lineaArray);
                $contenidoArchivo .= $linea . "\r\n"; 
            }
            
            // 6. CONVERTIR A CODIFICACIÓN ANSI (OBLIGATORIO POR NORMATIVA)
            $contenidoAnsi = mb_convert_encoding($contenidoArchivo, 'Windows-1252', 'UTF-8');

            // 7. GUARDAR ARCHIVO EN EL ALMACENAMIENTO
            Storage::disk('local')->put($rutaDirectorio . '/' . $nombreArchivo, $contenidoAnsi);

            // 8. ACTUALIZAR LOG 
            $exportLog->update([
                'total_registros' => $vacantesParaExportar->count(),
                'log_mensaje' => 'Archivo generado con éxito.',
                'codigo_estado' => 1, // 1 = Activo (Completado)
            ]);

            
            Notification::send($usuario, new ExportacionCompletaNotification($exportLog, true));

        } catch (Throwable $e) {
            
            if ($exportLog) {
                $exportLog->update([
                    'log_mensaje' => 'Error al generar el archivo: ' . $e->getMessage(),
                    'codigo_estado' => 3, // 3 = Error (o el código que uses)
                ]);
            }
            
            
            Notification::send($usuario, new ExportacionCompletaNotification($exportLog, false, $e->getMessage()));
        }
    }
}