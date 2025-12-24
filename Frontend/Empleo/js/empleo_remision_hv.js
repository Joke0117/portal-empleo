document.addEventListener("DOMContentLoaded", function () {
  const ajaxBaseUrl = "modulos/egresados/portal_empleo/Empleo/ajax/";
  const usuarioSistemaGlobal = document.getElementById(
    "usuario_sistema_global"
  )?.value;

  if (!usuarioSistemaGlobal) {
    console.error("❌ Error: Falta información del usuario Prestador.");
    mostrarNotificacion(
      "No se pudo inicializar la página. Falta información del usuario.",
      "error"
    );
    return;
  }

  console.log("✅ Usuario del sistema:", usuarioSistemaGlobal);

  // --- Elementos UI ---
  const tablaBody = document
    .getElementById("tablaValidacionHV")
    ?.querySelector("tbody");
  const filtroEstado = document.getElementById("filtro_estado");
  const inputBuscar = document.getElementById("buscar_postulante");
  const contadorPendientes = document.getElementById("contador_pendientes");
  const mensajeSinDatos = document.getElementById("mensaje_sin_datos");

  // Modales
  const modalVerHV = document.getElementById("modalVerHV");
  const modalVerVacante = document.getElementById("modalVerVacante");
  const modalValidacion = document.getElementById("modalValidacion");
  const modalRechazo = document.getElementById("modalRechazo");

  let postulacionesData = [];
  let postulacionActual = null;

  // --- Funciones de Utilidad ---
  async function llamarAjaxPHP(scriptPHP, method = "GET", data = null) {
    let url = ajaxBaseUrl + scriptPHP;
    const options = {
      method: method,
      headers: { Accept: "application/json" },
    };

    if (data) {
      if (method === "POST" || method === "PUT") {
        options.headers["Content-Type"] = "application/json";
        options.body = JSON.stringify(data);
      } else {
        const params = new URLSearchParams();
        for (const key in data) {
          if (
            data[key] !== null &&
            data[key] !== undefined &&
            data[key] !== ""
          ) {
            params.append(key, data[key]);
          }
        }
        const queryString = params.toString();
        if (queryString) {
          url += `?${queryString}`;
        }
      }
    }

    console.log(`🔗 Llamando a: ${method} ${url}`);

    try {
      const response = await fetch(url, options);
      const responseText = await response.text();

      console.log("📥 Respuesta raw:", responseText.substring(0, 500));

      let jsonData = null;

      try {
        jsonData = JSON.parse(responseText);
      } catch (e) {
        console.error(
          `❌ Respuesta de ${scriptPHP} no es JSON válido:`,
          responseText.substring(0, 200)
        );
        throw new Error(`Respuesta inesperada del servidor (${scriptPHP}).`);
      }

      if (!response.ok) {
        let errorMsg = `Error ${response.status} (${scriptPHP})`;
        if (jsonData && jsonData.mensaje) {
          errorMsg += `: ${jsonData.mensaje}`;
        }
        throw new Error(errorMsg);
      }

      console.log(`✅ Respuesta exitosa de ${scriptPHP}`);
      return jsonData;
    } catch (error) {
      console.error(`❌ Error en llamarAjaxPHP (${scriptPHP}):`, error);
      throw error;
    }
  }

  function mostrarNotificacion(mensaje, tipo = "success") {
    const notif = document.createElement("div");
    notif.className = `notificacion notif-${tipo}`;
    notif.textContent = mensaje;
    notif.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            background-color: ${tipo === "error" ? "#dc3545" : "#198754"};
            color: white;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            z-index: 10000;
            animation: slideInRight 0.3s ease;
            max-width: 400px;
            font-weight: 500;
        `;
    document.body.appendChild(notif);
    setTimeout(() => {
      notif.style.animation = "slideOutRight 0.3s ease";
      setTimeout(() => notif.remove(), 300);
    }, 4000);
  }

  function formatearFecha(fecha) {
    if (!fecha) return "N/A";
    try {
      const f = new Date(fecha);
      return f.toLocaleDateString("es-ES", {
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
      });
    } catch (e) {
      return "N/A";
    }
  }

  function formatearExperiencia(meses) {
    if (!meses || meses == 0) return "Sin experiencia requerida";
    const años = Math.floor(meses / 12);
    const mesesRestantes = meses % 12;
    if (años > 0 && mesesRestantes > 0) {
      return `${años} año${años > 1 ? "s" : ""} y ${mesesRestantes} mes${
        mesesRestantes > 1 ? "es" : ""
      }`;
    } else if (años > 0) {
      return `${años} año${años > 1 ? "s" : ""}`;
    } else {
      return `${meses} mes${meses > 1 ? "es" : ""}`;
    }
  }

  // --- Carga de Postulaciones ---
  async function cargarPostulaciones() {
    console.log("🔄 Iniciando carga de postulaciones...");
    if (!tablaBody) {
      console.error("❌ No se encontró el tbody de la tabla");
      return;
    }

    tablaBody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; padding: 60px 20px;">
                    <div class="estado-carga">
                        <div class="spinner-load"></div>
                        <p>Cargando postulaciones...</p>
                    </div>
                </td>
            </tr>
        `;

    try {
      const resultado = await llamarAjaxPHP(
        "cargar_postulaciones_aplicadas.php",
        "GET"
      );

      console.log("📦 RESULTADO COMPLETO:", resultado);
      console.log("📊 Tipo de resultado:", typeof resultado);
      console.log("📊 Resultado.data:", resultado.data);
      console.log(
        "📊 Es array resultado.data?:",
        Array.isArray(resultado.data)
      );
      console.log(
        "📊 Longitud:",
        resultado.data ? resultado.data.length : "null/undefined"
      );

      if (resultado && resultado.resultado === 1) {
        if (resultado.data && Array.isArray(resultado.data)) {
          postulacionesData = resultado.data;
          console.log(
            `✅ Se cargaron ${postulacionesData.length} postulaciones`
          );

          if (postulacionesData.length > 0) {
            console.log(
              "🔍 PRIMERA POSTULACIÓN:",
              JSON.stringify(postulacionesData[0], null, 2)
            );
            renderizarTabla(postulacionesData);
            if (mensajeSinDatos) mensajeSinDatos.style.display = "none";
          } else {
            console.warn("⚠️ El array de postulaciones está vacío");
            mostrarMensajeSinDatos();
          }
        } else {
          console.error("❌ resultado.data no es un array o es null");
          console.log(
            "Estructura recibida:",
            JSON.stringify(resultado, null, 2)
          );
          mostrarMensajeSinDatos();
        }
      } else {
        console.warn("⚠️ resultado.resultado !== 1");
        console.log("Respuesta:", JSON.stringify(resultado, null, 2));
        mostrarMensajeSinDatos();
      }
    } catch (error) {
      console.error("❌ Error cargando postulaciones:", error);
      tablaBody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px;">
                        <div style="color: #dc3545;">
                            <strong>Error al cargar postulaciones</strong><br>
                            <span style="font-size: 0.9rem;">${error.message}</span>
                        </div>
                    </td>
                </tr>
            `;
      mostrarNotificacion(`Error: ${error.message}`, "error");
    }

    actualizarContador();
  }

  function mostrarMensajeSinDatos() {
    console.log("📭 Mostrando mensaje de sin datos");
    if (tablaBody) {
      tablaBody.innerHTML = "";
    }
    if (mensajeSinDatos) {
      mensajeSinDatos.style.display = "block";
    }
  }

  function renderizarTabla(postulaciones) {
    console.log(
      "🎨 Renderizando tabla con",
      postulaciones.length,
      "postulaciones"
    );

    if (!tablaBody) {
      console.error("❌ No se encontró el tbody");
      return;
    }

    tablaBody.innerHTML = "";

    if (postulaciones.length > 0) {
      postulaciones.forEach((p, index) => {
        console.log(`📝 Fila ${index + 1}:`, p.nombres, p.apellidos);
        const row = tablaBody.insertRow();

        row.innerHTML = `
                    <td data-label="#">${index + 1}</td>
                    <td data-label="Egresado">
                        <div class="egresado-info">
                            <span class="egresado-nombre">${p.nombres || ""} ${
          p.apellidos || ""
        }</span>
                            <span class="egresado-doc">Doc: ${
                              p.documento_identidad || "N/A"
                            }</span>
                        </div>
                    </td>
                    <td data-label="Empresa">
                        <span class="empresa-nombre">${
                          p.nombre_empresa || "N/A"
                        }</span>
                    </td>
                    <td data-label="Vacante">
                        <div>
                            <span class="vacante-titulo">${
                              p.vacante_titulo || "N/A"
                            }</span>
                            <div class="vacante-ubicacion">${
                              p.cargo || ""
                            }</div>
                        </div>
                    </td>
                    <td data-label="Fecha">${formatearFecha(
                      p.fecha_postulacion
                    )}</td>
                    <td data-label="Experiencia">${formatearExperiencia(
                      p.experiencia_meses
                    )}</td>
                    <td data-label="Acciones">
                        <div class="acciones-tabla">
                            <button class="btn-tabla btn-ver-hv" data-codigo-egresado="${
                              p.codigo_egresado
                            }" data-codigo-postulacion="${
          p.codigo_postulacion
        }" title="Ver hoja de vida">
                                👤 Ver HV
                            </button>
                            <button class="btn-tabla btn-ver-vacante" data-codigo-vacante="${
                              p.codigo_vacante
                            }" title="Ver detalles de la vacante">
                                💼 Vacante
                            </button>
                            <button class="btn-tabla btn-validar" data-postulacion='${JSON.stringify(
                              p
                            ).replace(
                              /'/g,
                              "&apos;"
                            )}' title="Validar y remitir">
                                ✅ Validar
                            </button>
                            </div>
                    </td>
                `;
      });
      console.log("✅ Tabla renderizada correctamente");
      agregarEventosBotones();
    } else {
      console.warn("⚠️ Array de postulaciones vacío");
    }

    actualizarContador();
  }

  function agregarEventosBotones() {
    console.log("🔘 Agregando eventos a botones");
    // Ver HV
    document.querySelectorAll(".btn-ver-hv").forEach((btn) => {
      btn.addEventListener("click", function () {
        const codigoEgresado = this.getAttribute("data-codigo-egresado");
        console.log("👤 Abriendo HV del egresado:", codigoEgresado);
        abrirModalHV(codigoEgresado);
      });
    });

    // Ver Vacante
    document.querySelectorAll(".btn-ver-vacante").forEach((btn) => {
      btn.addEventListener("click", function () {
        const codigoVacante = this.getAttribute("data-codigo-vacante");
        console.log("💼 Abriendo vacante:", codigoVacante);
        abrirModalVacante(codigoVacante);
      });
    });

    // Validar
    document.querySelectorAll(".btn-validar").forEach((btn) => {
      btn.addEventListener("click", function () {
        const postulacionStr = this.getAttribute("data-postulacion");
        const postulacion = JSON.parse(postulacionStr.replace(/&apos;/g, "'"));
        console.log("✅ Abriendo validación:", postulacion);
        abrirModalValidacion(postulacion);
      });
    });
  }

  // --- Modal Ver HV ---
  async function abrirModalHV(codigoEgresado) {
    if (!modalVerHV) return;
    modalVerHV.classList.add("show");
    const contenido = document.getElementById("contenidoHV");
    const nombreSpan = document.getElementById("nombre_egresado_modal");

    contenido.innerHTML = `
        <div style="text-align: center; padding: 60px;">
            <div class="spinner-load"></div>
            <p>Cargando hoja de vida...</p>
        </div>
    `;

    try {
      const resultado = await llamarAjaxPHP("ver_perfil_egresado.php", "GET", {
        codigo_egresado: codigoEgresado,
      });

      if (resultado && resultado.resultado === 1 && resultado.data) {
        renderizarPerfilHV(resultado.data, nombreSpan, contenido);
      } else {
        contenido.innerHTML =
          '<p style="text-align: center; padding: 40px; color: #6c757d;">No se pudo cargar el perfil.</p>';
      }
    } catch (error) {
      console.error("Error cargando perfil:", error);
      contenido.innerHTML = `<p style="text-align: center; padding: 40px; color: #dc3545;">Error: ${error.message}</p>`;
    }
  }

  function renderizarPerfilHV(data, nombreSpan, contenido) {
    const perfil = data.perfil || {};
    const experiencias = data.experiencias || [];
    const educacion = data.educacion || [];
    if (nombreSpan) {
      nombreSpan.textContent = `${perfil.nombres || ""} ${
        perfil.apellidos || ""
      }`;
    }

    let html = `
        <div class="perfil-section">
            <h3>Información Personal</h3>
            <div class="perfil-grid">
                <div class="perfil-item">
                    <span class="perfil-label">Nombre Completo</span>
                    <span class="perfil-value">${perfil.nombres || ""} ${
      perfil.apellidos || ""
    }</span>
                </div>
                <div class="perfil-item">
                    <span class="perfil-label">Documento</span>
                    <span class="perfil-value">${
                      perfil.documento_identidad || "N/A"
                    }</span>
                </div>
                <div class="perfil-item">
                    <span class="perfil-label">Programa</span>
                    <span class="perfil-value">${
                      perfil.programa || "N/A"
                    }</span>
                </div>
                <div class="perfil-item">
                    <span class="perfil-label">Email</span>
                    <span class="perfil-value">${perfil.email || "N/A"}</span>
                </div>
                <div class="perfil-item">
                    <span class="perfil-label">Teléfono Móvil</span>
                    <span class="perfil-value">${
                      perfil.telefono_movil || "N/A"
                    }</span>
                </div>
                <div class="perfil-item">
                    <span class="perfil-label">Aspiración Salarial</span>
                    <span class="perfil-value">${
                      perfil.aspiracion_salarial || "N/A"
                    }</span>
                </div>
            </div>
            ${
              perfil.perfil_profesional
                ? `
                <div class="perfil-item" style="margin-top: 15px;">
                    <span class="perfil-label">Perfil Profesional</span>
                    <span class="perfil-value">${perfil.perfil_profesional}</span>
                </div>
            `
                : ""
            }
        </div>
    `;

    if (experiencias.length > 0) {
      html += '<div class="perfil-section"><h3>Experiencia Laboral</h3>';
      experiencias.forEach((exp) => {
        html += `
                <div class="experiencia-item">
                    <h4>${exp.cargo || "Cargo no especificado"}</h4>
                    <p><strong>${
                      exp.empresa || "Empresa no especificada"
                    }</strong></p>
                    <p>${formatearFecha(exp.fecha_inicio)} - ${
          exp.fecha_fin ? formatearFecha(exp.fecha_fin) : "Actualidad"
        }</p>
                    ${exp.descripcion ? `<p>${exp.descripcion}</p>` : ""}
                </div>
            `;
      });
      html += "</div>";
    }

    if (educacion.length > 0) {
      html += '<div class="perfil-section"><h3>Educación</h3>';
      educacion.forEach((edu) => {
        html += `
                <div class="educacion-item">
                    <h4>${edu.titulo || "Título no especificado"}</h4>
                    <p><strong>${
                      edu.institucion || "Institución no especificada"
                    }</strong></p>
                    <p>${formatearFecha(edu.fecha_inicio)} - ${
          edu.fecha_fin ? formatearFecha(edu.fecha_fin) : "En curso"
        }</p>
                </div>
            `;
      });
      html += "</div>";
    }

    contenido.innerHTML = html;
  }

  // --- Modal Ver Vacante ---
  async function abrirModalVacante(codigoVacante) {
    if (!modalVerVacante) return;
    modalVerVacante.classList.add("show");
    const contenido = document.getElementById("contenidoVacante");

    contenido.innerHTML = `
        <div style="text-align: center; padding: 60px;">
            <div class="spinner-load"></div>
            <p>Cargando información de la vacante...</p>
        </div>
    `;

    try {
      const resultado = await llamarAjaxPHP("ver_detalle_vacante.php", "GET", {
        codigo_vacante: codigoVacante,
      });

      if (resultado && resultado.resultado === 1 && resultado.data) {
        renderizarVacante(resultado.data, contenido);
      } else {
        contenido.innerHTML =
          '<p style="text-align: center; padding: 40px; color: #6c757d;">No se pudo cargar la vacante.</p>';
      }
    } catch (error) {
      console.error("Error cargando vacante:", error);
      contenido.innerHTML = `<p style="text-align: center; padding: 40px; color: #dc3545;">Error: ${error.message}</p>`;
    }
  }

  function renderizarVacante(vacante, contenido) {
    let html = `<div class="perfil-section">
                 <h3>${vacante.titulo || "Vacante"}</h3>
                 <div class="perfil-grid">
                     <div class="perfil-item">
                         <span class="perfil-label">Empresa</span>
                         <span class="perfil-value">${
                           vacante.nombre_empresa || "N/A"
                         }</span>
                     </div>
                     <div class="perfil-item">
                         <span class="perfil-label">Cargo</span>
                         <span class="perfil-value">${
                           vacante.cargo || "N/A"
                         }</span>
                     </div>
                     <div class="perfil-item">
                         <span class="perfil-label">Experiencia Requerida</span>
                         <span class="perfil-value">${formatearExperiencia(
                           vacante.experiencia_meses
                         )}</span>
                     </div>
                     <div class="perfil-item">
                         <span class="perfil-label">Salario</span>
                         <span class="perfil-value">${
                           vacante.salario_texto || formatearSalario(vacante)
                         }</span>
                     </div>
                 </div>
                 ${
                   vacante.descripcion
                     ? `<div class="perfil-item" style="margin-top: 15px;">
                         <span class="perfil-label">Descripción</span>
                         <span class="perfil-value">${vacante.descripcion}</span>
                       </div>`
                     : ""
                 }
             </div>`;
    contenido.innerHTML = html;
  }

  function formatearSalario(vacante) {
    if (vacante.tipo_salario === "A_CONVENIR") return "A convenir";
    if (vacante.salario_min && vacante.salario_max) {
      return `$${vacante.salario_min.toLocaleString()} - $${vacante.salario_max.toLocaleString()}`;
    }
    if (vacante.salario_min) {
      return `Desde $${vacante.salario_min.toLocaleString()}`;
    }
    return "No especificado";
  }

  // --- Modal Validación ---
  function abrirModalValidacion(postulacion) {
    if (!modalValidacion) return;
    postulacionActual = postulacion;
    modalValidacion.classList.add("show");

    // Llenar datos
    document.getElementById("val_nombre_egresado").textContent = `${
      postulacion.nombres || ""
    } ${postulacion.apellidos || ""}`;
    document.getElementById("val_email_egresado").textContent =
      postulacion.email || "N/A";
    document.getElementById("val_telefono_egresado").textContent =
      postulacion.telefono_movil || "N/A";
    document.getElementById("val_empresa").textContent =
      postulacion.nombre_empresa || "N/A";
    document.getElementById("val_cargo").textContent =
      postulacion.cargo || "N/A";
    document.getElementById("val_ubicacion").textContent =
      postulacion.vacante_titulo || "N/A";

    // Resetear checklist
    document
      .querySelectorAll(".check-validacion")
      .forEach((check) => (check.checked = false));
    document.getElementById("observaciones_validacion").value = "";
    document.getElementById("resultado_validacion").style.display = "none";
    document.getElementById("btn_remitir_validacion").disabled = true;
  }

  // Eventos del checklist
  document.querySelectorAll(".check-validacion").forEach((check) => {
    check.addEventListener("change", function () {
      const todosMarcados = Array.from(
        document.querySelectorAll(".check-validacion")
      ).every((c) => c.checked);
      document.getElementById("btn_remitir_validacion").disabled =
        !todosMarcados;

      if (todosMarcados) {
        document.getElementById("resultado_validacion").style.display = "block";
      } else {
        document.getElementById("resultado_validacion").style.display = "none";
      }
    });
  });

  // Botón Remitir - CAMBIAR ESTADO DE 1 A 3
  document.getElementById("btn_remitir_validacion")?.addEventListener("click", async function () {
      if (!postulacionActual) return;

      const observaciones = document
        .getElementById("observaciones_validacion")
        .value.trim();

      console.log(
        "📤 Remitiendo postulación:",
        postulacionActual.codigo_postulacion
      );
      console.log("📝 Observaciones:", observaciones);

      try {
        await actualizarEstadoPostulacion(
          postulacionActual.codigo_postulacion,
          3, // Estado REMITIDA
          observaciones
        );
        cerrarModal(modalValidacion);
        mostrarNotificacion(
          "Postulación remitida correctamente a la empresa",
          "success"
        );
        await cargarPostulaciones();
      } catch (error) {
        mostrarNotificacion(`Error: ${error.message}`, "error");
      }
    });

  // Botón Rechazar (abre modal de rechazo)
  document
    .getElementById("btn_rechazar_validacion")
    ?.addEventListener("click", function () {
      if (modalRechazo) {
        modalRechazo.classList.add("show");
        document.getElementById("motivo_rechazo").value = "";
      }
    });

  // --- Modal Rechazo ---
  document
    .getElementById("btn_confirmar_rechazo")
    ?.addEventListener("click", async function () {
      const motivo = document.getElementById("motivo_rechazo").value.trim();

      if (!motivo) {
        mostrarNotificacion("Debe indicar el motivo del rechazo", "error");
        return;
      }

      if (!postulacionActual) return;

      console.log(
        "❌ Rechazando postulación:",
        postulacionActual.codigo_postulacion
      );
      console.log("📝 Motivo:", motivo);

      try {
        await actualizarEstadoPostulacion(
          postulacionActual.codigo_postulacion,
          6, // Estado RECHAZADA
          motivo
        );
        cerrarModal(modalRechazo);
        cerrarModal(modalValidacion);
        mostrarNotificacion("Postulación rechazada correctamente", "success");
        await cargarPostulaciones();
      } catch (error) {
        mostrarNotificacion(`Error: ${error.message}`, "error");
      }
    });

  document
    .getElementById("btn_cancelar_rechazo")
    ?.addEventListener("click", function () {
      cerrarModal(modalRechazo);
    });

  // --- Actualizar Estado ---
  async function actualizarEstadoPostulacion(
    codigoPostulacion,
    nuevoEstado,
    observaciones = ""
  ) {
    console.log(
      `🔄 Actualizando estado de postulación ${codigoPostulacion} a estado ${nuevoEstado}`
    );
    const resultado = await llamarAjaxPHP(
      "actualizar_estado_postulacion.php",
      "POST",
      {
        codigo_postulacion: codigoPostulacion,
        codigo_estado_postulacion: nuevoEstado,
        observaciones: observaciones,
      }
    );

    if (!resultado || resultado.resultado !== 1) {
      throw new Error(resultado.mensaje || "Error al actualizar estado");
    }

    console.log("✅ Estado actualizado correctamente");
    return resultado;
  }

  // --- Cerrar Modales ---
  function cerrarModal(modal) {
    if (modal) {
      modal.classList.remove("show");
    }
  }

  // Eventos de cierre
  document
    .getElementById("cerrarModalHV")
    ?.addEventListener("click", () => cerrarModal(modalVerHV));
  document
    .getElementById("btn_cerrar_hv")
    ?.addEventListener("click", () => cerrarModal(modalVerHV));
  document
    .getElementById("cerrarModalVacante")
    ?.addEventListener("click", () => cerrarModal(modalVerVacante));
  document
    .getElementById("btn_cerrar_vacante")
    ?.addEventListener("click", () => cerrarModal(modalVerVacante));
  document
    .getElementById("cerrarModalValidacion")
    ?.addEventListener("click", () => cerrarModal(modalValidacion));
  document
    .getElementById("cerrarModalRechazo")
    ?.addEventListener("click", () => cerrarModal(modalRechazo));

  // Cerrar al hacer clic fuera
  [modalVerHV, modalVerVacante, modalValidacion, modalRechazo].forEach(
    (modal) => {
      if (modal) {
        modal.addEventListener("click", function (e) {
          if (e.target === modal) {
            cerrarModal(modal);
          }
        });
      }
    }
  );

  // --- Filtros ---
  function filtrarPostulaciones() {
    const estadoFiltro = filtroEstado ? filtroEstado.value : "";
    const textoBusqueda = inputBuscar
      ? inputBuscar.value.toLowerCase().trim()
      : "";
    console.log(
      "🔍 Filtrando - Estado:",
      estadoFiltro,
      "Texto:",
      textoBusqueda
    );

    const postulacionesFiltradas = postulacionesData.filter((p) => {
      // Filtro por estado
      let coincideEstado = true;
      if (estadoFiltro !== "") {
        coincideEstado = p.codigo_estado_postulacion == parseInt(estadoFiltro);
      }

      // Filtro por texto
      const coincideTexto =
        !textoBusqueda ||
        (p.nombres && p.nombres.toLowerCase().includes(textoBusqueda)) ||
        (p.apellidos && p.apellidos.toLowerCase().includes(textoBusqueda)) ||
        (p.email && p.email.toLowerCase().includes(textoBusqueda)) ||
        (p.documento_identidad &&
          p.documento_identidad.toLowerCase().includes(textoBusqueda));

      return coincideEstado && coincideTexto;
    });

    console.log("✅ Postulaciones filtradas:", postulacionesFiltradas.length);
    renderizarTabla(postulacionesFiltradas);
  }

  if (filtroEstado) {
    filtroEstado.addEventListener("change", filtrarPostulaciones);
  }

  if (inputBuscar) {
    inputBuscar.addEventListener("input", filtrarPostulaciones);
  }

  function actualizarContador() {
    if (!contadorPendientes) return;
    // Cuenta postulaciones en estado 1 (APLICADAS)
    const pendientes = postulacionesData.filter(
      (p) => p.codigo_estado_postulacion == 1
    ).length;
    contadorPendientes.textContent = pendientes;
    console.log("📊 Contador actualizado:", pendientes, "pendientes");
  }

  // --- Inicialización ---
  console.log("🚀 Iniciando aplicación de remisión de HV...");
  cargarPostulaciones();

  // Añadir estilos de animación
  const style = document.createElement("style");
  style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        .perfil-section { margin-bottom: 25px; }
        .perfil-section h3 {
            color: #003366;
            font-size: 1.2rem;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #FFCC00;
        }
        .perfil-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .perfil-item { display: flex; flex-direction: column; gap: 4px; }
        .perfil-label {
            font-weight: 600;
            color: #495057;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .perfil-value { color: #212529; font-size: 0.95rem; }
    `;
  document.head.appendChild(style);
});
