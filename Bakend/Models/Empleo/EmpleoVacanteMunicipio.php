<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmpleoVacanteMunicipio extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_vacantes_municipios';
    protected $primaryKey = 'codigo_vacante_municipio';
    public $timestamps = false;

    protected $fillable = [
        'codigo_vacante',
        'codigo_municipio',
        'codigo_estado',
        'usuario_sistema',
        'fecha_sistema',
    ];

    public function vacante()
    {
        return DB::table('tbl_empleo_vacantes')
            ->where('codigo_vacante', $this->codigo_vacante);
    }
}