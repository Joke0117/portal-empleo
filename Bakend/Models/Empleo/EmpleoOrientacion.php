<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmpleoOrientacion extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_orientaciones';
    protected $primaryKey = 'codigo_orientacion';
    public $timestamps = false;

    protected $fillable = [ 
        'codigo_egresado', 
        'codigo_tipo_orientacion', 
        'codigo_modalidad_orientacion', 
        'codigo_asesor', 
        'fecha', 
        'notas', 
        'codigo_estado',
        'usuario_sistema',
        'fecha_sistema',
     ];
}