document.addEventListener("DOMContentLoaded", function () {
  const codigoEgresadoGlobal = document.getElementById(
    "codigo_egresado_global"
  )?.value;
  const usuarioSistemaGlobal = document.getElementById(
    "usuario_sistema_global"
  )?.value;
  const ajaxBaseUrl = "modulos/egresados/portal_empleo/Egresados/ajax/";

  // Referencias DOM existentes
  if (!codigoEgresadoGlobal || !usuarioSistemaGlobal) {
    console.error(
      "Error: No se encontraron los códigos globales. No se cargará el perfil ni se permitirá la descarga."
    );
    return;
  }
  const spanNombreSidebar = document.getElementById("sidebar_nombre_egresado");
  const h1NombrePerfil = document.getElementById("profile_nombre");
  const pDocumento = document.getElementById("profile_documento");
  const pEmail = document.getElementById("profile_email");
  const pSobreMi = document.getElementById("profile_sobre_mi");
  const pAspiracion = document.getElementById("profile_aspiracion");
  const ulExperiencia = document.getElementById("profile_lista_experiencia");
  const ulEducacion = document.getElementById("profile_lista_educacion");

  // 🚨 Función para mostrar mensajes simples en UI.
  function showMessage(message, type = "error") {
    const isError = type === "error";
    const existingMsg = document.getElementById("temp_download_message");
    if (existingMsg) existingMsg.remove();

    const msg = document.createElement("div");
    msg.id = "temp_download_message";
    msg.textContent = message;

    // Colores y estilos basados en tu implementación previa
    const bgColor = isError ? "#f8d7da" : "#d4edda";
    const color = isError ? "#721c24" : "#155724";
    const borderColor = isError ? "#f5c6cb" : "#c3e6cb";

    msg.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background-color: ${bgColor};
            color: ${color};
            border: 1px solid ${borderColor};
            border-radius: 5px;
            z-index: 9999;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        `;
    document.body.appendChild(msg);
    setTimeout(() => msg.remove(), 4000); // Mostramos por 4 segundos
  }

  // --- UTILIDADES ---
  function limpiarTexto(texto) {
    if (typeof texto !== "string") return texto;
    return texto
      .replace(/Ã¡/g, "á")
      .replace(/Ã©/g, "é")
      .replace(/Ã­/g, "í")
      .replace(/Ã³/g, "ó")
      .replace(/Ãº/g, "ú")
      .replace(/Ã±/g, "ñ")
      .replace(/Ã/g, "Á")
      .replace(/Ã‰/g, "É")
      .replace(/Ã/g, "Í")
      .replace(/Ã"/g, "Ó")
      .replace(/Ãš/g, "Ú")
      .replace(/Ã'/g, "Ñ")
      .replace(/\?/g, "");
  }

  async function llamarAjaxPHP(scriptPHP, method = "GET", data = null) {
    let url = ajaxBaseUrl + scriptPHP;
    const options = {
      method,
      headers: { Accept: "application/json; charset=utf-8" },
    };

    if (data) {
      const paramsData = {
        ...data,
        usuario_sistema: usuarioSistemaGlobal,
        codigo_egresado: codigoEgresadoGlobal,
      };
      const params = new URLSearchParams(paramsData);
      url += `?${params.toString()}`;
    }

    try {
      const response = await fetch(url, options);
      if (!response.ok) throw new Error(`Error HTTP: ${response.status}`);
      return await response.json();
    } catch (error) {
      console.error(`Error en llamarAjaxPHP (${scriptPHP}):`, error);
      throw new Error("Error de conexión: " + error.message);
    }
  }

  // --- RENDER ---
  function renderizarExperiencia(experiencias) {
    ulExperiencia.innerHTML = "";
    if (!experiencias || experiencias.length === 0) {
      ulExperiencia.innerHTML = "<li>No cuenta con experiencia laboral.</li>";
      return;
    }
    experiencias.forEach((exp) => {
      const fechaInicio = exp.fecha_inicio
        ? new Date(exp.fecha_inicio).toLocaleDateString("es-CO", {
            year: "numeric",
            month: "long",
          })
        : "N/A";
      const fechaFin = exp.fecha_finalizacion
        ? new Date(exp.fecha_finalizacion).toLocaleDateString("es-CO", {
            year: "numeric",
            month: "long",
          })
        : "Presente";
      const li = document.createElement("li");
      li.innerHTML = `
                <h3>${
                  limpiarTexto(exp.nombre_cargo) || "Cargo no especificado"
                }</h3>
                <p>${
                  limpiarTexto(exp.ocupacion) || "Ocupación no especificada"
                }</p>
                <p class="dates">${fechaInicio} - ${fechaFin}</p>
            `;
      ulExperiencia.appendChild(li);
    });
  }

  function renderizarEducacion(formaciones) {
    ulEducacion.innerHTML = "";
    if (!formaciones || formaciones.length === 0) {
      ulEducacion.innerHTML = "<li>No hay formación registrada.</li>";
      return;
    }
    formaciones.forEach((form) => {
      const fechaFin = form.fecha_finalizacion
        ? new Date(form.fecha_finalizacion).getFullYear()
        : "Presente";
      const li = document.createElement("li");
      li.innerHTML = `
                <h3>${
                  limpiarTexto(form.titulo) || "Título no especificado"
                }</h3>
                <p>${
                  limpiarTexto(form.profesion) || "Profesión no especificada"
                }</p>
                <p class="dates">(${fechaFin})</p>
            `;
      ulEducacion.appendChild(li);
    });
  }

  async function cargarPerfilCompleto() {
    try {
      console.log("📡 Enviando solicitud a la API cargar_hoja_vida.php...");

      const result = await llamarAjaxPHP("cargar_hoja_vida.php", "GET", {
        codigo_egresado: codigoEgresadoGlobal,
      });

      console.log("📥 Respuesta recibida de la API:", result);

      if (result && result.resultado === 1 && result.data) {
        const perfil = result.data;
        const nombreReal = limpiarTexto(
          perfil.egresado_nombres || perfil.nombres || "Egresado"
        );
        const apellidosReal = limpiarTexto(
          perfil.egresado_apellidos || perfil.apellidos || ""
        );
        const nombreCompleto = `${nombreReal} ${apellidosReal}`.trim();
        const documentoReal =
          perfil.egresado_documento || perfil.documento_identidad || "";

        spanNombreSidebar.textContent = nombreReal;
        h1NombrePerfil.textContent = nombreCompleto;
        pDocumento.textContent = `${
          limpiarTexto(perfil.tipo_documento_nombre) || "Documento"
        }: ${documentoReal || "No disponible"}`;
        pEmail.textContent = perfil.email || "No hay email registrado.";
        pSobreMi.textContent =
          limpiarTexto(perfil.perfil_profesional) ||
          "No hay resumen disponible.";
        pAspiracion.textContent =
          limpiarTexto(perfil.aspiracion_salarial_descripcion) ||
          "No especificada";

        renderizarEducacion(perfil.formaciones);
        renderizarExperiencia(perfil.experiencias);

        console.log("✅ Perfil cargado correctamente");
      } else {
        console.warn("⚠️ La API respondió pero no con resultado = 1:", result);

        h1NombrePerfil.textContent = "Error al cargar";
        pSobreMi.textContent =
          result?.mensaje || "No se pudo cargar la información del perfil.";
      }
    } catch (error) {
      console.error("❌ Error cargando perfil completo:", error);
      h1NombrePerfil.textContent = "Error de conexión";
      pSobreMi.textContent = `No se pudo conectar con el servidor: ${error.message}`;
    }
  }

  // ==========================================
  // DESCARGA DE PDF - SISTEMA ACTUALIZADO
  // ==========================================

  /**
   * Configuración de URLs para la API de Laravel
   */
  const API_CONFIG = {
    // ⚠️ IMPORTANTE: Ajusta esta URL según tu configuración de servidor
    BASE_URL: "http://192.168.3.58/PortalEmpleo",
    API_PREFIX: "/api",
    PDF_ENDPOINT: "/egresado/hoja-vida/pdf",
  };

  /**
   * Genera la URL completa para descargar el PDF
   */
  function generarUrlPDF(codigoEgresado) {
    const url = new URL(
      `${API_CONFIG.API_PREFIX}${API_CONFIG.PDF_ENDPOINT}`,
      API_CONFIG.BASE_URL
    );
    url.searchParams.append("codigo_egresado", codigoEgresado);
    return url.toString();
  }

  /**
   * Maneja la descarga del PDF
   */
  function descargarPDF() {
    const codigoEgresado = codigoEgresadoGlobal;

    if (!codigoEgresado) {
      showMessage("No se pudo identificar el código del egresado", "error");
      console.error("❌ codigo_egresado_global no encontrado");
      return;
    }

    try {
      const urlPDF = generarUrlPDF(codigoEgresado);

      console.log("📄 Generando PDF desde:", urlPDF);

      // Método 1: Abrir en nueva pestaña (recomendado)
      const ventana = window.open(urlPDF, "_blank");

      if (!ventana) {
        // Si el popup fue bloqueado, intentar descarga directa
        console.warn("⚠️ Popup bloqueado, intentando descarga directa");
        descargarDirectamente(urlPDF);
      } else {
        showMessage("Generando PDF...", "success");
      }
    } catch (error) {
      console.error("❌ Error al generar URL del PDF:", error);
      showMessage("Error al preparar la descarga del PDF", "error");
    }
  }

  /**
   * Descarga directa usando elemento <a>
   */
  function descargarDirectamente(url) {
    const link = document.createElement("a");
    link.href = url;
    link.download = `HV_Egresado_${Date.now()}.pdf`;
    link.target = "_blank";
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    showMessage("Iniciando descarga...", "success");
  }

  /**
   * Adjuntar evento al botón de descarga
   */
  function attachDownloadHVListener() {
    const btn = document.getElementById("btn_descargar_pdf");

    if (!btn) {
      console.warn("⚠️ Botón #btn_descargar_pdf no encontrado");
      return;
    }

    btn.addEventListener("click", function (e) {
      e.preventDefault();
      descargarPDF();
    });

    console.log("✅ Listener de descarga PDF configurado");
  }

  // ==========================================
  // SISTEMA DE CALENDARIO DE ORIENTACIONES
  // ==========================================

  let calendarInstance = null;

  // Función para abrir modal
  function abrirModalOrientaciones() {
    const modal = document.getElementById("modal-orientaciones");
    if (!modal) {
      console.error("❌ Modal de orientaciones no encontrado en el DOM");
      return;
    }

    modal.style.display = "flex";
    document.body.style.overflow = "hidden";

    // Inicializar calendario si no existe
    if (!calendarInstance) {
      inicializarCalendario();
    }

    // Cargar datos
    cargarOrientaciones();

    console.log("✅ Modal de orientaciones abierto");
  }

  // Función para cerrar modal
  function cerrarModalOrientaciones() {
    const modal = document.getElementById("modal-orientaciones");
    if (!modal) return;

    modal.style.display = "none";
    document.body.style.overflow = "";

    console.log("✅ Modal de orientaciones cerrado");
  }

  // Inicializar FullCalendar
  function inicializarCalendario() {
    const calendarEl = document.getElementById("calendario-orientaciones");

    if (!calendarEl) {
      console.error("❌ Elemento calendario-orientaciones no encontrado");
      return;
    }

    // Verificar si FullCalendar está disponible
    if (typeof FullCalendar === "undefined") {
      console.error("❌ FullCalendar no está cargado. Verifica los CDN.");
      return;
    }

    calendarInstance = new FullCalendar.Calendar(calendarEl, {
      locale: "es",
      initialView: "dayGridMonth",
      headerToolbar: {
        left: "prev,next today",
        center: "title",
        right: "dayGridMonth,timeGridWeek,listMonth",
      },
      buttonText: {
        today: "Hoy",
        month: "Mes",
        week: "Semana",
        day: "Día",
        list: "Lista",
      },
      height: "auto",
      events: [], // Se llenarán dinámicamente
      eventClick: function (info) {
        // Mostrar detalles del evento
        alert(
          `Orientación: ${
            info.event.title
          }\nFecha: ${info.event.start.toLocaleString("es-ES")}`
        );
      },
      selectable: false, // NO EDITABLE
      editable: false, // NO EDITABLE
      eventStartEditable: false, // NO SE PUEDE ARRASTRAR
      eventResizableFromStart: false,
      eventDurationEditable: false,

      // Estilos personalizados
      eventClassNames: "evento-orientacion",
      eventColor: "#005CA4",
      eventTextColor: "#ffffff",

      // Configuración adicional en español
      dayMaxEvents: true,
      moreLinkText: "más",
      noEventsText: "No hay orientaciones programadas",
    });

    calendarInstance.render();
    console.log("✅ Calendario FullCalendar inicializado en español");
  }

  // Cargar orientaciones del egresado desde AJAX
  async function cargarOrientaciones() {
    const codigoEgresado = codigoEgresadoGlobal;

    if (!codigoEgresado) {
      console.error("❌ No hay código de egresado para cargar orientaciones");
      return;
    }

    try {
      console.log("📡 Cargando orientaciones para egresado:", codigoEgresado);

      const response = await fetch(ajaxBaseUrl + "obtener_orientaciones.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ codigo_egresado: codigoEgresado }),
      });

      const data = await response.json();

      console.log("📥 Respuesta de orientaciones:", data);

      if (data.success && data.orientaciones) {
        // Actualizar eventos del calendario
        const eventos = data.orientaciones.map((o) => ({
          title: o.tipo,
          start: o.fecha,
          extendedProps: {
            modalidad: o.modalidad,
            notas: o.notas,
            estado: o.estado,
          },
        }));

        if (calendarInstance) {
          calendarInstance.removeAllEvents();
          calendarInstance.addEventSource(eventos);
        }

        // Actualizar lista de próximas citas
        actualizarListaProximas(data.orientaciones);

        console.log("✅ Orientaciones cargadas:", eventos.length);
      } else {
        console.warn("⚠️ No se encontraron orientaciones o error en respuesta");
        actualizarListaProximas([]);
      }
    } catch (error) {
      console.error("❌ Error al cargar orientaciones:", error);
      document.getElementById("lista-proximas-citas").innerHTML =
        '<li style="color: #dc3545;">Error al cargar orientaciones</li>';
    }
  }

  // Actualizar lista de próximas citas
  function actualizarListaProximas(orientaciones) {
    const lista = document.getElementById("lista-proximas-citas");

    if (!lista) {
      console.error("❌ Elemento lista-proximas-citas no encontrado");
      return;
    }

    if (!orientaciones || orientaciones.length === 0) {
      lista.innerHTML = "<li>No tienes orientaciones programadas</li>";
      return;
    }

    // Filtrar y ordenar próximas citas
    const ahora = new Date();
    const proximas = orientaciones
      .filter((o) => new Date(o.fecha) >= ahora)
      .sort((a, b) => new Date(a.fecha) - new Date(b.fecha))
      .slice(0, 5);

    if (proximas.length === 0) {
      lista.innerHTML = "<li>No tienes orientaciones próximas</li>";
      return;
    }

    lista.innerHTML = proximas
      .map(
        (o) => `
            <li>
                <strong>${formatearFecha(o.fecha)}</strong> - 
                ${o.tipo} (${o.modalidad})
            </li>
        `
      )
      .join("");
  }

  // Formatear fecha
  function formatearFecha(fecha) {
    const d = new Date(fecha);
    return d.toLocaleDateString("es-ES", {
      day: "numeric",
      month: "short",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
  }

  // ==========================================
  // EVENT LISTENERS PARA MODAL DE ORIENTACIONES
  // ==========================================

  // Botón para abrir modal
  const btnAyuda = document.getElementById("btn_solicitar_orientacion");
  if (btnAyuda) {
    btnAyuda.addEventListener("click", function (e) {
      e.preventDefault();
      abrirModalOrientaciones();
    });
    console.log("✅ Listener del botón de orientación configurado");
  } else {
    console.warn("⚠️ Botón btn_solicitar_orientacion no encontrado");
  }

  // Botón cerrar
  const btnCerrar = document.querySelector(".modal-orientaciones-cerrar");
  if (btnCerrar) {
    btnCerrar.addEventListener("click", cerrarModalOrientaciones);
  }

  // Cerrar con overlay
  const overlay = document.querySelector(".modal-orientaciones-overlay");
  if (overlay) {
    overlay.addEventListener("click", cerrarModalOrientaciones);
  }

  // Cerrar con ESC
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      const modal = document.getElementById("modal-orientaciones");
      if (modal && modal.style.display === "flex") {
        cerrarModalOrientaciones();
      }
    }
  });

  // ==========================================
  // INICIO DE LA APLICACIÓN
  // ==========================================
  cargarPerfilCompleto();
  attachDownloadHVListener();

  console.log("✅ Dashboard de egresado inicializado correctamente");
});
