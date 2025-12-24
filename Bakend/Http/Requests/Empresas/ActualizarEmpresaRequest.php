<?php

namespace Modules\PortalEmpleo\Http\Requests\Empresas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarEmpresaRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $codigoEmpresa = $this->user()->codigo_empresa;

        return [
            'razon_social' => 'required|string|max:230',
            'nit' => ['required', 'string', 'max:20', Rule::unique('tbl_empresas')->ignore($codigoEmpresa, 'codigo_empresa')],
            'representante_legal' => 'nullable|string|max:255',
            'direccion' => 'required|string|max:255',
            'telefono' => 'required|string|max:30',
            'email' => 'required|email|max:255',
            'web' => 'nullable|url|max:255',
            'codigo_tipo_documento' => 'required|integer|exists:base.tbl_items_tipo_documento,codigo',
            'codigo_sector_economico' => 'nullable|integer|exists:base.tbl_items_sector_economico,codigo',
            'codigo_municipio' => 'required|string|exists:base.tbl_items_municipios,codigo_municipio',
        ];
    }

    public function messages(): array
    {
        return [
            'razon_social.required' => 'La razón social es obligatoria.',
            'nit.required' => 'El NIT es obligatorio.',
            'nit.unique' => 'El NIT ingresado ya está registrado.',
            'direccion.required' => 'La dirección es obligatoria.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El formato del correo no es válido.',
            'web.url' => 'El formato de la página web no es válido.',
            'codigo_tipo_documento.required' => 'Debe seleccionar un tipo de documento.',
            'codigo_municipio.required' => 'Debe seleccionar un municipio.',
            'exists' => 'El valor seleccionado para :attribute no es válido.',
        ];
    }
}