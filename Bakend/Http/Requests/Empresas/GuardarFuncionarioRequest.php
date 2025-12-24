<?php

namespace Modules\PortalEmpleo\Http\Requests\Empresas;

use Illuminate\Foundation\Http\FormRequest;

class GuardarFuncionarioRequest extends FormRequest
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
            'nombres' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'cargo' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'telefono' => 'required|string|max:30',
        ];
    }

 
    public function messages(): array
    {
        return [
            'nombres.required' => 'El campo de nombres es obligatorio.',
            'nombres.string'   => 'El campo de nombres debe ser texto.',
            'nombres.max'      => 'Los nombres no pueden exceder los 100 caracteres.',

            'apellidos.required' => 'El campo de apellidos es obligatorio.',
            'apellidos.string'   => 'Los apellidos deben ser texto.',
            'apellidos.max'      => 'Los apellidos no pueden exceder los 100 caracteres.',

            'cargo.required' => 'El campo del cargo es obligatorio.',
            'cargo.string'   => 'El campo del cargo debe ser texto.',
            'cargo.max'      => 'El cargo не puede exceder los 100 caracteres.',

            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email'    => 'El formato del correo electrónico no es válido.',
            'email.max'      => 'El correo electrónico no puede exceder los 255 caracteres.',

            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.string'   => 'El teléfono debe ser texto.',
            'telefono.max'      => 'El teléfono no puede exceder los 30 caracteres.',
        ];
    }
}