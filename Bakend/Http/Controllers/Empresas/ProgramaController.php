<?php

namespace App\Http\Controllers;

use App\Models\AcademicoPrograma;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProgramaController extends Controller
{
    public function getProgramas(Request $request)
    {
        // 🛑 CORRECCIÓN: Usamos DB::connection('base') para evitar el prefijo 'lrvl_'
        $programas = DB::connection('base')
            ->table('tbl_academico_programas')
            ->select([
                DB::raw("codigo_programa as value"),
                DB::raw("CONCAT(titulo, ' - ', nombre) as text"),
            ])
            ->orderBy('text')
            ->get();

        // Devolver la respuesta en el formato esperado por el frontend
        return response()->json([
            'resultado' => 1,
            'data' => $programas
        ]);
    }
}
