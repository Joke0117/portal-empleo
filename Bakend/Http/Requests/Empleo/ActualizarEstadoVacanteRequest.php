<?php

namespace Modules\PortalEmpleo\Http\Requests\Empleo;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarEstadoVacanteRequest extends FormRequest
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
            // Validación simple: solo requiere que sea un entero entre 0 y 4
            'codigo_estado' => 'required|integer|in:0,1,2,3,4',
            'observaciones' => 'nullable|string|max:500',
            'confidencialidad' => 'nullable|integer|in:0,1',
            'excepcion_publicacion' => 'nullable|integer|in:0,1',
        ];
    }

    /**
     * Mensajes de validación personalizados.
     */
    public function messages(): array
    {
        return [
            'codigo_estado.required' => 'Debe seleccionar un nuevo estado para la vacante.',
            'codigo_estado.integer'  => 'El estado seleccionado no es válido.',
            'codigo_estado.in'       => 'El estado debe ser: 0 (Borrado), 1 (Pendiente), 2 (Aceptada), 3 (Cerrada) o 4 (Desactivada).',
            'observaciones.string'   => 'Las observaciones deben ser texto.',
            'observaciones.max'      => 'Las observaciones no pueden exceder 500 caracteres.',
            'confidencialidad.integer' => 'El campo confidencialidad debe ser 0 o 1.',
            'confidencialidad.in' => 'El campo confidencialidad debe ser 0 o 1.',
            'excepcion_publicacion.integer' => 'El campo excepción de publicación debe ser 0 o 1.',
            'excepcion_publicacion.in' => 'El campo excepción de publicación debe ser 0 o 1.',
        ];
    }

    /**
     * Prepara los datos antes de la validación.
     * Convierte strings a enteros si es necesario.
     */
    protected function prepareForValidation()
    {
        $data = [];

        if ($this->has('codigo_estado')) {
            $data['codigo_estado'] = (int) $this->input('codigo_estado');
        }

        if ($this->has('confidencialidad')) {
            $data['confidencialidad'] = (int) $this->input('confidencialidad');
        }

        if ($this->has('excepcion_publicacion')) {
            $data['excepcion_publicacion'] = (int) $this->input('excepcion_publicacion');
        }

        if (!empty($data)) {
            $this->merge($data);
        }
    }
}
