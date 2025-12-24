<?php

namespace Modules\PortalEmpleo\Http\Requests\Egresados;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\PortalEmpleo\Models\Egresados\EgresadoDatoPersonal;
use Modules\PortalEmpleo\Models\Egresados\EgresadoFormacion;
use Illuminate\Auth\Access\AuthorizationException;

class CrearPostulacionRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        $codigoEgresado = $this->input('codigo_egresado');
        if (!$codigoEgresado) {
            return false;
        }

        $perfil = EgresadoDatoPersonal::where('codigo_egresado', $codigoEgresado)->first();

        if (!$perfil) {
            return false;
        }

        $camposPersonalesRequeridos = [
            'fecha_nacimiento',
            'codigo_pais_nacimiento', 'codigo_departamento_nacimiento', 'codigo_municipio_nacimiento',
            'codigo_genero',
            'codigo_pais_residencia', 'codigo_departamento_residencia', 'codigo_municipio_residencia',
            'telefono_movil',
            'email',
            'codigo_aspiracion_salarial'
        ];

        foreach ($camposPersonalesRequeridos as $campo) {
            if (empty($perfil->$campo)) {
                return false;
            }
        }

        $tieneFormacion = EgresadoFormacion::where('codigo_egresado', $codigoEgresado)
                                            ->where('codigo_estado', 1)
                                            ->exists();

        if (!$tieneFormacion) {
            return false;
        }

        return true;
    }

    protected function failedAuthorization()
    {
        throw new AuthorizationException('Debes completar tu hoja de vida (Datos Personales, Aspiración Salarial y al menos una Formación Académica) antes de poder postularte.');
    }

    public function rules(): array
    {
        $codigoEgresado = $this->input('codigo_egresado');

        return [
            'codigo_vacante' => [
                'required',
                'integer',
                Rule::exists('base.tbl_empleo_vacantes', 'codigo_vacante')->where(function ($query) {
                    $query->where('codigo_estado', 1); // Solo postular a vacantes activas
                }),
                
                Rule::unique('base.tbl_empleo_postulaciones')->where(function ($query) use ($codigoEgresado) {
                    return $query->where('codigo_egresado', $codigoEgresado);
                }),
            ],
            
            'codigo_egresado' => 'required|integer',
            'usuario_sistema' => 'required|integer',
        ];
    }

    protected function prepareForValidation()
    {
        if ($this->route('codigoVacante')) {
            $this->merge(['codigo_vacante' => $this->route('codigoVacante')]);
        }
    }

    public function messages(): array
    {
         return [
            'codigo_vacante.required' => 'El código de la vacante es requerido.',
            'codigo_vacante.integer' => 'El código de la vacante no es válido.',
            'codigo_vacante.exists' => 'La vacante a la que intentas postularte no existe o no está activa.',
            'codigo_vacante.unique' => 'Ya te has postulado a esta vacante.',
            'codigo_egresado.required' => 'El código de egresado es requerido (body).',
            'usuario_sistema.required' => 'El usuario de sistema es requerido (body).',
        ];
    }
}