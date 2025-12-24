/**
 * 📊 DASHBOARD DE EMPLEO - SISTEMA DE GESTIÓN LABORAL
 * Script principal para la gestión del portal de empleo
 * Inicializa funcionalidades y redirecciones del dashboard
 */

document.addEventListener('DOMContentLoaded', function () {
    console.log("✅ empleo_dashboard.js cargado correctamente");

    // ================================
    // CONFIGURACIÓN Y CONSTANTES
    // ================================
    const AJAX_BASE_URL = 'modulos/egresados/portal_empleo/Empleo/ajax/';
    
    // Elementos del DOM - Botones principales del dashboard
    const ELEMENTOS = {
        btnModeracionVacantes: document.getElementById('btn_moderacion_vacantes'),
        btnRemisionHojaVida: document.getElementById('btn_resmision_hoja_vida'),
        btnParametrizacionEmpleos: document.getElementById('btn_parametrizacion_de_empleos'),
        btnReporteEmpleo: document.getElementById('btn_reporte_empleo'),
        btnExportacionSPE: document.getElementById('btn_exportacion_spe'),
        usuarioSistema: document.getElementById('usuario_sistema_global')?.value || null
    };

    // ================================
    // VALIDACIÓN INICIAL
    // ================================
    
    /**
     * Valida la configuración inicial del sistema
     */
    function validarConfiguracionInicial() {
        if (!ELEMENTOS.usuarioSistema) {
            console.warn("⚠️ No se encontró usuario_sistema_global - Algunas funciones pueden no estar disponibles");
            return false;
        }
        
        console.log("👤 Usuario Sistema:", ELEMENTOS.usuarioSistema);
        return true;
    }

    // ================================
    // SERVICIOS AJAX
    // ================================
    
    /**
     * Prueba la conexión con el servidor para verificar que los servicios estén activos
     * @returns {Promise<Object|null>} Datos del dashboard o null si hay error
     */
    async function probarConexionServidor() {
        const url = AJAX_BASE_URL + 'cargar_dashboard.php';

        try {
            console.log("🔗 Probando conexión con servidor:", url);

            const response = await fetch(url, {
                method: 'GET',
                headers: { 
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error(`Error HTTP: ${response.status}`);
            }

            const data = await response.json();
            console.log("✅ Conexión exitosa - Datos recibidos:", data);
            return data;

        } catch (error) {
            console.error("🚨 Error en conexión con servidor:", error);
            return null;
        }
    }

    // ================================
    // GESTIÓN DE NAVEGACIÓN
    // ================================
    
    /**
     * Configura todas las redirecciones del dashboard
     * Asigna eventos click a los botones principales
     */
    function configurarNavegacion() {
        // Configurar enlace de registro de orientación
        const linkRegistroOrientacion = document.getElementById('lnk_registro_orientacion');
        if (linkRegistroOrientacion) {
            linkRegistroOrientacion.href = 'pattern.php?form=2319';
        }

        // Mapeo de botones y sus destinos
        const redirecciones = {
            btnModeracionVacantes: 'pattern.php?form=2317',    // Moderación de Vacantes
            btnRemisionHojaVida: 'pattern.php?form=2318',      // Remisión de Hoja de Vida
            btnParametrizacionEmpleos: 'pattern.php?form=2322', // Parametrización de Empleos
            btnReporteEmpleo: 'pattern.php?form=2320',         // Reporte de Empleo
            btnExportacionSPE: 'pattern.php?form=2321'         // Exportación SPE
        };

        // Asignar eventos a cada botón
        Object.entries(redirecciones).forEach(([elementoKey, url]) => {
            const elemento = ELEMENTOS[elementoKey];
            if (elemento) {
                elemento.addEventListener('click', () => {
                    console.log(`🔗 Navegando a: ${url}`);
                    window.location.href = url;
                });
            } else {
                console.warn(`⚠️ Elemento no encontrado: ${elementoKey}`);
            }
        });
    }

    // ================================
    // SISTEMA DE MODAL PARA GRÁFICOS
    // ================================
    
    /**
     * Crea el modal para ampliar gráficos
     * Se crea una sola vez y se reutiliza
     */
    function crearModalGraficos() {
        // Verificar si ya existe el modal
        if (document.getElementById('modal-grafico-ampliado')) {
            return;
        }

        // Crear estructura del modal
        const modalHTML = `
            <div id="modal-grafico-ampliado" class="modal-grafico" style="display: none;">
                <div class="modal-grafico-overlay"></div>
                <div class="modal-grafico-contenido">
                    <button class="modal-grafico-cerrar" aria-label="Cerrar">
                        <span>&times;</span>
                    </button>
                    <h3 class="modal-grafico-titulo"></h3>
                    <div class="modal-grafico-body"></div>
                </div>
            </div>
        `;

        // Insertar al final del body
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        console.log("📊 Modal de gráficos creado exitosamente");
    }

    /**
     * Abre el modal con el contenido del gráfico
     * @param {string} titulo - Título del gráfico
     * @param {HTMLElement} contenido - Elemento con el contenido a mostrar
     */
    function abrirModalGrafico(titulo, contenido) {
        const modal = document.getElementById('modal-grafico-ampliado');
        const modalTitulo = modal.querySelector('.modal-grafico-titulo');
        const modalBody = modal.querySelector('.modal-grafico-body');

        if (!modal || !modalTitulo || !modalBody) {
            console.error("❌ Error: Modal no encontrado");
            return;
        }

        // Establecer título
        modalTitulo.textContent = titulo;

        // Clonar contenido y agregar al modal
        const contenidoClonado = contenido.cloneNode(true);
        modalBody.innerHTML = '';
        modalBody.appendChild(contenidoClonado);

        // Mostrar modal con animación
        modal.style.display = 'flex';
        setTimeout(() => modal.classList.add('modal-activo'), 10);

        // Prevenir scroll en el body
        document.body.style.overflow = 'hidden';

        console.log(`📊 Modal abierto: ${titulo}`);
    }

    /**
     * Cierra el modal de gráficos
     */
    function cerrarModalGrafico() {
        const modal = document.getElementById('modal-grafico-ampliado');
        
        if (!modal) return;

        // Quitar clase de animación
        modal.classList.remove('modal-activo');

        // Ocultar después de la animación
        setTimeout(() => {
            modal.style.display = 'none';
            // Restaurar scroll en el body
            document.body.style.overflow = '';
        }, 300);

        console.log("📊 Modal cerrado");
    }

    /**
     * Configura los eventos de las tarjetas de gráficos
     * Añade tooltips y funcionalidad de click para ampliar
     */
    function configurarTarjetasGraficos() {
        const tarjetas = document.querySelectorAll('.chart-card');

        if (tarjetas.length === 0) {
            console.warn("⚠️ No se encontraron tarjetas de gráficos");
            return;
        }

        tarjetas.forEach((tarjeta, index) => {
            // Añadir clase para cursor pointer
            tarjeta.style.cursor = 'pointer';

            // Añadir atributo title para tooltip nativo
            tarjeta.setAttribute('title', 'Click para agrandar');

            // Añadir atributo para accesibilidad
            tarjeta.setAttribute('role', 'button');
            tarjeta.setAttribute('tabindex', '0');

            // Evento click para abrir modal
            tarjeta.addEventListener('click', function(e) {
                // Prevenir propagación si se clickeó un botón dentro de la tarjeta
                if (e.target.tagName === 'BUTTON') return;

                const titulo = this.querySelector('.chart-title')?.textContent || 'Gráfico';
                const contenido = this.querySelector('.chart-content');

                if (contenido) {
                    abrirModalGrafico(titulo, contenido);
                }
            });

            // Evento Enter para accesibilidad
            tarjeta.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });

            console.log(`✅ Tarjeta ${index + 1} configurada`);
        });

        console.log(`📊 ${tarjetas.length} tarjetas de gráficos configuradas`);
    }

    /**
     * Configura los eventos del modal
     * Botón cerrar, click en overlay, tecla ESC
     */
    function configurarEventosModal() {
        const modal = document.getElementById('modal-grafico-ampliado');
        
        if (!modal) return;

        // Botón cerrar
        const btnCerrar = modal.querySelector('.modal-grafico-cerrar');
        if (btnCerrar) {
            btnCerrar.addEventListener('click', cerrarModalGrafico);
        }

        // Click en overlay para cerrar
        const overlay = modal.querySelector('.modal-grafico-overlay');
        if (overlay) {
            overlay.addEventListener('click', cerrarModalGrafico);
        }

        // Tecla ESC para cerrar
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                cerrarModalGrafico();
            }
        });

        console.log("📊 Eventos del modal configurados");
    }

    // ================================
    // INICIALIZACIÓN PRINCIPAL
    // ================================
    
    /**
     * Función principal de inicialización del dashboard
     * Orden de ejecución:
     * 1. Validar configuración
     * 2. Configurar navegación
     * 3. Probar conexión con servidor
     * 4. Configurar sistema de gráficos ampliados
     */
    function inicializarDashboardEmpleo() {
        console.log("🚀 Inicializando Dashboard de Empleo...");
        
        // 1. Validar configuración básica
        validarConfiguracionInicial();
        
        // 2. Configurar sistema de navegación
        configurarNavegacion();
        
        // 3. Verificar conectividad con servidor
        probarConexionServidor();
        
        // 4. Configurar sistema de modal para gráficos
        crearModalGraficos();
        configurarTarjetasGraficos();
        configurarEventosModal();
        
        console.log("🎯 Dashboard de Empleo inicializado correctamente");
    }

    // ================================
    // EJECUCIÓN AL CARGAR LA PÁGINA
    // ================================
    inicializarDashboardEmpleo();
});