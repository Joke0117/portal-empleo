document.addEventListener('DOMContentLoaded', function() {
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empleo/ajax/';
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;

    if (!usuarioSistemaGlobal) {
        console.error("Error: Falta información del usuario Prestador.");
        mostrarError('No se pudo inicializar la página. Falta información del usuario.');
        return;
    }

    const formExportacion = document.getElementById('formExportacionSPE');
    const inputFechaCorte = document.getElementById('fecha_corte_exportacion');
    const btnExportarVacantes = document.getElementById('btn_exportar_vacantes');
    const btnExportarOferentes = document.getElementById('btn_exportar_oferentes');
    const mensajeExportacionDiv = document.getElementById('mensaje_exportacion');

    const tablaHistorialBody = document.getElementById('tablaHistorialExportaciones').querySelector('tbody');
    const tablaHistorial = document.getElementById('tablaHistorialExportaciones');
    const paginacionHistorialDiv = document.getElementById('paginacion_historial');
    const mensajeCargandoHistorial = document.getElementById('mensaje_cargando_historial');

    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: { 'Accept': 'application/json' },
        };

        if (data) {
             if (method === 'POST') {
                 options.headers['Content-Type'] = 'application/json';
                 options.body = JSON.stringify(data);
            } else { // GET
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

    function mostrarMensajeExportacion(mensaje, tipo = 'procesando') {
        mensajeExportacionDiv.textContent = mensaje;
        mensajeExportacionDiv.className = 'mensaje-estado'; // Reset classes
        if (tipo === 'exito') {
            mensajeExportacionDiv.classList.add('exito');
        } else if (tipo === 'error') {
            mensajeExportacionDiv.classList.add('error');
        } else {
            mensajeExportacionDiv.classList.add('procesando');
        }
        mensajeExportacionDiv.style.display = 'block';
    }
     function ocultarMensajeExportacion() {
         mensajeExportacionDiv.style.display = 'none';
         mensajeExportacionDiv.textContent = '';
         mensajeExportacionDiv.className = 'mensaje-estado';
     }
    function mostrarError(mensaje) { mostrarMensajeExportacion(mensaje, 'error'); }

    async function solicitarExportacion(tipoExportacion) {
        const fechaCorte = inputFechaCorte.value;
        if (!fechaCorte) {
            mostrarError('Debe seleccionar una fecha de corte.');
            return;
        }

        const scriptPHP = tipoExportacion === 'vacantes' ? 'exportar_vacantes.php' : 'exportar_oferentes.php';
        const boton = tipoExportacion === 'vacantes' ? btnExportarVacantes : btnExportarOferentes;

        boton.disabled = true;
        ocultarMensajeExportacion();
        mostrarMensajeExportacion(`Encolando exportación de ${tipoExportacion}...`, 'procesando');

        const dataToSend = {
            fecha_corte: fechaCorte,
            usuario_sistema: usuarioSistemaGlobal
        };

        try {
            const resultado = await llamarAjaxPHP(scriptPHP, 'POST', dataToSend);
            if (resultado && resultado.resultado === 1) {
                 mostrarMensajeExportacion(resultado.message || `Proceso de exportación de ${tipoExportacion} encolado.`, 'exito');
                 // Podrías refrescar el historial después de un tiempo
                 setTimeout(() => cargarHistorialExportaciones(), 5000); // Recarga historial tras 5s
            } else {
                 mostrarError(resultado.message || `Error al solicitar la exportación de ${tipoExportacion}.`);
            }
        } catch (error) {
            console.error(`Error exportando ${tipoExportacion}:`, error);
            mostrarError(`Error al encolar exportación: ${error.message}`);
        } finally {
            boton.disabled = false;
        }
    }


    async function cargarHistorialExportaciones(pagina = 1) {
        tablaHistorialBody.innerHTML = '<tr><td colspan="8">Cargando historial...</td></tr>';
        mensajeCargandoHistorial.style.display = 'block';
        tablaHistorial.style.display = 'none';
        paginacionHistorialDiv.style.display = 'none';

        try {
            const resultado = await llamarAjaxPHP('cargar_historial_exportaciones.php', 'GET', { page: pagina });
            if (resultado && resultado.resultado === 1 && resultado.data) {
                const historial = resultado.data.data || [];
                renderizarTablaHistorial(historial);
                renderizarPaginacionHistorial(resultado.data);
                mensajeCargandoHistorial.style.display = 'none';
                if(historial.length > 0) {
                     tablaHistorial.style.display = 'table';
                } else {
                    tablaHistorialBody.innerHTML = '<tr><td colspan="8">No hay registros de exportaciones anteriores.</td></tr>';
                    tablaHistorial.style.display = 'table'; // Mostrar tabla vacía
                }
            } else {
                 tablaHistorialBody.innerHTML = '<tr><td colspan="8">No se pudo cargar el historial.</td></tr>';
                 tablaHistorial.style.display = 'table';
                 mostrarError(resultado.message || 'Error al cargar el historial.');
            }
        } catch (error) {
            console.error("Error cargando historial:", error);
            tablaHistorialBody.innerHTML = '<tr><td colspan="8">Error de conexión al cargar el historial.</td></tr>';
            tablaHistorial.style.display = 'table';
            mostrarError(`Error al cargar historial: ${error.message}`);
        }
    }

    function renderizarTablaHistorial(historial) {
        tablaHistorialBody.innerHTML = '';
        historial.forEach(item => {
            let estadoTexto = 'Desconocido';
            let estadoClase = '';
            switch (parseInt(item.codigo_estado)) { // Asume codigo_estado en la tabla tbl_export_spe
                case 1: estadoTexto = 'Generado'; estadoClase = 'estado-generado'; break; // Éxito
                case 2: estadoTexto = 'Procesando'; estadoClase = 'estado-procesando'; break;
                case 3: estadoTexto = 'Error'; estadoClase = 'estado-error'; break;
                // Añadir más estados si existen (ej. Enviado)
                default: estadoTexto = `Código ${item.codigo_estado}`;
            }

            const row = tablaHistorialBody.insertRow();
            row.innerHTML = `
                <td data-label="Tipo">${item.tipo_exportacion || ''}</td>
                <td data-label="Fecha Corte">${item.fecha_corte ? item.fecha_corte.substring(0, 10) : ''}</td>
                <td data-label="Archivo">${item.nombre_archivo || ''}</td>
                <td data-label="Registros">${item.total_registros || 0}</td>
                <td data-label="Estado"><span class="estado ${estadoClase}">${estadoTexto}</span></td>
                <td data-label="Fecha Gen.">${item.fecha_sistema ? item.fecha_sistema.substring(0, 16) : ''}</td>
                <td data-label="Mensaje">${item.log_mensaje || ''}</td>
                <td data-label="Descargar">
                    ${item.codigo_estado == 1 ? `<a href="#" class="link-descargar" data-id="${item.codigo_exportacion}" title="Descargar ${item.nombre_archivo}">Descargar</a>` : '-'}
                </td>
            `;
        });
    }

    function renderizarPaginacionHistorial(paginacionData) {
        paginacionHistorialDiv.innerHTML = '';
        if (paginacionData.last_page > 1) {
            paginacionHistorialDiv.style.display = 'block';
            const currentPage = paginacionData.current_page;
            const lastPage = paginacionData.last_page;
            if (paginacionData.prev_page_url) {
                paginacionHistorialDiv.insertAdjacentHTML('beforeend', `<button data-page="${currentPage - 1}">« Anterior</button>`);
            }
            const pagesToShow = 5;
            let startPage = Math.max(1, currentPage - Math.floor(pagesToShow / 2));
            let endPage = Math.min(lastPage, startPage + pagesToShow - 1);
            if (endPage - startPage < pagesToShow - 1) { startPage = Math.max(1, endPage - pagesToShow + 1); }
            for (let i = startPage; i <= endPage; i++) {
                const activeClass = (i === currentPage) ? 'current-page' : '';
                paginacionHistorialDiv.insertAdjacentHTML('beforeend', `<button class="${activeClass}" data-page="${i}">${i}</button>`);
            }
            if (paginacionData.next_page_url) {
                paginacionHistorialDiv.insertAdjacentHTML('beforeend', `<button data-page="${currentPage + 1}">Siguiente »</button>`);
            }
        } else {
             paginacionHistorialDiv.style.display = 'none';
        }
    }


    btnExportarVacantes.addEventListener('click', function() {
        solicitarExportacion('vacantes');
    });

    btnExportarOferentes.addEventListener('click', function() {
        solicitarExportacion('oferentes');
    });

    paginacionHistorialDiv.addEventListener('click', function(e) {
        const targetButton = e.target.closest('button');
        if (targetButton && targetButton.dataset.page) {
            const page = parseInt(targetButton.dataset.page);
            if (!isNaN(page)) {
                cargarHistorialExportaciones(page);
            }
        }
    });

    tablaHistorialBody.addEventListener('click', function(e) {
     if (e.target.classList.contains('link-descargar')) {
         e.preventDefault(); 
         const idExportacion = e.target.dataset.id;
         const nombreArchivo = e.target.title.replace('Descargar ', ''); 
         if (idExportacion) {
             const urlApiDescarga = `/api/empleo/exportaciones/${idExportacion}/descargar`; 

             
             mostrarMensaje(`Iniciando descarga de ${nombreArchivo}...`, 'info');

             
             window.location.href = urlApiDescarga;

         } else {
              mostrarError("No se pudo obtener el ID para la descarga.");
         }
     }
});


    function inicializar() {
       try {
           const today = new Date().toISOString().split('T')[0];
           inputFechaCorte.value = today;
       } catch(e) { console.warn("No se pudo establecer fecha por defecto"); }

       cargarHistorialExportaciones(1);
    }

    inicializar();

});