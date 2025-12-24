<?php

namespace Modules\PortalEmpleo\Models\Empleo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmpleoAuditoria extends Model
{
    protected $connection = 'base';
    protected $table = 'tbl_empleo_auditorias';
    protected $primaryKey = 'codigo_auditoria';
    public $timestamps = false;

    protected $fillable = [
        'codigo_vacante',
        'tabla',
        'codigo_valor',
        'datos_antes',
        'datos_despues',
        'codigo_usuario',
        'fecha',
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
}
