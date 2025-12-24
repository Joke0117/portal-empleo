document.addEventListener('DOMContentLoaded', function () {
    const codigoEgresadoGlobal = document.getElementById('codigo_egresado_global')?.value;
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Egresados/ajax/';


    // --- Elementos UI de Búsqueda ---
    const formFiltros = document.getElementById('formFiltrosVacantes');
    const btnBuscar = document.getElementById('btn_buscar');
    const listaVacantesDiv = document.getElementById('lista_vacantes');
    const contadorResultadosSpan = document.getElementById('contador_resultados');
    const paginacionDiv = document.getElementById('paginacion_vacantes');
    const mensajeVacioP = document.getElementById('mensaje_vacio');
    const mensajeCargandoP = document.getElementById('mensaje_cargando');

    // --- Funciones de Utilidad ---

    function mostrarMensaje(mensaje, tipo = 'success') {
        console.log(`Mensaje (${tipo}): ${mensaje}`);
    }

    function mostrarError(mensaje) { 
        mostrarMensaje(mensaje, 'error'); 
    }

    function llenarSelect(selectElement, data, valorSeleccionado = null, limpiarPrimero = true, textField = 'nombre') {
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
                const text = item[textField] || item.nombre || item.descripcion || '';
                const value = item.codigo || '';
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

    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: {
                'Accept': 'application/json',
            },
        };

        if (data && method === 'GET') {
            const params = new URLSearchParams();
            for (const key in data) {
                if (data[key] !== null && data[key] !== undefined) {
                    if (data[key] !== '' || typeof data[key] === 'number') {
                        params.append(key, data[key]);
                    }
                }
            }
            const queryString = params.toString();
            if (queryString) {
                url += `?${queryString}`;
            }
        }
        else if (data && method === 'POST') {
            let formData;
            if (data instanceof FormData) {
                formData = data;
            } else {
                formData = new FormData();
                for (const key in data) {
                    if (data[key] !== null && data[key] !== undefined) {
                        formData.append(key, data[key]);
                    }
                }
            }
            options.body = formData;
            delete options.headers['Content-Type'];
        }

        try {
            const response = await fetch(url, options);
            const responseText = await response.text();

            let jsonData = null;
            try {
                jsonData = JSON.parse(responseText);
            } catch (e) {
                console.error(`Respuesta de ${scriptPHP} no es JSON válido:`, responseText.substring(0, 200));
                throw new Error(`Respuesta inesperada del servidor (${scriptPHP}).`);
            }

            if (!response.ok) {
                let errorMsg = `Error ${response.status} (${scriptPHP})`;
                if (jsonData && jsonData.message) {
                    errorMsg += `: ${jsonData.message}`;
                }
                if (jsonData && jsonData.errors) {
                    errorMsg += " Detalles: " + JSON.stringify(jsonData.errors);
                }
                throw new Error(errorMsg);
            }

            return jsonData;

        } catch (error) {
            console.error(`Error en llamarAjaxPHP (${scriptPHP}):`, error);
            throw (error instanceof Error && error.message.startsWith('Error ')) ? error : new Error('Error de conexión o procesamiento.');
        }
    }


    // --- Lógica de Catálogos ---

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
        if (filterKey && filtro[filterKey]) {
            try {
                const result = await llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: catalogoNombre, ...filtro });

                if (result && result.resultado === 1 && result.data) {
                    llenarSelect(selectTarget, result.data || [], valorSeleccionado, false);
                }
            } catch (error) {
                console.error(`Error cargando ${catalogoNombre}:`, error);
                mostrarError(`Error al cargar ${catalogoNombre}.`);
            }
        }
    }


    async function cargarFiltrosIniciales() {
        try {
            const results = await Promise.all([
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'paises' }),
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'nivel_estudio' }),
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'tipo_contrato' }),
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'sector_economico' })
            ]);

            llenarSelect('filtro_pais', results[0]?.data ?? []);
            llenarSelect('filtro_nivel_estudio', results[1]?.data ?? []);
            llenarSelect('filtro_tipo_contrato', results[2]?.data ?? []);
            llenarSelect('filtro_sector', results[3]?.data ?? []);

        } catch (error) { console.error("Error cargando filtros:", error); }
    }


    // --- Lógica Principal de Búsqueda ---

    async function buscarVacantes(pagina = 1) {
        mensajeVacioP.style.display = 'none';
        listaVacantesDiv.innerHTML = '';
        mensajeCargandoP.style.display = 'block';
        paginacionDiv.style.display = 'none';
        contadorResultadosSpan.textContent = 0;

        btnBuscar.disabled = true;

        const formData = new FormData(formFiltros);
        const filtros = Object.fromEntries(formData.entries());

        if (!document.getElementById('filtro_teletrabajo').checked) { filtros['teletrabajo'] = ''; }
        if (!document.getElementById('filtro_discapacidad').checked) { filtros['discapacidad'] = ''; }

        filtros['codigo_estado'] = 2;
        filtros['codigo_egresado'] = codigoEgresadoGlobal;
        filtros['page'] = pagina;

        try {
            const response = await llamarAjaxPHP('buscar_vacantes.php', 'GET', filtros);
            const data = response.data || response;
            const vacantes = data.data || [];
            const total = data.total || 0;

            contadorResultadosSpan.textContent = total;

            if (vacantes.length > 0) {
                renderizarVacantes(vacantes);
                renderizarPaginacion(data.meta || data);
            } else {
                mensajeVacioP.textContent = "No se encontraron vacantes con los filtros aplicados.";
                mensajeVacioP.style.display = 'block';
            }

        } catch (error) {
            console.error("Error al buscar vacantes:", error);
            mostrarError(`No se pudo completar la búsqueda: ${error.message}`);
            mensajeVacioP.style.display = 'block';
        } finally {
            mensajeCargandoP.style.display = 'none';
            btnBuscar.disabled = false;
        }
    }


    function renderizarVacantes(vacantes) {
        listaVacantesDiv.innerHTML = '';
        vacantes.forEach(v => {
            let salarioTexto;
            if (v.salario_texto === 'A convenir') {
                salarioTexto = 'Salario: A convenir';
            } else if (v.salario_min && v.salario_max) {
                salarioTexto = `Salario: ${formatoMoneda(v.salario_min)} - ${formatoMoneda(v.salario_max)}`;
            } else if (v.salario_min) {
                salarioTexto = `Salario: Desde ${formatoMoneda(v.salario_min)}`;
            } else {
                salarioTexto = 'Salario: No especificado';
            }

            const estadoPostulacion = v.estado_postulacion ? parseInt(v.estado_postulacion) : null;
            const nombreEstado = v.nombre_estado_postulacion || '';
            const yaPostulado = estadoPostulacion !== null;

            let estadoClase = '';
            let iconoEstado = '';
            
            if (yaPostulado) {
                const mapeoClases = {
                    1: 'estado-aplicada', 2: 'estado-preseleccionada', 3: 'estado-remitida',
                    4: 'estado-citada', 5: 'estado-contratada', 6: 'estado-descartada', 7: 'estado-retirada'
                };
                const mapeoIconos = {
                    1: 'fa-check-circle', 2: 'fa-star', 3: 'fa-send',
                    4: 'fa-calendar-check', 5: 'fa-trophy', 6: 'fa-times-circle', 7: 'fa-undo'
                };
                estadoClase = mapeoClases[estadoPostulacion] || 'estado-aplicada';
                iconoEstado = mapeoIconos[estadoPostulacion] || 'fa-check-circle';
            }

            // ✅ Lógica Corregida: El estado 7 (Retirada) bloquea el botón igual que 1-5
            let botonHTML;
            if (yaPostulado) {
                if ([1, 2, 3, 4, 5, 7].includes(estadoPostulacion)) {
                    botonHTML = `<button class="button_disabled btn-postular" disabled>${nombreEstado}</button>`;
                } 
                else if (estadoPostulacion === 6) {
                    botonHTML = `<button class="button_green btn-postular" data-vacante-id="${v.codigo_vacante}">Postularme de nuevo</button>`;
                }
            } else {
                botonHTML = `<button class="button_green btn-postular" data-vacante-id="${v.codigo_vacante}">Postularme</button>`;
            }

            const card = document.createElement('div');
            card.className = `vacante-card ${yaPostulado ? 'vacante-postulada ' + estadoClase : ''}`;
            
            card.innerHTML = `
                ${yaPostulado ? `<span class="badge-postulado ${estadoClase}"><i class="fa ${iconoEstado}"></i> ${nombreEstado}</span>` : ''}
                <h3>${v.titulo || 'Sin título'}</h3>
                <p class="info-empresa">Empresa: ${v.nombre_empresa || 'Confidencial'}</p>
                <p class="info-salario">${salarioTexto}</p>
                <div class="info-detalles">
                    <span>Cargo: ${v.cargo || 'N/A'}</span>
                    <span>Ubicación: ${v.ubicacion || 'Nacional'}</span>
                    <span>Vence: ${v.vence || 'N/A'}</span>
                </div>
                ${botonHTML}
            `;
            listaVacantesDiv.appendChild(card);
        });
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

            if (endPage - startPage < pagesToShow - 1) {
                startPage = Math.max(1, endPage - pagesToShow + 1);
            }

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
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            minimumFractionDigits: 0
        }).format(valor);
    }

    // --- Event Listeners ---

    formFiltros.addEventListener('submit', function (e) {
        e.preventDefault();
        buscarVacantes(1);
    });

    paginacionDiv.addEventListener('click', function (e) {
        const targetButton = e.target.closest('button');
        if (targetButton && targetButton.dataset.page) {
            const page = parseInt(targetButton.dataset.page);
            if (!isNaN(page)) {
                buscarVacantes(page);
            }
        }
    });

    document.addEventListener('change', async function (event) {
        if (event.target.id === 'filtro_pais' && event.target.dataset.dependienteDepto) {
            await cargarCatalogoDependiente('departamentos', { codigo_pais: event.target.value }, event.target.dataset.dependienteDepto);
        } else if (event.target.id === 'filtro_departamento' && event.target.dataset.dependienteMunicipio) {
            await cargarCatalogoDependiente('municipios', { codigo_departamento: event.target.value }, event.target.dataset.dependienteMunicipio);
        }
    });

    listaVacantesDiv.addEventListener('click', async function (e) {
        const targetButton = e.target.closest('.btn-postular');
        if (targetButton && targetButton.dataset.vacanteId) {
            const codigoVacante = targetButton.dataset.vacanteId;

            if (!confirm(`¿Confirma que desea postularse a la vacante ${codigoVacante}?`)) return;

            targetButton.disabled = true;

            try {
                const resultado = await llamarAjaxPHP('registrar_postulacion.php', 'POST', {
                    codigo_vacante: codigoVacante,
                    codigo_egresado: codigoEgresadoGlobal,
                    usuario_sistema: usuarioSistemaGlobal
                });

                if (resultado && resultado.resultado === 1) {
                    alert('¡Postulación registrada con éxito!');
                    buscarVacantes(1); 
                } else {
                    alert(resultado.mensaje || "Error al procesar postulación");
                    targetButton.disabled = false;
                }
            } catch (error) {
                alert(`Error: ${error.message}`);
                targetButton.disabled = false;
            }
        }
    });

    function inicializar() {
        cargarFiltrosIniciales();
        buscarVacantes(1);
    }

    inicializar();
});