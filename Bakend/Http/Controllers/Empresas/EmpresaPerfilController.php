<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empresas;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;

// Requests
use Modules\PortalEmpleo\Http\Requests\Empresas\ActualizarEmpresaRequest;
use Modules\PortalEmpleo\Http\Requests\Empresas\GuardarSedeRequest;
use Modules\PortalEmpleo\Http\Requests\Empresas\GuardarFuncionarioRequest;

class EmpresaPerfilController extends Controller
{
    /**
     * Función auxiliar para obtener la empresa mapeando los campos reales de la BD
     */
    private function getEmpresaCompleta($codigoEmpresa)
    {
        $empresa = DB::table('tbl_empresas as emp')
            // JOIN con Sector
            ->leftJoin(
                'tbl_items_sector_economico as se',
                DB::raw('emp.codigo_sector_produccion'),
                '=',
                DB::raw('se.codigo')
            )
            // JOIN con Municipios
            ->leftJoin(
                'tbl_items_municipios as mun',
                DB::raw('emp.codigo_ciudad'),
                '=',
                DB::raw('mun.codigo_municipio')
            )
            ->where('emp.codigo_empresa', $codigoEmpresa)
            ->select(
                'emp.*', 
                // --- MAPEO DE CAMPOS (BD -> JS) ---
                'emp.nombre as razon_social',           
                'emp.pagina_web as web',                
                'emp.codigo_ciudad as codigo_municipio', 
                'emp.codigo_sector_produccion as codigo_sector_economico',
                
                // --- CORRECCIÓN DE UBICACIÓN ---
                // 1. Obtenemos el departamento real del municipio
                'mun.codigo_departamento', 
                
                // 2. FORZAMOS EL PAÍS A COLOMBIA (169)
                // Usamos DB::raw porque la columna no existe en la tabla municipios
                DB::raw("'169' as codigo_pais"), 

                // Campos de nombres para visualización
                'se.nombre as sector_economico_nombre', 
                'mun.nombre as municipio_nombre'
            )
            ->first();

        if ($empresa) {
            // Carga de Sedes
            $empresa->sedes = DB::table('tbl_empresas_sede') 
                ->where('codigo_empresa', $codigoEmpresa)
                ->where('codigo_estado', '!=', 0)
                ->get();

            // Carga de Funcionarios
            $empresa->funcionarios = DB::table('tbl_empresas_funcionarios')
                ->where('codigo_empresa', $codigoEmpresa)
                ->where('codigo_estado', '!=', 0)
                ->get();
        }

        return $empresa;
    }

    /**
     * Muestra el perfil completo de la empresa.
     * GET /api/empresa/perfil
     */
    public function show(Request $request)
    {
        $connection = DB::connection();
        $originalPrefix = $connection->getTablePrefix();
        $connection->setTablePrefix('');

        try {
            DB::statement("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");

            $codigoEmpresa = $request->query('codigo_empresa');

            if (!$codigoEmpresa) {
                return response()->json(['message' => 'Código de empresa requerido'], 400);
            }

            $empresa = $this->getEmpresaCompleta($codigoEmpresa);

            if (!$empresa) {
                return response()->json(['message' => 'Empresa no encontrada'], 404);
            }

            return response()->json([
                'resultado' => 1,
                'message' => 'Perfil cargado exitosamente',
                'data' => $empresa
            ], 200);

        } catch (Throwable $e) {
            Log::error("Error Show Empresa: " . $e->getMessage());
            return response()->json([
                'message' => 'Error interno al obtener el perfil de la empresa',
                'debug_error' => $e->getMessage()
            ], 500);
        } finally {
            $connection->setTablePrefix($originalPrefix);
        }
    }

    /**
     * Actualiza la información principal del perfil.
     * PUT /api/empresa/perfil
     */
    public function update(ActualizarEmpresaRequest $request)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');

            // --- MAPEO DE INPUTS A COLUMNAS REALES (JS -> BD) ---
            $datosParaActualizar = [
                'nombre'                   => $request->input('razon_social'), 
                'nit'                      => $request->input('nit'),
                'direccion'                => $request->input('direccion'),
                'telefono'                 => $request->input('telefono'),
                'email'                    => $request->input('email'),
                'pagina_web'               => $request->input('web'),          
                'codigo_ciudad'            => $request->input('codigo_municipio'), 
                'codigo_sector_produccion' => $request->input('codigo_sector_economico'), 
                
                'usuario_sistema'          => $request->query('usuario_sistema'),
                'fecha_sistema'            => Carbon::now(),
            ];

            // Representante legal si aplica
            if($request->has('representante_legal')) {
                 // $datosParaActualizar['representante_legal'] = $request->input('representante_legal');
            }

            DB::table('tbl_empresas')
                ->where('codigo_empresa', $codigoEmpresa)
                ->update($datosParaActualizar);

            $empresaActualizada = $this->getEmpresaCompleta($codigoEmpresa);

            return response()->json([
                'resultado' => 1,
                'message' => 'Perfil de empresa actualizado exitosamente',
                'data' => $empresaActualizada
            ], 200);

        } catch (Throwable $e) {
            Log::error("Error en EmpresaPerfilController@update: " . $e->getMessage());
            return response()->json([
                'message' => 'Error interno al actualizar el perfil',
                'debug_error' => $e->getMessage()
            ], 500);
        }
    }

    // =========================================================
    // CRUD SEDES (TABLA: tbl_empresas_sede)
    // =========================================================

    public function storeSede(GuardarSedeRequest $request)
    {
        try {
            // CORRECCIÓN: SINGULAR
            $id = DB::table('tbl_empresas_sede')->insertGetId([
                'codigo_empresa'   => $request->input('codigo_empresa'),
                'nombre'           => $request->input('nombre'),
                'codigo_municipio' => $request->input('codigo_municipio'), 
                'direccion'        => $request->input('direccion'),
                'telefono'         => $request->input('telefono'),
                'codigo_pais'      => $request->input('codigo_pais', '169'), 
                'codigo_departamento' => $request->input('codigo_departamento'), 
                'codigo_estado'    => 1,
                'usuario_sistema'  => $request->input('usuario_sistema'),
                'fecha_sistema'    => Carbon::now(),
            ]);

            $sede = DB::table('tbl_empresas_sede')->where('codigo_sede', $id)->first();

            return response()->json([
                'resultado' => 1,
                'message' => 'Sede creada exitosamente',
                'data' => $sede
            ], 201);
        } catch (Throwable $e) {
            Log::error("Error storeSede: " . $e->getMessage());
            return response()->json([
                'message' => 'Error interno al crear la sede',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateSede(GuardarSedeRequest $request, $idSede)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');

            // CORRECCIÓN: SINGULAR
            $sede = DB::table('tbl_empresas_sede')
                ->where('codigo_sede', $idSede)
                ->where('codigo_empresa', $codigoEmpresa)
                ->first();

            if (!$sede) {
                return response()->json(['message' => 'Sede no encontrada'], 404);
            }

            DB::table('tbl_empresas_sede')
                ->where('codigo_sede', $idSede)
                ->update([
                    'nombre'           => $request->input('nombre'),
                    'codigo_municipio' => $request->input('codigo_municipio'),
                    'direccion'        => $request->input('direccion'),
                    'telefono'         => $request->input('telefono'),
                    'codigo_pais'      => $request->input('codigo_pais'),
                    'codigo_departamento' => $request->input('codigo_departamento'),
                    'usuario_sistema'  => $request->query('usuario_sistema'),
                    'fecha_sistema'    => Carbon::now(),
                ]);

            $sedeActualizada = DB::table('tbl_empresas_sede')->where('codigo_sede', $idSede)->first();

            return response()->json([
                'resultado' => 1,
                'message' => 'Sede actualizada exitosamente',
                'data' => $sedeActualizada
            ], 200);

        } catch (Throwable $e) {
            return response()->json(['message' => 'Error al actualizar sede'], 500);
        }
    }

    public function destroySede(Request $request, $idSede)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');

            // CORRECCIÓN: SINGULAR
            $affected = DB::table('tbl_empresas_sede')
                ->where('codigo_sede', $idSede)
                ->where('codigo_empresa', $codigoEmpresa)
                ->update([
                    'codigo_estado' => 0, 
                    'usuario_sistema' => $request->query('usuario_sistema'),
                    'fecha_sistema' => Carbon::now()
                ]);

            if ($affected === 0) {
                return response()->json(['message' => 'Sede no encontrada o ya eliminada'], 404);
            }

            return response()->json(['resultado' => 1, 'message' => 'Sede desactivada exitosamente'], 200);
        } catch (Throwable $e) {
            return response()->json(['message' => 'Error al eliminar sede'], 500);
        }
    }

    // =========================================================
    // CRUD FUNCIONARIOS
    // =========================================================

    public function storeFuncionario(GuardarFuncionarioRequest $request)
    {
        try {
            // Nota: Aquí sigue en PLURAL. Si falla, cambiar a 'tbl_empresas_funcionario'
            $id = DB::table('tbl_empresas_funcionarios')->insertGetId([
                'codigo_empresa'  => $request->input('codigo_empresa'),
                'nombres'         => $request->input('nombres'),
                'apellidos'       => $request->input('apellidos'),
                'cargo'           => $request->input('cargo'),
                'email'           => $request->input('email'),
                'telefono'        => $request->input('telefono'),
                'codigo_estado'   => 1,
                'usuario_sistema' => $request->input('usuario_sistema'),
                'fecha_sistema'   => Carbon::now(),
            ]);

            $funcionario = DB::table('tbl_empresas_funcionarios')->where('codigo_empresa_funcionario', $id)->first();

            return response()->json([
                'resultado' => 1,
                'message' => 'Funcionario creado exitosamente',
                'data' => $funcionario
            ], 201);
        } catch (Throwable $e) {
            return response()->json(['message' => 'Error al crear funcionario'], 500);
        }
    }

    public function updateFuncionario(GuardarFuncionarioRequest $request, $idFuncionario)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');

            $affected = DB::table('tbl_empresas_funcionarios')
                ->where('codigo_empresa_funcionario', $idFuncionario)
                ->where('codigo_empresa', $codigoEmpresa)
                ->update([
                    'nombres'         => $request->input('nombres'),
                    'apellidos'       => $request->input('apellidos'),
                    'cargo'           => $request->input('cargo'),
                    'email'           => $request->input('email'),
                    'telefono'        => $request->input('telefono'),
                    'usuario_sistema' => $request->query('usuario_sistema'),
                    'fecha_sistema'   => Carbon::now(),
                ]);

            if ($affected === 0) {
                return response()->json(['message' => 'Funcionario no encontrado'], 404);
            }

            $funcionario = DB::table('tbl_empresas_funcionarios')->where('codigo_empresa_funcionario', $idFuncionario)->first();

            return response()->json([
                'resultado' => 1,
                'message' => 'Funcionario actualizado',
                'data' => $funcionario
            ], 200);

        } catch (Throwable $e) {
            return response()->json(['message' => 'Error al actualizar funcionario'], 500);
        }
    }

    public function destroyFuncionario(Request $request, $idFuncionario)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');

            $affected = DB::table('tbl_empresas_funcionarios')
                ->where('codigo_empresa_funcionario', $idFuncionario)
                ->where('codigo_empresa', $codigoEmpresa)
                ->update([
                    'codigo_estado' => 0,
                    'usuario_sistema' => $request->query('usuario_sistema'),
                    'fecha_sistema' => Carbon::now()
                ]);

            if ($affected === 0) {
                return response()->json(['message' => 'Funcionario no encontrado'], 404);
            }

            return response()->json(['resultado' => 1, 'message' => 'Funcionario desactivado'], 200);
        } catch (Throwable $e) {
            return response()->json(['message' => 'Error al eliminar funcionario'], 500);
        }
    }

    /**
     * Dashboard con estadísticas
     */
    public function dashboard(Request $request)
    {
        // 1. PREPARACIÓN: OBTENER CONEXIÓN Y QUITAR PREFIJO 'lrvl_'
        $connection = DB::connection();
        $originalPrefix = $connection->getTablePrefix();
        $connection->setTablePrefix('');

        try {
            // 2. CORRECCIÓN DE CODIFICACIÓN (Añadido aquí)
            // Esto le dice a MySQL que todos los datos se deben manejar como UTF-8.
            DB::statement("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");

            // 3. Obtener ID (Simulación o Real)
            $codigoEmpresa = $request->query('codigo_empresa') ?? 1;

            if (!$codigoEmpresa) {
                return response()->json(['message' => 'Código de empresa inválido'], 400);
            }

            $stats = [];

            // =========================================================
            // CONSULTAS LIMPIAS (MISMA LÓGICA ANTERIOR)
            // =========================================================

            // 1. VACANTES ACTIVAS
            $stats['vacantes_activas'] = DB::table('tbl_empleo_vacantes')
                ->where('codigo_empresa', $codigoEmpresa)
                ->whereIn('codigo_estado', [1, 2])
                ->count();

            // 2. POSTULANTES NUEVOS (Estado 1)
            $stats['postulantes_nuevos'] = DB::table('tbl_empleo_postulaciones as p')
                ->join('tbl_empleo_vacantes as v', 'p.codigo_vacante', '=', 'v.codigo_vacante')
                ->where('v.codigo_empresa', $codigoEmpresa)
                ->where('p.codigo_estado', 1)
                ->count();

            // 3. PRESELECCIONADOS (Estado 2)
            $stats['preseleccionados'] = DB::table('tbl_empleo_postulaciones as p')
                ->join('tbl_empleo_vacantes as v', 'p.codigo_vacante', '=', 'v.codigo_vacante')
                ->where('v.codigo_empresa', $codigoEmpresa)
                ->where('p.codigo_estado', 2)
                ->count();

            // 4. REMITIDOS (Estado 3)
            $stats['remitidos'] = DB::table('tbl_empleo_postulaciones as p')
                ->join('tbl_empleo_vacantes as v', 'p.codigo_vacante', '=', 'v.codigo_vacante')
                ->where('v.codigo_empresa', $codigoEmpresa)
                ->where('p.codigo_estado', 3)
                ->count();

            // 5. LISTADO RECIENTE
            $postulantesRecientes = DB::table('tbl_empleo_postulaciones as p')
                ->join('tbl_empleo_vacantes as v', 'p.codigo_vacante', '=', 'v.codigo_vacante')
                ->join('tbl_egresados as e', 'p.codigo_egresado', '=', 'e.codigo_egresado')
                ->leftJoin('tbl_empleo_exportaciones_spe_estados as ep', 'p.codigo_estado', '=', 'ep.codigo_estado')
                ->where('v.codigo_empresa', $codigoEmpresa)
                ->where('p.codigo_estado', '!=', 0)
                ->select(
                    'e.nombres',
                    'e.apellidos',
                    'v.titulo as vacante_titulo',
                    'p.fecha_postulacion',
                    'ep.nombre as estado_nombre'
                )
                ->orderBy('p.fecha_postulacion', 'desc')
                ->limit(5)
                ->get();

            $data = [
                'stats' => $stats,
                'postulantesRecientes' => $postulantesRecientes
            ];

            // Limpieza UTF-8 (Esta línea ya no debería ser necesaria, pero la dejamos como fallback)
            $cleanUtf8 = function (&$item, $key) {
                if (is_string($item)) {
                    $item = mb_convert_encoding($item, 'UTF-8', 'UTF-8');
                }
            };
            array_walk_recursive($data, $cleanUtf8);

            return response()->json(['data' => $data], 200);
        } catch (Throwable $e) {
            Log::error("ERROR DASHBOARD: " . $e->getMessage());
            return response()->json([
                'message' => 'Error interno al cargar los datos',
                'debug_error' => $e->getMessage()
            ], 500);
        } finally {
            // RESTAURAR PREFIJO ORIGINAL
            $connection->setTablePrefix($originalPrefix);
        }
    }
}