<?php

namespace Modules\PortalEmpleo\Http\Requests\Empresas;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrarEmpresaRequest extends FormRequest
{
    /**
     * Determina si el usuario está autorizado para hacer esta petición.
     */
    public function authorize(): bool
    {
        return true; // Asumiendo que cualquier usuario autenticado puede intentar registrar
    }

    /**
     * Obtiene las reglas de validación que aplican a la petición.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // --- Campos Reales de tbl_empresas ---
            'nombre' => 'required|string|max:150',
            'nit' => ['required', 'string', 'max:20', Rule::unique('base.tbl_empresas', 'nit')],
            'email' => ['required', 'email', 'max:255', Rule::unique('base.tbl_empresas', 'email')],
            'direccion' => 'required|string|max:255',
            'telefono' => 'required|string|max:30',
            'pagina_web' => 'nullable|url|max:255', // Columna 'pagina_web' en BD real
            'codigo_sector_produccion' => ['nullable', 'integer', Rule::exists('base.tbl_items_sector_produccion', 'codigo')], // Columna existe
            'codigo_municipio' => ['required', 'string', 'max:5', Rule::exists('base.tbl_items_municipios', 'codigo_dane')], // Mapea a 'codigo_ciudad' en el controlador
            'codigo_barrio' => 'nullable|string|max:10', // ¡NUEVO! Añadido. Asumiendo VARCHAR(10). Ajusta tipo/longitud si es necesario. Puede ser 'integer' si es numérico.

            // --- Campos Lógicos / No directos a tbl_empresas ---
            'representante_legal' => 'nullable|string|max:255', // Se elimina en el controlador antes del insert a tbl_empresas
            'codigo_tipo_documento' => ['required', 'integer', Rule::exists('base.tbl_items_tipo_documento', 'codigo')], // Se elimina en el controlador antes del insert a tbl_empresas
            'politica_tratamiento_aceptada' => 'required|accepted', // Se convierte a fecha o se elimina en el controlador si la columna no existe

        
        ];
    }

    /**
     * Obtiene los mensajes personalizados para las reglas de validación.
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'La razón social (nombre) es obligatoria.',
            'nit.required' => 'El NIT es obligatorio.',
            'nit.unique' => 'El NIT ingresado ya está registrado en el sistema.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El formato del correo no es válido.',
            'email.unique' => 'El correo electrónico ingresado ya está registrado.',
            'direccion.required' => 'La dirección es obligatoria.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'pagina_web.url' => 'El formato de la página web no es válido (ej: https://web.com).',
            'codigo_tipo_documento.required' => 'Debe seleccionar un tipo de documento.',
            'codigo_municipio.required' => 'Debe seleccionar un municipio.',
            // Mensaje para codigo_barrio si lo haces required:
            // 'codigo_barrio.required' => 'El código del barrio es obligatorio.',
            'politica_tratamiento_aceptada.accepted' => 'Debe aceptar la política de tratamiento de datos para continuar.',
            'usuario_sistema.required' => 'El usuario del sistema es requerido para la auditoría.',
            'exists' => 'El valor seleccionado para :attribute no es válido o no existe en nuestros registros.',
        ];
    }
}