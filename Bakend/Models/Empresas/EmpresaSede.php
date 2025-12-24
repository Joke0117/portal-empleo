<?php

namespace Modules\PortalEmpleo\Models\Empresas;

use Illuminate\Database\Eloquent\Model;

class EmpresaSede extends Model
{
     
    protected $connection = 'base';

    protected $table = 'tbl_empresas_sede';

    protected $primaryKey = 'codigo_sede';
    public $timestamps = false;

    
    protected $fillable = [
        'codigo_empresa',
        'nombre',
        'codigo_municipio',
        'direccion',
        'telefono',
        'codigo_estado',
        'usuario_sistema',
        'fecha_sistema',
    ];
}