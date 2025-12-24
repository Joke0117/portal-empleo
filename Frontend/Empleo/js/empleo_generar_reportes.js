document.addEventListener('DOMContentLoaded', function() {
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empleo/ajax/';
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;

    if (!usuarioSistemaGlobal) {
        console.error("Error: Falta información del usuario Prestador.");
        mostrarError('No se pudo inicializar la página. Falta información del usuario.');
        return;
    }

    const formFiltros = document.getElementById('formFiltrosReporte');
    const btnGenerarReporte = document.getElementById('btn_generar_reporte');
    const btnLimpiarReporte = document.getElementById('btn_limpiar_reporte');
    const btnExportarCSV = document.getElementById('btn_exportar_csv');
    const tablaReporte = document.getElementById('tablaReporteColocacion');
    const tablaReporteBody = tablaReporte.querySelector('tbody');
    const contadorResultadosSpan = document.getElementById('contador_resultados_reporte');
    const mensajeCargandoP = document.getElementById('mensaje_cargando_reporte');
    const mensajeVacioP = document.getElementById('mensaje_vacio_reporte');
    const contenedorTabla = document.getElementById('contenedor_tabla_reporte');

    let datosReporteActual = []; // Para guardar los datos y exportar

    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: { 'Accept': 'application/json' },
        };

        if (data && method === 'GET') {
            const params = new URLSearchParams();
            for (const key in data) {
                if (data[key] !== null && data[key] !== undefined && data[key] !== '') {
                    params.append(key, data[key]);
                }
            }
            const queryString = params.toString();
            if (queryString) { url += `?${queryString}`; }
        } else if (data && method === 'POST') {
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
                if (valorSeleccionado && value == valorSeleccionado) { option.selected = true; }
                select.appendChild(option);
            });
        }
    }

    async function cargarFiltrosReporte() {
        try {
            const results = await Promise.all([
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'empresas' }), // Necesitas endpoint para empresas
                llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: 'municipios' }), // Todos los municipios
                // Estado postulación está hardcodeado en el HTML, si quieres dinámico, cárgalo aquí
            ]);
            // Asume que el catálogo de empresas devuelve 'codigo_empresa' y 'nombre'
            llenarSelect('filtro_empresa', results[0]?.data ?? [], null, true, 'nombre', 'codigo_empresa');
            llenarSelect('filtro_municipio', results[1]?.data ?? [], null, true, 'nombre', 'codigo_municipio'); // Usa PK correcta

        } catch (error) { console.error("Error cargando filtros del reporte:", error); }
    }

    async function generarReporte() {
        mensajeVacioP.style.display = 'none';
        tablaReporte.style.display = 'none';
        tablaReporteBody.innerHTML = '';
        mensajeCargandoP.style.display = 'block';
        btnGenerarReporte.disabled = true;
        btnExportarCSV.style.display = 'none';
        contadorResultadosSpan.textContent = 0;
        datosReporteActual = []; // Limpiar datos anteriores

        const formData = new FormData(formFiltros);
        const filtros = Object.fromEntries(formData.entries());

        try {
            const resultado = await llamarAjaxPHP('generar_reporte_colocacion.php', 'GET', filtros);

            if (resultado && resultado.resultado === 1 && resultado.data) {
                datosReporteActual = resultado.data || [];
                contadorResultadosSpan.textContent = datosReporteActual.length;
                renderizarTablaReporte(datosReporteActual);
                if (datosReporteActual.length > 0) {
                    tablaReporte.style.display = 'table';
                    btnExportarCSV.style.display = 'inline-block';
                } else {
                    mensajeVacioP.textContent = "No se encontraron resultados con los filtros aplicados.";
                    mensajeVacioP.style.display = 'block';
                }
            } else {
                 mostrarError(resultado.message || 'Error al generar el reporte.');
                 mensajeVacioP.textContent = "Error al generar el reporte.";
                 mensajeVacioP.style.display = 'block';
            }
        } catch (error) {
            console.error("Error generando reporte:", error);
            mostrarError(`Error al generar reporte: ${error.message}`);
            mensajeVacioP.textContent = "Ocurrió un error al generar el reporte.";
            mensajeVacioP.style.display = 'block';
        } finally {
            mensajeCargandoP.style.display = 'none';
            btnGenerarReporte.disabled = false;
        }
    }

    function renderizarTablaReporte(data) {
        tablaReporteBody.innerHTML = '';
        if (data.length > 0) {
            data.forEach(item => {
                const row = tablaReporteBody.insertRow();
                row.innerHTML = `
                    <td data-label="Egresado">${item.nombres || ''} ${item.apellidos || ''}</td>
                    <td data-label="Vacante">${item.vacante_titulo || ''}</td>
                    <td data-label="Empresa">${item.empresa_nombre || ''}</td>
                    <td data-label="Fecha Post.">${item.fecha_postulacion ? item.fecha_postulacion.substring(0, 10) : ''}</td>
                    <td data-label="Estado">${item.estado_postulacion || ''}</td>
                `;
            });
        }
    }

    // --- Funcionalidad Exportar CSV ---
    function exportarTablaACSV(filename) {
        if (datosReporteActual.length === 0) {
            mostrarError("No hay datos para exportar.");
            return;
        }

        let csvContent = "data:text/csv;charset=utf-8,";
        const headers = ["Egresado", "Vacante", "Empresa", "Fecha Postulacion", "Estado"];
        csvContent += headers.join(",") + "\r\n";

        datosReporteActual.forEach(function(row) {
             // Escapar comas y comillas dentro de los campos
             const formatData = (str) => {
                 str = str || ''; // Manejar nulos
                 let result = String(str).replace(/"/g, '""'); // Escapar comillas dobles
                 if (result.search(/("|,|\n)/g) >= 0) result = '"' + result + '"'; // Envolver en comillas si contiene caracteres especiales
                 return result;
             };

             let rowData = [
                 formatData(`${row.nombres || ''} ${row.apellidos || ''}`),
                 formatData(row.vacante_titulo),
                 formatData(row.empresa_nombre),
                 formatData(row.fecha_postulacion ? row.fecha_postulacion.substring(0, 10) : ''),
                 formatData(row.estado_postulacion)
             ];
            csvContent += rowData.join(",") + "\r\n";
        });

        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", filename + ".csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }


    // --- Event Listeners ---
    formFiltros.addEventListener('submit', function(e) {
        e.preventDefault();
        generarReporte();
    });

    btnLimpiarReporte.addEventListener('click', function() {
        formFiltros.reset();
        tablaReporte.style.display = 'none';
        tablaReporteBody.innerHTML = '';
        btnExportarCSV.style.display = 'none';
        mensajeVacioP.textContent = "Seleccione filtros y presione \"Generar Reporte\".";
        mensajeVacioP.style.display = 'block';
        contadorResultadosSpan.textContent = 0;
        datosReporteActual = [];
    });

    btnExportarCSV.addEventListener('click', function() {
        exportarTablaACSV('reporte_colocacion');
    });

    // --- Inicialización ---
    async function inicializar() {
        await cargarFiltrosReporte();
        // No se genera reporte automáticamente al cargar
    }

    inicializar();

});