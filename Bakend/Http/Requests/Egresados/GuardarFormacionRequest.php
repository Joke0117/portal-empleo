<?php

namespace Modules\PortalEmpleo\Http\Requests\Egresados;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarFormacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo_nivel_estudio' => ['required', 'integer', Rule::exists('base.tbl_items_nivel_estudio', 'codigo')],
            'titulo' => 'required|string|max:200',
            'institucion' => 'nullable|string|max:200',
            'fecha_finalizacion' => 'required|date_format:Y-m-d',
            'codigo_pais' => ['required', 'integer', Rule::exists('base.tbl_items_paises', 'codigo_pais')],
            'profesion' => 'required|string|max:150',
            'codigo_formacion' => 'nullable|integer'
        ];
    }

    public function messages(): array
    {
        return [
            'codigo_nivel_estudio.required' => 'Debe seleccionar un nivel de estudio.',
            'codigo_nivel_estudio.exists' => 'El nivel de estudio seleccionado no existe.',


            'institucion.max' => 'El nombre de la institución no puede exceder los 200 caracteres.',

            'titulo.required' => 'El título de la formación es obligatorio.',
            'titulo.max'      => 'El título no puede exceder los 200 caracteres.',

            'fecha_finalizacion.required' => 'La fecha de finalización es obligatoria.',
            'fecha_finalizacion.date_format' => 'La fecha de finalización debe tener el formato AAAA-MM-DD.',

            'codigo_pais.required' => 'Debe seleccionar el país de la formación.',
            'codigo_pais.exists'   => 'El país seleccionado no existe.',

            'profesion.required' => 'La profesión es obligatoria (escriba NA si no aplica).',
            'profesion.max'    => 'La profesión no puede exceder los 150 caracteres.',
        ];
    }
}
