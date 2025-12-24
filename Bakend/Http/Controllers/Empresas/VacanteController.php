<?php

namespace Modules\PortalEmpleo\Http\Controllers\Empresas;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Carbon\Carbon;
use Throwable;

use Modules\PortalEmpleo\Http\Requests\Empresas\GuardarVacanteRequest;
use Modules\PortalEmpleo\Http\Requests\Empresas\ActualizarVacanteRequest;

use Modules\PortalEmpleo\Models\Empleo\EmpleoVacante;
use Modules\PortalEmpleo\Models\Empleo\EmpleoVacanteMunicipio;

class VacanteController extends Controller
{
    /** INDEX: Lista paginada de vacantes */
    public function index(Request $request)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');
            if (!$codigoEmpresa) {
                return response()->json(['message' => 'El código de la empresa es requerido en la URL'], 400);
            }

            $vacantes = EmpleoVacante::where('codigo_empresa', $codigoEmpresa)
                ->orderBy('fecha_publicacion', 'desc')
                ->paginate(15);

            return response()->json($vacantes, 200);
        } catch (Throwable $e) {
            Log::error("Error en VacanteController@index: " . $e->getMessage());
            return response()->json([
                'message' => 'Error interno al obtener las vacantes',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /** STORE: Crear vacante */
    public function store(GuardarVacanteRequest $request)
    {
        try {
            $validated = $request->validated();
            $vacante = null;

            $codigoEmpresa = $request->input('codigo_empresa');
            $usuarioSistema = $request->input('usuario_sistema');

            DB::transaction(function () use ($validated, $codigoEmpresa, $usuarioSistema, &$vacante) {

                $nombreEmpresa = DB::connection('base')
                    ->table('tbl_empresas')
                    ->where('codigo_empresa', $codigoEmpresa)
                    ->value('nombre');

                $base = array_merge($validated, [
                    'codigo_empresa' => $codigoEmpresa,
                    'usuario_sistema' => $usuarioSistema,
                    'fecha_sistema' => Carbon::now(),
                    'codigo_estado' => 1,
                    'razon_social' => $nombreEmpresa ?? $validated['razon_social']
                ]);

                unset($base['municipios']);

                $vacante = EmpleoVacante::create($base);

                foreach ($validated['municipios'] as $m) {
                    EmpleoVacanteMunicipio::create([
                        'codigo_vacante' => $vacante->codigo_vacante,
                        'codigo_municipio' => $m
                    ]);
                }
            });

            return response()->json(['message' => 'Vacante creada exitosamente', 'data' => $vacante], 201);
        } catch (Throwable $e) {
            Log::error("Error en VacanteController@store: {$e->getMessage()}");
            return response()->json([
                'message' => 'Error interno al crear la vacante',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /** SHOW: Mostrar vacante */
    public function show(Request $request, $id)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');
            if (!$codigoEmpresa) {
                return response()->json(['message' => 'El código de la empresa es requerido en la URL'], 400);
            }

            $vacante = DB::table('tbl_empleo_vacantes as v')
                ->join('tbl_empresas as e', 'v.codigo_empresa', '=', 'e.codigo_empresa')
                ->leftJoin('tbl_items_tipo_contrato as tc', 'v.codigo_tipo_contrato', '=', 'tc.codigo')
                ->leftJoin('tbl_items_nivel_estudio as ne', 'v.codigo_nivel_estudio', '=', 'ne.codigo')
                ->leftJoin('tbl_items_sector_economico as se', 'v.codigo_sector_economico', '=', 'se.codigo')
                ->where('v.codigo_vacante', $id)
                ->where('v.codigo_empresa', $codigoEmpresa)
                ->select(
                    'v.*',
                    'e.nombre as nombre_empresa',
                    'tc.nombre as tipo_contrato_nombre',
                    'ne.nombre as nivel_estudio_nombre',
                    'se.nombre as sector_economico_nombre'
                )
                ->first();

            if (!$vacante) {
                return response()->json(['message' => 'Vacante no encontrada o no pertenece a tu empresa'], 404);
            }

            $municipios = DB::table('tbl_empleo_vacantes_municipios as vm')
                ->join('tbl_items_municipios as m', 'vm.codigo_municipio', '=', 'm.codigo_municipio')
                ->where('vm.codigo_vacante', $id)
                ->select('vm.codigo_municipio', 'm.nombre as nombre_municipio')
                ->get()
                ->toArray();

            $v = (object) $vacante;
            $v->municipios = $municipios;

            return response()->json(['data' => $v], 200);
        } catch (Throwable $e) {
            Log::error("Error en VacanteController@show: {$e->getMessage()}");
            return response()->json([
                'message' => 'Error interno al obtener la vacante',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /** UPDATE: Actualizar vacante */
    public function update(ActualizarVacanteRequest $request, $id)
    {
        try {
            $validated = $request->validated();
            $codigoEmpresa = $request->query('codigo_empresa');
            $usuarioSistema = $request->query('usuario_sistema');

            if (!$codigoEmpresa || !$usuarioSistema) {
                return response()->json(['message' => 'Los códigos de empresa y usuario son requeridos'], 400);
            }

            $vacante = EmpleoVacante::where('codigo_vacante', $id)
                ->where('codigo_empresa', $codigoEmpresa)
                ->firstOrFail();

            DB::transaction(function () use ($validated, $codigoEmpresa, $usuarioSistema, $vacante) {

                $nombreEmpresa = DB::connection('base')
                    ->table('tbl_empresas')
                    ->where('codigo_empresa', $codigoEmpresa)
                    ->value('nombre');

                $base = array_merge($validated, [
                    'usuario_sistema' => $usuarioSistema,
                    'fecha_sistema' => Carbon::now(),
                    'razon_social' => $nombreEmpresa ?? ($validated['razon_social'] ?? $vacante->razon_social)
                ]);

                unset($base['municipios']);

                $vacante->update($base);

                $nuevos = $validated['municipios'];

                EmpleoVacanteMunicipio::where('codigo_vacante', $vacante->codigo_vacante)
                    ->whereNotIn('codigo_municipio', $nuevos)
                    ->update([
                        'codigo_estado' => 0,
                        'usuario_sistema' => $usuarioSistema,
                        'fecha_sistema' => Carbon::now(),
                    ]);

                foreach ($nuevos as $m) {
                    EmpleoVacanteMunicipio::updateOrCreate(
                        [
                            'codigo_vacante' => $vacante->codigo_vacante,
                            'codigo_municipio' => $m,
                        ],
                        [
                            'codigo_estado' => 1,
                            'usuario_sistema' => $usuarioSistema,
                            'fecha_sistema' => Carbon::now(),
                        ]
                    );
                }
            });

            $vacante->refresh();

            return response()->json(['message' => 'Vacante actualizada exitosamente', 'data' => $vacante], 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Vacante no encontrada o no pertenece a la empresa'], 404);
        } catch (Throwable $e) {
            Log::error("Error en VacanteController@update: {$e->getMessage()}");
            return response()->json([
                'message' => 'Error interno al actualizar la vacante',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /** DESTROY: Desactivar vacante */
    public function destroy(Request $request, $id)
    {
        try {
            $codigoEmpresa = $request->query('codigo_empresa');
            $usuarioSistema = $request->query('usuario_sistema');

            if (!$codigoEmpresa || !$usuarioSistema) {
                return response()->json(['message' => 'Los códigos de empresa y usuario son requeridos'], 400);
            }

            $vacante = EmpleoVacante::where('codigo_vacante', $id)
                ->where('codigo_empresa', $codigoEmpresa)
                ->first();

            if (!$vacante) {
                return response()->json(['message' => 'Vacante no encontrada o no pertenece a la empresa'], 404);
            }

            if ($vacante->codigo_estado == 0) {
                return response()->json(['message' => 'Esta vacante ya está desactivada'], 409);
            }

            $vacante->update([
                'codigo_estado' => 0,
                'usuario_sistema' => $usuarioSistema,
                'fecha_sistema' => Carbon::now(),
            ]);

            return response()->json(['message' => 'Vacante desactivada exitosamente'], 200);
        } catch (Throwable $e) {
            Log::error("Error en VacanteController@destroy: {$e->getMessage()}");
            return response()->json([
                'message' => 'Error interno al desactivar la vacante',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
