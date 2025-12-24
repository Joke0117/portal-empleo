<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empleo;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;

class PostulacionPrestadorController extends Controller
{
    /**
     * Lista todas las postulaciones donde:
     * - Estado de postulación = 1 (APLICADA)
     * - Estado de vacante = 2 (ACEPTADA/PUBLICADA)
     */
    public function index(Request $request)
    {
        try {
            $usuarioSistema = $request->query('usuario_sistema');

            if (!$usuarioSistema) {
                return response()->json([
                    'message' => 'El código de usuario es requerido'
                ], 400);
            }

            Log::info("PostulacionPrestadorController@index - Usuario: {$usuarioSistema}");

            // Query básico
            $postulaciones = DB::connection('base')
                ->table('tbl_empleo_postulaciones as p')
                ->join('tbl_empleo_vacantes as v', 'p.codigo_vacante', '=', 'v.codigo_vacante')
                ->join('tbl_empresas as emp', 'v.codigo_empresa', '=', 'emp.codigo_empresa')
                ->join('tbl_egresados as e', 'p.codigo_egresado', '=', 'e.codigo_egresado')
                ->leftJoin('tbl_egresados_datos_personales as edp', 'e.codigo_egresado', '=', 'edp.codigo_egresado')
                ->leftJoin('tbl_egresados_aspiracion_salarial as asp', 'edp.codigo_aspiracion_salarial', '=', 'asp.codigo')
                ->where('p.codigo_estado_postulacion', 1)
                ->where('p.codigo_estado', 1)
                ->select(
                    'p.codigo_postulacion',
                    'p.codigo_vacante',
                    'p.codigo_egresado',
                    'p.fecha_postulacion',
                    'p.codigo_estado_postulacion',
                    'e.nombres',
                    'e.apellidos',
                    'e.documento_identidad',
                    'e.programa',
                    'edp.email',
                    'edp.telefono_movil',
                    'edp.telefono_fijo',
                    'edp.perfil_profesional',
                    'asp.descripcion as aspiracion_salarial',
                    'emp.codigo_empresa',
                    'emp.nombre as nombre_empresa',
                    'v.titulo as vacante_titulo',
                    'v.cargo',
                    'v.descripcion as vacante_descripcion',
                    'v.experiencia_meses',
                    'v.fecha_publicacion',
                    'v.fecha_cierre',
                    'v.salario_min',
                    'v.salario_max',
                    'v.tipo_salario',
                    'v.salario_texto'
                )
                ->orderBy('p.fecha_postulacion', 'desc')
                ->get();

            // LIMPIAR CARACTERES UTF-8 y formatear
            $postulacionesLimpias = $postulaciones->map(function ($p) {
                $limpiar = function ($texto) {
                    if (empty($texto))
                        return '';
                    // Corregir doble codificación UTF-8
                    if (mb_detect_encoding($texto, 'UTF-8', true) === false) {
                        return utf8_encode($texto);
                    }
                    // Si ya está en UTF-8 pero con caracteres raros, intentar decodificar
                    if (preg_match('/[^\x20-\x7E]/u', $texto)) {
                        $decodificado = utf8_decode($texto);
                        if (mb_check_encoding($decodificado, 'ISO-8859-1')) {
                            return utf8_encode($decodificado);
                        }
                    }
                    return $texto;
                };

                return [
                    'codigo_postulacion' => $p->codigo_postulacion,
                    'codigo_vacante' => $p->codigo_vacante,
                    'codigo_egresado' => $p->codigo_egresado,
                    'fecha_postulacion' => $p->fecha_postulacion,
                    'codigo_estado_postulacion' => $p->codigo_estado_postulacion,
                    'nombres' => $limpiar($p->nombres),
                    'apellidos' => $limpiar($p->apellidos),
                    'documento_identidad' => $p->documento_identidad ?? '',
                    'programa' => $limpiar($p->programa),
                    'email' => $p->email ?? '',
                    'telefono_movil' => $p->telefono_movil ?? '',
                    'telefono_fijo' => $p->telefono_fijo ?? '',
                    'perfil_profesional' => $limpiar($p->perfil_profesional),
                    'aspiracion_salarial' => $limpiar($p->aspiracion_salarial),
                    'codigo_empresa' => $p->codigo_empresa,
                    'nombre_empresa' => $limpiar($p->nombre_empresa),
                    'vacante_titulo' => $limpiar($p->vacante_titulo),
                    'cargo' => $limpiar($p->cargo),
                    'vacante_descripcion' => $limpiar($p->vacante_descripcion),
                    'experiencia_meses' => $p->experiencia_meses ?? 0,
                    'fecha_publicacion' => $p->fecha_publicacion,
                    'fecha_cierre' => $p->fecha_cierre,
                    'salario_min' => $p->salario_min ?? 0,
                    'salario_max' => $p->salario_max ?? 0,
                    'tipo_salario' => $p->tipo_salario ?? 'NO_ESPECIFICADO',
                    'salario_texto' => $p->salario_texto ?? '',
                ];
            })->toArray();

            Log::info("✅ Postulaciones encontradas y limpiadas: " . count($postulacionesLimpias));

            return response()->json([
                'data' => $postulacionesLimpias
            ], 200);

        } catch (Throwable $e) {
            Log::error("❌ Error: " . $e->getMessage());

            return response()->json([
                'message' => 'Error interno al obtener las postulaciones',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => basename($e->getFile())
            ], 500);
        }
    }

    /**
     * Actualiza el estado de una postulación
     * Estado 3 = REMITIDA
     * Estado 6 = RECHAZADA
     */
    public function actualizarEstado(Request $request, $idPostulacion)
    {
        try {
            $usuarioSistema = $request->query('usuario_sistema');
            $nuevoEstado = $request->input('codigo_estado_postulacion');
            $observaciones = $request->input('observaciones', '');

            if (!$usuarioSistema || !$nuevoEstado) {
                return response()->json([
                    'message' => 'Faltan parámetros requeridos'
                ], 400);
            }

            // Validar que el estado sea válido (3=Remitida, 6=Rechazada)
            if (!in_array($nuevoEstado, [3, 6])) {
                return response()->json([
                    'message' => 'Estado no válido. Use 3 (Remitir) o 6 (Rechazar)'
                ], 422);
            }

            Log::info("🔄 Actualizando postulación {$idPostulacion} a estado {$nuevoEstado}");

            // Buscar la postulación
            $postulacion = DB::connection('base')
                ->table('tbl_empleo_postulaciones')
                ->where('codigo_postulacion', $idPostulacion)
                ->where('codigo_estado_postulacion', 1) // Solo si está en estado APLICADA
                ->where('codigo_estado', 1)
                ->first();

            if (!$postulacion) {
                return response()->json([
                    'message' => 'Postulación no encontrada o ya fue procesada'
                ], 404);
            }

            // Actualizar el estado
            $affected = DB::connection('base')
                ->table('tbl_empleo_postulaciones')
                ->where('codigo_postulacion', $idPostulacion)
                ->update([
                    'codigo_estado_postulacion' => $nuevoEstado,
                    'codigo_usuario_gestion' => $usuarioSistema,
                    'usuario_sistema' => $usuarioSistema,
                    'fecha_sistema' => Carbon::now(),
                ]);

            Log::info("✅ Filas afectadas: {$affected}");

            $mensaje = $nuevoEstado == 3
                ? 'Postulación remitida exitosamente a la empresa'
                : 'Postulación rechazada correctamente';

            return response()->json([
                'message' => $mensaje,
                'data' => [
                    'codigo_postulacion' => $idPostulacion,
                    'nuevo_estado' => $nuevoEstado,
                    'observaciones' => $observaciones
                ]
            ], 200);

        } catch (Throwable $e) {
            Log::error("❌ Error en PostulacionPrestadorController@actualizarEstado: " . $e->getMessage());

            return response()->json([
                'message' => 'Error interno al actualizar estado',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtiene el perfil completo de un egresado para validación
     */
    public function verPerfilEgresado(Request $request, $idEgresado)
{
    $debug = ['steps' => []];

    try {
        $usuarioSistema = $request->query('usuario_sistema');
        $debug['steps'][] = "INICIO - Usuario: {$usuarioSistema}, Egresado: {$idEgresado}";

        if (!$usuarioSistema) {
            return response()->json([
                'resultado' => 0,
                'mensaje' => 'El código de usuario es requerido',
                'debug' => $debug
            ], 400);
        }

        // 1. PERFIL BÁSICO (Sincronizado con tbl_egresados y tbl_egresados_datos_personales)
        $debug['steps'][] = "PASO 1: Consultando perfil básico...";

        try {
            $perfil = DB::connection('base')
                ->table('tbl_egresados as e')
                ->leftJoin('tbl_egresados_datos_personales as edp', 'e.codigo_egresado', '=', 'edp.codigo_egresado')
                ->leftJoin('tbl_egresados_aspiracion_salarial as asp', 'edp.codigo_aspiracion_salarial', '=', 'asp.codigo')
                ->leftJoin('tbl_items_genero as gen', 'edp.codigo_genero', '=', 'gen.codigo')
                ->leftJoin('tbl_items_tipo_documento as td', 'edp.codigo_tipo_documento', '=', 'td.codigo')
                ->where('e.codigo_egresado', $idEgresado)
                ->select(
                    'e.codigo_egresado',
                    'e.nombres',
                    'e.apellidos',
                    'e.documento_identidad',
                    'e.programa',
                    DB::raw('COALESCE(edp.email, "") as email'),
                    DB::raw('COALESCE(edp.telefono_movil, "") as telefono_movil'),
                    DB::raw('COALESCE(edp.telefono_fijo, "") as telefono_fijo'),
                    DB::raw('COALESCE(edp.perfil_profesional, "") as perfil_profesional'),
                    DB::raw('COALESCE(edp.fecha_nacimiento, NULL) as fecha_nacimiento'),
                    DB::raw('COALESCE(asp.descripcion, "") as aspiracion_salarial'),
                    DB::raw('COALESCE(gen.nombre, "") as genero'),
                    DB::raw('COALESCE(td.nombre, "") as tipo_documento')
                )
                ->first();

            $debug['steps'][] = "✅ Perfil encontrado: " . ($perfil ? "SÍ" : "NO");

            if (!$perfil) {
                return response()->json([
                    'resultado' => 0,
                    'mensaje' => 'Egresado no encontrado',
                    'debug' => $debug
                ], 404);
            }

        } catch (Throwable $e1) {
            $debug['steps'][] = "❌ ERROR PASO 1: " . $e1->getMessage();
            throw $e1;
        }

        // 2. EXPERIENCIAS (CORREGIDO: nombre_cargo y funciones)
        $debug['steps'][] = "PASO 2: Consultando experiencias...";

        try {
            $experiencias = DB::connection('base')
                ->table('tbl_egresados_experiencia')
                ->where('codigo_egresado', $idEgresado)
                ->where('codigo_estado', 1)
                ->select(
                    'codigo_experiencia',
                    DB::raw('COALESCE(empresa, "") as empresa'),
                    DB::raw('COALESCE(nombre_cargo, "") as cargo'), // Cambiado de 'cargo' a 'nombre_cargo'
                    DB::raw('COALESCE(funciones, "") as descripcion'), // Cambiado de 'descripcion_funciones' a 'funciones'
                    DB::raw('COALESCE(fecha_inicio, NULL) as fecha_inicio'),
                    DB::raw('COALESCE(fecha_finalizacion, NULL) as fecha_fin')
                )
                ->orderBy('fecha_inicio', 'desc')
                ->get();

            $debug['steps'][] = "✅ Experiencias encontradas: " . $experiencias->count();

        } catch (Throwable $e2) {
            $debug['steps'][] = "❌ ERROR PASO 2: " . $e2->getMessage();
            throw $e2;
        }

        // 3. EDUCACIÓN (Sincronizado con tbl_egresados_formacion)
        $debug['steps'][] = "PASO 3: Consultando formación académica...";

        try {
            $educacion = DB::connection('base')
                ->table('tbl_egresados_formacion as f')
                ->leftJoin('tbl_items_nivel_estudio as ne', 'f.codigo_nivel_estudio', '=', 'ne.codigo')
                ->where('f.codigo_egresado', $idEgresado)
                ->where('f.codigo_estado', 1)
                ->select(
                    'f.codigo_formacion as codigo_estudio',
                    DB::raw('COALESCE(f.institucion, "") as institucion'),
                    DB::raw('COALESCE(f.titulo, "") as titulo'),
                    DB::raw('COALESCE(f.profesion, "") as profesion'),
                    DB::raw('COALESCE(f.fecha_inicio, NULL) as fecha_inicio'),
                    DB::raw('COALESCE(f.fecha_finalizacion, NULL) as fecha_fin'),
                    DB::raw('COALESCE(ne.nombre, "") as nivel_estudio')
                )
                ->orderBy('f.fecha_finalizacion', 'desc')
                ->get();

            $debug['steps'][] = "✅ Formaciones encontradas: " . $educacion->count();

        } catch (Throwable $e3) {
            $debug['steps'][] = "❌ ERROR PASO 3: " . $e3->getMessage();
            throw $e3;
        }

        // 4. LIMPIEZA UTF-8
        $debug['steps'][] = "PASO 4: Limpiando UTF-8...";

        $limpiar = function ($texto) {
            if (empty($texto)) return '';
            if (!mb_check_encoding($texto, 'UTF-8')) {
                return mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1');
            }
            return $texto;
        };

        if ($perfil) {
            foreach ($perfil as $key => $value) {
                if (is_string($value)) $perfil->$key = $limpiar($value);
            }
        }

        foreach ($experiencias as $exp) {
            foreach ($exp as $key => $value) {
                if (is_string($value)) $exp->$key = $limpiar($value);
            }
        }

        foreach ($educacion as $edu) {
            foreach ($edu as $key => $value) {
                if (is_string($value)) $edu->$key = $limpiar($value);
            }
        }

        $debug['steps'][] = "✅ TODO COMPLETADO EXITOSAMENTE";

        return response()->json([
            'resultado' => 1,
            'data' => [
                'perfil' => $perfil,
                'experiencias' => $experiencias,
                'educacion' => $educacion
            ],
            'debug' => $debug
        ], 200);

    } catch (Throwable $e) {
        $debug['steps'][] = "❌ ERROR GLOBAL: " . $e->getMessage();
        $debug['error_line'] = $e->getLine();
        $debug['error_file'] = basename($e->getFile());

        return response()->json([
            'resultado' => 0,
            'mensaje' => 'Error interno al obtener el perfil',
            'error_detalle' => $e->getMessage(),
            'debug' => $debug
        ], 500);
    }
}

    /**
     * Obtiene los detalles completos de una vacante
     */
    public function verDetalleVacante(Request $request, $idVacante)
{
    $debug = ['steps' => []];
    try {
        $usuarioSistema = $request->query('usuario_sistema');
        $debug['steps'][] = "INICIO - Vacante ID: {$idVacante}, Usuario: {$usuarioSistema}";

        if (!$usuarioSistema) {
            return response()->json(['resultado' => 0, 'mensaje' => 'Usuario requerido'], 400);
        }

        // PASO 1: Verificación de existencia
        $debug['steps'][] = "PASO 1: Consultando vacante activa (Estado 2)...";
        
        $vacante = DB::connection('base')
            ->table('tbl_empleo_vacantes as v')
            ->leftJoin('tbl_empresas as emp', 'v.codigo_empresa', '=', 'emp.codigo_empresa')
            ->where('v.codigo_vacante', $idVacante)
            ->where('v.codigo_estado', 2) // CAMBIADO A 2: ACEPTADA/PUBLICADA
            ->select(
                'v.codigo_vacante',
                'v.titulo',
                'v.cargo',
                'v.descripcion',
                'v.experiencia_meses',
                'v.fecha_publicacion',
                'v.fecha_cierre',
                'v.tipo_salario',
                'v.codigo_estado',
                DB::raw('COALESCE(v.salario_min, 0) as salario_min'),
                DB::raw('COALESCE(v.salario_max, 0) as salario_max'),
                DB::raw('COALESCE(v.salario_texto, "") as salario_texto'),
                'v.codigo_empresa',
                DB::raw('COALESCE(emp.nombre, v.razon_social) as nombre_empresa')
            )
            ->first();

        if (!$vacante) {
            $debug['steps'][] = "❌ Vacante no encontrada o no tiene estado 2";
            return response()->json([
                'resultado' => 0, 
                'mensaje' => 'La vacante no está disponible para postulación (Estado != 2)', 
                'debug' => $debug
            ], 404);
        }

        $debug['steps'][] = "✅ Vacante cargada exitosamente";
        return response()->json(['resultado' => 1, 'data' => $vacante, 'debug' => $debug], 200);

    } catch (Throwable $e) {
        $debug['steps'][] = "❌ ERROR: " . $e->getMessage();
        return response()->json([
            'resultado' => 0,
            'mensaje' => 'Error interno',
            'error_detalle' => $e->getMessage(),
            'debug' => $debug
        ], 500);
    }
}
}