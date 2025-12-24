<?php

namespace Modules\PortalEmpleo\Http\Requests\Egresados;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\PortalEmpleo\Models\Egresados\EgresadoDatoPersonal;

class ActualizarDatosPersonalesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $codigoEgresado = $this->query('codigo_egresado');
        $perfil = $codigoEgresado ? EgresadoDatoPersonal::where('codigo_egresado', $codigoEgresado)->first() : null;
        $codigoPerfilActual = $perfil ? $perfil->codigo_perfil : null;

        return [
            // --- Datos Personales (Campos del form) ---
            'fecha_nacimiento' => 'required|date_format:Y-m-d|before_or_equal:' . now()->subYears(15)->format('Y-m-d'),
            'codigo_genero' => ['required', 'integer', Rule::exists('base.tbl_items_genero', 'codigo')],
            'telefono_movil' => 'required|string|max:30',
            'telefono_fijo' => 'nullable|string|max:30',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('base.tbl_egresados_datos_personales', 'email')->ignore($codigoPerfilActual, 'codigo_perfil')
            ],
            'perfil_profesional' => 'required|string|max:30',

            // Ubicación Nacimiento
            'codigo_pais_nacimiento' => ['required', 'integer', Rule::exists('base.tbl_items_paises', 'codigo_pais')],
            'codigo_departamento_nacimiento' => ['required', 'integer', Rule::exists('base.tbl_items_departamentos', 'codigo_departamento')],
            'codigo_municipio_nacimiento' => ['required', 'string', 'max:5', Rule::exists('base.tbl_items_municipios', 'codigo_municipio')],

            // Ubicación Residencia
            'codigo_pais_residencia' => ['required', 'integer', Rule::exists('base.tbl_items_paises', 'codigo_pais')],
            'codigo_departamento_residencia' => ['required', 'integer', Rule::exists('base.tbl_items_departamentos', 'codigo_departamento')],
            'codigo_municipio_residencia' => ['required', 'string', 'max:5', Rule::exists('base.tbl_items_municipios', 'codigo_municipio')],

            // --- Condiciones de la oferta (del form formCondiciones) ---
            'codigo_aspiracion_salarial' => ['required', 'integer', Rule::exists('base.tbl_egresados_aspiracion_salarial', 'codigo')],
            'acepta_terminos' => 'required|accepted',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'max' => 'El campo :attribute no puede exceder :max caracteres.',
            'date_format' => 'El campo :attribute debe tener el formato AAAA-MM-DD.',
            'before_or_equal' => 'El campo :attribute debe ser una fecha válida (mayor de 15 años).',
            'email' => 'El formato del :attribute no es válido.',
            'unique' => 'El :attribute ingresado ya está en uso.',
            'exists' => 'El valor seleccionado para :attribute no es válido o no existe.',
            '*.exists' => 'El valor seleccionado para :attribute no es válido o no existe.',
        ];
    }
}
