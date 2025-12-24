document.addEventListener('DOMContentLoaded', function() {
    const codigoEmpresaGlobal = document.getElementById('codigo_empresa_global')?.value;
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empresas/ajax/';

    if (!codigoEmpresaGlobal || !usuarioSistemaGlobal) {
        console.error("Error: Falta información de Empresa o Usuario.");
        mostrarError('No se pudo inicializar la página. Falta información de la empresa.');
        return;
    }

    // --- Elementos UI ---
    const formFiltros = document.getElementById('formFiltrosOferentes');
    const btnBuscar = document.getElementById('btn_buscar_oferentes');
    const btnLimpiar = document.getElementById('btn_limpiar_oferentes');
    const listaOferentesDiv = document.getElementById('lista_oferentes');
    const contadorResultadosSpan = document.getElementById('contador_resultados_oferentes');
    const paginacionDiv = document.getElementById('paginacion_oferentes');
    const mensajeVacioP = document.getElementById('mensaje_vacio_oferentes');
    const mensajeCargandoP = document.getElementById('mensaje_cargando_oferentes');

    // --- Funciones de Utilidad (Reutilizadas) ---
    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: { 'Accept': 'application/json' },
        };

        if (data && method === 'GET') {
            const params = new URLSearchParams();
            for (const key in data) {
                // Solo enviar parámetros con valor
                if (data[key] !== null && data[key] !== undefined && data[key] !== '') {
                    // Para checkboxes booleanos, enviar '1' si es true
                    if (typeof data[key] === 'boolean' && data[key] === true) {
                        params.append(key, '1');
                    } else if (typeof data[key] !== 'boolean') {
                        params.append(key, data[key]);
                    }
                }
            }
            const queryString = params.toString();
            if (queryString) { url += `?${queryString}`; }
        } else if (data && (method === 'POST' || method === 'PUT')) {
            // Adaptar si se necesita POST/PUT en el futuro
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(data);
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

    function mostrarMensaje(mensaje, tipo = 'success') { console.log(`Mensaje (${tipo}): ${mensaje}`); /* alert(mensaje); */ }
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
        if(data && data.length > 0) {
            data.forEach(item => {
                const text = item[textField] || '';
                const value = item[valueField] || '';
                const option = document.createElement('option');
                option.value = value;
                option.textContent = text;
                if (valorSeleccionado && value == valorSeleccionado) { option.selected = true; }
                select.appendChild(option);
            });
        }
    }

    async function cargarCatalogoDependiente(catalogoNombre, filtro = {}, selectTargetId, valorSeleccionado = null) {
         const selectTarget = document.getElementById(selectTargetId);
         if (!selectTarget) return;
         if (catalogoNombre === 'departamentos' || catalogoNombre === 'municipios') {
             llenarSelect(selectTarget, [], null, true);
             if (catalogoNombre === 'departamentos') {
                 const muniId = selectTarget.dataset.dependienteMunicipio;
                 if (muniId) llenarSelect(document.getElementById(muniId), [], null, true);
             }
         }
         const filterKey = Object.keys(filtro)[0];
         if (!filterKey || !filtro[filterKey]) return;

         try {
             const result = await llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: catalogoNombre, ...filtro });
             if (result && result.resultado === 1 && result.data) {
                 const valueField = catalogoNombre === 'departamentos' ? 'codigo_departamento' : (catalogoNombre === 'municipios' ? 'codigo_municipio' : 'codigo');
                 llenarSelect(selectTarget, result.data || [], valorSeleccionado, false, 'nombre', valueField);
             }
         } catch (error) { console.error(`Error cargando ${catalogoNombre}:`, error); }
    }


    async function cargarFiltrosInicialesOferentes() {
         try {
             const results = await Promise.all([
                 llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'paises' }),
                 llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'nivel_estudio' })
             ]);
             llenarSelect('filtro_pais', results[0]?.data ?? [], null, true, 'nombre', 'codigo_pais');
             llenarSelect('filtro_nivel_estudio', results[1]?.data ?? []);
         } catch (error) { console.error("Error cargando filtros oferentes:", error); }
    }


    // --- Lógica Principal de Búsqueda de Oferentes ---

    async function buscarOferentes(pagina = 1) {
        mensajeVacioP.style.display = 'none';
        listaOferentesDiv.innerHTML = '';
        mensajeCargandoP.style.display = 'block';
        paginacionDiv.style.display = 'none';
        contadorResultadosSpan.textContent = 0;
        btnBuscar.disabled = true;

        const formData = new FormData(formFiltros);
        const filtros = Object.fromEntries(formData.entries());

        // Manejar checkbox de teletrabajo
        filtros.teletrabajo = formFiltros.filtro_teletrabajo.checked;

        // Añadir página y código de empresa (necesario para la API)
        filtros['page'] = pagina;
        filtros['codigo_empresa'] = codigoEmpresaGlobal; // La API necesita saber quién busca

        try {
            // Llama al script PHP que llama a BusquedaOferenteController@index
            const response = await llamarAjaxPHP('buscar_oferentes.php', 'GET', filtros);

            // La respuesta es el objeto paginado de Laravel
            const data = response.data || response;
            const oferentes = data.data || [];
            const total = data.total || 0;

            contadorResultadosSpan.textContent = total;

            if (oferentes.length > 0) {
                renderizarOferentes(oferentes);
                renderizarPaginacionOferentes(data.meta || data);
            } else {
                mensajeVacioP.textContent = "No se encontraron egresados con los filtros aplicados.";
                mensajeVacioP.style.display = 'block';
            }

        } catch (error) {
            console.error("Error al buscar oferentes:", error);
            mostrarError(`No se pudo completar la búsqueda: ${error.message}`);
            mensajeVacioP.textContent = "Ocurrió un error al buscar egresados.";
            mensajeVacioP.style.display = 'block';
        } finally {
            mensajeCargandoP.style.display = 'none';
            btnBuscar.disabled = false;
        }
    }


    function renderizarOferentes(oferentes) {
        listaOferentesDiv.innerHTML = '';
        oferentes.forEach(o => {
            const card = document.createElement('div');
            card.classList.add('oferente-card');

            let aspiracionTexto = 'Aspiración: No especificada';
            if (o.aspiracion_salarial_desc) {
                aspiracionTexto = `Aspiración: ${o.aspiracion_salarial_desc}`;
            } else if (o.aspiracion_salarial_valor) {
                 aspiracionTexto = `Aspiración: ${formatoMoneda(o.aspiracion_salarial_valor)}`;
            }

            card.innerHTML = `
                <h3>${o.nombres || ''} ${o.apellidos || ''}</h3>
                <div class="info-contacto">
                    <span>Email: ${o.email || 'No disponible'}</span> |
                    <span>Teléfono: ${o.telefono_movil || 'No disponible'}</span>
                </div>
                <p class="info-perfil">${o.perfil_profesional || 'Sin resumen de perfil.'}</p>
                <p class="info-aspiracion">${aspiracionTexto}</p>
                `;
            listaOferentesDiv.appendChild(card);
        });
    }

    function renderizarPaginacionOferentes(paginacionData) {
        // Idéntica a la función de busqueda_vacantes.js, adaptada a IDs de oferentes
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

    function formatoMoneda(valor) {
        if (valor === null || valor === undefined) return '';
        return new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', minimumFractionDigits: 0 }).format(valor);
    }


    // --- Event Listeners ---

    formFiltros.addEventListener('submit', function(e) {
        e.preventDefault();
        buscarOferentes(1); // Busca desde la página 1
    });

    btnLimpiar.addEventListener('click', function() {
        formFiltros.reset();
        // Limpiar selects dependientes manualmente
        llenarSelect('filtro_departamento', [], null, true);
        llenarSelect('filtro_municipio', [], null, true);
        // Opcional: Realizar búsqueda vacía al limpiar
        // buscarOferentes(1);
        listaOferentesDiv.innerHTML = '<p id="mensaje_vacio_oferentes">Utiliza los filtros y presiona Buscar.</p>';
        paginacionDiv.style.display = 'none';
        contadorResultadosSpan.textContent = 0;
    });

    paginacionDiv.addEventListener('click', function(e) {
        const targetButton = e.target.closest('button');
        if (targetButton && targetButton.dataset.page) {
            const page = parseInt(targetButton.dataset.page);
            if (!isNaN(page)) {
                buscarOferentes(page);
            }
        }
    });

    document.addEventListener('change', async function(event) {
        if (event.target.id === 'filtro_pais' && event.target.dataset.dependienteDepto) {
            const selectPais = event.target;
            const targetDeptoId = selectPais.dataset.dependienteDepto;
            await cargarCatalogoDependiente('departamentos', { codigo_pais: selectPais.value }, targetDeptoId);

        } else if (event.target.id === 'filtro_departamento' && event.target.dataset.dependienteMunicipio) {
            const selectDepto = event.target;
            const targetMuniId = selectDepto.dataset.dependienteMunicipio;
            await cargarCatalogoDependiente('municipios', { codigo_departamento: selectDepto.value }, targetMuniId);
        }
    });


    // --- Inicialización ---
    async function inicializar() {
        await cargarFiltrosInicialesOferentes();
        // Podrías hacer una búsqueda inicial vacía si lo deseas
        // await buscarOferentes(1);
    }

    inicializar();

});