<?php

namespace Modules\PortalEmpleo\Http\Requests\Empleo;

use Illuminate\Foundation\Http\FormRequest;

class CrearOrientacionRequest extends FormRequest
{
    /**
     * Determina si el usuario está autorizado para hacer esta petición.
     */
    public function authorize(): bool
    {
        // Aquí se podría validar que el usuario tenga el rol de "Prestador".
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
            'codigo_egresado' => 'required|integer|exists:base.tbl_egresados,codigo_egresado',
            'tipo'      => 'required|string|max:50',
            'modalidad' => 'required|string|in:PRESENCIAL,VIRTUAL',
            'fecha'     => 'required|date_format:Y-m-d H:i:s',
            'notas'     => 'nullable|string',
        ];
    }

    
    public function messages(): array
    {
        return [
            'codigo_egresado.required' => 'Debe especificar el egresado que recibió la orientación.',
            'codigo_egresado.integer'  => 'El código del egresado no es válido.',
            'codigo_egresado.exists'   => 'El egresado especificado no existe en la base de datos.',

            'tipo.required' => 'El tipo de orientación es obligatorio.',
            'tipo.string'   => 'El tipo de orientación debe ser texto.',
            'tipo.max'      => 'El tipo de orientación no puede exceder los 50 caracteres.',

            'modalidad.required' => 'La modalidad es obligatoria.',
            'modalidad.in'       => 'La modalidad seleccionada no es válida (solo PRESENCIAL o VIRTUAL).',

            'fecha.required'    => 'La fecha de la orientación es obligatoria.',
            'fecha.date_format' => 'La fecha debe tener el formato AAAA-MM-DD HH:MM:SS.',

            'notas.string' => 'Las notas deben ser texto.',
        ];
    }
}