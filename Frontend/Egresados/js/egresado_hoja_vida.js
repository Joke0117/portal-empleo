document.addEventListener('DOMContentLoaded', function () {
    // =============================================
    // 🔹 INICIALIZACIÓN Y VARIABLES GLOBALES
    // =============================================

    // Obtener códigos de identificación del usuario desde inputs hidden
    const codigoEgresadoGlobal = document.getElementById('codigo_egresado_global')?.value;
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;

    // URL base para las peticiones AJAX
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Egresados/ajax/';

    // Validación de datos esenciales - si faltan, se muestra error y se detiene ejecución
    if (!codigoEgresadoGlobal || !usuarioSistemaGlobal) {
        console.error("Error: No se encontraron los códigos globales de egresado o usuario.");
        mostrarError('No se pudo inicializar la página. Falta información del usuario.');
        return;
    }

    // =============================================
    // 🔹 REFERENCIAS A ELEMENTOS DEL DOM
    // =============================================

    // Formularios principales
    const formDP = document.getElementById('formDatosPersonales');
    const formCondiciones = document.getElementById('formCondiciones');
    const formFormacion = document.getElementById('formFormacion');
    const formExperiencia = document.getElementById('formExperiencia');

    // Contenedores de formularios
    const divFormFormacion = document.getElementById('divFormFormacion');
    const divFormExperiencia = document.getElementById('divFormExperiencia');

    // Botones principales
    const btnGuardarHojaVida = document.getElementById('btn_guardar_hoja_vida');
    const checkAceptaTerminos = document.getElementById('check_acepta_terminos');

    // Botones de formación académica
    const btnNuevaFormacion = document.getElementById('btn_nueva_formacion');
    const btnGuardarFormacion = document.getElementById('btn_guardar_formacion');
    const btnCancelarFormacion = document.getElementById('btn_cancelar_formacion');

    // Botones de experiencia laboral
    const btnNuevaExperiencia = document.getElementById('btn_nueva_experiencia');
    const btnGuardarExperiencia = document.getElementById('btn_guardar_experiencia');
    const btnCancelarExperiencia = document.getElementById('btn_cancelar_experiencia');

    // Tablas para mostrar datos
    const tbodyFormacion = document.getElementById('tablaFormacion').querySelector('tbody');
    const tbodyExperiencia = document.getElementById('tablaExperiencia').querySelector('tbody');

    // Elementos específicos de experiencia laboral
    const chkTrabajoActual = document.getElementById('trabajo_actual_experiencia');
    const inputFechaFinExperiencia = document.getElementById('fecha_fin_experiencia');

    // Control de experiencia laboral
    const checkSinExperiencia = document.getElementById('check_sin_experiencia');
    const contenedorExperiencia = document.getElementById('contenedor_experiencia_laboral');

    // Elementos de visualización de perfil
    const spanNombreLectura = document.getElementById('profile_nombre_lectura');
    const spanDocumentoLectura = document.getElementById('profile_documento_lectura');

    // Elementos del modal de normas
    const modalNormas = document.getElementById("modalNormas");
    const linkNormas = document.querySelector(".link-normas");
    const cerrarModal = document.querySelector(".cerrar-modal");

    // =============================================
    // 🔹 CONFIGURACIÓN INICIAL
    // =============================================

    // Deshabilitar botón de guardar hasta aceptar términos
    if (btnGuardarHojaVida) {
        btnGuardarHojaVida.disabled = true;
    }

    // Controlar habilitación del botón guardar basado en aceptación de términos
    if (checkAceptaTerminos && btnGuardarHojaVida) {
        checkAceptaTerminos.addEventListener('change', function () {
            btnGuardarHojaVida.disabled = !this.checked;
        });
    }

    // =============================================
    // 🔹 FUNCIÓN PRINCIPAL DE COMUNICACIÓN AJAX
    // =============================================

    /**
     * Función centralizada para realizar peticiones AJAX al servidor
     * Maneja automáticamente la autenticación y formateo de datos
     */
    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        // Construir URL completa
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: { 'Accept': 'application/json' },
        };

        // Preparar datos a enviar
        let dataToSend = data ? { ...data } : {};

        // 🔹 LÓGICA PARA DIFERENTES MÉTODOS HTTP
        if (method === 'POST') {
            // Para POST: usar FormData y agregar credenciales
            const formData = new FormData();
            dataToSend.usuario_sistema = usuarioSistemaGlobal;
            dataToSend.codigo_egresado = codigoEgresadoGlobal;

            // Agregar todos los campos al FormData
            for (const key in dataToSend) {
                if (dataToSend[key] !== null && dataToSend[key] !== undefined) {
                    formData.append(key, dataToSend[key]);
                } else {
                    formData.append(key, '');
                }
            }
            options.body = formData;

        } else if (method === 'PUT') {
            // Para PUT: usar JSON y parámetros en URL
            options.headers['Content-Type'] = 'application/json';

            dataToSend.usuario_sistema = usuarioSistemaGlobal;
            dataToSend.codigo_egresado = codigoEgresadoGlobal;
            options.body = JSON.stringify(dataToSend);

            // Agregar parámetros de autenticación a la URL
            const params = new URLSearchParams({
                codigo_egresado: codigoEgresadoGlobal,
                usuario_sistema: usuarioSistemaGlobal
            });
            url += `?${params.toString()}`;

        } else {
            // Para GET y DELETE: parámetros en URL
            const paramsData = { ...data, usuario_sistema: usuarioSistemaGlobal, codigo_egresado: codigoEgresadoGlobal };
            const params = new URLSearchParams();
            for (const key in paramsData) {
                if (paramsData[key] !== null && paramsData[key] !== undefined) {
                    params.append(key, paramsData[key]);
                }
            }
            const queryString = params.toString();
            if (queryString) {
                url += `?${queryString}`;
            }
        }

        try {
            // 🔹 EJECUTAR PETICIÓN Y PROCESAR RESPUESTA
            const response = await fetch(url, options);
            const responseText = await response.text();

            // Intentar parsear respuesta como JSON
            let jsonData = null;
            try {
                jsonData = JSON.parse(responseText);
            } catch (e) {
                console.error(`Respuesta de ${scriptPHP} no es JSON válido:`, responseText.substring(0, 200));
                throw new Error(`Respuesta inesperada del servidor (${scriptPHP}).`);
            }

            // Manejar errores HTTP
            if (!response.ok) {
                let errorMsg = `Error ${response.status} (${scriptPHP})`;
                if (jsonData && jsonData.message) {
                    errorMsg += `: ${jsonData.message}`;
                } else {
                    errorMsg += `: ${response.statusText}`;
                }
                if (jsonData && jsonData.errors) {
                    errorMsg += " Detalles: " + JSON.stringify(jsonData.errors);
                }
                throw new Error(errorMsg);
            }
            return jsonData;

        } catch (error) {
            // 🔹 MANEJO CENTRALIZADO DE ERRORES
            console.error(`Error en llamarAjaxPHP (${scriptPHP}):`, error);
            throw (error instanceof Error && error.message.startsWith('Error ')) ? error : new Error('Error de conexión o procesamiento.');
        }
    }

    // =============================================
    // 🔹 FUNCIONES DE UTILIDAD PARA UI
    // =============================================

    // Mostrar/ocultar formularios
    function mostrarFormulario(divForm) { divForm.style.display = 'block'; }
    function ocultarFormulario(divForm) { divForm.style.display = 'none'; }

    // Resetear formularios a estado inicial
    function resetearFormulario(formElement) {
        formElement.reset();
        const hiddenInputs = formElement.querySelectorAll('input[type="hidden"]');
        hiddenInputs.forEach(input => {
            if (input.id !== 'codigo_egresado_global' && input.id !== 'usuario_sistema_global') {
                input.value = '';
            }
        });
        // Caso especial para experiencia laboral
        if (formElement.id === 'formExperiencia') {
            inputFechaFinExperiencia.disabled = false;
        }
    }

    // Sistema de notificaciones al usuario
    function mostrarMensaje(mensaje, tipo = 'success') {
        console.log(`Mensaje (${tipo}): ${mensaje}`);
        alert(mensaje);
    }
    function mostrarError(mensaje) { mostrarMensaje(mensaje, 'error'); }

    // =============================================
    // 🔹 FUNCIONES PARA MANEJO DE SELECTS/DROPDOWNS
    // =============================================

    /**
     * Llena un elemento select con datos dinámicos
     * Soporta diferentes campos para texto y valor
     */
    function llenarSelect(selectElement, data, valorSeleccionado = null, limpiarPrimero = true, textField = 'nombre', valueField = 'codigo') {
        if (!selectElement) return;
        const select = (typeof selectElement === 'string') ? document.getElementById(selectElement) : selectElement;
        if (!select) return;

        // Preservar primera opción si existe
        const primeraOpcionHtml = select.options[0] ? select.options[0].outerHTML : '<option value="">Seleccione...</option>';

        if (limpiarPrimero) {
            select.innerHTML = '';
            if (primeraOpcionHtml.includes('value=""')) {
                select.insertAdjacentHTML('afterbegin', primeraOpcionHtml);
            }
        }

        // Agregar opciones desde los datos
        if (data && data.length > 0) {
            data.forEach(item => {
                const text = item[textField] || item.nombre || item.descripcion || '';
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

    /**
     * Carga datos en un select que depende de otro select (relaciones padre-hijo)
     * Ej: Departamentos → Municipios
     */
    async function cargarCatalogoDependiente(catalogoNombre, filtro = {}, selectTargetId, valorSeleccionado = null) {
        const selectTarget = document.getElementById(selectTargetId);
        if (!selectTarget) return;

        // Limpiar select temporalmente
        llenarSelect(selectTarget, [], null, true);

        // Validar que exista filtro necesario
        const filterKey = Object.keys(filtro)[0];
        if (!filterKey || !filtro[filterKey]) {
            return;
        }

        try {
            // Cargar datos del servidor
            const result = await llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: catalogoNombre, ...filtro });
            if (result && result.resultado === 1 && result.data) {
                llenarSelect(selectTarget, result.data || [], valorSeleccionado, false);
                selectTarget.dispatchEvent(new Event('change'));
            }
        } catch (error) {
            console.error(`Error cargando ${catalogoNombre}:`, error);
            mostrarError(`Error al cargar ${catalogoNombre}: ${error.message}`);
        }
    }

    /**
     * Carga selects dependientes en cascada (País → Departamento → Municipio)
     */
    async function cargarSelectDependiente(sourceSelect, deptoTargetId, muniTargetId, deptoSeleccionado = null, muniSeleccionado = null) {
        const paisId = sourceSelect.value;
        const deptoSelect = document.getElementById(deptoTargetId);
        const muniSelect = document.getElementById(muniTargetId);

        if (deptoSelect) {
            await cargarCatalogoDependiente('departamentos', { codigo_pais: paisId }, deptoTargetId, deptoSeleccionado);
        }

        if (muniSelect && deptoSeleccionado) {
            await cargarCatalogoDependiente('municipios', { codigo_departamento: deptoSeleccionado }, muniTargetId, muniSeleccionado);
        } else if (muniSelect) {
            llenarSelect(muniSelect, [], null, true);
        }
    }

    /**
     * Carga municipios basados en departamento seleccionado
     */
    async function cargarMunicipiosDependientes(sourceSelect, muniTargetId, muniSeleccionado = null) {
        const deptoId = sourceSelect.value;
        const muniSelect = document.getElementById(muniTargetId);
        if (muniSelect) {
            await cargarCatalogoDependiente('municipios', { codigo_departamento: deptoId }, muniTargetId, muniSeleccionado);
        }
    }

    // =============================================
    // 🔹 CARGA INICIAL DE DATOS
    // =============================================

    /**
     * Carga todos los datos iniciales del egresado
     * Incluye datos personales, formación y experiencia
     */
    async function cargarDatosIniciales() {
        try {
            const result = await llamarAjaxPHP('cargar_hoja_vida.php', 'GET', { codigo_egresado: codigoEgresadoGlobal });
            if (result && result.resultado === 1 && result.data) {
                // Datos existentes: llenar formularios
                await llenarFormularioDP(result.data);
                await actualizarTablaFormacion(result.data.formaciones || []);
                await actualizarTablaExperiencia(result.data.experiencias || []);
            } else {
                // Sin datos existentes: inicializar vacío
                await actualizarTablaFormacion([]);
                await actualizarTablaExperiencia([]);

                // Cargar datos básicos de verificación
                const resultVerif = await llamarAjaxPHP('verificar_egresado.php', 'GET', { codigo_origen: codigoEgresadoGlobal });
                if (resultVerif && resultVerif.resultado === 1 && resultVerif.data) {
                    spanNombreLectura.textContent = `${resultVerif.data.nombres || ''} ${resultVerif.data.apellidos || ''}`;
                    spanDocumentoLectura.textContent = resultVerif.data.documento_identidad || '';
                }

                // Manejar mensajes del servidor
                if (result && result.mensaje) {
                    if (!result.mensaje.toLowerCase().includes('perfil no encontrado')) {
                        mostrarMensaje(result.mensaje, 'info');
                    } else {
                        console.warn("No se encontraron datos preexistentes para el egresado.");
                    }
                } else {
                    console.warn("No se encontraron datos preexistentes o hubo un problema.");
                }
            }
        } catch (error) {
            console.error("Error cargando datos iniciales:", error);
            mostrarError(`Error al cargar la información inicial: ${error.message}`);
        }
    }

    /**
     * Carga todos los catálogos necesarios para los dropdowns
     */
    async function cargarTodosLosCatalogos() {
        try {
            // Cargar múltiples catálogos en paralelo para mejor performance
            const results = await Promise.all([
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'paises' }),
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'genero' }),
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'nivel_estudio' }),
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'aspiracion_salarial' })
            ]);

            // Extraer datos de cada respuesta
            const paisesData = results[0]?.data ?? [];
            const generosData = results[1]?.data ?? [];
            const nivelesData = results[2]?.data ?? [];
            const aspiracionesData = results[3]?.data ?? [];

            // Llenar los selects correspondientes
            llenarSelect('codigo_pais_nacimiento', paisesData, null, true, 'nombre', 'codigo');
            llenarSelect('codigo_pais_residencia', paisesData, null, true, 'nombre', 'codigo');
            llenarSelect('codigo_pais_formacion', paisesData, null, true, 'nombre', 'codigo');
            llenarSelect('codigo_pais_experiencia', paisesData, null, true, 'nombre', 'codigo');
            llenarSelect('codigo_genero', generosData);
            llenarSelect('codigo_nivel_educativo', nivelesData);
            llenarSelect(document.getElementById('codigo_aspiracion_salarial'), aspiracionesData, null, true, 'descripcion');

        } catch (error) {
            console.error("Error cargando catálogos:", error);
            mostrarError(`Error al cargar listas desplegables: ${error.message}`);
        }
    }

    // =============================================
    // 🔹 FUNCIONES PARA LLENAR FORMULARIOS
    // =============================================

    /**
     * Llena el formulario de datos personales con información del servidor
     */
    async function llenarFormularioDP(data) {
        // Información básica de perfil
        spanNombreLectura.textContent = `${data.egresado_nombres || ''} ${data.egresado_apellidos || ''}`;
        spanDocumentoLectura.textContent = data.egresado_documento || '';

        // Campos del formulario
        document.getElementById('codigo_perfil_dp').value = data.codigo_perfil || '';
        document.getElementById('fecha_nacimiento').value = data.fecha_nacimiento ? data.fecha_nacimiento.substring(0, 10) : '';
        document.getElementById('codigo_genero').value = data.codigo_genero || '';
        document.getElementById('telefono_movil').value = data.telefono_movil || '';
        document.getElementById('telefono_fijo').value = data.telefono_fijo || '';
        document.getElementById('email').value = data.email || '';
        document.getElementById('perfil_profesional').value = data.perfil_profesional || '';
        document.getElementById('codigo_aspiracion_salarial').value = data.codigo_aspiracion_salarial || '';

        // Ubicación de nacimiento (con carga dependiente)
        const selPaisNac = document.getElementById('codigo_pais_nacimiento');
        selPaisNac.value = data.codigo_pais_nacimiento || '';
        if (selPaisNac.value) {
            await cargarSelectDependiente(selPaisNac, 'codigo_departamento_nacimiento', 'codigo_municipio_nacimiento', data.codigo_departamento_nacimiento, data.codigo_municipio_nacimiento);
        }

        // Ubicación de residencia (con carga dependiente)
        const selPaisRes = document.getElementById('codigo_pais_residencia');
        selPaisRes.value = data.codigo_pais_residencia || '';
        if (selPaisRes.value) {
            await cargarSelectDependiente(selPaisRes, 'codigo_departamento_residencia', 'codigo_municipio_residencia', data.codigo_departamento_residencia, data.codigo_municipio_residencia);
        }
    }
    //** Cargar niveles de estudio de la api
    //  */
    async function cargarNivelesEstudio() {
        const url = 'modulos/egresados/portal_empleo/Egresados/ajax/cargar_niveles_estudio.php';
        const select = document.getElementById('codigo_nivel_estudio');
        if (!select) return;

        select.innerHTML = '<option value="">Cargando...</option>';

        try {
            const resp = await fetch(url, {
                method: 'GET',
                headers: { 'Accept': 'application/json' }
            });

            const text = await resp.text();
            let json;
            try {
                json = JSON.parse(text);
            } catch {
                console.error('Respuesta no JSON al cargar niveles:', text);
                select.innerHTML = '<option value="">Error al cargar datos</option>';
                return;
            }

            if (!json.success) {
                console.warn('No se pudieron cargar niveles:', json.message || json);
                select.innerHTML = '<option value="">Sin datos disponibles</option>';
                return;
            }

            const niveles = json.data || json.niveles || [];

            // FILTRO APLICADO AQUÍ
            const nivelesFiltrados = niveles.filter(n =>
                ![1, 2, 3, 7, 99].includes(parseInt(n.codigo))
            );

            select.innerHTML = '<option value="">Seleccione...</option>';

            nivelesFiltrados.forEach(nivel => {
                const opt = document.createElement('option');
                opt.value = nivel.codigo;
                opt.textContent = nivel.nombre;
                select.appendChild(opt);
            });

        } catch (err) {
            console.error('Error en cargarNivelesEstudio():', err);
            select.innerHTML = '<option value="">Error de conexión</option>';
        }
    }


    // Llamar cuando se cargue el DOM
    cargarNivelesEstudio();

    /**
     * Llena el formulario de formación académica para edición
     */
    function llenarFormularioFormacion(data) {
        document.getElementById('codigo_formacion').value = data.codigo_formacion || '';
        document.getElementById('codigo_nivel_estudio').value = data.codigo_nivel_estudio || data.codigo_nivel_educativo || '';
        document.getElementById('titulo_formacion').value = data.titulo || '';
        document.getElementById('institucion_formacion').value = data.institucion || '';
        document.getElementById('codigo_pais_formacion').value = data.codigo_pais || '';
        document.getElementById('fecha_finalizacion_formacion').value = data.fecha_finalizacion ? data.fecha_finalizacion.substring(0, 10) : '';
        document.getElementById('profesion_formacion').value = data.profesion || '';
        mostrarFormulario(divFormFormacion);
    }


    /**
     * Llena el formulario de experiencia laboral para edición
     */
    async function llenarFormularioExperiencia(data) {
        document.getElementById('codigo_experiencia').value = data.codigo_experiencia || '';
        document.getElementById('perfil_experiencia').value = data.perfil || '';
        document.getElementById('nombre_empresa').value = data.empresa || '';
        document.getElementById('nombre_cargo_experiencia').value = data.nombre_cargo || '';
        document.getElementById('ocupacion_experiencia').value = data.ocupacion || '';
        document.getElementById('fecha_inicio_experiencia').value = data.fecha_inicio ? data.fecha_inicio.substring(0, 10) : '';
        document.getElementById('funciones_experiencia').value = data.funciones || '';
        document.getElementById('total_meses_experiencia').value = data.total_meses || '';

        // Manejo especial para fechas de experiencia actual
        if (data.fecha_finalizacion === null || data.fecha_finalizacion === '') {
            document.getElementById('fecha_fin_experiencia').value = '';
            chkTrabajoActual.checked = true;
            inputFechaFinExperiencia.disabled = true;
        } else {
            document.getElementById('fecha_fin_experiencia').value = data.fecha_finalizacion ? data.fecha_finalizacion.substring(0, 10) : '';
            chkTrabajoActual.checked = false;
            inputFechaFinExperiencia.disabled = false;
        }

        // Ubicación de la experiencia (con carga dependiente)
        const selPaisExp = document.getElementById('codigo_pais_experiencia');
        selPaisExp.value = data.codigo_pais || '';
        if (selPaisExp.value) {
            await cargarSelectDependiente(selPaisExp, 'codigo_departamento_experiencia', 'codigo_municipio_experiencia', data.codigo_departamento, data.codigo_municipio);
        }
        mostrarFormulario(divFormExperiencia);
    }

    // =============================================
    // 🔹 FUNCIONES PARA ACTUALIZAR TABLAS
    // =============================================

    /**
     * Actualiza la tabla de formación académica con datos del servidor o proporcionados
     */
    async function actualizarTablaFormacion(formaciones = null) {
        // Si no se proporcionan datos, cargarlos del servidor
        if (formaciones === null) {
            try {
                const result = await llamarAjaxPHP('cargar_hoja_vida.php', 'GET', { codigo_egresado: codigoEgresadoGlobal });
                formaciones = (result && result.resultado === 1 && result.data) ? (result.data.formaciones || []) : [];
            } catch (error) {
                console.error("Error recargando formaciones:", error);
                mostrarError('No se pudo actualizar la lista de formación.');
                formaciones = [];
            }
        }

        // Limpiar tabla
        tbodyFormacion.innerHTML = '';

        if (formaciones.length > 0) {
            formaciones.forEach(f => {
                // Obtener textos descriptivos desde los selects
                const nivelSelect = document.getElementById('codigo_nivel_estudio');
                const paisSelect = document.getElementById('codigo_pais_formacion');
                const nivelOpcion = nivelSelect ? nivelSelect.querySelector(`option[value="${f.codigo_nivel_estudio}"]`) : null;
                const paisOpcion = paisSelect ? paisSelect.querySelector(`option[value="${f.codigo_pais}"]`) : null;
                const nivelTexto = nivelOpcion ? nivelOpcion.textContent : (f.codigo_nivel_estudio || 'N/A');
                const paisTexto = paisOpcion ? paisOpcion.textContent : (f.codigo_pais || '');
                const fechaFinTexto = f.fecha_finalizacion ? f.fecha_finalizacion.substring(0, 10) : '';

                // Crear fila de tabla
                const row = tbodyFormacion.insertRow();
                row.innerHTML = `
                <td>${nivelTexto}</td>
                <td>${f.titulo || ''}</td>
                <td>${fechaFinTexto}</td>
                <td>${paisTexto}</td>
                <td>${f.profesion || ''}</td>
                <td>
                    <button class="btn-editar-formacion" data-formacion='${JSON.stringify(f)}'>✏️</button>
                    <button class="btn-eliminar-formacion" data-id="${f.codigo_formacion}">❌</button>
                </td>`;
            });
        } else {
            // Mostrar estado vacío si no hay registros
            tbodyFormacion.innerHTML = '<tr><td colspan="6">No hay registros de formación.</td></tr>';
        }
    }


    async function FormacionIncaEgresado(formaciones = null) {
    }

    /**
     * Actualiza la tabla de experiencia laboral con datos del servidor o proporcionados
     */
    async function actualizarTablaExperiencia(experiencias = null) {
        // Si no se proporcionan datos, cargarlos del servidor
        if (experiencias === null) {
            try {
                const result = await llamarAjaxPHP('cargar_hoja_vida.php', 'GET', { codigo_egresado: codigoEgresadoGlobal });
                experiencias = (result && result.resultado === 1 && result.data) ? (result.data.experiencias || []) : [];
            } catch (error) {
                console.error("Error recargando experiencias:", error);
                mostrarError('No se pudo actualizar la lista de experiencia.');
                experiencias = [];
            }
        }

        // Limpiar tabla
        tbodyExperiencia.innerHTML = '';

        if (experiencias.length > 0) {
            // Llenar tabla con experiencias
            experiencias.forEach(e => {
                const paisSelect = document.getElementById('codigo_pais_experiencia');
                const paisOpcion = paisSelect ? paisSelect.querySelector(`option[value="${e.codigo_pais}"]`) : null;
                const paisTexto = paisOpcion ? paisOpcion.textContent : (e.codigo_pais || '');
                const fechaInicioTexto = e.fecha_inicio ? e.fecha_inicio.substring(0, 10) : '';
                const fechaFinTexto = e.fecha_finalizacion ? e.fecha_finalizacion.substring(0, 10) : 'Actual';

                const row = tbodyExperiencia.insertRow();
                row.innerHTML = `
                    <td>${e.nombre_cargo || ''}</td>
                    <td>${e.ocupacion || ''}</td>
                    <td>${paisTexto}</td>
                    <td>${fechaInicioTexto}</td>
                    <td>${fechaFinTexto}</td>
                    <td>
                        <button class="btn-editar-experiencia" data-experiencia='${JSON.stringify(e)}'>✏️</button>
                        <button class="btn-eliminar-experiencia" data-id="${e.codigo_experiencia}">❌</button>
                    </td>`;
            });
            // Actualizar estado del checkbox de "sin experiencia"
            checkSinExperiencia.checked = false;
            contenedorExperiencia.style.display = 'block';
        } else {
            // Mostrar estado vacío
            tbodyExperiencia.innerHTML = '<tr><td colspan="6">No hay registros de experiencia.</td></tr>';
            checkSinExperiencia.checked = true;
            contenedorExperiencia.style.display = 'none';
        }
    }

    // =============================================
    // 🔹 FUNCIONES DE GUARDADO PRINCIPALES
    // =============================================

    /**
     * Guarda los datos personales y condiciones de tratamiento de datos
     */
    async function guardarDatosPersonalesYCondiciones() {
        if (!checkAceptaTerminos.checked) {
            mostrarError('Debe aceptar la política de tratamiento de datos para guardar.');
            return;
        }

        // Combinar formularios en un objeto simple
        const formDataDP = new FormData(formDP);
        const formDataCond = new FormData(formCondiciones);
        for (const [k, v] of formDataCond.entries()) formDataDP.append(k, v);

        // Convertir FormData a objeto plano para usar llamarAjaxPHP
        const dataCompleta = {};
        for (const [k, v] of formDataDP.entries()) dataCompleta[k] = v;

        btnGuardarHojaVida.disabled = true;

        try {
            // Usar llamarAjaxPHP con POST hacia el proxy local
            const resultado = await llamarAjaxPHP('guardar_datos_personales.php', 'POST', dataCompleta);

            if (resultado && (resultado.resultado === 1 || resultado.success)) {
                mostrarMensaje(resultado.message || 'Datos personales guardados correctamente.');
                if (resultado.data) {
                    await llenarFormularioDP(resultado.data);
                }
            } else {
                mostrarError(resultado.message || 'Error al guardar los datos.');
            }
        } catch (error) {
            console.error("Error guardando DP:", error);
            mostrarError(`Error al guardar: ${error.message}`);
        } finally {
            btnGuardarHojaVida.disabled = false;
        }
    }

    // =============================================
    // 🔹 EVENT LISTENERS - DATOS PERSONALES
    // =============================================

    if (btnGuardarHojaVida) {
        btnGuardarHojaVida.addEventListener('click', guardarDatosPersonalesYCondiciones);
    }

    // =============================================
    // 🔹 EVENT LISTENERS - FORMACIÓN ACADÉMICA
    // =============================================

    // Botón: Nueva formación
    btnNuevaFormacion.addEventListener('click', () => {
        resetearFormulario(formFormacion);
        mostrarFormulario(divFormFormacion);
        btnNuevaFormacion.style.display = 'none';
    });

    // Botón: Cancelar formación
    btnCancelarFormacion.addEventListener('click', () => {
        ocultarFormulario(divFormFormacion);
        resetearFormulario(formFormacion);
        btnNuevaFormacion.style.display = 'inline-block';
    });

    // Botón: Guardar formación
    btnGuardarFormacion.addEventListener('click', async () => {
        const formData = new FormData(formFormacion);
        const data = Object.fromEntries(formData.entries());
        const codigoFormacion = data.codigo_formacion;

        // 🔹 Asegurar que el campo correcto se envíe
        const nivel = document.getElementById('codigo_nivel_estudio')?.value || '';
        data.codigo_nivel_estudio = nivel; // nombre correcto que Laravel espera

        // Valor por defecto para profesión
        if (!data.profesion) data.profesion = 'NA';

        // Deshabilitar botones durante el proceso
        btnGuardarFormacion.disabled = true;
        btnCancelarFormacion.disabled = true;

        try {
            let resultado;
            let params = { ...data };
            let script = '';
            let method = '';

            // Determinar si es creación o actualización
            if (codigoFormacion) {
                script = 'actualizar_formacion.php';
                method = 'PUT';
            } else {
                script = 'crear_formacion.php';
                method = 'POST';
            }

            resultado = await llamarAjaxPHP(script, method, params);

            if (resultado && resultado.resultado === 1) {
                mostrarMensaje(resultado.message || 'Formación guardada.');
                ocultarFormulario(divFormFormacion);
                resetearFormulario(formFormacion);
                btnNuevaFormacion.style.display = 'inline-block';
                await actualizarTablaFormacion();
            } else {
                mostrarError(resultado.message || 'Error al guardar formación.');
            }
        } catch (error) {
            console.error("Error guardando form:", error);
            mostrarError(`Error al guardar: ${error.message}`);
        } finally {
            btnGuardarFormacion.disabled = false;
            btnCancelarFormacion.disabled = false;
        }
    });

    // Event delegation para botones de la tabla de formación
    tbodyFormacion.addEventListener('click', async (event) => {
        const targetButton = event.target.closest('button');
        if (!targetButton) return;

        // Botón Editar formación
        if (targetButton.classList.contains('btn-editar-formacion')) {
            const dataString = targetButton.dataset.formacion;
            if (dataString) {
                try {
                    const data = JSON.parse(dataString);
                    llenarFormularioFormacion(data);
                    btnNuevaFormacion.style.display = 'none';
                    window.scrollTo({ top: divFormFormacion.offsetTop - 20, behavior: 'smooth' });
                } catch (e) { mostrarError("Error al leer datos para editar."); }
            } else { mostrarError("No se encontraron datos para editar."); }
        }
        // Botón Eliminar formación
        else if (targetButton.classList.contains('btn-eliminar-formacion')) {
            const idFormacion = targetButton.dataset.id;
            if (idFormacion && confirm('¿Está seguro de que desea eliminar este registro de formación?')) {
                targetButton.disabled = true;
                try {
                    const resultado = await llamarAjaxPHP('eliminar_formacion.php', 'DELETE', { codigo_formacion: idFormacion });
                    if (resultado && resultado.resultado === 1) {
                        mostrarMensaje('Formación eliminada.');
                        await actualizarTablaFormacion();
                    } else {
                        mostrarError(resultado.message || 'No se pudo eliminar.');
                        targetButton.disabled = false;
                    }
                } catch (error) {
                    console.error("Error eliminando form:", error);
                    mostrarError(`Error al eliminar: ${error.message}`);
                    targetButton.disabled = false;
                }
            }
        }
    });

    // =============================================
    // 🔹 EVENT LISTENERS - EXPERIENCIA LABORAL
    // =============================================

    // Botón: Nueva experiencia
    btnNuevaExperiencia.addEventListener('click', () => {
        resetearFormulario(formExperiencia);
        mostrarFormulario(divFormExperiencia);
        btnNuevaExperiencia.style.display = 'none';
    });

    // Botón: Cancelar experiencia
    btnCancelarExperiencia.addEventListener('click', () => {
        ocultarFormulario(divFormExperiencia);
        resetearFormulario(formExperiencia);
        btnNuevaExperiencia.style.display = 'inline-block';
    });

    // Botón: Guardar experiencia
    btnGuardarExperiencia.addEventListener('click', async () => {
        const formData = new FormData(formExperiencia);
        const data = Object.fromEntries(formData.entries());
        const codigoExperiencia = data.codigo_experiencia;

        // Manejar fecha de finalización para trabajo actual
        data.fecha_finalizacion = chkTrabajoActual.checked ? null : (data.fecha_finalizacion || null);
        delete data.trabajo_actual_experiencia;

        // Deshabilitar botones durante el proceso
        btnGuardarExperiencia.disabled = true;
        btnCancelarExperiencia.disabled = true;
        try {
            let resultado;
            let params = { ...data };
            let script = '';
            let method = '';

            // Determinar si es creación o actualización de experiencia
            if (codigoExperiencia) {
                script = 'actualizar_experiencia.php';
                method = 'PUT';
            } else {
                script = 'crear_experiencia.php';
                method = 'POST';
            }

            resultado = await llamarAjaxPHP(script, method, params);

            if (resultado && resultado.resultado === 1) {
                mostrarMensaje(resultado.message || 'Experiencia guardada.');
                ocultarFormulario(divFormExperiencia);
                resetearFormulario(formExperiencia);
                btnNuevaExperiencia.style.display = 'inline-block';
                await actualizarTablaExperiencia();
            } else {
                mostrarError(resultado.message || 'Error al guardar experiencia.');
            }
        } catch (error) {
            console.error("Error guardando exp:", error);
            mostrarError(`Error al guardar: ${error.message}`);
        }
        finally {
            btnGuardarExperiencia.disabled = false;
            btnCancelarExperiencia.disabled = false;
        }
    });

    // Event delegation para botones de la tabla de experiencia
    tbodyExperiencia.addEventListener('click', async (event) => {
        const targetButton = event.target.closest('button');
        if (!targetButton) return;

        // Botón Editar experiencia
        if (targetButton.classList.contains('btn-editar-experiencia')) {
            const dataString = targetButton.dataset.experiencia;
            if (dataString) {
                try {
                    const data = JSON.parse(dataString);
                    await llenarFormularioExperiencia(data);
                    btnNuevaExperiencia.style.display = 'none';
                    window.scrollTo({ top: divFormExperiencia.offsetTop - 20, behavior: 'smooth' });
                } catch (e) { mostrarError("Error al leer datos para editar."); }
            } else { mostrarError("No se encontraron datos para editar."); }

        }
        // Botón Eliminar experiencia
        else if (targetButton.classList.contains('btn-eliminar-experiencia')) {
            const idExperiencia = targetButton.dataset.id;
            if (idExperiencia && confirm('¿Está seguro de que desea eliminar este registro de experiencia?')) {
                targetButton.disabled = true;
                try {
                    const resultado = await llamarAjaxPHP('eliminar_experiencia.php', 'DELETE', { codigo_experiencia: idExperiencia });
                    if (resultado && resultado.resultado === 1) {
                        mostrarMensaje('Experiencia eliminada.');
                        await actualizarTablaExperiencia();
                    } else {
                        mostrarError(resultado.message || 'No se pudo eliminar.');
                        targetButton.disabled = false;
                    }
                } catch (error) {
                    console.error("Error eliminando exp:", error);
                    mostrarError(`Error al eliminar: ${error.message}`);
                    targetButton.disabled = false;
                }
            }
        }
    });

    // =============================================
    // 🔹 MANEJO DE TRABAJO ACTUAL
    // =============================================

    /**
     * Controla el comportamiento del checkbox "Trabajo actual"
     * - Si está marcado: deshabilita y limpia el campo de fecha fin
     * - Si no está marcado: habilita el campo de fecha fin
     */
    chkTrabajoActual.addEventListener('change', (event) => {
        inputFechaFinExperiencia.disabled = event.target.checked;
        if (event.target.checked) {
            inputFechaFinExperiencia.value = '';
        }
    });

    // =============================================
    // 🔹 MANEJO DE "SIN EXPERIENCIA"
    // =============================================

    /**
     * Controla el checkbox "Sin experiencia laboral"
     * - Si se marca: oculta el contenedor de experiencia y elimina registros existentes
     * - Si se desmarca: muestra el contenedor de experiencia
     */
    checkSinExperiencia.addEventListener('change', (event) => {
        const tieneExperiencia = !event.target.checked;
        if (tieneExperiencia) {
            // Mostrar sección de experiencia
            contenedorExperiencia.style.display = 'block';
        } else {
            // Ocultar sección de experiencia - con confirmación si hay datos
            if (tbodyExperiencia.querySelectorAll('tr').length > 0 && !tbodyExperiencia.querySelector('td[colspan="6"]')) {
                if (confirm('Al marcar "Sin experiencia", se eliminarán todos los registros de experiencia guardados. ¿Desea continuar?')) {
                    eliminarTodasLasExperiencias();
                    contenedorExperiencia.style.display = 'none';
                } else {
                    // Revertir el cambio si el usuario cancela
                    event.target.checked = false;
                }
            } else {
                // No hay experiencias, simplemente ocultar
                contenedorExperiencia.style.display = 'none';
            }
            // Resetear formulario de experiencia
            ocultarFormulario(divFormExperiencia);
            resetearFormulario(formExperiencia);
            btnNuevaExperiencia.style.display = 'inline-block';
        }
    });

    /**
     * Elimina todas las experiencias laborales registradas
     * Se ejecuta cuando el usuario marca "Sin experiencia" teniendo registros previos
     */
    async function eliminarTodasLasExperiencias() {
        const botonesEliminar = tbodyExperiencia.querySelectorAll('.btn-eliminar-experiencia');
        if (botonesEliminar.length === 0) {
            await actualizarTablaExperiencia();
            return;
        }

        mostrarMensaje('Eliminando todas las experiencias...', 'info');
        const promesas = [];

        // Crear array de promesas para eliminar todas las experiencias en paralelo
        botonesEliminar.forEach(boton => {
            const idExperiencia = boton.dataset.id;
            promesas.push(llamarAjaxPHP('eliminar_experiencia.php', 'DELETE', { codigo_experiencia: idExperiencia }));
        });

        try {
            // Ejecutar todas las eliminaciones en paralelo
            await Promise.all(promesas);
            mostrarMensaje('Todas las experiencias han sido eliminadas.', 'success');
        } catch (error) {
            console.error("Error eliminando todas las experiencias:", error);
            mostrarError('Algunas experiencias no se pudieron eliminar. Recargue la página.');
        } finally {
            // Actualizar la tabla independientemente del resultado
            await actualizarTablaExperiencia();
        }
    }

    // =============================================
    // 🔹 CARGA DEPENDIENTE AUTOMÁTICA DE SELECTS
    // =============================================

    /**
     * Event listener global para selects con dependencias
     * Detecta cambios en selects y carga automáticamente los selects dependientes
     * Ej: País → Departamento → Municipio
     */
    document.addEventListener('change', async function (event) {
        if (event.target.classList.contains('select-dependiente')) {
            const sourceSelectElement = event.target;
            const targetDeptoId = sourceSelectElement.dataset.dependienteDepto;
            const targetMuniId = document.getElementById(targetDeptoId)?.dataset.dependienteMunicipio;

            if (targetDeptoId) {
                // Cargar departamentos y municipios en cascada
                await cargarSelectDependiente(sourceSelectElement, targetDeptoId, targetMuniId);
            } else if (event.target.dataset.dependienteMunicipio) {
                // Cargar solo municipios (cuando ya se seleccionó departamento)
                await cargarMunicipiosDependientes(sourceSelectElement, event.target.dataset.dependienteMunicipio);
            }
        }
    });




    function configurarCalculoMesesExperiencia() {
        const inputInicio = document.getElementById("fecha_inicio_experiencia");
        const inputFin = document.getElementById("fecha_fin_experiencia");
        const inputTotal = document.getElementById("total_meses_experiencia");
        const chkActual = document.getElementById("trabajo_actual_experiencia");

        function calcular() {
            const inicio = inputInicio.value ? new Date(inputInicio.value + "T00:00:00") : null;
            let fin = inputFin.value ? new Date(inputFin.value + "T00:00:00") : null;

            // Si trabaja actualmente → fin = hoy
            if (chkActual.checked) {
                fin = new Date();
                inputFin.disabled = true;
                inputFin.value = "";
            } else {
                inputFin.disabled = false;
            }

            if (!inicio || !fin) {
                inputTotal.value = "";
                return;
            }

            // Cálculo de meses
            let meses =
                (fin.getFullYear() - inicio.getFullYear()) * 12 +
                (fin.getMonth() - inicio.getMonth());

            // Si el día final es >= día inicial, sumar 1 mes
            if (fin.getDate() >= inicio.getDate()) {
                meses += 1;
            }

            if (meses < 0) meses = 0;

            inputTotal.value = meses;
        }

        // Eventos
        inputInicio.addEventListener("change", calcular);
        inputFin.addEventListener("change", calcular);
        chkActual.addEventListener("change", calcular);
    }





    // =============================================
    // 🔹 INICIALIZACIÓN DE LA APLICACIÓN
    // =============================================

    /**
     * Función de inicialización principal
     * Carga catálogos y datos iniciales cuando el DOM está listo
     */
    async function inicializar() {
        await cargarTodosLosCatalogos();
        await cargarDatosIniciales();
        await configurarCalculoMesesExperiencia();        // await FormacionIncaEgresado();
    }

    // =============================================
    // 🔹 MANEJO DEL MODAL DE NORMAS
    // =============================================

    /**
     * Muestra el modal con las normas y políticas
     */
    function mostrarModalNormas() {
        if (modalNormas) {
            modalNormas.style.display = "block";
        }
    }

    /**
     * Cierra el modal de normas
     */
    function cerrarModalNormas() {
        if (modalNormas) {
            modalNormas.style.display = "none";
        }
    }

    // Cerrar modal al hacer clic fuera del contenido
    window.addEventListener("click", function (event) {
        if (event.target === modalNormas) {
            cerrarModalNormas();
        }
    });

    // Cerrar modal con tecla Escape
    window.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            cerrarModalNormas();
        }
    });

    // Conectar el enlace "normas" con la función de mostrar modal
    if (linkNormas) {
        linkNormas.addEventListener("click", function (e) {
            e.preventDefault();
            mostrarModalNormas();
        });
    }

    // Conectar el botón de cerrar del modal
    if (cerrarModal) {
        cerrarModal.addEventListener("click", cerrarModalNormas);
    }

    // =============================================
    // 🔹 INICIO DE LA APLICACIÓN
    // =============================================

    /**
     * Punto de entrada principal - ejecuta la inicialización
     * cuando el DOM está completamente cargado
     */
    inicializar();
});