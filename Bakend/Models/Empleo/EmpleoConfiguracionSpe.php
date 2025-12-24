<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;

class EmpleoConfiguracionSpe extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_configuraciones_spe';
    protected $primaryKey = 'codigo_configuracion';
    public $timestamps = false;

    protected $fillable = [
        'codigo_plataforma',
        'codigo_punto_atencion',
        'medio_transmision',
        'logo_url',
        'activo',
    ];
}