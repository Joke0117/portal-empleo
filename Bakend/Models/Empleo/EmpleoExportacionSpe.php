<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmpleoExportacionSpe extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_exportaciones_spe';
    protected $primaryKey = 'codigo_exportacion';
    public $timestamps = false;

    protected $fillable = [
        'codigo_vacante', 
        'tipo_exportacion', 
        'fecha_corte', 
        'nombre_archivo', 
        'ruta_archivo', 
        'total_registro', 
        'medio', 
        'log_mensaje', 
        'codigo_estado', 
        'usuario_sistema', 
        'fecha_sistema',
    ];
    
    // --- Relaciones "Pertenece a" (Belongs To) ---

    public function vacante()
    {
        return DB::table('tbl_empleo_vacantes')
            ->where('codigo_vacante', $this->codigo_vacante);
    }
    
    public function estadoExportacion()
    {
        return DB::table('tbl_empleo_exportaciones_spe_estados')
            ->where('codigo_estado', $this->codigo_estado);
    }
}