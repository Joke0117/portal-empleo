<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmpleoRemisionDetalle extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_remisiones_detalles';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'codigo_remision', 
        'codigo_postulacion', 
        'codigo_estado',
        'usuario_sistema',
        'fecha_sistema',
    ];

    // --- Relaciones "Pertenece a" (Belongs To) ---

    public function remision()
    {
        return DB::table('tbl_empleo_remisiones')
            ->where('codigo_remision', $this->codigo_remision);
    }

    public function postulacion()
    {
        return DB::table('tbl_empleo_postulaciones')
            ->where('codigo_postulacion', $this->codigo_postulacion);
    }
}