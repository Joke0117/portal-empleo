document.addEventListener('DOMContentLoaded', function () {
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empleo/ajax/';
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;

    if (!usuarioSistemaGlobal) {
        console.error("Error: Falta información del usuario Prestador.");
        mostrarError('No se pudo inicializar la página. Falta información del usuario.');
        return;
    }

    const tablaVacantesBody = document.getElementById('tablaVacantesModeracion').querySelector('tbody');
    const paginacionDiv = document.getElementById('paginacion_vacantes_mod');
    const formFiltros = document.getElementById('formFiltrosModeracion');
    const btnFiltrar = document.getElementById('btn_filtrar_vacantes');
    const btnLimpiarFiltros = document.getElementById('btn_limpiar_filtros');

    const modal = document.getElementById('modalCambiarEstado');
    const btnCerrarModal = document.getElementById('btn_cerrar_modal');
    const btnCancelarModal = document.getElementById('btn_cancelar_modal');
    const btnGuardarEstado = document.getElementById('btn_guardar_estado');
    const formCambiarEstado = document.getElementById('formCambiarEstado');

    // Referencias a campos del modal
    const modalCodigoVacanteInput = document.getElementById('codigo_vacante_modal');
    const modalTituloVacanteSpan = document.getElementById('modal_titulo_vacante');
    const modalNombreEmpresaSpan = document.getElementById('modal_nombre_empresa');
    const modalCargoSpan = document.getElementById('modal_cargo_vacante');
    const modalDescripcionDiv = document.getElementById('modal_descripcion_vacante');
    const modalTipoSalarioSpan = document.getElementById('modal_tipo_salario');
    const modalSalarioMinSpan = document.getElementById('modal_salario_min');
    const modalNuevoEstadoSelect = document.getElementById('nuevo_estado');

    // Variable para almacenar los datos completos de la vacante actual
    let vacanteActualCompleta = null;

    // Mapeo de estados
    function obtenerNombreEstado(codigoEstado) {
        const estados = {
            0: 'Borrado/Inactivo',
            1: 'Pendiente',
            2: 'Aceptada',
            3: 'Cerrada',
            4: 'Desactivada'
        };
        return estados[codigoEstado] || 'Desconocido';
    }

    // Formatear salario
    function formatearSalario(valor) {
        if (!valor || valor == 0) return 'No especificado';
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            minimumFractionDigits: 0
        }).format(valor);
    }

    // Formatear tipo de salario
    function formatearTipoSalario(tipo) {
        const tipos = {
            'ABSOLUTO': 'Salario Fijo',
            'RANGO': 'Rango Salarial',
            'A_CONVENIR': 'A Convenir'
        };
        return tipos[tipo] || tipo || 'No especificado';
    }

    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: { 'Accept': 'application/json' },
        };

        if (data) {
            if (method === 'POST' || method === 'PATCH' || method === 'PUT') {
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(data);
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

            try {
                jsonData = JSON.parse(responseText);
            } catch (e) {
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
        alert(mensaje);
    }

    function mostrarError(mensaje) {
        mostrarMensaje(mensaje, 'error');
    }

    async function cargarVacantesParaModeracion(pagina = 1, filtros = {}) {
        tablaVacantesBody.innerHTML = '<tr><td colspan="6">Cargando vacantes...</td></tr>';
        paginacionDiv.style.display = 'none';
        btnFiltrar.disabled = true;

        const params = {
            ...filtros,
            page: pagina,
            per_page: 10
        };

        try {
            console.log('📡 Cargando vacantes con params:', params);

            const response = await llamarAjaxPHP('cargar_vacantes_moderacion.php', 'GET', params);

            console.log('📥 Respuesta recibida:', response);

            if (response.resultado === 1 && response.data) {
                const apiData = response.data;
                const vacantes = apiData.data || [];
                const meta = apiData.meta || {};

                console.log(`✅ ${vacantes.length} vacantes cargadas`);

                renderizarTablaModeracion(vacantes);
                renderizarPaginacionModeracion(meta);
            } else {
                throw new Error(response.mensaje || 'Error desconocido');
            }

        } catch (error) {
            console.error("❌ Error cargando vacantes:", error);
            tablaVacantesBody.innerHTML = '<tr><td colspan="6">Error al cargar las vacantes.</td></tr>';
            mostrarError(`Error: ${error.message}`);
        } finally {
            btnFiltrar.disabled = false;
        }
    }

    function renderizarTablaModeracion(vacantes) {
        tablaVacantesBody.innerHTML = '';

        if (vacantes.length > 0) {
            vacantes.forEach(v => {
                const estadoTexto = v.estado_nombre || obtenerNombreEstado(v.codigo_estado);

                // Colores según estado
                let estadoClase = '';
                switch (parseInt(v.codigo_estado)) {
                    case 0: estadoClase = 'estado-borrado'; break;
                    case 1: estadoClase = 'estado-pendiente'; break;
                    case 2: estadoClase = 'estado-aceptada'; break;
                    case 3: estadoClase = 'estado-cerrada'; break;
                    case 4: estadoClase = 'estado-desactivada'; break;
                }

                const row = tablaVacantesBody.insertRow();
                row.innerHTML = `
                    <td data-label="Título">${v.titulo || ''}</td>
                    <td data-label="Empresa">${v.nombre_empresa || 'N/A'}</td>
                    <td data-label="Cargo">${v.cargo || ''}</td>
                    <td data-label="Fecha">${v.fecha_publicacion || (v.fecha_sistema || '').substring(0, 10)}</td>
                    <td data-label="Estado"><span class="badge-estado ${estadoClase}">${estadoTexto}</span></td>
                    <td data-label="Acciones">
                        <button class="button_blue btn-moderar"
                                data-vacante='${JSON.stringify(v)}'>
                            Moderar
                        </button>
                    </td>`;
            });
        } else {
            tablaVacantesBody.innerHTML = '<tr><td colspan="6">No se encontraron vacantes.</td></tr>';
        }
    }

    function renderizarPaginacionModeracion(paginacionData) {
        paginacionDiv.innerHTML = '';

        if (paginacionData.last_page > 1) {
            paginacionDiv.style.display = 'flex';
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

    function abrirModalModeracion(vacanteData) {
        // Guardar datos completos
        vacanteActualCompleta = vacanteData;

        // Llenar campos de solo lectura
        modalCodigoVacanteInput.value = vacanteData.codigo_vacante || '';
        modalTituloVacanteSpan.textContent = vacanteData.titulo || '-';
        modalNombreEmpresaSpan.textContent = vacanteData.nombre_empresa || '-';
        modalCargoSpan.textContent = vacanteData.cargo || '-';
        modalDescripcionDiv.textContent = vacanteData.descripcion || 'Sin descripción disponible';
        modalTipoSalarioSpan.textContent = formatearTipoSalario(vacanteData.tipo_salario);
        modalSalarioMinSpan.textContent = formatearSalario(vacanteData.salario_min);

        // Resetear select de estado
        modalNuevoEstadoSelect.value = '';

        // Mostrar modal
        modal.classList.remove('modal-oculto');

        console.log('✅ Modal abierto con datos:', vacanteData);
    }

    function cerrarModalModeracion() {
        modal.classList.add('modal-oculto');
        formCambiarEstado.reset();
        vacanteActualCompleta = null;
    }

    // --- Event Listeners ---

    formFiltros.addEventListener('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(formFiltros);
        const filtros = Object.fromEntries(formData.entries());
        cargarVacantesParaModeracion(1, filtros);
    });

    btnLimpiarFiltros.addEventListener('click', function () {
        formFiltros.reset();
        cargarVacantesParaModeracion(1);
    });

    paginacionDiv.addEventListener('click', function (e) {
        const targetButton = e.target.closest('button');
        if (targetButton && targetButton.dataset.page) {
            const page = parseInt(targetButton.dataset.page);
            if (!isNaN(page)) {
                const formData = new FormData(formFiltros);
                const filtros = Object.fromEntries(formData.entries());
                cargarVacantesParaModeracion(page, filtros);
            }
        }
    });

    tablaVacantesBody.addEventListener('click', function (e) {
        const targetButton = e.target.closest('.btn-moderar');
        if (targetButton) {
            try {
                const vacanteData = JSON.parse(targetButton.dataset.vacante);
                abrirModalModeracion(vacanteData);
            } catch (error) {
                console.error('Error al parsear datos de vacante:', error);
                mostrarError('Error al abrir el modal');
            }
        }
    });

    btnCerrarModal.addEventListener('click', cerrarModalModeracion);
    btnCancelarModal.addEventListener('click', cerrarModalModeracion);

    window.addEventListener('click', function (event) {
        if (event.target == modal) {
            cerrarModalModeracion();
        }
    });

    btnGuardarEstado.addEventListener('click', async function () {
        const idVacante = modalCodigoVacanteInput.value;
        const nuevoEstado = modalNuevoEstadoSelect.value;

        if (!idVacante || !nuevoEstado) {
            mostrarError("Debe seleccionar un nuevo estado.");
            return;
        }

        btnGuardarEstado.disabled = true;
        btnCancelarModal.disabled = true;

        try {
            const dataToSend = {
                codigo_estado: nuevoEstado
            };

            // Construir URL con parámetros
            const scriptUrl = `actualizar_estado_vacante.php?codigo_vacante=${idVacante}&usuario_sistema=${usuarioSistemaGlobal}`;

            console.log('📡 Actualizando estado:', { idVacante, nuevoEstado });

            const resultado = await llamarAjaxPHP(scriptUrl, 'PATCH', dataToSend);

            if (resultado && resultado.resultado === 1) {
                mostrarMensaje(resultado.mensaje || 'Estado actualizado con éxito.');
                cerrarModalModeracion();

                // Recargar la página actual
                const currentPageButton = paginacionDiv.querySelector('.current-page');
                const paginaActual = currentPageButton ? parseInt(currentPageButton.dataset.page) : 1;
                const formData = new FormData(formFiltros);
                const filtros = Object.fromEntries(formData.entries());

                await cargarVacantesParaModeracion(paginaActual, filtros);
            } else {
                mostrarError(resultado.mensaje || 'Error al actualizar el estado.');
            }
        } catch (error) {
            console.error("❌ Error guardando estado:", error);
            mostrarError(`Error al guardar: ${error.message}`);
        } finally {
            btnGuardarEstado.disabled = false;
            btnCancelarModal.disabled = false;
        }
    });

    // --- Inicialización ---
    function inicializar() {
        console.log('🚀 Inicializando módulo de moderación');
        cargarVacantesParaModeracion(1);
    }

    inicializar();
});