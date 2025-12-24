<?php

namespace Modules\PortalEmpleo\Empleo\Http\Requests\Empleo;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class CrearRemisionRequest extends FormRequest
{
    /**
     * Determina si el usuario está autorizado para hacer esta petición.
     */
    public function authorize(): bool
    {
        // En un caso real, aquí se validaría que el usuario tenga el rol de "Prestador".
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
            'codigo_vacante'   => 'required|integer|exists:base.tbl_empleo_vacantes,codigo_vacante',
            'postulaciones'    => 'required|array|min:1',
            'postulaciones.*'  => [
                'required',
                'integer',
                'exists:base.tbl_empleo_postulaciones,codigo_postulacion',
                // Regla personalizada para asegurar que la postulación pertenece a la vacante correcta
                function ($attribute, $value, $fail) {
                    $postulacionValida = DB::table('tbl_empleo_postulaciones')
                        ->where('codigo_postulacion', $value)
                        ->where('codigo_vacante', $this->input('codigo_vacante'))
                        ->exists();

                    if (!$postulacionValida) {
                        $index = explode('.', $attribute)[1];
                        $fail("La postulación #".($index + 1)." no pertenece a la vacante especificada.");
                    }
                },
            ],
            'observaciones'    => 'nullable|string',
        ];
    }

    
    public function messages(): array
    {
        return [
            'codigo_vacante.required' => 'Debe especificar la vacante para la cual se está haciendo la remisión.',
            'codigo_vacante.integer'  => 'El código de la vacante no es válido.',
            'codigo_vacante.exists'   => 'La vacante especificada no existe.',

            'postulaciones.required' => 'Debe seleccionar al menos una postulación para incluir en la remisión.',
            'postulaciones.array'    => 'El formato de las postulaciones no es válido.',
            'postulaciones.min'      => 'Debe seleccionar al menos una postulación.',
            
            'postulaciones.*.required' => 'Cada postulación seleccionada debe tener un identificador.',
            'postulaciones.*.integer'  => 'El identificador de una de las postulaciones no es válido.',
            'postulaciones.*.exists'   => 'Una de las postulaciones seleccionadas no existe.',

            'observaciones.string'   => 'Las observaciones deben ser texto.',
        ];
    }
}