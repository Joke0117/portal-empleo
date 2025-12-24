document.addEventListener('DOMContentLoaded', function () {
    const codigoEgresadoGlobal = document.getElementById('codigo_egresado_global')?.value;
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Egresados/ajax/';

    if (!codigoEgresadoGlobal) {
        console.error("Error: No se encontró el código de egresado.");
        mostrarError('No se pudo cargar el perfil.');
        return;
    }

    const btnEditarPerfil = document.getElementById('btn_editar_perfil');
    const btnBuscarVacamte = document.getElementById('btn_buscar_vacante');
    const perfilNombre = document.getElementById('perfil_nombre_completo');
    const perfilEmailTel = document.getElementById('perfil_email_telefono');
    const perfilResumen = document.getElementById('perfil_resumen');
    const listaExperienciaDiv = document.getElementById('lista_experiencia');
    const listaFormacionDiv = document.getElementById('lista_formacion');
    const perfilFechaNac = document.getElementById('perfil_fecha_nacimiento');
    const perfilGenero = document.getElementById('perfil_genero');
    const perfilPaisNac = document.getElementById('perfil_pais_nacimiento');
    const perfilMuniNac = document.getElementById('perfil_municipio_nacimiento');
    const perfilPaisRes = document.getElementById('perfil_pais_residencia');
    const perfilMuniRes = document.getElementById('perfil_municipio_residencia');
    const perfilTelFijo = document.getElementById('perfil_telefono_fijo');
    const resumenAspiracion = document.getElementById('resumen_aspiracion');
    const resumenExperiencia = document.getElementById('resumen_experiencia_total');
    const resumenNivelEdu = document.getElementById('codigo_nivel_estudio');

    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: { 'Accept': 'application/json' },
        };

        if (data) {
            const params = new URLSearchParams();
            for (const key in data) {
                if (data[key] !== null && data[key] !== undefined) {
                    params.append(key, data[key]);
                }
            }
            const queryString = params.toString();
            if (queryString) { url += `?${queryString}`; }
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
                throw new Error(errorMsg);
            }
            return jsonData;
        } catch (error) {
            console.error(`Error en llamarAjaxPHP (${scriptPHP}):`, error);
            throw (error instanceof Error && error.message.startsWith('Error ')) ? error : new Error('Error de conexión o procesamiento.');
        }
    }

    function mostrarError(mensaje) {
        console.error(mensaje);
        if (perfilNombre) perfilNombre.textContent = 'Error al Cargar';
        if (perfilResumen) perfilResumen.textContent = mensaje;
    }

    function formatearFecha(fechaISO) {
        if (!fechaISO || !fechaISO.includes('-')) return 'No especificada';
        try {
            const fecha = new Date(fechaISO.split('T')[0] + 'T00:00:00');
            return fecha.toLocaleDateString('es-ES', { year: 'numeric', month: 'long', day: 'numeric' });
        } catch (e) { return 'Fecha inválida'; }
    }

    function calcularExperienciaTotal(experiencias = [], formaciones = []) {
        let totalMeses = 0;

        // -------------------------
        // 1. SUMAR MESES POR EXPERIENCIAS
        // -------------------------
        if (experiencias && experiencias.length > 0) {
            experiencias.forEach(exp => {
                if (exp.total_meses) {
                    totalMeses += parseInt(exp.total_meses, 10);
                } else {
                    const dInicio = new Date(exp.fecha_inicio.split('T')[0] + 'T00:00:00');
                    const dFin = exp.fecha_fin ? new Date(exp.fecha_fin.split('T')[0] + 'T00:00:00') : new Date();
                    let meses = (dFin.getFullYear() - dInicio.getFullYear()) * 12;
                    meses -= dInicio.getMonth();
                    meses += dFin.getMonth();
                    totalMeses += (meses <= 0 ? 0 : meses + 1);
                }
            });
        }

        // -------------------------
        // 2. SUMAR MESES POR FORMACIONES INSTITUCIONALES
        // Regla: No tienen codigo_formacion NI institucion
        // -------------------------
        let estudiosInstitucion = 0;

        if (formaciones && formaciones.length > 0) {
            formaciones.forEach(f => {
                if (!f.codigo_formacion && !f.institucion) {
                    estudiosInstitucion++;
                }
            });
        }

        // +6 meses por cada estudio institucional
        totalMeses += estudiosInstitucion * 6;

        // -------------------------
        // 3. FORMATEAR RESULTADO FINAL
        // -------------------------
        if (totalMeses === 0) return 'Sin Experiencia';

        const anios = Math.floor(totalMeses / 12);
        const mesesRestantes = totalMeses % 12;

        let duracion = '';
        if (anios > 0) duracion += `${anios} ${anios > 1 ? 'años' : 'año'}`;
        if (mesesRestantes > 0) duracion += ` ${mesesRestantes} ${mesesRestantes > 1 ? 'meses' : 'mes'}`;

        return duracion.trim();
    }




    function formatearFechaExperiencia(fechaInicio, fechaFin, totalMeses) {
        const inicio = formatearFecha(fechaInicio);
        const fin = fechaFin ? formatearFecha(fechaFin) : 'Actualidad';
        let duracionStr = '';

        if (totalMeses) {
            const anios = Math.floor(totalMeses / 12);
            const mesesRestantes = totalMeses % 12;
            if (anios > 0) duracionStr += `${anios} ${anios > 1 ? 'años' : 'año'}`;
            if (mesesRestantes > 0) duracionStr += ` ${mesesRestantes} ${mesesRestantes > 1 ? 'meses' : 'mes'}`;
        } else {
            duracionStr = 'Duración no calculada';
        }

        return `${inicio} – ${fin} (${duracionStr.trim()})`;
    }

    function obtenerUltimoNivelEducativo(formaciones = []) {
        if (!formaciones || formaciones.length === 0) return 'Sin Formación';

        let maxNivel = -1;
        let nivelNombre = 'Sin Formación';

        formaciones.forEach(form => {
            const nivel = parseInt(form.nivel_orden || 0, 10);
            if (!isNaN(nivel) && nivel > maxNivel) {
                maxNivel = nivel;
                nivelNombre = form.nivel_educativo_nombre || 'N/A';
            }
        });

        return nivelNombre;
    }

    function llenarPerfil(data) {
        perfilNombre.textContent = `${data.egresado_nombres || ''} ${data.egresado_apellidos || ''}`;
        perfilEmailTel.textContent = `${data.email || ''} | ${data.telefono_movil || ''}`;

        perfilResumen.textContent = data.perfil_profesional || 'No se ha registrado un resumen profesional.';

        resumenAspiracion.textContent = data.aspiracion_salarial_descripcion || 'No especificada';
        resumenExperiencia.textContent = calcularExperienciaTotal(data.experiencias, data.formaciones);
        console.log("Formaciones:", data.formaciones);
        resumenNivelEdu.textContent = obtenerUltimoNivelEducativo(data.formaciones);

        listaExperienciaDiv.innerHTML = '';
        if (data.experiencias && data.experiencias.length > 0) {
            data.experiencias.forEach(exp => {
                const itemDiv = document.createElement('div');
                itemDiv.classList.add('perfil-item');
                itemDiv.innerHTML = `
                    <h3>${exp.nombre_cargo || ''}</h3>
                    <span class="item-subtitulo">${exp.empresa || 'Empresa no especificada'}</span>
                    <span class="item-fecha">${formatearFechaExperiencia(exp.fecha_inicio, exp.fecha_fin, exp.total_meses)}</span>
                    <p class="item-descripcion">${exp.funciones || ''}</p>
                `;
                listaExperienciaDiv.appendChild(itemDiv);
            });
        } else {
            listaExperienciaDiv.innerHTML = '<p>No hay experiencia laboral registrada.</p>';
        }

        listaFormacionDiv.innerHTML = '';
        if (data.formaciones && data.formaciones.length > 0) {
            data.formaciones.forEach(form => {
                const itemDiv = document.createElement('div');
                itemDiv.classList.add('perfil-item');
                itemDiv.innerHTML = `
                    <h3>${form.titulo || ''}</h3>
                    <span class="item-subtitulo">${form.institucion || 'Institución no especificada'} (${form.nivel_educativo_nombre || ''})</span>
                    <span class="item-fecha">Finalizado en ${formatearFecha(form.fecha_finalizacion)} | País: ${form.pais_nombre || ''}</span>
                    <p class="item-descripcion">Profesión asociada: ${form.profesion || 'N/A'}</p>
                `;
                listaFormacionDiv.appendChild(itemDiv);
            });
        } else {
            listaFormacionDiv.innerHTML = '<p>No hay formación académica registrada.</p>';
        }

        perfilFechaNac.textContent = formatearFecha(data.fecha_nacimiento);
        perfilGenero.textContent = data.genero_nombre || 'No especificado';
        perfilPaisNac.textContent = data.pais_nacimiento_nombre || 'No especificado';
        perfilMuniNac.textContent = data.municipio_nacimiento_nombre || 'No especificado';
        perfilPaisRes.textContent = data.pais_residencia_nombre || 'No especificado';
        perfilMuniRes.textContent = data.municipio_residencia_nombre || 'No especificado';
        perfilTelFijo.textContent = data.telefono_fijo || 'No especificado';
    }

    async function cargarDatosIniciales() {
        try {
            const result = await llamarAjaxPHP('cargar_hoja_vida.php', 'GET', { codigo_egresado: codigoEgresadoGlobal });

            if (result && result.resultado === 1 && result.data) {
                llenarPerfil(result.data);
            } else {
                mostrarError(result.message || 'No se pudo encontrar el perfil.');
            }
        } catch (error) {
            console.error("Error cargando datos iniciales del perfil:", error);
            mostrarError(`Error al cargar la información: ${error.message}`);
        }
    }
    btnEditarPerfil.addEventListener('click', function () {
        window.location.href = 'pattern.php?form=2308'; // Ajusta este ID al ID de tu formulario de EDICIÓN
    });
    btnBuscarVacamte.addEventListener('click', function () {
        window.location.href = 'pattern.php?form=2311'
    })
    cargarDatosIniciales();
});