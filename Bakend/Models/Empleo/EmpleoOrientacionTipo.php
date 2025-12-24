<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;

class EmpleoOrientacionTipo extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_orientaciones_tipos';
    protected $primaryKey = 'codigo_tipo_orientacion';
    public $timestamps = false;

    protected $fillable = [
        'nombre'
    ];
}
