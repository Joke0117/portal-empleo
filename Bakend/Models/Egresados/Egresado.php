<?php

namespace Modules\PortalEmpleo\Models\Egresados;

use Illuminate\Database\Eloquent\Model;

class Egresado extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_egresados_datos_personales';
    protected $primaryKey = 'codigo_egresado';
    public $timestamps = false;

    protected $fillable = [
        'codigo_egresado',
        'codigo_tipo_documento',
        'documento_identidad',
        'codigo_genero',
        'codigo_aspiracion_salarial',
        'nombres',
        'apellidos',
        'fecha_nacimiento',
        'codigo_pais_nacimiento',
        'codigo_departamento_nacimiento',
        'codigo_municipio_nacimiento',
        'codigo_pais_residencia',
        'codigo_departamento_residencia',
        'codigo_municipio_residencia',
        'telefono_fijo',
        'telefono_movil',
        'codigo_origen_direccion',
        'codigo_tipo_direccion',
        'direccion_calle',
        'direccion_casa',
        'email',
        'perfil_profesional',
        'codigo_estado',
        'usuario_sistema',
        'fecha_sistema',
    ];
    public function aspiracionSalarial()
    {
        return DB::table('tbl_egresados_aspiracion_salarial')
            ->where('codigo', $this->codigo_aspiracion_salarial);
    }
    public function formaciones()
    {
        return $this->hasMany(EgresadoFormacion::class, 'codigo_egresado', 'codigo_egresado');
    }
    public function experiencias()
    {
        // Asume que la clave externa 'codigo_egresado' es correcta para ambos modelos
        return $this->hasMany(EgresadoExperiencia::class, 'codigo_egresado', 'codigo_egresado');
    }
}
