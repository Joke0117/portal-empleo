<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmpleoRemision extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_remisiones';
    protected $primaryKey = 'codigo_remision';
    public $timestamps = false;

    protected $fillable = [
        'codigo_empresa', 
        'codigo_vacante', 
        'fecha_envio',
        'codigo_usuario_envio', 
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
    
    // --- Relaciones "Tiene Muchos" (Has Many) ---
    
    public function detalles()
    {
        return DB::table('tbl_empleo_remisiones_detalles')
            ->where('codigo_remision', $this->codigo_remision);
    }
}