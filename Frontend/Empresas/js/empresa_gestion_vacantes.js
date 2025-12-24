document.addEventListener('DOMContentLoaded', function () {
    const codigoEmpresaGlobal = document.getElementById('codigo_empresa_global')?.value;
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empresas/ajax/';

    if (!codigoEmpresaGlobal || !usuarioSistemaGlobal) {
        console.error("Error: No se encontraron los códigos globales de empresa o usuario.");
        mostrarError('No se pudo inicializar la página. Falta información de la empresa.');
        return;
    }


    const formVacante = document.getElementById('formVacante');
    const divFormVacante = document.getElementById('divFormVacante');
    const btnNuevaVacante = document.getElementById('btn_nueva_vacante');
    const btnGuardarVacante = document.getElementById('btn_guardar_vacante');
    const btnCancelarVacante = document.getElementById('btn_cancelar_vacante');
    const tbodyVacantes = document.getElementById('tablaVacantes').querySelector('tbody');
    const paginacionDiv = document.getElementById('paginacion_vacantes');
    const selectTipoSalario = document.getElementById('tipo_salario');
    const inputSalarioMin = document.getElementById('salario_min');
    const inputSalarioMax = document.getElementById('salario_max');
    const inputSalarioTexto = document.getElementById('salario_texto');

    console.log('Variables globales:', {
        codigoEmpresaGlobal,
        usuarioSistemaGlobal,
        ajaxBaseUrl
    });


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
                    if (typeof value === 'boolean') {
                        value = value ? '1' : '0';
                    }
                    if (value !== null && value !== undefined) {

                        if (Array.isArray(value)) {
                            value.forEach(item => formData.append(key + '[]', item));
                        } else {
                            formData.append(key, value);
                        }
                    } else {
                        formData.append(key, '');
                    }
                }
                options.body = formData;
            } else if (method === 'PUT') {
                options.headers['Content-Type'] = 'application/json';

                const jsonData = {};
                for (const key in data) {
                    let value = data[key];
                    if (typeof value === 'boolean') {
                        jsonData[key] = value ? 1 : 0;
                    } else {
                        jsonData[key] = value;
                    }
                }
                options.body = JSON.stringify(jsonData);
            } else {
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

    function mostrarFormulario(divForm) { divForm.style.display = 'block'; }
    function ocultarFormulario(divForm) { divForm.style.display = 'none'; }
    function resetearFormulario(formElement) {
        formElement.reset();
        formElement.codigo_vacante.value = '';
        gestionarCamposSalario();

        const multiSelect = formElement.querySelector('.multi-select');
        if (multiSelect) {
            Array.from(multiSelect.options).forEach(option => option.selected = false);
        }
    }
    function mostrarMensaje(mensaje, tipo = 'success') { console.log(`Mensaje (${tipo}): ${mensaje}`); alert(mensaje); }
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

                if (Array.isArray(valorSeleccionado) && valorSeleccionado.includes(String(value))) {
                    option.selected = true;
                } else if (!Array.isArray(valorSeleccionado) && valorSeleccionado && value == valorSeleccionado) {
                    option.selected = true;
                }
                select.appendChild(option);
            });
        }
    }

    async function cargarProgramas() {
        try {
            console.log('Iniciando carga de programas...');
            const resultado = await llamarAjaxPHP('listar_programas.php', 'GET', null);
            console.log('Respuesta raw:', resultado);

            if (resultado && resultado.resultado === 1 && Array.isArray(resultado.data)) {

                // Construimos el texto del select según lo que tú pediste:
                // "Técnico Laboral por Competencias en Tramitador de Aduanas"
                // y profesión = nombre solo
                const dataProcesada = resultado.data.map(p => ({
                    ...p,
                    texto_mostrar: `${p.titulo} ${p.nombre}`.trim()
                }));

                const select = document.getElementById("select_programa");

                llenarSelect(
                    select,
                    dataProcesada,
                    null,
                    true,
                    'texto_mostrar',
                    'codigo_programa'
                );

                console.log('Programas cargados:', select.options.length - 1);

            } else {
                console.warn('No hay datos válidos de programas.', resultado);
            }
        } catch (error) {
            console.error('ERROR cargando programas:', error);
            mostrarError(`Error al cargar las disciplinas: ${error.message}`);
        }
    }



    function verificarSelects() {
        const selects = ['codigo_nivel_estudio', 'select_programa', 'codigo_tipo_contrato',
            'codigo_sector_economico', 'departamento', 'municipios'];

        selects.forEach(id => {
            const select = document.getElementById(id);
            if (select) {
                console.log(`Estado de ${id}:`, {
                    opciones: select.options.length,
                    valorActual: select.value,
                    habilitado: !select.disabled
                });
            } else {
                console.log(`Select ${id} no encontrado`);
            }
        });
    }

    // Modificar la función cargarCatalogosVacante para incluir más logs
    async function cargarCatalogosVacante() {
        try {
            console.log('Iniciando carga de catálogos...');

            // Nivel Educativo
            console.log('Cargando niveles educativos...');
            const nivelesResponse = await llamarAjaxPHP('listar_niveles_estudio.php', 'GET', null);
            console.log('Respuesta niveles educativos:', nivelesResponse);

            if (nivelesResponse && nivelesResponse.resultado === 1 && Array.isArray(nivelesResponse.data)) {
                const selectNivel = document.getElementById("codigo_nivel_estudio");
                llenarSelect(selectNivel, nivelesResponse.data, null, true, 'nombre', 'codigo');
                console.log('Niveles educativos cargados:', selectNivel.options.length);
            }

            // Programas
            console.log('Cargando programas...');
            const programasResponse = await llamarAjaxPHP('listar_programas.php', 'GET', null);
            console.log('Respuesta programas:', programasResponse);

            if (programasResponse && programasResponse.resultado === 1 && Array.isArray(programasResponse.data)) {
                const selectPrograma = document.getElementById("select_programa");
                llenarSelect(selectPrograma, programasResponse.data, null, true, 'nombre', 'codigo');
                console.log('Programas cargados:', selectPrograma.options.length);
            }

            // Tipo de Contrato
            console.log('Cargando tipos de contrato...');
            const contratosResponse = await llamarAjaxPHP('listar_tipos_contrato.php', 'GET', null);
            console.log('Respuesta tipos contrato:', contratosResponse);

            if (contratosResponse && contratosResponse.resultado === 1 && Array.isArray(contratosResponse.data)) {
                const selectContrato = document.getElementById("codigo_tipo_contrato");
                llenarSelect(selectContrato, contratosResponse.data, null, true, 'nombre', 'codigo');
                console.log('Tipos de contrato cargados:', selectContrato.options.length);
            }

            // Sector Económico
            console.log('Cargando sectores económicos...');
            const sectoresResponse = await llamarAjaxPHP('listar_sectores_economicos.php', 'GET', null);
            console.log('Respuesta sectores económicos:', sectoresResponse);

            if (sectoresResponse && sectoresResponse.resultado === 1 && Array.isArray(sectoresResponse.data)) {
                const selectSector = document.getElementById("codigo_sector_economico");
                llenarSelect(selectSector, sectoresResponse.data, null, true, 'nombre', 'codigo');
                console.log('Sectores económicos cargados:', selectSector.options.length);
            }

            // Departamento
            console.log('Cargando departamentos...');
            const departamentosResponse = await llamarAjaxPHP('listar_departamentos.php', 'GET', null);
            console.log('Respuesta departamentos:', departamentosResponse);

            if (departamentosResponse && departamentosResponse.resultado === 1 && Array.isArray(departamentosResponse.data)) {
                const selectDepartamento = document.getElementById("departamento");
                llenarSelect(selectDepartamento, departamentosResponse.data, null, true, 'nombre', 'codigo');
                console.log('Departamentos cargados:', selectDepartamento.options.length);
            }

            // Municipios
            console.log('Cargando municipios...');
            const municipiosResponse = await llamarAjaxPHP('listar_municipios.php', 'GET', null);
            console.log('Respuesta municipios:', municipiosResponse);

            if (municipiosResponse && municipiosResponse.resultado === 1 && Array.isArray(municipiosResponse.data)) {
                const selectMunicipio = document.getElementById("municipios");
                llenarSelect(selectMunicipio, municipiosResponse.data, null, true, 'nombre', 'codigo');
                console.log('Municipios cargados:', selectMunicipio.options.length);
            }

        } catch (error) {
            console.error('Error al cargar catálogos:', error);
            mostrarError('Error al cargar los catálogos de la vacante.');
        }
    }

    async function cargarDatosEmpresaParaForm() {
        try {

            const result = await llamarAjaxPHP('cargar_perfil_empresa.php', 'GET', { codigo_empresa: codigoEmpresaGlobal });
            if (result && result.resultado === 1 && result.data && result.data.perfil) {
                const perfil = result.data.perfil;
                document.getElementById('codigo_tipo_documento').value = perfil.codigo_tipo_documento || '';
                document.getElementById('documento_identidad').value = perfil.nit || '';
                document.getElementById('razon_social').value = perfil.razon_social || '';
            } else {
                mostrarError("No se pudieron cargar los datos de la empresa para la vacante.");
            }
        } catch (error) {
            console.error("Error cargando datos de empresa:", error);
            mostrarError("Error al obtener datos de la empresa.");
        }
    }

    async function cargarVacantes(pagina = 1) {
        tbodyVacantes.innerHTML = '<tr><td colspan="6">Cargando...</td></tr>';
        paginacionDiv.style.display = 'none';
        try {

            const response = await llamarAjaxPHP('cargar_vacantes.php', 'GET', { codigo_empresa: codigoEmpresaGlobal, page: pagina });


            const data = response.data || response;
            const vacantes = data.data || [];

            renderizarTablaVacantes(vacantes);
            renderizarPaginacion(data.meta || data);

        } catch (error) {
            console.error("Error cargando vacantes:", error);
            tbodyVacantes.innerHTML = '<tr><td colspan="6">Error al cargar las vacantes.</td></tr>';
            mostrarError(`Error al cargar vacantes: ${error.message}`);
        }
    }

    function renderizarTablaVacantes(vacantes) {
        tbodyVacantes.innerHTML = '';
        if (vacantes.length > 0) {
            vacantes.forEach(v => {
                // Determinar texto del estado
                let estadoTexto = 'Desconocido';
                switch (parseInt(v.codigo_estado)) {
                    case 0: estadoTexto = 'Desactivada'; break;
                    case 1: estadoTexto = 'Borrador'; break;
                    case 2: estadoTexto = 'Publicada'; break;
                    case 3: estadoTexto = 'Suspendida'; break;
                    case 4: estadoTexto = 'Cerrada'; break;
                }

                const row = tbodyVacantes.insertRow();
                row.innerHTML = `
                    <td>${v.titulo || ''}</td>
                    <td>${v.cargo || ''}</td>
                    <td>${v.fecha_publicacion ? v.fecha_publicacion.substring(0, 10) : ''}</td>
                    <td>${v.fecha_vencimiento ? v.fecha_vencimiento.substring(0, 10) : ''}</td>
                    <td>${estadoTexto}</td>
                    <td>
                        <button class="btn-editar-vacante" data-id="${v.codigo_vacante}">✏️</button>
                        <button class="btn-eliminar-vacante" data-id="${v.codigo_vacante}">❌</button>
                    </td>`;
            });
        } else {
            tbodyVacantes.innerHTML = '<tr><td colspan="6">No hay vacantes creadas.</td></tr>';
        }
    }

    function renderizarPaginacion(paginacionData) {

        paginacionDiv.innerHTML = '';
        if (paginacionData.last_page > 1) {
            paginacionDiv.style.display = 'block';
            const currentPage = paginacionData.current_page;
            const lastPage = paginacionData.last_page;

            if (paginacionData.prev_page_url) {
                paginacionDiv.insertAdjacentHTML('beforeend', `<button data-page="${currentPage - 1}">« Anterior</button>`);
            }
            const pagesToShow = 5;
            let startPage = Math.max(1, currentPage - Math.floor(pagesToShow / 2));
            let endPage = Math.min(lastPage, startPage + pagesToShow - 1);
            if (endPage - startPage < pagesToShow - 1) { startPage = Math.max(1, endPage - pagesToShow + 1); }
            for (let i = startPage; i <= endPage; i++) {
                const activeClass = (i === currentPage) ? 'current-page' : '';
                paginacionDiv.insertAdjacentHTML('beforeend', `<button class="${activeClass}" data-page="${i}">${i}</button>`);
            }
            if (paginacionData.next_page_url) {
                paginacionDiv.insertAdjacentHTML('beforeend', `<button data-page="${currentPage + 1}">Siguiente »</button>`);
            }
        } else {
            paginacionDiv.style.display = 'none';
        }
    }

    async function llenarFormularioVacante(idVacante) {
        resetearFormulario(formVacante);
        try {

            const resultado = await llamarAjaxPHP('cargar_vacante.php', 'GET', { codigo_vacante: idVacante, codigo_empresa: codigoEmpresaGlobal });
            if (resultado && resultado.resultado === 1 && resultado.data) {
                const data = resultado.data;
                formVacante.codigo_vacante.value = data.codigo_vacante || '';
                formVacante.codigo_vacante_spe.value = data.codigo_vacante_spe || '';
                formVacante.titulo.value = data.titulo || '';
                formVacante.descripcion.value = data.descripcion || '';
                formVacante.cargo.value = data.cargo || '';
                formVacante.cantidad.value = data.cantidad || 1;
                formVacante.experiencia_meses.value = data.experiencia_meses !== null ? data.experiencia_meses : 0;
                formVacante.codigo_nivel_estudio.value = data.codigo_nivel_estudio || '';
                formVacante.disciplina_profesion.value = data.disciplina_profesion || '';
                formVacante.codigo_tipo_contrato.value = data.codigo_tipo_contrato || '';
                formVacante.codigo_sector_economico.value = data.codigo_sector_economico || '';
                formVacante.tipo_salario.value = data.tipo_salario || '';
                formVacante.salario_min.value = data.salario_min || '';
                formVacante.salario_max.value = data.salario_max || '';
                formVacante.salario_texto.value = data.salario_texto || '';
                formVacante.fecha_publicacion.value = data.fecha_publicacion ? data.fecha_publicacion.substring(0, 10) : '';
                formVacante.fecha_cierre.value = data.fecha_vencimiento ? data.fecha_vencimiento.substring(0, 10) : ''; // Corregido nombre campo
                formVacante.url_detalle.value = data.url_detalle || '';


                formVacante.teletrabajo.checked = data.teletrabajo == 1;
                formVacante.discapacidad.checked = data.discapacidad == 1;
                formVacante.confidencialidad.checked = data.confidencialidad == 1;
                formVacante.excepcion_publicacion.checked = data.excepcion_publicacion == 1;

                // Municipios (espera un array de objetos {codigo_municipio: '...', nombre_municipio: '...'})
                const codigosMunicipios = (data.municipios || []).map(m => m.codigo_municipio);
                llenarSelect('municipios', [], codigosMunicipios, false, 'nombre', 'codigo_municipio');


                gestionarCamposSalario();

                mostrarFormulario(divFormVacante);
                btnNuevaVacante.style.display = 'none';
                window.scrollTo({ top: divFormVacante.offsetTop - 20, behavior: 'smooth' });
            } else {
                mostrarError(resultado.message || 'No se pudieron cargar los detalles de la vacante.');
            }
        } catch (error) {
            console.error("Error cargando detalle vacante:", error);
            mostrarError(`Error al cargar la vacante: ${error.message}`);
        }
    }


    function gestionarCamposSalario() {
        const tipo = selectTipoSalario.value;
        inputSalarioMin.disabled = true; inputSalarioMin.required = false;
        inputSalarioMax.disabled = true; inputSalarioMax.required = false;
        inputSalarioTexto.readOnly = true; inputSalarioTexto.required = false; inputSalarioTexto.value = '';

        if (tipo === 'ABSOLUTO') {
            inputSalarioMin.disabled = false; inputSalarioMin.required = true;
            inputSalarioMax.value = '';
        } else if (tipo === 'RANGO') {
            inputSalarioMin.disabled = false; inputSalarioMin.required = true;
            inputSalarioMax.disabled = false; inputSalarioMax.required = true;
        } else if (tipo === 'A_CONVENIR') {
            inputSalarioTexto.value = 'A convenir'; inputSalarioTexto.required = true;
            inputSalarioMin.value = ''; inputSalarioMax.value = '';
        }
    }


    btnNuevaVacante.addEventListener('click', () => {
        resetearFormulario(formVacante);
        mostrarFormulario(divFormVacante);
        btnNuevaVacante.style.display = 'none';
    });

    btnCancelarVacante.addEventListener('click', () => {
        ocultarFormulario(divFormVacante);
        resetearFormulario(formVacante);
        btnNuevaVacante.style.display = 'inline-block';
    });

    selectTipoSalario.addEventListener('change', gestionarCamposSalario);

    btnGuardarVacante.addEventListener('click', async () => {
        const formData = new FormData(formVacante);
        let data = Object.fromEntries(formData.entries());
        const codigoVacante = data.codigo_vacante;


        data.teletrabajo = formVacante.teletrabajo.checked;
        data.discapacidad = formVacante.discapacidad.checked;
        data.confidencialidad = formVacante.confidencialidad.checked;
        data.excepcion_publicacion = formVacante.excepcion_publicacion.checked;


        data.municipios = Array.from(formVacante.municipios.selectedOptions).map(opt => opt.value);


        data.codigo_empresa = codigoEmpresaGlobal;
        data.usuario_sistema = usuarioSistemaGlobal;


        if (data.tipo_salario === 'ABSOLUTO') { data.salario_max = null; data.salario_texto = null; }
        else if (data.tipo_salario === 'RANGO') { data.salario_texto = null; }
        else if (data.tipo_salario === 'A_CONVENIR') { data.salario_min = null; data.salario_max = null; }
        else { data.salario_min = null; data.salario_max = null; data.salario_texto = null; }
        btnCancelarVacante.disabled = true;

        try {
            let resultado;
            if (codigoVacante) {
                // ** NOTA IMPORTANTE: Falta incluir el token CSRF para peticiones POST/PUT/DELETE **
                const queryParams = { codigo_empresa: codigoEmpresaGlobal, usuario_sistema: usuarioSistemaGlobal };

                resultado = await llamarAjaxPHP(`actualizar_vacante.php${new URLSearchParams(queryParams)}`, 'PUT', data);
            } else {
                // ** NOTA IMPORTANTE: Falta incluir el token CSRF para peticiones POST/PUT/DELETE **
                resultado = await llamarAjaxPHP('crear_vacante.php', 'POST', data);
            }

            if (resultado && resultado.resultado === 1) {
                mostrarMensaje(resultado.message || 'Vacante guardada.');
                ocultarFormulario(divFormVacante);
                resetearFormulario(formVacante);
                btnNuevaVacante.style.display = 'inline-block';
                await cargarVacantes();
            } else {
                mostrarError(resultado.message || 'Error al guardar la vacante.');
            }
        } catch (error) {
            console.error("Error guardando vacante:", error);
            mostrarError(`Error al guardar: ${error.message}`);
        } finally {
            btnGuardarVacante.disabled = false;
            btnCancelarVacante.disabled = false;
        }
    });

    tbodyVacantes.addEventListener('click', async (event) => {
        const targetButton = event.target.closest('button');
        if (!targetButton) return;

        if (targetButton.classList.contains('btn-editar-vacante')) {
            const idVacante = targetButton.dataset.id;
            if (idVacante) {
                await llenarFormularioVacante(idVacante);
            }
        } else if (targetButton.classList.contains('btn-eliminar-vacante')) {
            const idVacante = targetButton.dataset.id;
            if (idVacante && confirm('¿Está seguro de que desea desactivar esta vacante?')) {
                targetButton.disabled = true;
                try {
                    // ** NOTA IMPORTANTE: Falta incluir el token CSRF para peticiones POST/PUT/DELETE **
                    const resultado = await llamarAjaxPHP('eliminar_vacante.php', 'DELETE', {
                        codigo_vacante: idVacante,
                        codigo_empresa: codigoEmpresaGlobal,
                        usuario_sistema: usuarioSistemaGlobal
                    });
                    if (resultado && resultado.resultado === 1) {
                        mostrarMensaje('Vacante desactivada.');
                        await cargarVacantes();
                    } else {
                        mostrarError(resultado.message || 'No se pudo desactivar.');
                        targetButton.disabled = false;
                    }
                } catch (error) {
                    console.error("Error eliminando vacante:", error);
                    mostrarError(`Error al desactivar: ${error.message}`);
                    targetButton.disabled = false;
                }
            }
        }
    });

    paginacionDiv.addEventListener('click', function (e) {
        const targetButton = e.target.closest('button');
        if (targetButton && targetButton.dataset.page) {
            const page = parseInt(targetButton.dataset.page);
            if (!isNaN(page)) {
                cargarVacantes(page);
            }
        }
    });


    async function inicializar() {
        await cargarProgramas();
        await cargarCatalogosVacante();
        await cargarDatosEmpresaParaForm();
        await cargarVacantes(1);
        gestionarCamposSalario();
        verificarSelects(); // Agregar esta línea al final
    }




    inicializar();

});