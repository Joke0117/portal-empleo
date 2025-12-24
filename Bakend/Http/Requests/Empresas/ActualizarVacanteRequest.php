<?php

namespace Modules\PortalEmpleo\Http\Requests\Empresas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarVacanteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $fechaPublicacion = $this->input('fecha_publicacion');
        $fechaMaxima = $fechaPublicacion ? date('Y-m-d', strtotime($fechaPublicacion . ' +186 days')) : null;
        $idVacante = $this->route('id'); 

        return [
            
            'codigo_vacante_spe' => ['required', 'string', 'max:20', Rule::unique('base.tbl_empleo_vacantes', 'codigo_vacante_spe')->ignore($idVacante, 'codigo_vacante')],
            'titulo' => 'required|string|max:200',
            'descripcion' => 'required|string|max:4000',
            'cargo' => 'required|string|max:300',
            'cantidad' => 'required|integer|min:1',
            'fecha_publicacion' => 'required|date_format:Y-m-d',
            'fecha_cierre' => 'required|date_format:Y-m-d|after_or_equal:fecha_publicacion|before_or_equal:' . $fechaMaxima,
            'tipo_salario' => 'required|string|in:ABSOLUTO,RANGO,A_CONVENIR',
            'salario_min' => 'required_if:tipo_salario,ABSOLUTO,RANGO|nullable|integer',
            'salario_max' => 'required_if:tipo_salario,RANGO|nullable|integer|gte:salario_min',
            'salario_texto' => 'required_if:tipo_salario,A_CONVENIR|nullable|string',
            
            
            'codigo_tipo_contrato' => 'required|integer|exists:base.tbl_items_tipo_contrato,codigo',
            'codigo_nivel_estudio' => 'required|integer|exists:base.tbl_items_nivel_estudio,codigo',
            //'codigo_sector_economico' => 'nullable|integer|exists:base.tbl_items_sector_economico,codigo',
            'municipios' => 'required|array|min:1',
            'municipios.*' => 'required|string|max:5|exists:base.tbl_items_municipios,codigo_dane',
            'codigo_tipo_documento' => 'required|integer|exists:base.tbl_items_tipo_documento,codigo',
            
            'documento_identidad' => 'required|string|max:50',
            'razon_social' => 'required|string|max:300',
            'disciplina_profesion' => 'required|string|max:300',
            'experiencia_meses' => 'required|integer|min:0',
            'teletrabajo' => 'required|boolean',
            'discapacidad' => 'required|boolean',
            'confidencialidad' => 'required|boolean',
            'excepcion_publicacion' => 'required|boolean',
            'url_detalle' => 'nullable|url|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'codigo_vacante_spe.required' => 'El código SPE de la vacante es obligatorio.',
            'codigo_vacante_spe.unique'   => 'El código SPE de la vacante ya ha sido registrado.',
            'titulo.required'             => 'El título de la vacante es obligatorio.',
            'titulo.max'                  => 'El título no puede exceder los 200 caracteres.',
            'descripcion.required'        => 'La descripción es obligatoria.',
            'descripcion.max'             => 'La descripción no puede exceder los 4000 caracteres.',
            'cargo.required'              => 'El cargo es obligatorio.',
            'cargo.max'                   => 'El cargo no puede exceder los 300 caracteres.',
            'cantidad.required'           => 'La cantidad de vacantes es obligatoria.',
            'cantidad.min'                => 'La cantidad de vacantes debe ser al menos 1.',
            'fecha_publicacion.required'  => 'La fecha de publicación es obligatoria.',
            'fecha_publicacion.date_format' => 'El formato de la fecha de publicación no es válido.',
            'fecha_cierre.required'       => 'La fecha de cierre es obligatoria.',
            'fecha_cierre.date_format'    => 'El formato de la fecha de cierre no es válido.',
            'fecha_cierre.after_or_equal' => 'La fecha de cierre no puede ser anterior a la de publicación.',
            'fecha_cierre.before_or_equal'=> 'La fecha de cierre no puede ser mayor a 6 meses desde la publicación.',
            'tipo_salario.required'       => 'Debe especificar el tipo de salario.',
            'tipo_salario.in'             => 'El tipo de salario no es válido.',
            'salario_min.required_if'     => 'El salario mínimo es obligatorio para este tipo de salario.',
            'salario_max.required_if'     => 'El salario máximo es obligatorio para un rango salarial.',
            'salario_max.gte'             => 'El salario máximo debe ser mayor o igual al salario mínimo.',
            'codigo_tipo_contrato.required' => 'Debe seleccionar un tipo de contrato.',
            'codigo_tipo_contrato.exists'   => 'El tipo de contrato no es válido.',
            'codigo_nivel_estudio.required' => 'Debe seleccionar un nivel estudio.',
            'codigo_nivel_estudio.exists'   => 'El nivel estudio no es válido.',
            'municipios.required'         => 'Debe seleccionar al menos un municipio.',
            'municipios.*.exists'         => 'Uno de los municipios seleccionados no es válido.',
            'documento_identidad.required' => 'El documento del empleador es obligatorio.',
            'razon_social.required'       => 'La razón social del empleador es obligatoria.',
            'disciplina_profesion.required' => 'La disciplina o profesión es obligatoria.',
            'experiencia_meses.required'  => 'Los meses de experiencia son obligatorios.',
            'teletrabajo.required'        => 'Debe indicar si la vacante aplica para teletrabajo.',
            'discapacidad.required'       => 'Debe indicar si la vacante aplica para personas con discapacidad.',
            'confidencialidad.required'   => 'Debe indicar si la vacante es confidencial.',
            'excepcion_publicacion.required' => 'Debe indicar si la vacante tiene excepción de publicación.',
            'url_detalle.url'             => 'La URL del detalle de la vacante no es válida.',
        ];
    }
}