<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;

class EmpleoExportacionSpeEstado extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_exportaciones_spe_estados';
    protected $primaryKey = 'codigo_estado';
    public $timestamps = false;
    protected $fillable = [
        'nombre'
    ];
}