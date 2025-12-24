<?php

namespace Modules\Recursos\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

use Modules\Recursos\Models\MantenimientoCorrectivo;

use Modules\Recursos\Http\Requests\MantenimientoCorrectivoRequest;

class MantenimientoCorrectivoController extends Controller
{
    // Mostrar una lista de todos los registros, incluyendo recursos y archivos
    public function index()
    {
        $registros = MantenimientoCorrectivo::all();
        
        // Agregar los recursos afectados y archivos a cada registro
        foreach ($registros as $registro) {
            $registro->recursos_afectados = $registro->recursosAfectados()->get();
            $registro->archivos = $registro->archivos()->get();
        }

        return response()->json([
            'message' => 'Registros listados con éxito',
            'data' => $registros
        ], 200);         
    }

    // Almacenar un nuevo registro, incluyendo recursos afectados y archivos
    public function store(MantenimientoCorrectivoRequest $request)
    {

        log::info($request);

        // Obtener el codigo_causa desde el request
        $codigoCausa = $request->input('codigo_causa');

        // Realizar la consulta en la base de datos para obtener el codigo_tipo
        $codigoTipo = DB::connection(MantenimientoCorrectivo::getModel()->getConnectionName())->table('tbl_mtto_correctivo_causas as c')
            ->join('tbl_mtto_correctivo_causas_tipos as ct', 'c.codigo_tipo_causa', '=', 'ct.codigo_tipo_causa')
            ->where('c.codigo_causa', $codigoCausa)
            ->value('ct.codigo_tipo');

        // Validar si se encontró un tipo asociado
        if (is_null($codigoTipo)) {
            return response()->json([
                'message' => 'No se encontró un tipo asociado para el código de causa proporcionado.'
            ], 404); 
        }

        // Asignar codigo_tipo al request
        $request->merge(['codigo_tipo' => $codigoTipo]);

        // Verificar si ya existe el registro basado en los campos únicos
        $existingRecord = MantenimientoCorrectivo::where('fecha', $request['fecha'])
        ->where('codigo_locacion', $request['codigo_locacion'] ?? null)
        ->where('codigo_causa', $request['codigo_causa'] ?? null)
        ->where('situacion', $request['situacion'] ?? null)
        ->where('usuario_sistema', $request['usuario_sistema'] ?? null)
        ->first();

        if ($existingRecord) {
            return response()->json([
                'message' => 'El registro ya existe',
                'data' => $existingRecord
            ], 409); // Código 409: Conflicto
        }        

        // Crear el registro
        $registro = MantenimientoCorrectivo::create($request->all());

        // Guardar los recursos afectados
        if ($request->has('recursos_afectados')) {
            foreach ($request->recursos_afectados as $codigo_recurso) {
                DB::connection('recursos')->table('tbl_mtto_correctivo_recursos_afectados')->insert([
                    'codigo_reporte' => $registro->codigo_reporte,
                    'codigo_recurso' => $codigo_recurso
                ]);
            }
        }

        // Guardar los archivos relacionados
        if ($request->hasFile('archivos')) {

            $f=1;

            foreach ($request->file('archivos') as $archivo) {

                $nombreArchivo = "mtto_" . $registro->codigo_reporte . "_" . $f . "." . $archivo->extension();
                $archivo->storeAs('recursos/mantenimiento', $nombreArchivo, 'webinca');
                
                DB::connection('recursos')->table('tbl_mtto_correctivo_archivo')->insert([
                    'codigo_reporte' => $registro->codigo_reporte,
                    'nombre_archivo' => $nombreArchivo
                ]);

                $f++;

            }
        }

        return response()->json([
            'message' => 'Registro creado con éxito',
            'data' => $registro
        ], 200); 

    }

    // Mostrar un registro específico, incluyendo recursos afectados y archivos
    public function show($id)
    {
        $registro = MantenimientoCorrectivo::find($id);
        if (!$registro) {
            return response()->json([
                'message' => 'Registro no encontrado'
            ], 404);
        }

        // Obtener los recursos afectados y archivos
        $registro->recursos_afectados = $registro->recursosAfectados()->get();
        $registro->archivos = $registro->archivos()->get();

        return response()->json([
            'message' => 'Registro listado con éxito',
            'data' => $registro
        ], 200); 
    }

    // Actualizar un registro existente, incluyendo recursos afectados y archivos
    public function update(MantenimientoCorrectivoRequest $request, $id)
    {
        $registro = MantenimientoCorrectivo::find($id);
        if (!$registro) {
            return response()->json([
                'message' => 'Registro no encontrado'
            ], 404);
        }

        // Obtener el codigo_causa desde el request
        $codigoCausa = $request->input('codigo_causa');

        // Realizar la consulta en la base de datos para obtener el codigo_tipo
        $codigoTipo = DB::connection(MantenimientoCorrectivo::getModel()->getConnectionName())->table('tbl_mtto_correctivo_causas as c')
            ->join('tbl_mtto_correctivo_causas_tipos as ct', 'c.codigo_tipo_causa', '=', 'ct.codigo_tipo_causa')
            ->where('c.codigo_causa', $codigoCausa)
            ->value('ct.codigo_tipo');

        // Validar si se encontró un tipo asociado
        if (is_null($codigoTipo)) {
            return response()->json([
                'message' => 'No se encontró un tipo asociado para el código de causa proporcionado.'
            ], 404);
        }

        // Asignar codigo_tipo al request
        $request->merge(['codigo_tipo' => $codigoTipo]);

        // Actualizar el registro
        $registro->update($request->all());

        // Actualizar los recursos afectados
        if ($request->has('recursos_afectados')) {
            DB::table('tbl_mtto_correctivo_recursos_afectados')
                ->where('codigo_reporte', $id)
                ->delete();

            foreach ($request->recursos_afectados as $codigo_recurso) {
                DB::table('tbl_mtto_correctivo_recursos_afectados')->insert([
                    'codigo_reporte' => $id,
                    'codigo_recurso' => $codigo_recurso
                ]);
            }
        }

        // Actualizar los archivos relacionados
        if ($request->hasFile('archivo')) {
            foreach ($request->file('archivo') as $archivo) {
                $nombreArchivo = $archivo->store('recursos/mantenimiento', 'webinca');
                DB::table('tbl_mtto_correctivo_archivo')->insert([
                    'codigo_reporte' => $id,
                    'nombre_archivo' => $nombreArchivo
                ]);
            }
        }

        return response()->json([
            'message' => 'Registro actualizado con éxito',
            'data' => $registro
        ], 200); 
        
    }

    // Eliminar un registro, incluyendo recursos afectados y archivos
    public function destroy($id)
    {
        $registro = MantenimientoCorrectivo::find($id);
        if (!$registro) {
            return response()->json([
                'message' => 'Registro no encontrado'
            ], 404);
        }

        // Eliminar los recursos afectados
        DB::table('tbl_mtto_correctivo_recursos_afectados')
            ->where('codigo_reporte', $id)
            ->delete();

        // Eliminar los archivos asociados
        $archivos = DB::table('tbl_mtto_correctivo_archivo')
            ->where('codigo_reporte', $id)
            ->get();

        foreach ($archivos as $archivo) {
            Storage::delete($archivo->nombre_archivo);
        }

        DB::table('tbl_mtto_correctivo_archivo')
            ->where('codigo_reporte', $id)
            ->delete();

        // Eliminar el registro principal
        $registro->delete();

        return response()->json([
            'message' => 'Registro eliminado'
        ], 200);
    }
} 