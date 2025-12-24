<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empresas;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;
use Modules\PortalEmpleo\Http\Requests\Empresas\RegistrarEmpresaRequest;

class EmpresaRegistroController extends Controller
{
        public function store(RegistrarEmpresaRequest $request)
        {
            try {
                // 1. Datos validados
                $datosValidados = $request->validated();

                // 2. Guarda/elimina datos que no van directo a tbl_empresas
                $representanteLegal = $datosValidados['representante_legal'] ?? null;
                $codigoTipoDocumento = $datosValidados['codigo_tipo_documento'] ?? null;
                $codigoMunicipio = $datosValidados['codigo_municipio'] ?? null;

                unset($datosValidados['representante_legal']);
                unset($datosValidados['codigo_tipo_documento']);
                unset($datosValidados['codigo_municipio']);

                // 3. Prepara datos para tbl_empresas (campos validados + mapeos)
                $datosParaGuardar = $datosValidados;
                if ($codigoMunicipio !== null) {
                    $datosParaGuardar['codigo_ciudad'] = $codigoMunicipio; // Mapeo
                }

                // --- NUEVO: AÑADIR DEFAULTS PARA CAMPOS NOT NULL ---
                $datosParaGuardar['codigo_barrio'] = $datosValidados['codigo_barrio'] ?? 0; // Usa el del request si viene, sino 0
                $datosParaGuardar['restriccion_mensajeria_web'] = 0; // Default
                $datosParaGuardar['live_meeting'] = '';               // Default
                $datosParaGuardar['skype'] = '';                      // Default
                $datosParaGuardar['codigo_organizacion_juridica'] = 0; // Default
                $datosParaGuardar['codigo_jornada'] = 0;              // Default
                $datosParaGuardar['objeto_social'] = '';               // Default (¡Este causaba el error!)
                $datosParaGuardar['numero_empleados'] = 0;             // Default
                $datosParaGuardar['nivel_empresa'] = '0';              // Default (como string si es VARCHAR) o 0 si es INT
                $datosParaGuardar['inspeccion_ocular'] = 0;            // Default
                $datosParaGuardar['codigo_cobertura'] = 0;             // Default
                $datosParaGuardar['protocolo_bioseguridad'] = 0;       // Default
                $datosParaGuardar['convenio_solo_programas_seleccion'] = 0; // Default
                $datosParaGuardar['latitud'] = 0.0;                   // Default
                $datosParaGuardar['longitud'] = 0.0;                  // Default
                // --- FIN DEFAULTS ---

                // 4. Añade fecha de aceptación (si aplica y la columna existe)
                // $datosParaGuardar['politica_tratamiento_aceptada'] = Carbon::now();

                // 5. Añade datos del sistema/auditoría
                if (!isset($datosParaGuardar['usuario_sistema'])) {
                     $datosParaGuardar['usuario_sistema'] = $request->input('usuario_sistema');
                }
                $datosParaGuardar['fecha_sistema'] = Carbon::now();
                $datosParaGuardar['codigo_estado'] = 1; // 1 = Activo
                // $datosParaGuardar['estado'] = 'PEND_VERIF'; // Añadir si la columna 'estado' existe

                // 6. Define TODAS las columnas REALES que se van a insertar
                $columnasRealesPermitidas = [
                    'nit', 'nombre', 'direccion', 'telefono', 'codigo_ciudad', 'pagina_web',
                    'email', 'codigo_sector_produccion', 'codigo_barrio',
                    'restriccion_mensajeria_web', 'live_meeting', 'skype',
                    'codigo_organizacion_juridica', 'codigo_jornada', 'objeto_social',
                    'numero_empleados', 'nivel_empresa', 'inspeccion_ocular', 'codigo_cobertura',
                    'protocolo_bioseguridad', 'convenio_solo_programas_seleccion',
                    'latitud', 'longitud',
                    // 'politica_tratamiento_aceptada', // Descomentar si existe
                    'usuario_sistema', 'fecha_sistema', 'codigo_estado',
                    // 'estado', // Descomentar si existe
                    // ¡Añade cualquier otra columna real que falte!
                ];
                $datosParaGuardar = array_intersect_key($datosParaGuardar, array_flip($columnasRealesPermitidas));

                // 7. Inserta en la tabla tbl_empresas
                $codigoEmpresaNueva = DB::connection('base')->table('tbl_empresas')
                                        ->insertGetId($datosParaGuardar);

                // (Lógica opcional para tbl_empresa_funcionario)

                // 8. Recupera la empresa creada
                $empresaNueva = DB::connection('base')->table('tbl_empresas')
                                    ->where('codigo_empresa', $codigoEmpresaNueva)
                                    ->first();

                // 9. Devuelve éxito
                return response()->json([
                    'message' => 'Empresa registrada exitosamente. Pendiente de verificación.',
                    'data' => $empresaNueva
                ], 201);

            } catch (Throwable $e) {
                // Manejo de errores
                Log::error("Error en EmpresaRegistroController@store: " . $e->getMessage() . "\n" . $e->getTraceAsString());
                return response()->json([
                    'message' => 'Error interno al registrar la empresa.',
                    'error' => $e->getMessage()
                ], 500);
            }
        }
}