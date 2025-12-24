<?php

namespace Modules\PortalEmpleo\Models\Egresados;

use Illuminate\Database\Eloquent\Model;

class EgresadoExperiencia extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_egresados_experiencia';
    protected $primaryKey = 'codigo_experiencia';
    public $timestamps = false;

    protected $fillable = [
        'codigo_egresado',
        'perfil',
        'empresa',
        'nombre_cargo',
        'ocupacion',
        'codigo_pais',
        'codigo_departamento',
        'codigo_municipio',
        'fecha_inicio',
        'fecha_finalizacion',
        'total_meses',
        'funciones',
        'codigo_estado',
        'usuario_sistema',
        'fecha_sistema',
    ];
}