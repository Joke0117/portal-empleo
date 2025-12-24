<?php

namespace Modules\Recursos\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MantenimientoCorrectivoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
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
            'fecha' => 'required|date',
            'codigo_locacion' => 'required|integer|min:1',
            'codigo_causa' => 'required|integer|min:1|max:999',
            'situacion' => 'nullable|string|max:255',
            'codigo_institucion' => 'nullable|integer|min:1|max:127',
            'fecha_limite_reparacion' => 'nullable|date|after_or_equal:fecha',
            'usuario_sistema' => 'required|integer|min:1',
            'posicion_lista' => 'nullable|integer|min:1|max:127',
            'codigo_estado' => 'required|integer|min:0|max:99'
        ];
    }

    public function messages(): array
    {
        return [
            'fecha.required' => 'El campo "fecha" es obligatorio.',
            'fecha.date' => 'El campo "fecha" debe tener un formato de fecha válido.',
            'codigo_locacion.integer' => 'El campo "codigo_locacion" debe ser un número entero.',
            'codigo_causa.integer' => 'El campo "codigo_causa" debe ser un número entero.',
            'situacion.string' => 'El campo "situacion" debe ser una cadena de texto.',
            'situacion.max' => 'El campo "situacion" no debe exceder los 255 caracteres.',
            'codigo_institucion.integer' => 'El campo "codigo_institucion" debe ser un número entero.',
            'fecha_limite_reparacion.date' => 'El campo "fecha_limite_reparacion" debe tener un formato de fecha válido.',
            'fecha_limite_reparacion.after_or_equal' => 'La "fecha_limite_reparacion" debe ser igual o posterior a "fecha".',
            'usuario_sistema.integer' => 'El campo "usuario_sistema" debe ser un número entero.',
            'posicion_lista.integer' => 'El campo "posicion_lista" debe ser un número entero.',
            'codigo_estado.integer' => 'El campo "codigo_estado" debe ser un número entero.'
        ];
    }
}
