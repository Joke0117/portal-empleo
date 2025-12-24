<?php

namespace Modules\PortalEmpleo\Http\Requests\Empleo;

use Illuminate\Foundation\Http\FormRequest;

class GenerarExportacionRequest extends FormRequest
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
            'fecha_corte' => 'required|date_format:Y-m-d',
        ];
    }

    
    public function messages(): array
    {
        return [
            'fecha_corte.required'    => 'Debe especificar una fecha de corte para generar la exportación.',
            'fecha_corte.date_format' => 'La fecha de corte debe tener el formato AAAA-MM-DD.',
        ];
    }
}