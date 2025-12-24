<?php

namespace Modules\Recursos\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MantenimientoCorrectivo extends Model
{
    protected $connection = 'recursos';    
    protected $table = 'tbl_mtto_correctivo_registro';
    protected $primaryKey = 'codigo_reporte';
    public $timestamps = false;
    

    protected $fillable = [
        'codigo_tipo', 
        'fecha', 
        'codigo_locacion', 
        'codigo_causa', 
        'situacion', 
        'codigo_institucion', 
        'fecha_limite_reparacion', 
        'usuario_sistema', 
        'posicion_lista', 
        'codigo_estado'
    ];

    // Relación con los recursos afectados
    public function recursosAfectados()
    {
        return DB::table('tbl_mtto_correctivo_recursos_afectados')
            ->where('codigo_reporte', $this->codigo_reporte);
    }

    // Relación con los archivos asociados
    public function archivos()
    {
        return DB::table('tbl_mtto_correctivo_archivo')
            ->where('codigo_reporte', $this->codigo_reporte);
    }
}