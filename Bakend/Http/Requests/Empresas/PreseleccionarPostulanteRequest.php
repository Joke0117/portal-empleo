<?php

namespace Modules\PortalEmpleo\Http\Requests\Empresas;

use Illuminate\Foundation\Http\FormRequest;

class PreseleccionarPostulanteRequest extends FormRequest
{
    /**
     * Determina si el usuario está autorizado para hacer esta petición.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'postulaciones'   => 'required|array|min:1',
            'postulaciones.*' => 'required|integer|exists:base.tbl_empleo_postulaciones,codigo_postulacion',
        ];
    }

    
    public function messages(): array
    {
        return [
            'postulaciones.required' => 'Debe seleccionar al menos una postulación.',
            'postulaciones.array'    => 'El formato de las postulaciones no es válido.',
            'postulaciones.min'      => 'Debe seleccionar al menos una postulación.',
            'postulaciones.*.required' => 'Cada postulación seleccionada debe tener un identificador.',
            'postulaciones.*.integer'  => 'El identificador de la postulación no es válido.',
            'postulaciones.*.exists'   => 'Una de las postulaciones seleccionadas no existe o ya ha sido procesada.',
        ];
    }
}