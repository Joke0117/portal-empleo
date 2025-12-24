<?php

namespace Modules\PortalEmpleo\Http\Requests\Egresados;

use Illuminate\Foundation\Http\FormRequest;

class GuardarExperienciaRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'perfil' => 'nullable|string',
            'empresa' => 'required|string|max:255',
            'nombre_cargo' => 'required|string|max:150',
            'ocupacion' => 'nullable|string|max:150',
            'codigo_pais' => 'required|integer|exists:base.tbl_items_paises,codigo_pais',
            'codigo_departamento' => 'required|integer|exists:base.tbl_items_departamentos,codigo_departamento',
            'codigo_municipio' => 'nullable|string|exists:base.tbl_items_municipios,codigo_municipio',
            'fecha_inicio' => 'required|date_format:Y-m-d',
            'fecha_finalizacion' => 'nullable|date_format:Y-m-d|after_or_equal:fecha_inicio',
            'total_meses' => 'nullable|integer',
            'funciones' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'empresa.required' => 'El nombre de la empresa es obligatorio.',
            'empresa.string'   => 'El nombre de la empresa debe ser texto.',
            'empresa.max'      => 'El nombre de la empresa no puede exceder los 255 caracteres.',

            'nombre_cargo.required' => 'El nombre del cargo es obligatorio.',
            'nombre_cargo.string'   => 'El nombre del cargo debe ser texto.',
            'nombre_cargo.max'      => 'El nombre del cargo no puede exceder los 150 caracteres.',
            
            'codigo_pais.required' => 'Debe seleccionar un país.',
            'codigo_pais.exists'   => 'El país seleccionado no es válido.',
            
            'codigo_departamento.required' => 'Debe seleccionar un departamento.',
            'codigo_departamento.exists'  => 'El departamento seleccionado no es válido.',
            
            'codigo_municipio.exists'  => 'El municipio seleccionado no es válido.',

            'fecha_inicio.required'    => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date_format' => 'La fecha de inicio debe tener el formato AAAA-MM-DD.',

            'fecha_finalizacion.date_format'     => 'La fecha de finalización debe tener el formato AAAA-MM-DD.',
            'fecha_finalizacion.after_or_equal' => 'La fecha de finalización no puede ser anterior a la fecha de inicio.',
        ];
    }
}