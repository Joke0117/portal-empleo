<?php

namespace Modules\Recursos\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

use Modules\Recursos\Models\MantenimientoCorrectivo;
use Modules\Recursos\Models\MantenimientoCorrectivoSeguimiento; 


class MantenimientoCorrectivoSeguimientoController extends Controller
{
    // Obtener tipos de seguimiento
    public function obtenerTiposSeguimiento()
    {
        $tipos = DB::table('tbl_mtto_correctivo_tipo_seguimiento')->get();
        return response()->json($tipos);
    }

    // Crear un seguimiento para un reporte de mantenimiento
    public function crearSeguimiento(Request $request, $codigoReporte)
    {
        $request->validate([
            'descripcion' => 'required|string|max:255',
            'tipo_seguimiento' => 'required|integer|exists:tbl_mtto_correctivo_tipo_seguimiento,codigo_tipo_seguimiento',
            'usuario_sistema' => 'required|integer',
        ]);

        // Crear un nuevo seguimiento usando el modelo
        MantenimientoCorrectivoSeguimiento::create([
            'codigo_reporte' => $codigoReporte,
            'descripcion' => $request->descripcion,
            'tipo_seguimiento' => $request->tipo_seguimiento,
            'usuario_sistema' => $request->usuario_sistema,
            'fecha_sistema' => Carbon::now(),
        ]);

        return response()->json(['message' => 'Seguimiento creado exitosamente']);
    }

    // Obtener seguimientos de un reporte de mantenimiento
    public function obtenerSeguimientos($codigoReporte)
    {
        $seguimientos = MantenimientoCorrectivoSeguimiento::where('codigo_reporte', $codigoReporte)->get();
        return response()->json($seguimientos);
    }

    // Realizar el cierre de un reporte de mantenimiento
    public function cerrarReporte(Request $request, $codigoReporte)
    {
        $request->validate([
            'descripcion' => 'required|string|max:255',
            'usuario_sistema' => 'required|integer',
        ]);

        // Insertar el cierre en la tabla de seguimientos usando el modelo
        MantenimientoCorrectivoSeguimiento::create([
            'codigo_reporte' => $codigoReporte,
            'descripcion' => $request->descripcion,
            'tipo_seguimiento' => 2, // Código para el tipo "Cierre"
            'usuario_sistema' => $request->usuario_sistema,
            'fecha_sistema' => Carbon::now(),
        ]);

        // Actualizar el estado del reporte de mantenimiento a cerrado
        DB::table('tbl_mtto_correctivo_registro')
            ->where('codigo_reporte', $codigoReporte)
            ->update(['codigo_estado' => 1]); // Asumiendo que 1 es el estado cerrado

        return response()->json(['message' => 'Reporte cerrado exitosamente']);
    }
}