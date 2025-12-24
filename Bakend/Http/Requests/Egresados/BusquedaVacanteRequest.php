<?php

namespace Modules\PortalEmpleo\Http\Requests\Egresados;

use Illuminate\Foundation\Http\FormRequest;

class BusquedaVacanteRequest extends FormRequest
{
    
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
            'sector' => 'nullable|integer|exists:base.tbl_items_sector_economico,codigo',
            'nivel_estudio' => 'nullable|integer|exists:base.tbl_items_nivel_estudio,codigo',
            'municipio' => 'nullable|string|max:5|exists:base.tbl_items_municipios,codigo',
            'tipo_contrato' => 'nullable|integer|exists:base.tbl_items_tipo_contrato,codigo',
            'teletrabajo' => 'nullable|boolean',
            'discapacidad' => 'nullable|boolean',
            'salario_min' => 'nullable|integer|min:0',
            'salario_max' => 'nullable|integer|min:0|gte:salario_min',
            'publicacion_desde' => 'nullable|date_format:Y-m-d',
            'publicacion_hasta' => 'nullable|date_format:Y-m-d|after_or_equal:publicacion_desde',
        ];
    }

    
    public function messages(): array
    {
        return [
            'palabra_clave.string' => 'La palabra clave debe ser texto.',
            'palabra_clave.max' => 'La palabra clave no puede exceder los 100 caracteres.',

            'sector.integer' => 'El sector seleccionado no es válido.',
            'sector.exists' => 'El sector seleccionado no existe.',

            'nivel_estudio.integer' => 'El nivel estudio no es válido.',
            'nivel_estudio.exists' => 'El nivel estudio seleccionado no existe.',
            
            'municipio.string' => 'El municipio no es válido.',
            'municipio.exists' => 'El municipio seleccionado no existe.',

            'tipo_contrato.integer' => 'El tipo de contrato no es válido.',
            'tipo_contrato.exists' => 'El tipo de contrato seleccionado no existe.',

            'teletrabajo.boolean' => 'El filtro de teletrabajo no es válido.',
            'discapacidad.boolean' => 'El filtro de discapacidad no es válido.',

            'salario_min.integer' => 'El salario mínimo debe ser un número.',
            'salario_min.min' => 'El salario mínimo no puede ser negativo.',
            
            'salario_max.integer' => 'El salario máximo debe ser un número.',
            'salario_max.gte' => 'El salario máximo no puede ser menor que el salario mínimo.',

            'publicacion_desde.date_format' => 'La fecha "desde" debe tener el formato AAAA-MM-DD.',
            'publicacion_hasta.date_format' => 'La fecha "hasta" debe tener el formato AAAA-MM-DD.',
            'publicacion_hasta.after_or_equal' => 'La fecha "hasta" no puede ser anterior a la fecha "desde".',
        ];
    }
}