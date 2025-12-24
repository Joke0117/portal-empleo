<?php

namespace Modules\PortalEmpleo\Http\Controllers\Egresados;

use Modules\PortalEmpleo\Models\Egresados\Egresado;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Barryvdh\DomPDF\Facade\Pdf;
use Throwable;
use Modules\PortalEmpleo\Http\Requests\Egresados\ActualizarDatosPersonalesRequest;
use Modules\PortalEmpleo\Http\Requests\Egresados\GuardarFormacionRequest;
use Modules\PortalEmpleo\Http\Requests\Egresados\GuardarExperienciaRequest;
use Modules\PortalEmpleo\Models\Egresados\EgresadoDatoPersonal;
use Modules\PortalEmpleo\Models\Egresados\EgresadoFormacion;
use Modules\PortalEmpleo\Models\Egresados\EgresadoExperiencia;


class HojaVidaController extends Controller
{
    /**
     * Obtiene catálogos para poblar selects/dropdowns en el frontend
     * Maneja múltiples tipos de catálogos con soporte para encoding UTF-8
     * y filtros dependientes (país → departamento → municipio)
     */
    public function obtenerCatalogoParaSelects(Request $request, $nombreCatalogo)
    {
        try {
            $query = null;
            $columnaPKReal = 'codigo';
            $columnaTextoReal = 'nombre';
            $aliasTabla = 'c';
            $isLatin1Collation = false; // Por defecto asumimos UTF-8

            // Determinar query según catálogo solicitado
            switch (strtolower($nombreCatalogo)) {
                case 'paises':
                    $query = DB::connection('base')->table('tbl_items_paises AS ' . $aliasTabla);
                    $columnaPKReal = 'codigo_pais';
                    $columnaTextoReal = 'pais';
                    $isLatin1Collation = true; // Esta tabla suele venir en Latin1
                    break;
                case 'departamentos':
                    $query = DB::connection('base')->table('tbl_items_departamentos AS ' . $aliasTabla);
                    $columnaPKReal = 'codigo_departamento';
                    $columnaTextoReal = 'nombre';
                    if ($request->has('codigo_pais')) {
                        $query->where(DB::raw($aliasTabla . '.codigo_pais'), $request->query('codigo_pais'));
                    }
                    $isLatin1Collation = true;
                    break;
                case 'municipios':
                    $query = DB::connection('base')->table('tbl_items_municipios AS ' . $aliasTabla);
                    $columnaPKReal = 'codigo_municipio';
                    $columnaTextoReal = 'nombre';
                    if ($request->has('codigo_departamento')) {
                        $query->where(DB::raw($aliasTabla . '.codigo_departamento'), $request->query('codigo_departamento'));
                    }
                    $isLatin1Collation = true;
                    break;
                case 'genero':
                    $query = DB::connection('base')->table('tbl_items_genero AS ' . $aliasTabla);
                    $columnaPKReal = 'codigo';
                    $columnaTextoReal = 'nombre';
                    break;
                case 'nivel_estudio':
                    $query = DB::connection('base')->table('tbl_items_nivel_estudio AS ' . $aliasTabla);
                    break;
                case 'aspiracion_salarial':
                    $query = DB::connection('base')->table('tbl_egresados_aspiracion_salarial AS ' . $aliasTabla);
                    $columnaTextoReal = 'descripcion';
                    break;
                case 'tipo_documento':
                    $query = DB::connection('base')->table('tbl_items_tipo_documento AS ' . $aliasTabla);
                    break;
                case 'tipo_contrato':
                    $query = DB::connection('base')->table('tbl_items_tipo_contrato AS ' . $aliasTabla);
                    break;
                case 'sector_economico':
                    $query = DB::connection('base')->table('tbl_items_sector_economico AS ' . $aliasTabla);
                    break;
                default:
                    return response()->json(['message' => "Catálogo '{$nombreCatalogo}' no reconocido."], 404);
            }

            // Selección segura con manejo de encoding
            if ($isLatin1Collation) {
                // Para tablas Latin1: usar CAST para evitar corrupción de caracteres
                $query->select(
                    DB::raw("{$aliasTabla}.{$columnaPKReal} as codigo"),
                    DB::raw("CAST({$aliasTabla}.{$columnaTextoReal} AS BINARY) as nombre_binario")
                );
            } else {
                // Para tablas UTF-8: selección normal
                $query->select(
                    DB::raw("{$aliasTabla}.{$columnaPKReal} as codigo"),
                    DB::raw("{$aliasTabla}.{$columnaTextoReal} as nombre")
                );
            }

            $resultados_raw = $query->limit(500)->get();

            $resultados = [];
            foreach ($resultados_raw as $row) {
                $valorOriginal = $isLatin1Collation ? ($row->nombre_binario ?? '') : ($row->nombre ?? '');
                $nombre_final = $valorOriginal;

                // Detectar encoding y forzar UTF-8
                if ($valorOriginal !== '') {
                    $encodingDetectado = mb_detect_encoding($valorOriginal, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
                    if ($encodingDetectado && $encodingDetectado !== 'UTF-8') {
                        $nombre_final = mb_convert_encoding($valorOriginal, 'UTF-8', $encodingDetectado);
                    } else {
                        $nombre_final = mb_convert_encoding($valorOriginal, 'UTF-8', 'UTF-8');
                    }
                }

                $resultados[] = (object) [
                    'codigo' => $row->codigo,
                    'nombre' => $nombre_final ?: '(Error de conversión)'
                ];
            }

            // Ordenar alfabéticamente en UTF-8
            usort($resultados, function ($a, $b) {
                return strcmp($a->nombre, $b->nombre);
            });

            return response()->json(['data' => $resultados], 200, ['Content-Type' => 'application/json; charset=utf-8']);
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@obtenerCatalogoParaSelects ({$nombreCatalogo}): " . $e->getMessage());
            return response()->json([
                'message' => "Error interno al obtener el catálogo '{$nombreCatalogo}'",
                'error_debug' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lista los niveles de estudio para el formulario de formación académica
     * Proporciona una lista ordenada de niveles educativos disponibles
     * Incluye conversión UTF-8 para garantizar compatibilidad de caracteres
     */
    public function listarNivelesEstudio(Request $request)
    {
        try {
            $niveles = DB::connection('base')->table('tbl_items_nivel_estudio')
                ->select('codigo', 'nombre')
                ->orderBy('codigo')
                ->get();

            // Reconvertir nombres a UTF-8 para evitar errores de codificación
            $nivelesUTF8 = $niveles->map(function ($n) {
                return [
                    'codigo' => $n->codigo,
                    'nombre' => utf8_encode($n->nombre)
                ];
            });
            return response()->json([
                'success' => true,
                'data' => $nivelesUTF8
            ], 200, ['Content-Type' => 'application/json; charset=utf-8']);
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@listarNivelesEstudio: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener niveles educativos.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verifica si un estudiante es egresado válido
     * Valida que el código de origen corresponda a un egresado registrado
     * en el sistema antes de permitir el acceso al portal
     */
    public function verificarEgresadoPorCodigoOrigen(Request $request)
    {
        try {
            $codigoOrigen = $request->query('codigo_origen');

            if (!$codigoOrigen) {
                $codigoOrigen = 112962; // VALOR HARDCODED PARA PRUEBAS
                return response()->json(['message' => 'El código de origen es requerido'], 400);
            }

            if (!$codigoOrigen) {
                return response()->json([
                    'message' => 'El código de origen del estudiante es requerido'
                ], 400);
            }

            // Consulta para verificar egresado
            $egresadoInfo = DB::connection('base')
                ->table(DB::raw('tbl_estudiantes as est'))
                ->join(DB::raw('tbl_egresados as egr'), DB::raw('est.codigo_estudiante'), '=', DB::raw('egr.codigo_estudiante'))
                ->where(DB::raw('est.codigo_estudiante'), $codigoOrigen)
                ->select(
                    DB::raw('egr.codigo_egresado'),
                    DB::raw('egr.nombres'),
                    DB::raw('egr.apellidos'),
                    DB::raw('egr.documento_identidad'),
                    DB::raw('est.codigo_estudiante as codigo_origen_confirmado')
                )
                ->first();

            if (!$egresadoInfo) {
                // Log de seguridad: Intento de acceso no autorizado
                Log::warning("Intento de acceso de estudiante (codigo_origen: {$codigoOrigen}) que no es egresado.");
                return response()->json([
                    'message' => 'El usuario no corresponde a un egresado registrado.'
                ], 403);
            }

            // Limpieza de datos para UTF-8
            $cleanUtf8 = function (&$data) use (&$cleanUtf8) {
                if (is_string($data)) {
                    $data = mb_convert_encoding($data, 'UTF-8', 'UTF-8');
                } elseif (is_array($data)) {
                    foreach ($data as &$value) {
                        $cleanUtf8($value);
                    }
                    unset($value);
                } elseif (is_object($data)) {
                    $vars = get_object_vars($data);
                    foreach ($vars as $key => $value) {
                        $cleanUtf8($data->$key);
                    }
                }
            };
            $cleanUtf8($egresadoInfo);

            return response()->json([
                'message' => 'Verificación de egresado exitosa.',
                'data' => [
                    'codigo_egresado' => $egresadoInfo->codigo_egresado,
                    'nombres' => $egresadoInfo->nombres,
                    'apellidos' => $egresadoInfo->apellidos,
                    'documento_identidad' => $egresadoInfo->documento_identidad,
                ]
            ], 200);
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@verificarEgresadoPorCodigoOrigen: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'message' => 'Error interno durante la verificación del egresado.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtiene hoja de vida completa de un egresado
     * Consulta datos personales, formaciones y experiencias en una sola operación
     * Incluye conversión automática a UTF-8 para compatibilidad
     */
    protected function getHojaVidaCompleta(string $codigoEgresado)
    {
        // 1. Obtener perfil básico
        $perfil = DB::connection('base')
            ->table(DB::raw('tbl_egresados_datos_personales as p'))
            ->join(DB::raw('tbl_egresados as e'), DB::raw('p.codigo_egresado'), '=', DB::raw('e.codigo_egresado'))
            ->leftJoin(DB::raw('tbl_items_tipo_documento as td'), DB::raw('p.codigo_tipo_documento'), '=', DB::raw('td.codigo'))
            ->leftJoin(DB::raw('tbl_items_genero as g'), DB::raw('p.codigo_genero'), '=', DB::raw('g.codigo'))
            ->leftJoin(DB::raw('tbl_egresados_aspiracion_salarial as asp'), DB::raw('p.codigo_aspiracion_salarial'), '=', DB::raw('asp.codigo'))
            ->leftJoin(DB::raw('tbl_items_paises as pais_nac'), DB::raw('p.codigo_pais_nacimiento'), '=', DB::raw('pais_nac.codigo_pais'))
            ->leftJoin(DB::raw('tbl_items_departamentos as dep_nac'), DB::raw('p.codigo_departamento_nacimiento'), '=', DB::raw('dep_nac.codigo_departamento'))
            ->leftJoin(DB::raw('tbl_items_municipios as mun_nac'), DB::raw('p.codigo_municipio_nacimiento'), '=', DB::raw('mun_nac.codigo_municipio'))
            ->leftJoin(DB::raw('tbl_items_paises as pais_res'), DB::raw('p.codigo_pais_residencia'), '=', DB::raw('pais_res.codigo_pais'))
            ->leftJoin(DB::raw('tbl_items_departamentos as dep_res'), DB::raw('p.codigo_departamento_residencia'), '=', DB::raw('dep_res.codigo_departamento'))
            ->leftJoin(DB::raw('tbl_items_municipios as mun_res'), DB::raw('p.codigo_municipio_residencia'), '=', DB::raw('mun_res.codigo_municipio'))
            ->where(DB::raw('p.codigo_egresado'), $codigoEgresado)
            ->select(
                DB::raw('p.*'),
                DB::raw('e.nombres as egresado_nombres'),
                DB::raw('e.apellidos as egresado_apellidos'),
                DB::raw('e.documento_identidad as egresado_documento'),
                DB::raw('td.nombre as tipo_documento_nombre'),
                DB::raw('g.nombre as genero_nombre'),
                DB::raw('asp.descripcion as aspiracion_salarial_descripcion'),
                DB::raw('pais_nac.pais as pais_nacimiento_nombre'),
                DB::raw('dep_nac.nombre as departamento_nacimiento_nombre'),
                DB::raw('mun_nac.nombre as municipio_nacimiento_nombre'),
                DB::raw('pais_res.pais as pais_residencia_nombre'),
                DB::raw('dep_res.nombre as departamento_residencia_nombre'),
                DB::raw('mun_res.nombre as municipio_residencia_nombre')
            )
            ->first();

        if ($perfil) {

            // 2. FORMACIONES DEL EGRESADO
            $perfil->formaciones = DB::connection('base')
                ->table('tbl_egresados_formacion as f')
                ->leftJoin('tbl_items_nivel_estudio as n', 'f.codigo_nivel_estudio', '=', 'n.codigo')
                ->leftJoin('tbl_items_paises as p', 'f.codigo_pais', '=', 'p.codigo_pais')
                ->select(
                    'f.*',
                    'n.nombre as nivel_educativo_nombre',
                    'n.nivel as nivel_orden',
                    'p.pais as pais_nombre'
                )
                ->where('f.codigo_egresado', $codigoEgresado)
                ->where('f.codigo_estado', 1)
                ->orderByDesc('n.nivel')
                ->orderByDesc('f.fecha_finalizacion')
                ->get();

            // Nivel más alto
            $perfil->ultimo_nivel_educativo = optional($perfil->formaciones->first())->nivel_educativo_nombre;

            // 3. EXPERIENCIA
            $perfil->experiencias = EgresadoExperiencia::where('codigo_egresado', $codigoEgresado)
                ->where('codigo_estado', 1)
                ->orderBy('fecha_inicio', 'desc')
                ->get();

            // 4. Obtener programa real del egresado
            $programaBase = DB::connection('base')
                ->table('tbl_egresados as eg')
                ->join('tbl_academico_programas as p', 'eg.codigo_programa', '=', 'p.codigo_programa')
                ->select(
                    'p.nombre as nombre_programa',
                    'p.titulo as titulo_programa',
                    'eg.fecha_ceremonia'
                )
                ->where('eg.codigo_egresado', $codigoEgresado)
                ->first();

            if ($programaBase) {

                // Construcción del título como lo pediste
                $tituloCompleto = "Técnico Laboral por Competencias en " . $programaBase->nombre_programa;

                // Formación automática NO editable
                $formacionBase = [
                    "titulo" => $tituloCompleto,
                    "profesion" => $programaBase->nombre_programa,
                    "nivel_educativo_nombre" => "MEDIA",
                    "pais_nombre" => "COLOMBIA",
                    "fecha_finalizacion" => $programaBase->fecha_ceremonia,

                    // NO EDITABLES / FIJOS
                    "codigo_nivel_estudio" => 4,
                    "codigo_pais" => 46,
                    "codigo_estado" => 1,

                    "fecha_inicio" => null
                ];

                if (!$perfil->formaciones) {
                    $perfil->formaciones = collect([]);
                }

                $perfil->formaciones->prepend($formacionBase);
            }

            // 5. Datos del programa para header (no tocar)
            $perfil->programa = $programaBase->nombre_programa ?? null;
            $perfil->titulo = $programaBase->titulo_programa ?? null;
            $perfil->fecha_finalizacion = $programaBase->fecha_ceremonia ?? null;

            // 6. Conversión UTF-8
            $convertirUtf8 = function (&$dato) use (&$convertirUtf8) {
                if (is_string($dato)) {
                    if (!mb_check_encoding($dato, 'UTF-8')) {
                        $dato = mb_convert_encoding($dato, 'UTF-8', 'ISO-8859-1');
                    } else {
                        $dato = mb_convert_encoding($dato, 'UTF-8', 'UTF-8');
                    }
                } elseif (is_array($dato) || $dato instanceof \Illuminate\Support\Collection) {
                    foreach ($dato as &$valor) {
                        $convertirUtf8($valor);
                    }
                } elseif (is_object($dato)) {
                    foreach ($dato as $clave => $valor) {
                        $convertirUtf8($dato->$clave);
                    }
                }
            };

            $convertirUtf8($perfil);
        }

        return $perfil;
    }

    /**
     * Genera y descarga el PDF de la hoja de vida del egresado
     * Utiliza DomPDF para renderizar la vista en formato PDF
     * Incluye manejo de errores detallado y logging para depuración
     */
    public function generarPDF(Request $request)
    {
        try {
            // 1. Obtener y validar código de egresado
            $codigoEgresado = $request->query('codigo_egresado');

            if (!$codigoEgresado) {
                Log::warning('Intento de generar PDF sin código de egresado');
                return response()->json([
                    'success' => false,
                    'message' => 'El código del egresado es requerido'
                ], 400);
            }

            Log::info("Iniciando generación de PDF para egresado: {$codigoEgresado}");

            // 2. Obtener datos completos del egresado
            $egresado = $this->getHojaVidaCompleta($codigoEgresado);

            if (!$egresado) {
                Log::error("Egresado no encontrado: {$codigoEgresado}");
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró información del egresado'
                ], 404);
            }

            // 3. Configurar DomPDF
            $pdf = Pdf::loadView('portalempleo::egresados.hoja_vida_pdf', [
                'egresado' => $egresado
            ]);

            // Configuración del papel
            $pdf->setPaper('letter', 'portrait');

            // Opciones adicionales
            $pdf->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
                'isFontSubsettingEnabled' => true,
            ]);

            // 4. Nombre del archivo
            $nombreCompleto = trim(($egresado->egresado_nombres ?? '') . ' ' . ($egresado->egresado_apellidos ?? ''));
            $nombreCompleto = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nombreCompleto);
            $filename = "HV_{$nombreCompleto}_{$codigoEgresado}.pdf";

            Log::info("PDF generado exitosamente: {$filename}");

            // 5. Retornar para descarga
            return $pdf->download($filename);

        } catch (\Exception $e) {
            Log::error("Error crítico generando PDF: " . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al generar el PDF',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500);
        }
    }


    /**
     * Muestra la hoja de vida completa (GET /egresado/hoja-vida?codigo_egresado=...).
     * Endpoint principal para que el frontend obtenga todos los datos del egresado
     */
    public function show(Request $request)
    {
        try {
            $codigoEgresado = $request->query('codigo_egresado');
            if (!$codigoEgresado) {
                return response()->json([
                    'message' => 'El código del egresado es requerido en la URL'
                ], 400);
            }

            $perfilCompleto = $this->getHojaVidaCompleta($codigoEgresado);

            if (!$perfilCompleto) {
                // Podría ser que el egresado exista pero aún no tenga perfil en tbl_egresados_datos_personales
                return response()->json([
                    'message' => 'Perfil del egresado no encontrado o aún no creado'
                ], 404);
            }

            return response()->json(['data' => $perfilCompleto], 200);
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@show: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al obtener la hoja de vida', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Actualiza o crea los datos personales (PUT /egresado/hoja-vida?codigo_egresado=...&usuario_sistema=...).
     * NO MODIFICA tbl_egresados - solo trabaja con tbl_egresados_datos_personales
     * Usa firstOrNew para crear o actualizar según exista el registro
     * Incluye sistema de trazabilidad para depuración de problemas
     */
    public function update(ActualizarDatosPersonalesRequest $request)
    {
        $trace = [];
        $start = microtime(true);

        try {
            // 🔧 FIX UTF-8: asegurar que la conexión use UTF8MB4
            DB::statement("SET NAMES 'utf8mb4'");
            DB::statement("SET CHARACTER SET 'utf8mb4'");

            $trace[] = ['timestamp' => microtime(true), 'step' => 'Inicio - validar request', 'data' => null];

            $validatedData = $request->validated();
            $trace[] = ['timestamp' => microtime(true), 'step' => 'Datos validados', 'data' => $validatedData];

            $codigoEgresado = $request->input('codigo_egresado');
            $usuarioSistema = $request->input('usuario_sistema');

            $trace[] = ['timestamp' => microtime(true), 'step' => 'Inputs extraídos', 'data' => ['codigo_egresado' => $codigoEgresado, 'usuario_sistema' => $usuarioSistema]];

            if (!$codigoEgresado) {
                $trace[] = ['timestamp' => microtime(true), 'step' => 'Error - codigo_egresado faltante', 'data' => null];
                return response()->json(['success' => false, 'message' => 'Código egresado requerido.', 'trace' => $trace], 400);
            }
            if (!$usuarioSistema) {
                $trace[] = ['timestamp' => microtime(true), 'step' => 'Error - usuario_sistema faltante', 'data' => null];
                return response()->json(['success' => false, 'message' => 'Usuario sistema requerido.', 'trace' => $trace], 400);
            }

            $trace[] = ['timestamp' => microtime(true), 'step' => 'Consulta egresadoExistente', 'data' => ['codigo' => $codigoEgresado]];
            $egresadoExistente = DB::connection('base')->table('tbl_egresados')
                ->where('codigo_egresado', $codigoEgresado)
                ->select('codigo_egresado', 'documento_identidad', 'nombres', 'apellidos')
                ->first();

            $trace[] = ['timestamp' => microtime(true), 'step' => 'Resultado consulta egresadoExistente', 'data' => $egresadoExistente];

            if (!$egresadoExistente) {
                $trace[] = ['timestamp' => microtime(true), 'step' => 'Error - egresado no existe', 'data' => null];
                return response()->json(['success' => false, 'message' => 'El egresado base no existe.', 'trace' => $trace], 404);
            }

            $datosParaPerfilFormulario = $validatedData;
            $datosParaPerfilFormulario['usuario_sistema'] = $usuarioSistema;
            $datosParaPerfilFormulario['fecha_sistema'] = Carbon::now()->toDateTimeString();
            $trace[] = ['timestamp' => microtime(true), 'step' => 'Preparados datos para perfil', 'data' => $datosParaPerfilFormulario];

            $perfil = EgresadoDatoPersonal::firstOrNew(['codigo_egresado' => $codigoEgresado]);
            $eraNuevo = !$perfil->exists;
            $trace[] = ['timestamp' => microtime(true), 'step' => 'Perfil obtenido (firstOrNew)', 'data' => ['exists' => $perfil->exists]];

            if ($eraNuevo) {
                $perfil->codigo_egresado = $codigoEgresado;
                $perfil->documento_identidad = $egresadoExistente->documento_identidad ?? ($datosParaPerfilFormulario['documento_identidad'] ?? null);
                $perfil->codigo_estado = 1;
                $trace[] = ['timestamp' => microtime(true), 'step' => 'Perfil inicializado como nuevo', 'data' => ['documento_identidad' => $perfil->documento_identidad]];
            }

            $perfil->fill($datosParaPerfilFormulario);
            $trace[] = ['timestamp' => microtime(true), 'step' => 'Perfil llenado (fill)', 'data' => $perfil->getAttributes()];

            $perfil->save();
            $trace[] = ['timestamp' => microtime(true), 'step' => 'Perfil guardado', 'data' => ['id' => $perfil->getKey()]];

            // Obtener hoja de vida completo - envolvemos para capturar errores específicos ahí
            try {
                $trace[] = ['timestamp' => microtime(true), 'step' => 'Llamada a getHojaVidaCompleta', 'data' => ['codigo' => $codigoEgresado]];
                $perfilActualizado = $this->getHojaVidaCompleta($codigoEgresado);
                $trace[] = ['timestamp' => microtime(true), 'step' => 'getHojaVidaCompleta - OK', 'data' => is_object($perfilActualizado) || is_array($perfilActualizado) ? $perfilActualizado : ['type' => gettype($perfilActualizado)]];
            } catch (\Throwable $inner) {
                $trace[] = ['timestamp' => microtime(true), 'step' => 'Error en getHojaVidaCompleta', 'data' => ['message' => $inner->getMessage(), 'line' => $inner->getLine(), 'file' => $inner->getFile()]];
                Log::error("Error en getHojaVidaCompleta: " . $inner->getMessage(), ['exception' => $inner]);
                return response()->json([
                    'success' => false,
                    'message' => 'Error al obtener hoja de vida completa',
                    'error' => $inner->getMessage(),
                    'line' => $inner->getLine(),
                    'file' => $inner->getFile(),
                    'trace' => $trace,
                    'stack' => $inner->getTraceAsString()
                ], 500);
            }

            // Limpieza UTF-8 conservando la traza
            $cleanUtf8 = function (&$data) use (&$cleanUtf8, &$trace) {
                if (is_string($data)) {
                    $data = mb_convert_encoding($data, 'UTF-8', 'UTF-8');
                } elseif (is_array($data)) {
                    foreach ($data as &$value) {
                        $cleanUtf8($value);
                    }
                    unset($value);
                } elseif (is_object($data)) {
                    foreach (get_object_vars($data) as $key => $value) {
                        $cleanUtf8($data->$key);
                    }
                }
            };
            $cleanUtf8($perfilActualizado);
            $trace[] = ['timestamp' => microtime(true), 'step' => 'Limpieza UTF-8 realizada', 'data' => null];

            $duration = microtime(true) - $start;
            $trace[] = ['timestamp' => microtime(true), 'step' => 'Fin - duración (segundos)', 'data' => $duration];

            // 🔧 FIX UTF-8: codificar el JSON final sin escapar caracteres
            $json = json_encode([
                'success' => true,
                'message' => $eraNuevo ? 'Perfil creado con éxito' : 'Perfil actualizado con éxito',
                'data' => $perfilActualizado,
                'trace' => $trace
            ], JSON_UNESCAPED_UNICODE);

            return response($json, $eraNuevo ? 201 : 200)
                ->header('Content-Type', 'application/json; charset=UTF-8');
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@update: " . $e->getMessage(), ['exception' => $e]);
            $trace[] = ['timestamp' => microtime(true), 'step' => 'Catch global', 'data' => ['message' => $e->getMessage()]];

            return response()->json([
                'success' => false,
                'message' => 'Error interno al actualizar el perfil',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'stack' => $e->getTraceAsString(),
                'trace' => $trace
            ], 500);
        }
    }

    // --- FORMACIÓN ACADÉMICA ---

    /**
     * Guarda un nuevo registro de formación (POST /egresado/formacion).
     * Espera codigo_egresado y usuario_sistema en el BODY del request
     */
    public function storeFormacion(GuardarFormacionRequest $request)
    {
        try {
            $validatedData = $request->validated();
            $codigoEgresado = $request->input('codigo_egresado'); // Del Body
            $usuarioSistema = $request->input('usuario_sistema'); // Del Body

            if (!$codigoEgresado || !$usuarioSistema) {
                return response()->json([
                    'message' => 'Código egresado y usuario sistema requeridos en el cuerpo'
                ], 400);
            }

            // Preparar datos excluyendo campos de auditoría
            $datosCreacion = array_diff_key($validatedData, array_flip(['codigo_egresado', 'usuario_sistema']));
            $datosCreacion['codigo_egresado'] = $codigoEgresado;
            $datosCreacion['usuario_sistema'] = $usuarioSistema;
            $datosCreacion['fecha_sistema'] = Carbon::now();
            $datosCreacion['codigo_estado'] = 1;

            $formacion = EgresadoFormacion::create($datosCreacion);

            return response()->json(['message' => 'Formación guardada', 'data' => $formacion], 201);
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@storeFormacion: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al guardar la formación', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Actualiza un registro de formación existente (PUT /egresado/formacion/{id}?codigo_egresado=...&usuario_sistema=...).
     * Espera codigo_egresado y usuario_sistema en la URL (query parameters)
     * Valida que la formación pertenezca al egresado antes de actualizar
     * Incluye manejo detallado de errores para depuración
     */
    public function updateFormacion(GuardarFormacionRequest $request, $idFormacion)
    {
        try {
            // 1. Obtener datos validados
            $validatedData = $request->validated();
            $codigoEgresado = $request->input('codigo_egresado');
            $usuarioSistema = $request->input('usuario_sistema');

            if (!$codigoEgresado || !$usuarioSistema) {
                return response()->json(['message' => 'Código egresado y usuario sistema son requeridos.'], 400);
            }

            // 2. Buscar y obtener la formación a actualizar. 
            $formacion = EgresadoFormacion::where('codigo_formacion', $idFormacion)
                ->where('codigo_egresado', $codigoEgresado)
                ->where('codigo_estado', 1)
                ->firstOrFail();

            // 4. Preparar los datos para la actualización
            // Excluir 'codigo_egresado' y 'usuario_sistema' (como el controlador de Experiencia)
            $datosActualizacion = array_diff_key($validatedData, array_flip(['codigo_egresado', 'usuario_sistema']));

            // ✅ Añadir campos NOT NULL y de auditoría
            $datosActualizacion['codigo_estado'] = 1; // Mantenemos el estado activo
            $datosActualizacion['usuario_sistema'] = $usuarioSistema;
            $datosActualizacion['fecha_sistema'] = Carbon::now();

            // 5. Realizar la actualización
            $formacion->update($datosActualizacion);

            // 6. Retornar respuesta exitosa
            return response()->json([
                'resultado' => 1,
                'message' => 'Formación actualizada exitosamente',
                'data' => $formacion
            ], 200);
        } catch (ModelNotFoundException $e) {
            // Manejar 404
            return response()->json([
                'resultado' => 0,
                'mensaje' => 'Formación no encontrada o no pertenece al egresado.',
            ], 404);
        } catch (Throwable $e) { // Usamos Throwable para capturar todas las excepciones
            // 🔴 LÓGICA DE DEPURACIÓN AÑADIDA 🔴
            // Intentamos obtener el detalle completo del error de Laravel
            $errorMessage = $e->getMessage();
            $errorDetails = [];

            // Solo si APP_DEBUG está activo, obtendremos el trace
            if (config('app.debug')) {
                $errorDetails = [
                    'message' => $errorMessage,
                    'exception' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ];
            }

            return response()->json([
                'resultado' => 0,
                'mensaje' => 'Error interno al actualizar: ' . $errorMessage,
                'debug_info' => $errorDetails
            ], 500);
        }
    }

    /**
     * Desactiva (soft delete) un registro de formación (DELETE /egresado/formacion/{id}?codigo_egresado=...&usuario_sistema=...).
     * No elimina físicamente, solo cambia el estado a 0 (inactivo)
     * Espera codigo_egresado y usuario_sistema en la URL
     */
    public function destroyFormacion(Request $request, $idFormacion)
    {
        try {
            $codigoEgresado = $request->query('codigo_egresado'); // De la URL
            $usuarioSistema = $request->query('usuario_sistema'); // De la URL
            if (!$codigoEgresado || !$usuarioSistema) {
                return response()->json(['message' => 'Código egresado y usuario sistema requeridos en la URL'], 400);
            }

            // Buscar formación (incluso si ya está desactivada)
            $formacion = EgresadoFormacion::where('codigo_formacion', $idFormacion)
                ->where('codigo_egresado', $codigoEgresado)
                ->first();

            if (!$formacion) {
                return response()->json(['message' => 'Formación no encontrada o no pertenece al egresado'], 404);
            }

            // Verificar si ya está desactivada
            if ($formacion->codigo_estado == 0) {
                return response()->json(['message' => 'La formación ya se encuentra desactivada'], 409);
            }

            // Realizar soft delete actualizando estado
            $formacion->update([
                'codigo_estado' => 0,
                'usuario_sistema' => $usuarioSistema,
                'fecha_sistema' => Carbon::now(),
            ]);

            return response()->json(['message' => 'Formación desactivada'], 200);
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@destroyFormacion: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al desactivar la formación', 'error' => $e->getMessage()], 500);
        }
    }

    // --- EXPERIENCIA LABORAL ---

    /**
     * Guarda un nuevo registro de experiencia (POST /egresado/experiencia).
     * Espera codigo_egresado y usuario_sistema en el BODY del request
     */
    public function storeExperiencia(GuardarExperienciaRequest $request)
    {
        try {
            $validatedData = $request->validated();
            $codigoEgresado = $request->input('codigo_egresado'); // Del Body
            $usuarioSistema = $request->input('usuario_sistema'); // Del Body

            if (!$codigoEgresado || !$usuarioSistema) {
                return response()->json(['message' => 'Código egresado y usuario sistema requeridos en el cuerpo'], 400);
            }

            // Preparar datos excluyendo campos de auditoría
            $datosCreacion = array_diff_key($validatedData, array_flip(['codigo_egresado', 'usuario_sistema']));
            $datosCreacion['codigo_egresado'] = $codigoEgresado;
            $datosCreacion['usuario_sistema'] = $usuarioSistema;
            $datosCreacion['fecha_sistema'] = Carbon::now();
            $datosCreacion['codigo_estado'] = 1;

            $experiencia = EgresadoExperiencia::create($datosCreacion);
            return response()->json(['message' => 'Experiencia guardada', 'data' => $experiencia], 201);
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@storeExperiencia: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al guardar la experiencia', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Actualiza un registro de experiencia (PUT /egresado/experiencia/{id}?codigo_egresado=...&usuario_sistema=...).
     * Espera codigo_egresado y usuario_sistema en la URL (query parameters)
     */
    public function updateExperiencia(GuardarExperienciaRequest $request, $idExperiencia)
    {
        try {
            $validatedData = $request->validated();
            $codigoEgresado = $request->input('codigo_egresado'); // De la URL
            $usuarioSistema = $request->input('usuario_sistema'); // De la URL
            if (!$codigoEgresado || !$usuarioSistema) {
                return response()->json(['message' => 'Código egresado y usuario sistema requeridos en la URL'], 400);
            }

            $experiencia = EgresadoExperiencia::where('codigo_experiencia', $idExperiencia)
                ->where('codigo_egresado', $codigoEgresado)
                ->where('codigo_estado', 1)
                ->firstOrFail();

            $datosActualizacion = array_diff_key($validatedData, array_flip(['codigo_egresado', 'usuario_sistema']));
            $datosActualizacion['usuario_sistema'] = $usuarioSistema;
            $datosActualizacion['fecha_sistema'] = Carbon::now();

            $experiencia->update($datosActualizacion);
            return response()->json(['message' => 'Experiencia actualizada', 'data' => $experiencia], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Experiencia no encontrada, no pertenece al egresado o ya está desactivada'], 404);
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@updateExperiencia: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al actualizar la experiencia', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Desactiva (soft delete) un registro de experiencia (DELETE /egresado/experiencia/{id}?codigo_egresado=...&usuario_sistema=...).
     * No elimina físicamente, solo cambia el estado a 0 (inactivo)
     * Espera codigo_egresado y usuario_sistema en la URL
     */
    public function destroyExperiencia(Request $request, $idExperiencia)
    {
        try {
            $codigoEgresado = $request->query('codigo_egresado'); // De la URL
            $usuarioSistema = $request->query('usuario_sistema'); // De la URL
            if (!$codigoEgresado || !$usuarioSistema) {
                return response()->json(['message' => 'Código egresado y usuario sistema requeridos en la URL'], 400);
            }

            // Buscar experiencia (incluso si ya está desactivada)
            $experiencia = EgresadoExperiencia::where('codigo_experiencia', $idExperiencia)
                ->where('codigo_egresado', $codigoEgresado)
                ->first();

            if (!$experiencia) {
                return response()->json(['message' => 'Experiencia no encontrada o no pertenece al egresado'], 404);
            }

            // Verificar si ya está desactivada
            if ($experiencia->codigo_estado == 0) {
                return response()->json(['message' => 'La experiencia ya se encuentra desactivada'], 409);
            }

            // Realizar soft delete actualizando estado
            $experiencia->update([
                'codigo_estado' => 0,
                'usuario_sistema' => $usuarioSistema,
                'fecha_sistema' => Carbon::now(),
            ]);

            return response()->json(['message' => 'Experiencia desactivada'], 200);
        } catch (Throwable $e) {
            Log::error("Error en HojaVidaController@destroyExperiencia: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json(['message' => 'Error interno al desactivar la experiencia', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Guarda los datos personales del egresado en la tabla principal de egresados
     * Actualiza múltiples campos de información personal incluyendo ubicación y contacto
     * Maneja tanto datos de autenticación como datos proporcionados en el request
     */
    public function guardarDatosPersonales(Request $request)
    {
        try {
            $codigoEgresado = $request->input('codigo_egresado') ?? auth()->user()->codigo_egresado ?? null;

            if (!$codigoEgresado) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo identificar el egresado.'
                ], 400);
            }

            // Busca el egresado
            $egresado = Egresado::where('codigo_egresado', $codigoEgresado)->first();

            if (!$egresado) {
                return response()->json([
                    'success' => false,
                    'message' => 'Egresado no encontrado.'
                ], 404);
            }

            // Actualiza campos
            $egresado->update([
                'fecha_nacimiento' => $request->input('fecha_nacimiento'),
                'codigo_pais_nacimiento' => $request->input('codigo_pais_nacimiento'),
                'codigo_departamento_nacimiento' => $request->input('codigo_departamento_nacimiento'),
                'codigo_municipio_nacimiento' => $request->input('codigo_municipio_nacimiento'),
                'codigo_genero' => $request->input('codigo_genero'),
                'codigo_pais_residencia' => $request->input('codigo_pais_residencia'),
                'codigo_departamento_residencia' => $request->input('codigo_departamento_residencia'),
                'codigo_municipio_residencia' => $request->input('codigo_municipio_residencia'),
                'telefono_movil' => $request->input('telefono_movil'),
                'telefono_fijo' => $request->input('telefono_fijo'),
                'email' => $request->input('email'),
                'perfil_profesional' => $request->input('perfil_profesional'),
                'codigo_aspiracion_salarial' => $request->input('codigo_aspiracion_salarial'),
                'acepta_terminos' => $request->boolean('acepta_terminos', false),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Datos personales actualizados correctamente.',
                'data' => $egresado
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar los datos personales.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    private function getProgramasEgresado($codigoEgresado)
    {
        // 1. Buscar todos los registros históricos del egresado
        $historicos = \DB::connection('base')
            ->table('tbl_egresados')
            ->where('codigo_egresado', $codigoEgresado)
            ->get();

        // 2. Si no tiene nada, retornar vacío
        if ($historicos->isEmpty()) {
            return [];
        }

        // 3. Recorrer cada historial y anexar info del programa
        $resultado = [];

        foreach ($historicos as $item) {

            // Buscar el programa académico
            $programa = \DB::connection('base')
                ->table('tbl_academico_programas')
                ->where('codigo_programa', $item->codigo_programa)
                ->first();

            if ($programa) {
                $resultado[] = [
                    "titulo" => $programa->nombre,
                    "profesion" => $programa->nombre,
                    "fecha_finalizacion" => $item->fecha_ceremonia,
                ];
            }
        }

        return $resultado;
    }
}
