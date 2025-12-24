<?php

namespace Modules\PortalEmpleo\Http\Requests\Empresas;

use Illuminate\Foundation\Http\FormRequest;

class BusquedaOferenteRequest extends FormRequest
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
            'palabra_clave' => 'nullable|string|max:100',
            'nivel_estudio' => 'nullable|integer|exists:base.tbl_items_nivel_estudio,codigo',
            'profesion' => 'nullable|string|max:150',
            'experiencia_min' => 'nullable|integer|min:0',
            'municipio' => 'nullable|string|max:5|exists:base.tbl_items_municipios,codigo_municipio',
            'aspiracion_max' => 'nullable|integer|min:0',
            'teletrabajo' => 'nullable|boolean', 
        ];
    }

   
    public function messages(): array
    {
        return [
            'palabra_clave.string' => 'El filtro de palabra clave debe ser texto.',
            'palabra_clave.max'    => 'La palabra clave no puede exceder los 100 caracteres.',

            'nivel_estudio.integer' => 'El nivel estudio seleccionado no es válido.',
            'nivel_estudio.exists'  => 'El nivel estudio seleccionado no existe en la base de datos.',

            'profesion.string' => 'El filtro de profesión debe ser texto.',
            'profesion.max'    => 'La profesión no puede exceder los 150 caracteres.',

            'experiencia_min.integer' => 'La experiencia mínima debe ser un número.',
            'experiencia_min.min'     => 'La experiencia mínima no puede ser un valor negativo.',

            'municipio.string' => 'El municipio seleccionado no es válido.',
            'municipio.exists' => 'El municipio seleccionado no existe en la base de datos.',

            'aspiracion_max.integer' => 'La aspiración salarial máxima debe ser un número.',
            'aspiracion_max.min'     => 'La aspiración salarial máxima no puede ser un valor negativo.',

            'teletrabajo.boolean' => 'El filtro de teletrabajo debe ser verdadero o falso.',
        ];
    }
}