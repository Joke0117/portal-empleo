<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmpleoPostulacion extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_postulaciones';
    protected $primaryKey = 'codigo_postulacion';
    public $timestamps = false;

    protected $fillable = [
        'codigo_vacante',
        'codigo_egresado',
        'fecha_postulacion',
        'codigo_usuario_gestion',
        'codigo_estado_postulacion',
        'codigo_estado',
        'usuario_sistema',
        'fecha_sistema',
    ];

    // --- Relaciones "Pertenece a" (Belongs To) ---

    public function vacante()
    {
        return DB::table('tbl_empleo_vacantes')
            ->where('codigo_vacante', $this->codigo_vacante);
    }

    // --- Relación "Tiene Muchos" (Has Many) ---

    public function remisionDetalles()
    {
        return DB::table('tbl_empleo_remisiones_detalles')
            ->where('codigo_postulacion', $this->codigo_postulacion);
    }
}
