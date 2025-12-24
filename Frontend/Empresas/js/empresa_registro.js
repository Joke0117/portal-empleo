document.addEventListener('DOMContentLoaded', function() {
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empresas/ajax/';
    
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value || 'ADMIN'; // O un valor por defecto/manejo de error

    // --- Elementos UI ---
    const formRegistro = document.getElementById('formRegistroEmpresa');
    const btnRegistrar = document.getElementById('btn_registrar_empresa');

   
    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: { 'Accept': 'application/json' },
        };

        if (data) {
            if (method === 'POST') {
                const formData = new FormData();
                for (const key in data) {
                    let value = data[key];
                    // Convertir booleano true a '1' para FormData si es necesario por el backend
                    if (typeof value === 'boolean' && value === true) {
                        value = '1';
                    }
                    if (value !== null && value !== undefined) {
                         // No enviar checkboxes no marcados si no se requiere
                         if (typeof value === 'boolean' && value === false) {
                            continue; // O enviar '0' si el backend lo espera
                         }
                        formData.append(key, value);
                    } else {
                        formData.append(key, '');
                    }
                }
                options.body = formData;
            } else { // GET (No se usa en este form, pero mantenemos por consistencia)
                const params = new URLSearchParams();
                for (const key in data) {
                    if (data[key] !== null && data[key] !== undefined && data[key] !== '') {
                        params.append(key, data[key]);
                    }
                }
                const queryString = params.toString();
                if (queryString) { url += `?${queryString}`; }
            }
        }

        try {
            const response = await fetch(url, options);
            const responseText = await response.text();
            let jsonData = null;
            try { jsonData = JSON.parse(responseText); }
            catch (e) {
                console.error(`Respuesta de ${scriptPHP} no es JSON válido:`, responseText.substring(0, 200));
                throw new Error(`Respuesta inesperada del servidor (${scriptPHP}).`);
            }
            if (!response.ok) {
                let errorMsg = `Error ${response.status} (${scriptPHP})`;
                if (jsonData && jsonData.message) { errorMsg += `: ${jsonData.message}`; }
                if (jsonData && jsonData.errors) { errorMsg += " Detalles: " + JSON.stringify(jsonData.errors); }
                throw new Error(errorMsg);
            }
            return jsonData;
        } catch (error) {
            console.error(`Error en llamarAjaxPHP (${scriptPHP}):`, error);
            throw (error instanceof Error && error.message.startsWith('Error ')) ? error : new Error('Error de conexión o procesamiento.');
        }
    }

    function mostrarMensaje(mensaje, tipo = 'success') {
        console.log(`Mensaje (${tipo}): ${mensaje}`);
        alert(mensaje); // Reemplazar con tu sistema de notificaciones
    }
    function mostrarError(mensaje) { mostrarMensaje(mensaje, 'error'); }

    function llenarSelect(selectElement, data, valorSeleccionado = null, limpiarPrimero = true, textField = 'nombre', valueField = 'codigo') {
        if (!selectElement) return;
        const select = (typeof selectElement === 'string') ? document.getElementById(selectElement) : selectElement;
        if (!select) return;
        const primeraOpcionHtml = select.options[0] ? select.options[0].outerHTML : '<option value="">Seleccione...</option>';
        if (limpiarPrimero) {
            select.innerHTML = '';
            if (primeraOpcionHtml.includes('value=""')) {
                select.insertAdjacentHTML('afterbegin', primeraOpcionHtml);
            }
        }
        if (data && data.length > 0) {
            data.forEach(item => {
                const text = item[textField] || '';
                const value = item[valueField] || '';
                const option = document.createElement('option');
                option.value = value;
                option.textContent = text;
                if (valorSeleccionado && value == valorSeleccionado) {
                    option.selected = true;
                }
                select.appendChild(option);
            });
        }
    }

    // --- Lógica de Catálogos ---

    async function cargarCatalogosRegistro() {
        try {
            const results = await Promise.all([
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'paises' }),
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'tipo_documento' }),
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'sector_economico' }) // Asegúrate que el controlador lo maneje
            ]);
            llenarSelect('codigo_pais_empresa', results[0]?.data ?? [], null, true, 'nombre', 'codigo_pais'); // Usar PK correcta
            llenarSelect('codigo_tipo_documento', results[1]?.data ?? []);
            llenarSelect('codigo_sector_produccion', results[2]?.data ?? []); // Corregido ID del select

        } catch (error) { console.error("Error cargando catálogos de registro:", error); mostrarError(`Error al cargar listas: ${error.message}`); }
    }

    // Función genérica para cargar dependientes (Depto/Muni)
    async function cargarCatalogoDependiente(catalogoNombre, filtro = {}, selectTargetId, valorSeleccionado = null) {
         const selectTarget = document.getElementById(selectTargetId);
         if (!selectTarget) return;
         llenarSelect(selectTarget, [], null, true); // Limpia siempre
         const filterKey = Object.keys(filtro)[0];
         if (!filterKey || !filtro[filterKey]) return; // No cargar si el filtro está vacío

         try {
             const result = await llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: catalogoNombre, ...filtro });
             if (result && result.resultado === 1 && result.data) {
                 // Usa la PK correcta al llenar (codigo_departamento o codigo_municipio)
                 const valueField = catalogoNombre === 'departamentos' ? 'codigo_departamento' : 'codigo_municipio';
                 llenarSelect(selectTarget, result.data || [], valorSeleccionado, false, 'nombre', valueField);
             } else {
                  console.warn(`No se cargaron datos para ${catalogoNombre} con filtro`, filtro, "Respuesta:", result);
             }
         } catch (error) { console.error(`Error cargando ${catalogoNombre}:`, error); }
    }


    // --- Lógica Principal de Registro ---

    formRegistro.addEventListener('submit', async function(e) {
        e.preventDefault();
        btnRegistrar.disabled = true;

        const formData = new FormData(formRegistro);
        const data = Object.fromEntries(formData.entries());

        // Asegurar que 'politica_tratamiento_aceptada' se envíe como 'accepted' o '1' si está marcada
        data.politica_tratamiento_aceptada = formRegistro.politica_tratamiento_aceptada.checked;

        // Añadir usuario_sistema (si no viene del form)
        if (!data.usuario_sistema && usuarioSistemaGlobal) {
             data.usuario_sistema = usuarioSistemaGlobal;
        }

        try {
            // Llama al script PHP AJAX que llama a EmpresaRegistroController@store
            const resultado = await llamarAjaxPHP('registrar_empresa.php', 'POST', data);

            if (resultado && resultado.resultado === 1) {
                mostrarMensaje(resultado.message || 'Empresa registrada con éxito. Pendiente de verificación.');
                formRegistro.reset(); // Limpiar formulario
                // Aquí podrías redirigir a otra página o mostrar un mensaje más permanente
            } else {
                mostrarError(resultado.message || 'Error al registrar la empresa.');
            }
        } catch (error) {
            console.error("Error registrando empresa:", error);
            mostrarError(`Error en el registro: ${error.message}`);
        } finally {
            btnRegistrar.disabled = false;
        }
    });

    // --- Selects Dependientes ---
     document.addEventListener('change', async function(event) {
         if (event.target.classList.contains('select-dependiente')) {
            const sourceSelectElement = event.target;
            const targetDeptoId = sourceSelectElement.dataset.dependienteDepto;
            const targetMuniId = sourceSelectElement.dataset.dependienteMunicipio;

             if (targetDeptoId) { // Cambió un País
                 const muniIdForDepto = document.getElementById(targetDeptoId)?.dataset.dependienteMunicipio;
                 await cargarCatalogoDependiente('departamentos', { codigo_pais: sourceSelectElement.value }, targetDeptoId);
                 // Limpia el municipio al cambiar de país o departamento
                 const targetMuniSelect = document.getElementById(muniIdForDepto);
                 if (targetMuniSelect) llenarSelect(targetMuniSelect, [], null, true);

             } else if (targetMuniId) { // Cambió un Departamento
                  await cargarCatalogoDependiente('municipios', { codigo_departamento: sourceSelectElement.value }, targetMuniId);
             }
         }
     });

    // --- Inicialización ---
    function inicializar() {
        cargarCatalogosRegistro(); // Carga los selects iniciales
    }

    inicializar();

});