document.addEventListener('DOMContentLoaded', function () {
    // -------------------------------------------------------------------
    // 1. VARIABLES GLOBALES Y REFERENCIAS
    // -------------------------------------------------------------------
    const codigoEmpresaGlobal = document.getElementById('codigo_empresa_global')?.value;
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empresas/ajax/';

    if (!codigoEmpresaGlobal || !usuarioSistemaGlobal) {
        console.error("Error: Falta información de Empresa o Usuario.");
        mostrarError('No se pudo inicializar la página. Falta información de la empresa.');
        return;
    }

    // Stats
    const statVacantes = document.getElementById('stat_vacantes_activas');
    const statNuevosPostulantes = document.getElementById('stat_postulantes_nuevos');
    const statPreseleccionados = document.getElementById('stat_preseleccionados');
    const statRemitidos = document.getElementById('stat_remitidos');

    // Tabla
    const tablaRecientesBody = document.getElementById('tablaPostulantesRecientes').querySelector('tbody');
    const tablaRecientes = document.getElementById('tablaPostulantesRecientes');
    const mensajeCargandoPostulantes = document.getElementById('mensaje_cargando_postulantes');

    // Botones Principales
    const btnAccionCrearVacante = document.getElementById('btn_accion_crear_vacante');
    const btnAccionBuscarOferentes = document.getElementById('btn_accion_buscar_oferentes');
    const btnAccionPerfilEmpresa = document.getElementById('btn_accion_perfil_empresa');
    const linkVerTodas = document.getElementById('link_ver_todas_postulaciones');

    // -------------------------------------------------------------------
    // 2. UTILIDADES AJAX
    // -------------------------------------------------------------------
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
            if(params.toString()) url += `?${params.toString()}`;
        } else if (data && (method === 'POST' || method === 'PUT')) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(data);
        }

        try {
            const response = await fetch(url, options);
            const responseText = await response.text();
            let jsonData = null;
            try { jsonData = JSON.parse(responseText); }
            catch (e) {
                console.error(`Respuesta inválida de ${scriptPHP}:`, responseText);
                throw new Error(`Error de comunicación con el servidor.`);
            }
            if (!response.ok) {
                throw new Error(jsonData.mensaje || jsonData.message || `Error HTTP ${response.status}`);
            }
            return jsonData;
        } catch (error) {
            console.error(`Error AJAX (${scriptPHP}):`, error);
            throw error;
        }
    }

    function mostrarMensaje(mensaje, tipo = 'success') { 
        // Puedes cambiar esto por SweetAlert si lo usas
        console.log(`[${tipo.toUpperCase()}] ${mensaje}`);
        if(tipo === 'error') alert(mensaje); 
    }
    function mostrarError(mensaje) { mostrarMensaje(mensaje, 'error'); }

    // -------------------------------------------------------------------
    // 3. LÓGICA DEL DASHBOARD
    // -------------------------------------------------------------------

    async function cargarDatosDashboard() {
        mensajeCargandoPostulantes.style.display = 'block';
        tablaRecientes.style.display = 'none';

        try {
            const resultado = await llamarAjaxPHP('cargar_empresa_dashboard.php', 'GET', {
                codigo_empresa: codigoEmpresaGlobal
            });

            if (resultado && resultado.resultado === 1 && resultado.data) {
                renderizarStats(resultado.data.stats || {});
                renderizarTablaRecientes(resultado.data.postulantesRecientes || []);
            } else {
                console.warn("Respuesta sin datos:", resultado);
                mensajeCargandoPostulantes.textContent = 'No se pudo cargar la información.';
            }
        } catch (error) {
            mostrarError(`Error al cargar el dashboard: ${error.message}`);
            mensajeCargandoPostulantes.textContent = 'Error de conexión.';
        }
    }

    function renderizarStats(stats) {
        // Animación simple de conteo o asignación directa
        if(statVacantes) statVacantes.textContent = stats.vacantes_activas || 0;
        if(statNuevosPostulantes) statNuevosPostulantes.textContent = stats.postulantes_nuevos || 0;
        if(statPreseleccionados) statPreseleccionados.textContent = stats.preseleccionados || 0;
        if(statRemitidos) statRemitidos.textContent = stats.remitidos || 0;
    }

    /**
     * Devuelve la clase de Bootstrap (badge) según el estado
     */
    function obtenerBadgeEstado(codigoEstado) {
        switch (parseInt(codigoEstado)) {
            case 1: return 'badge badge-info';        // Postulado/Nuevo (Azul)
            case 2: return 'badge badge-warning';     // Preseleccionado (Amarillo)
            case 3: return 'badge badge-primary';     // Remitido (Azul Oscuro)
            case 4: return 'badge badge-secondary';   // Entrevista (Gris)
            case 5: return 'badge badge-success';     // Contratado (Verde)
            case 6: return 'badge badge-danger';      // Rechazado (Rojo)
            default: return 'badge badge-light';
        }
    }

    function renderizarTablaRecientes(postulantes) {
        tablaRecientesBody.innerHTML = '';
        
        if (postulantes.length > 0) {
            postulantes.forEach(p => {
                const row = tablaRecientesBody.insertRow();
                const badgeClass = obtenerBadgeEstado(p.codigo_estado);
                const fecha = p.fecha_postulacion ? p.fecha_postulacion.substring(0, 10) : 'N/A';
                
                // Botón de acción usando el ID que ahora sí llega (codigo_postulacion)
                const botonAccion = `
                    <button class="btn btn-sm btn-outline-primary btn-gestionar-postulacion" 
                            data-id="${p.codigo_postulacion}" 
                            title="Gestionar Postulación">
                        <i class="fas fa-tasks"></i> Gestionar
                    </button>
                `;

                row.innerHTML = `
                    <td style="vertical-align: middle;">
                        <span class="font-weight-bold">${p.nombres || ''} ${p.apellidos || ''}</span>
                    </td>
                    <td style="vertical-align: middle;">${p.vacante_titulo || 'N/A'}</td>
                    <td style="vertical-align: middle;">${fecha}</td>
                    <td style="vertical-align: middle;">
                        <span class="${badgeClass}" style="font-size: 0.9em; padding: 5px 10px;">
                            ${p.estado_nombre || 'Desconocido'}
                        </span>
                    </td>
                    <td style="vertical-align: middle; text-align: center;">
                        ${botonAccion}
                    </td>
                `;
            });
            
            tablaRecientes.style.display = 'table';
            mensajeCargandoPostulantes.style.display = 'none';
        } else {
            tablaRecientes.style.display = 'none';
            mensajeCargandoPostulantes.textContent = 'No hay postulaciones recientes.';
            mensajeCargandoPostulantes.style.display = 'block';
        }
    }

    // -------------------------------------------------------------------
    // 4. EVENTOS Y REDIRECCIONES
    // -------------------------------------------------------------------

    function asignarRedirecciones() {
        // Redirecciones de Tarjetas (Stats)
        if(document.getElementById('card_vacantes_activas'))
            document.getElementById('card_vacantes_activas').href = 'pattern.php?form=2313'; // Gestión Vacantes
        
        if(document.getElementById('card_postulantes_nuevos'))
            document.getElementById('card_postulantes_nuevos').href = 'pattern.php?form=2315'; // Nuevos Postulantes
        
        // Botones de Acción Rápida
        if(btnAccionCrearVacante) {
            btnAccionCrearVacante.addEventListener('click', () => window.location.href = 'pattern.php?form=2313&action=new');
        }
        if(btnAccionBuscarOferentes) {
            btnAccionBuscarOferentes.addEventListener('click', () => window.location.href = 'pattern.php?form=2316');
        }
        if(btnAccionPerfilEmpresa) {
            btnAccionPerfilEmpresa.addEventListener('click', () => window.location.href = 'pattern.php?form=2312');
        }
        if(linkVerTodas) {
            linkVerTodas.addEventListener('click', (e) => {
                e.preventDefault();
                window.location.href = 'pattern.php?form=2315'; // Ver todas las postulaciones
            });
        }
    }

    // 🔹 DELEGACIÓN DE EVENTOS PARA LA TABLA (Botón Gestionar)
    tablaRecientesBody.addEventListener('click', function(e) {
        // Buscamos si el click fue dentro de un botón con la clase 'btn-gestionar-postulacion'
        const btn = e.target.closest('.btn-gestionar-postulacion');
        
        if (btn) {
            const idPostulacion = btn.dataset.id;
            if (idPostulacion) {
                // Aquí defines a dónde va. Por ejemplo, a la vista de detalle de la postulación
                // Suponiendo que el formulario 2315 es "Gestión de Postulantes"
                window.location.href = `pattern.php?form=2315&postulacion_id=${idPostulacion}`;
                
                console.log("Gestionando postulación ID:", idPostulacion);
            } else {
                mostrarError("Error: ID de postulación no válido.");
            }
        }
    });

    // -------------------------------------------------------------------
    // 5. INICIALIZAR
    // -------------------------------------------------------------------
    function inicializar() {
        cargarDatosDashboard();
        asignarRedirecciones();
    }

    inicializar();
});