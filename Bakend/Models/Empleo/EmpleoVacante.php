<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmpleoVacante extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_vacantes';
    protected $primaryKey = 'codigo_vacante';
    public $timestamps = false;

    protected $fillable = [
        'codigo_vacante_spe',
        'codigo_empresa',
        'codigo_tipo_contrato',
        'codigo_nivel_estudio',
        'codigo_sector_economico',
        'titulo',
        'descripcion',
        'cargo',
        'codigo_tipo_documento',
        'documento_identidad', // Se refiere al doc. de identidad del empleador
        'razon_social',
        'disciplina_profesion',
        'tipo_salario',
        'salario_min',
        'salario_max',
        'salario_texto',
        'experiencia_meses',
        'teletrabajo',
        'discapacidad',
        'url_detalle',
        'confidencialidad',
        'excepcion_publicacion',
        'fecha_publicacion',
        'fecha_cierre',
        'codigo_estado',
        'usuario_sistema',
        'fecha_sistema',
    ];

    // --- Relaciones "Pertenece a" (Belongs To) ---

    public function empresa()
    {
        return DB::table('tbl_empresas')
            ->where('codigo_empresa', $this->codigo_empresa);
    }

    public function tipoContrato()
    {
        return DB::table('tbl_items_tipo_contrato')
            ->where('codigo', $this->codigo_tipo_contrato);
    }

    public function nivelEstudio()
    {
        return DB::table('tbl_items_nivel_estudio')
            ->where('codigo', $this->codigo_nivel_estudio);
    }
    
    
    
    // --- Relaciones "Tiene Muchos" (Has Many) ---

    public function postulaciones()
    {
        return DB::table('tbl_empleo_postulaciones')
            ->where('codigo_vacante', $this->codigo_vacante);
    }

    public function remisiones()
    {
        return DB::table('tbl_empleo_remisiones')
            ->where('codigo_vacante', $this->codigo_vacante);
    }

    public function auditorias()
    {
        return DB::table('tbl_empleo_auditoria')
            ->where('codigo_vacante', $this->codigo_vacante);
    }

    public function exportaciones()
    {
        return DB::table('tbl_empleo_exportaciones_spe')
            ->where('codigo_vacante', $this->codigo_vacante);
    }

    public function municipios()
    {
        return DB::table('tbl_empleo_vacantes_municipios')
            ->where('codigo_vacante', $this->codigo_vacante);
    }
}