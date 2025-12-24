<?php

namespace Modules\PortalEmpleo\Models\Egresados;

use Illuminate\Database\Eloquent\Model;

class EgresadoFormacion extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_egresados_formacion';
    protected $primaryKey = 'codigo_formacion';
    public $timestamps = false;

    protected $fillable = [
        'codigo_egresado',
        'codigo_nivel_estudio',
        'titulo',
        'institucion',
        'fecha_inicio',
        'fecha_finalizacion',
        'codigo_pais',
        'profesion',
        'codigo_estado',
        'usuario_sistema',
    ];

    // Relación con Egresado (asumiendo que Egresado es tu modelo principal)
    public function egresado()
    {
        return $this->belongsTo(Egresado::class, 'codigo_egresado', 'codigo_egresado');
    }
}
