<?php

namespace Modules\PortalEmpleo\Http\Requests\Empresas;

use Illuminate\Foundation\Http\FormRequest;

class GuardarSedeRequest extends FormRequest
{
    /**
     * Determina si el usuario está autorizado para hacer esta petición.
     */
    public function authorize(): bool
    {
        
        return true;
    }

    /**
     * Obtiene las reglas de validación que aplican a la petición.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre'           => 'required|string|max:100',
            'codigo_municipio' => 'required|string|exists:base.tbl_items_municipios,codigo_dane',
            'direccion'        => 'required|string|max:215',
            'telefono'         => 'required|string|max:30',
        ];
    }

    
    
    public function messages(): array
    {
        return [
           
            'nombre.required' => 'El nombre de la sede es obligatorio.',
            'nombre.string'   => 'El nombre debe ser texto.',
            'nombre.max'      => 'El nombre no puede exceder los 100 caracteres.',

            'codigo_municipio.required' => 'Debe seleccionar un municipio para la sede.',
            'codigo_municipio.string'   => 'El código del municipio no es válido.',
            'codigo_municipio.exists'   => 'El municipio seleccionado no existe en la base de datos.',

            'direccion.required' => 'La dirección de la sede es obligatoria.',
            'direccion.string'   => 'La dirección debe ser texto.',
            'direccion.max'      => 'La dirección no puede exceder los 215 caracteres.',

            'telefono.required' => 'El teléfono de la sede es obligatorio.',
            'telefono.string'   => 'El teléfono debe ser texto.',
            'telefono.max'      => 'El teléfono no puede exceder los 30 caracteres.',
        ];
    }
}