<?php

namespace Modules\Recursos\Models;

use Illuminate\Database\Eloquent\Model;

class MantenimientoCorrectivoSeguimiento extends Model
{
    protected $connection = 'recursos';        
    protected $table = 'tbl_mtto_correctivo_seguimiento';
    protected $primaryKey = 'codigo_seguimiento';
    public $timestamps = false;

    protected $fillable = [
        'codigo_reporte',
        'descripcion',
        'tipo_seguimiento',
        'usuario_sistema',
        'fecha_sistema',
    ];


}
