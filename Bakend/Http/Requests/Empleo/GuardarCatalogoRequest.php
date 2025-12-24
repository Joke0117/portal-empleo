<?php

namespace Modules\PortalEmpleo\Http\Requests\Empleo;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarCatalogoRequest extends FormRequest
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
        $tableName = 'tbl_items_' . $this->route('catalogo');
        $id = $this->route('id');

        return [
            'nombre' => ['required', 'string', 'max:255', Rule::unique($tableName)->ignore($id, 'codigo')],
        ];
    }

    
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.string'   => 'El nombre debe ser texto.',
            'nombre.max'      => 'El nombre no puede exceder los 255 caracteres.',
            'nombre.unique'   => 'Este nombre ya existe en el catálogo.',
        ];
    }
}