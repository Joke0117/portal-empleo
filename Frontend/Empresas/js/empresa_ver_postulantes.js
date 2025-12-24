document.addEventListener("DOMContentLoaded", function () {
  const codigoEmpresaGlobal = document.getElementById(
    "codigo_empresa_global"
  )?.value;
  const usuarioSistemaGlobal = document.getElementById(
    "usuario_sistema_global"
  )?.value;
  const codigoVacanteActual = document.getElementById(
    "codigo_vacante_actual"
  )?.value;
  const ajaxBaseUrl = "modulos/egresados/portal_empleo/Empresas/ajax/";

  if (!codigoEmpresaGlobal || !usuarioSistemaGlobal || !codigoVacanteActual) {
    console.error(
      "Error: Falta información esencial (Empresa, Usuario o Vacante)."
    );
    mostrarNotificacion(
      "No se pudo inicializar la página. Información incompleta.",
      "error"
    );
    return;
  }

  // --- Elementos UI ---
  const tablaPostulantesBody = document
    .getElementById("tablaPostulantes")
    .querySelector("tbody");
  const tituloVacanteHeaderSpan = document.getElementById(
    "titulo_vacante_header"
  );
  const inputBuscar = document.getElementById("buscar_postulante");
  const selectFiltroEstado = document.getElementById("filtro_estado");
  const contadorPostulantes = document.getElementById("contador_postulantes");

  // Modal
  const modal = document.getElementById("modalPerfil");
  const modalBody = document.getElementById("contenidoPerfil");
  const btnCerrarModal = document.getElementById("cerrarModal");
  const btnPreseleccionarModal = document.getElementById(
    "btn_preseleccionar_modal"
  );
  const btnRechazarModal = document.getElementById("btn_rechazar_modal");

  let postulantesData = []; // Almacenar todos los postulantes
  let postulanteActualModal = null; // Guardar el postulante que se está viendo en el modal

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

    try {
      const response = await fetch(url, options);
      const responseText = await response.text();
      let jsonData = null;
      try {
        jsonData = JSON.parse(responseText);
      } catch (e) {
        console.error(
          `Respuesta de ${scriptPHP} no es JSON válido:`,
          responseText.substring(0, 200)
        );
        throw new Error(`Respuesta inesperada del servidor (${scriptPHP}).`);
      }
      if (!response.ok) {
        let errorMsg = `Error ${response.status} (${scriptPHP})`;
        if (jsonData && jsonData.mensaje) {
          errorMsg += `: ${jsonData.mensaje}`;
        }
        if (jsonData && jsonData.message) {
          errorMsg += `: ${jsonData.message}`;
        }
        throw new Error(errorMsg);
      }
      return jsonData;
    } catch (error) {
      console.error(`Error en llamarAjaxPHP (${scriptPHP}):`, error);
      throw error;
    }
  }

  function mostrarNotificacion(mensaje, tipo = "success") {
    // Crear elemento de notificación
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
        `;
    document.body.appendChild(notif);
    setTimeout(() => {
      notif.style.animation = "slideOutRight 0.3s ease";
      setTimeout(() => notif.remove(), 300);
    }, 4000);
  }

  function obtenerNombreEstado(codigo) {
    const estados = {
      1: "Aplicada",
      2: "Preseleccionada",
      3: "Remitida",
      4: "Citada",
      5: "Contratada",
      6: "Descartada",
      7: "Retirada",
    };
    return estados[codigo] || "Desconocido";
  }

  function formatearFecha(fecha) {
    if (!fecha) return "N/A";
    const f = new Date(fecha);
    return f.toLocaleDateString("es-ES", {
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
    });
  }

  // --- Carga de Postulantes ---
  async function cargarPostulantes() {
    tablaPostulantesBody.innerHTML =
      '<tr><td colspan="5" style="text-align: center; padding: 40px;">Cargando postulantes...</td></tr>';

    try {
      const resultado = await llamarAjaxPHP(`cargar_postulantes.php`, "GET", {
        codigo_vacante: codigoVacanteActual,
        codigo_empresa: codigoEmpresaGlobal,
      });

      if (resultado && resultado.resultado === 1 && resultado.data) {
        postulantesData = resultado.data;
        renderizarTablaPostulantes(postulantesData);

        if (resultado.titulo_vacante && tituloVacanteHeaderSpan) {
          tituloVacanteHeaderSpan.textContent = `"${resultado.titulo_vacante}"`;
        }
      } else {
        tablaPostulantesBody.innerHTML =
          '<tr><td colspan="5" style="text-align: center; padding: 40px;">No se encontraron postulantes para esta vacante.</td></tr>';
        postulantesData = [];
      }
    } catch (error) {
      console.error("Error cargando postulantes:", error);
      tablaPostulantesBody.innerHTML =
        '<tr><td colspan="5" style="text-align: center; padding: 40px;">Error al cargar la lista de postulantes.</td></tr>';
      mostrarNotificacion(
        `Error al cargar postulantes: ${error.message}`,
        "error"
      );
    }

    actualizarContador();
  }

  function renderizarTablaPostulantes(postulantes) {
    tablaPostulantesBody.innerHTML = "";

    if (postulantes.length > 0) {
      postulantes.forEach((p) => {
        const row = tablaPostulantesBody.insertRow();
        const estadoCodigo = p.codigo_estado_postulacion || 1;
        const estadoNombre =
          p.estado_nombre || obtenerNombreEstado(estadoCodigo);

        row.innerHTML = `
                    <td data-label="Postulante">
                        <div class="postulante-info">
                            <span class="postulante-nombre" data-codigo="${
                              p.codigo_egresado
                            }" data-postulacion="${p.codigo_postulacion}">
                                ${p.nombres || ""} ${p.apellidos || ""}
                            </span>
                            <span class="postulante-doc">Doc: ${
                              p.documento_identidad || "N/A"
                            }</span>
                        </div>
                    </td>
                    <td data-label="Contacto">
                        <div class="postulante-contacto">
                            <span class="postulante-email">${
                              p.email || "N/A"
                            }</span>
                            <span class="postulante-tel">${
                              p.telefono_movil || "N/A"
                            }</span>
                        </div>
                    </td>
                    <td data-label="Fecha">${formatearFecha(
                      p.fecha_postulacion
                    )}</td>
                    <td data-label="Estado">
                        <span class="badge-estado estado-${estadoCodigo}">${estadoNombre}</span>
                    </td>
                    <td data-label="Acciones">
                        <div class="acciones-grupo">
                            <button class="button_blue btn-small btn-ver-perfil" data-codigo="${
                              p.codigo_egresado
                            }" data-postulacion="${
          p.codigo_postulacion
        }" title="Ver perfil completo">
                                👤 Ver
                            </button>
                            ${
                              estadoCodigo !== 2
                                ? `
                                <button class="button_green btn-small btn-preseleccionar" data-postulacion="${p.codigo_postulacion}" title="Marcar como preseleccionado">
                                    ✓ Preselec.
                                </button>
                            `
                                : ""
                            }
                            ${
                              estadoCodigo !== 6
                                ? `
                                <button class="button_red btn-small btn-rechazar" data-postulacion="${p.codigo_postulacion}" title="Rechazar postulante">
                                    ✕ Rechazar
                                </button>
                            `
                                : ""
                            }
                        </div>
                    </td>
                `;
      });

      // Añadir eventos a los botones
      agregarEventosBotones();
    } else {
      tablaPostulantesBody.innerHTML =
        '<tr><td colspan="5" style="text-align: center; padding: 40px;">No hay postulantes registrados para esta vacante.</td></tr>';
    }

    actualizarContador();
  }

  function agregarEventosBotones() {
    // Ver perfil
    document
      .querySelectorAll(".btn-ver-perfil, .postulante-nombre")
      .forEach((btn) => {
        btn.addEventListener("click", function () {
          const codigoEgresado = this.getAttribute("data-codigo");
          const codigoPostulacion = this.getAttribute("data-postulacion");
          abrirModalPerfil(codigoEgresado, codigoPostulacion);
        });
      });

    // Preseleccionar
    document.querySelectorAll(".btn-preseleccionar").forEach((btn) => {
      btn.addEventListener("click", async function () {
        const codigoPostulacion = this.getAttribute("data-postulacion");
        await actualizarEstadoPostulante(codigoPostulacion, 2);
      });
    });

    // Rechazar
    document.querySelectorAll(".btn-rechazar").forEach((btn) => {
      btn.addEventListener("click", async function () {
        const codigoPostulacion = this.getAttribute("data-postulacion");
        if (confirm("¿Está seguro que desea rechazar este postulante?")) {
          await actualizarEstadoPostulante(codigoPostulacion, 6);
        }
      });
    });
  }

  // --- Actualizar Estado de Postulante ---
  async function actualizarEstadoPostulante(codigoPostulacion, nuevoEstado) {
    try {
      const resultado = await llamarAjaxPHP(
        `actualizar_estado_postulante.php`,
        "POST",
        {
          codigo_postulacion: codigoPostulacion,
          codigo_estado_postulacion: nuevoEstado,
          codigo_empresa: codigoEmpresaGlobal,
          usuario_sistema: usuarioSistemaGlobal,
        }
      );

      if (resultado && resultado.resultado === 1) {
        const mensaje =
          nuevoEstado === 2
            ? "Postulante preseleccionado correctamente"
            : "Postulante rechazado correctamente";
        mostrarNotificacion(mensaje, "success");
        await cargarPostulantes();

        // Si el modal está abierto, cerrarlo
        if (modal.classList.contains("show")) {
          cerrarModal();
        }
      } else {
        mostrarNotificacion(
          resultado.mensaje || "Error al actualizar estado",
          "error"
        );
      }
    } catch (error) {
      console.error("Error actualizando estado:", error);
      mostrarNotificacion(`Error: ${error.message}`, "error");
    }
  }

  // --- Modal de Perfil ---
  async function abrirModalPerfil(codigoEgresado, codigoPostulacion) {
    modal.classList.add("show");
    modalBody.innerHTML = `
            <div style="text-align: center; padding: 40px;">
                <div class="spinner"></div>
                <p>Cargando perfil...</p>
            </div>
        `;

    // Guardar referencia al postulante actual
    postulanteActualModal = postulantesData.find(
      (p) => p.codigo_postulacion == codigoPostulacion
    );

    try {
      const resultado = await llamarAjaxPHP(
        `ver_perfil_postulante.php`,
        "GET",
        {
          codigo_egresado: codigoEgresado,
          codigo_empresa: codigoEmpresaGlobal,
        }
      );

      if (resultado && resultado.resultado === 1 && resultado.data) {
        renderizarPerfil(resultado.data);
      } else {
        modalBody.innerHTML =
          '<p style="text-align: center; padding: 40px;">No se pudo cargar el perfil del postulante.</p>';
      }
    } catch (error) {
      console.error("Error cargando perfil:", error);
      modalBody.innerHTML = `<p style="text-align: center; padding: 40px; color: #dc3545;">Error: ${error.message}</p>`;
    }
  }

  function renderizarPerfil(data) {
    const perfil = data.perfil || {};
    const experiencias = data.experiencias || [];
    const educacion = data.educacion || [];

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
                        <span class="perfil-label">Email</span>
                        <span class="perfil-value">${
                          perfil.email || "N/A"
                        }</span>
                    </div>
                    <div class="perfil-item">
                        <span class="perfil-label">Teléfono Móvil</span>
                        <span class="perfil-value">${
                          perfil.telefono_movil || "N/A"
                        }</span>
                    </div>
                    <div class="perfil-item">
                        <span class="perfil-label">Teléfono Fijo</span>
                        <span class="perfil-value">${
                          perfil.telefono_fijo || "N/A"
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
      html += `
                <div class="perfil-section">
                    <h3>Experiencia Laboral</h3>
            `;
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
      html += `</div>`;
    }

    if (educacion.length > 0) {
      html += `
                <div class="perfil-section">
                    <h3>Educación</h3>
            `;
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
      html += `</div>`;
    }

    modalBody.innerHTML = html;
  }

  function cerrarModal() {
    modal.classList.remove("show");
    postulanteActualModal = null;
  }

  // Eventos del modal
  btnCerrarModal.addEventListener("click", cerrarModal);

  modal.addEventListener("click", function (e) {
    if (e.target === modal) {
      cerrarModal();
    }
  });

  btnPreseleccionarModal.addEventListener("click", async function () {
    if (postulanteActualModal) {
      await actualizarEstadoPostulante(
        postulanteActualModal.codigo_postulacion,
        2
      );
    }
  });

  btnRechazarModal.addEventListener("click", async function () {
    if (
      postulanteActualModal &&
      confirm("¿Está seguro que desea rechazar este postulante?")
    ) {
      await actualizarEstadoPostulante(
        postulanteActualModal.codigo_postulacion,
        6
      );
    }
  });

  // --- Filtros y Búsqueda ---
  function filtrarPostulantes() {
    const textoBusqueda = inputBuscar.value.toLowerCase().trim();
    const estadoFiltro = selectFiltroEstado.value;

    const postulantesFiltrados = postulantesData.filter((p) => {
      // Filtro de búsqueda por texto
      const coincideTexto =
        !textoBusqueda ||
        (p.nombres && p.nombres.toLowerCase().includes(textoBusqueda)) ||
        (p.apellidos && p.apellidos.toLowerCase().includes(textoBusqueda)) ||
        (p.email && p.email.toLowerCase().includes(textoBusqueda)) ||
        (p.documento_identidad &&
          p.documento_identidad.toLowerCase().includes(textoBusqueda));

      // Filtro por estado
      const coincideEstado =
        !estadoFiltro || p.codigo_estado_postulacion == estadoFiltro;

      return coincideTexto && coincideEstado;
    });

    renderizarTablaPostulantes(postulantesFiltrados);
  }

  function actualizarContador() {
    const filas = tablaPostulantesBody.querySelectorAll("tr");
    const cantidad =
      filas.length > 0 && !filas[0].querySelector("td[colspan]")
        ? filas.length
        : 0;
    contadorPostulantes.textContent = `${cantidad} postulante${
      cantidad !== 1 ? "s" : ""
    }`;
  }

  inputBuscar.addEventListener("input", filtrarPostulantes);
  selectFiltroEstado.addEventListener("change", filtrarPostulantes);

  // --- Inicialización ---
  cargarPostulantes();

  // Añadir estilos de animación al documento
  const style = document.createElement("style");
  style.textContent = `
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
  document.head.appendChild(style);
});
