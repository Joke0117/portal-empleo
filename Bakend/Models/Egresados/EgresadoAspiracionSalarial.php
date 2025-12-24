<?php

namespace Modules\PortalEmpleo\Models\Egresados;

use Illuminate\Database\Eloquent\Model;

class EgresadoAspiracionSalarial extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_egresados_aspiracion_salarial';
    protected $primaryKey = 'codigo'; 
    public $timestamps = false;

    protected $fillable = [
        'descripcion',
    ];
}