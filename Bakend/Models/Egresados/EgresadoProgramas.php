<?php

namespace Modules\PortalEmpleo\Models\Egresados;

use Illuminate\Database\Eloquent\Model;

class EgresadoProgramas extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_academico_programas';
    protected $primaryKey = 'codigo_programa';
    public $timestamps = false;

    protected $fillable = [
        'codigo_programa',
        'codigo_modalidad_programa',
        'codigo_area_programa',
        'codigo_tipo_programa',
        'codigo_grupo_costo',
        'nombre',
        'titulo',
        'resolucion',
        'fecha_resolucion',
        'codigo_siet',
        'duracion',
        'numero_modulos',
        'minimo_modulos_requeridos_practica',
        'minimo_modulos_transversales_requeridos_practica',
        'total_horas',
        'total_horas_formacion',
        'total_horas_practicas',
        'numero_practicas_obligatorias',
        'requisitos',
        'edad_minima',
        'objetivo',
        'perfil_ocupacional',
        'perfil_ingreso',
        'perfil_egreso',
        'areas_desempeno_egreso',
        'observaciones',
        'nota',
        'requerimientos',
        'fecha_desde',
        'fecha_hasta',
        'codigo_estado',
        'id_subcentro',
        'solo_preinscripcion',
        'acepta_nuevos',
        'acepta_antiguos',
        'forma_pago_opcional',
        'minimo_estudiantes_auditoria_curricular',
        'permite_edicion_modulo_matricula',
        'codigo_avatracker'
    ];

    /**
     * Relación con egresados (tabla tbl_egresados).
     * Código en común: codigo_programa.
     */
    public function egresados()
    {
        return $this->hasMany(
            \Modules\PortalEmpleo\Models\Egresados\Egresado::class,
            'codigo_programa',
            'codigo_programa'
        );
    }
}
