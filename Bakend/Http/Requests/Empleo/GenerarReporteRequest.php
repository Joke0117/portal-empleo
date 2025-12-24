<?php

namespace Modules\PortalEmpleo\Http\Requests\Empleo;

use Illuminate\Foundation\Http\FormRequest;

class GenerarReporteRequest extends FormRequest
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
            'fecha_desde' => 'nullable|date_format:Y-m-d',
            'fecha_hasta' => 'nullable|date_format:Y-m-d|after_or_equal:fecha_desde',
            'empresa'     => 'nullable|integer|exists:base.tbl_empresas,codigo_empresa',
            'municipio'   => 'nullable|string|exists:base.tbl_items_municipios,codigo',
            'codigo_estado_postulacion'      => 'nullable|integer|exists:base.tbl_items_estado_postulacion,codigo',
        ];
    }

    
    public function messages(): array
    {
        return [
            'fecha_desde.date_format' => 'El filtro "fecha desde" debe tener el formato AAAA-MM-DD.',
            'fecha_hasta.date_format' => 'El filtro "fecha hasta" debe tener el formato AAAA-MM-DD.',
            'fecha_hasta.after_or_equal' => 'La fecha "hasta" no puede ser anterior a la fecha "desde".',
            'empresa.integer' => 'El filtro de empresa no es válido.',
            'empresa.exists' => 'La empresa seleccionada no existe.',
            'municipio.string' => 'El filtro de municipio no es válido.',
            'municipio.exists' => 'El municipio seleccionado no existe.',
            'estado.integer' => 'El filtro de estado no es válido.',
            'estado.exists' => 'El estado seleccionado no existe.',
        ];
    }
}