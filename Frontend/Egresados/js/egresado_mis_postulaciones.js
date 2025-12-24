document.addEventListener("DOMContentLoaded", function () {
  const codigoEgresadoGlobal = document.getElementById(
    "codigo_egresado_global"
  )?.value;
  const usuarioSistemaGlobal = document.getElementById(
    "usuario_sistema_global"
  )?.value;
  const ajaxBaseUrl = "modulos/egresados/portal_empleo/Egresados/ajax/";

  if (!codigoEgresadoGlobal || !usuarioSistemaGlobal) {
    console.error(
      "Error: No se encontraron los códigos globales de egresado o usuario."
    );
    mostrarError(
      "No se pudo inicializar la página. Falta información del usuario."
    );
    return;
  }

  const tablaPostulacionesBody = document
    .getElementById("tablaMisPostulaciones")
    .querySelector("tbody");
  const tablaPostulaciones = document.getElementById("tablaMisPostulaciones");
  const mensajeCargandoP = document.getElementById(
    "mensaje_cargando_postulaciones"
  );

  async function llamarAjaxPHP(scriptPHP, method = "GET", data = null) {
    let url = ajaxBaseUrl + scriptPHP;
    const options = {
      method: method,
      headers: { Accept: "application/json" },
    };

    if (data) {
      if (method === "DELETE" || method === "GET") {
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
      } else {
        options.headers["Content-Type"] = "application/json";
        options.body = JSON.stringify(data);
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
      throw error instanceof Error && error.message.startsWith("Error ")
        ? error
        : new Error("Error de conexión o procesamiento.");
    }
  }

  function mostrarMensaje(mensaje, tipo = "success") {
    console.log(`Mensaje (${tipo}): ${mensaje}`);
    alert(mensaje);
  }
  function mostrarError(mensaje) {
    mostrarMensaje(mensaje, "error");
  }

  async function cargarMisPostulaciones() {
    mensajeCargandoP.style.display = "block";
    tablaPostulaciones.style.display = "none";
    tablaPostulacionesBody.innerHTML = "";

    try {
      const resultado = await llamarAjaxPHP(
        "cargar_mis_postulaciones.php",
        "GET",
        {
          codigo_egresado: codigoEgresadoGlobal,
        }
      );

      if (resultado && resultado.resultado === 1 && resultado.data) {
        renderizarTablaPostulaciones(resultado.data);
        if (resultado.data.length > 0) {
          tablaPostulaciones.style.display = "table";
        } else {
          mensajeCargandoP.textContent =
            "No tienes postulaciones activas en este momento.";
        }
      } else {
        mostrarError(
          resultado.message || "No se pudieron cargar las postulaciones."
        );
        mensajeCargandoP.textContent = "Error al cargar postulaciones.";
      }
    } catch (error) {
      console.error("Error cargando mis postulaciones:", error);
      mostrarError(`Error al cargar postulaciones: ${error.message}`);
      mensajeCargandoP.textContent =
        "Error de conexión al cargar postulaciones.";
    } finally {
      if (tablaPostulaciones.style.display === "table") {
        mensajeCargandoP.style.display = "none";
      }
    }
  }

  function renderizarTablaPostulaciones(postulaciones) {
    tablaPostulacionesBody.innerHTML = "";
    if (postulaciones.length > 0) {
      postulaciones.forEach((p) => {
        const row = tablaPostulacionesBody.insertRow();

        // Definimos qué botón mostrar según el código de estado
        // 7 = Retirada, 6 = Descartada. Cualquier otro = Activa.
        let botonAccion = "";
        if (
          p.codigo_estado_postulacion == 7 ||
          p.codigo_estado_postulacion == 6
        ) {
          botonAccion = `<button class="button_blue btn-reactivar" data-id="${p.codigo_postulacion}">Repostular</button>`;
        } else {
          botonAccion = `<button class="button_red btn-retirar" data-id="${p.codigo_postulacion}">Retirar</button>`;
        }

        row.innerHTML = `
                <td data-label="Vacante">${p.vacante_titulo || "N/A"}</td>
                <td data-label="Empresa">${p.empresa_nombre || "N/A"}</td>
                <td data-label="Fecha Post.">${
                  p.fecha_postulacion
                    ? p.fecha_postulacion.substring(0, 10)
                    : "N/A"
                }</td>
                <td data-label="Estado"><strong>${
                  p.estado_nombre || "N/A"
                }</strong></td>
                <td data-label="Acciones">
                    ${botonAccion}
                </td>
            `;
      });
    }
  }

  tablaPostulacionesBody.addEventListener("click", async function (e) {
    // 1. DETECTAR BOTÓN RETIRAR
    const btnRetirar = e.target.closest(".btn-retirar");
    if (btnRetirar) {
      e.preventDefault();
      const idPostulacion = btnRetirar.dataset.id;
      if (confirm("¿Estás seguro de que deseas retirar tu postulación?")) {
        await ejecutarAccionPostulacion(
          btnRetirar,
          "retirar_postulacion.php",
          idPostulacion,
          "DELETE"
        );
      }
      return; // Salir para no ejecutar lo de abajo
    }

    // 2. DETECTAR BOTÓN REACTIVAR (Volver a postularse)
    const btnReactivar = e.target.closest(".btn-reactivar");
    // ^ Asegúrate de que el botón en el HTML tenga la clase 'btn-reactivar' y NO la de registrar
    if (btnReactivar) {
      e.preventDefault();
      const idPostulacion = btnReactivar.dataset.id;
      if (confirm("¿Deseas volver a postularte a esta vacante?")) {
        // AQUÍ LLAMAMOS A reactivar_postulacion.php
        await ejecutarAccionPostulacion(
          btnReactivar,
          "reactivar_postulacion.php",
          idPostulacion,
          "POST"
        );
      }
      return;
    }
  });

  // Función auxiliar para no repetir código
  async function ejecutarAccionPostulacion(boton, archivoPHP, id, metodo) {
    boton.disabled = true;
    const textoOriginal = boton.textContent;
    boton.textContent = "Procesando...";

    try {
      const respuesta = await llamarAjaxPHP(archivoPHP, metodo, {
        codigo_postulacion: id,
        codigo_egresado: codigoEgresadoGlobal,
        usuario_sistema: usuarioSistemaGlobal,
      });

      if (respuesta && respuesta.resultado === 1) {
        mostrarMensaje(respuesta.mensaje || "Operación exitosa");
        await cargarMisPostulaciones(); // Recarga la tabla
      } else {
        alert(respuesta.mensaje || "Error en la operación");
        boton.disabled = false;
        boton.textContent = textoOriginal;
      }
    } catch (error) {
      console.error("Error:", error);
      boton.disabled = false;
      boton.textContent = textoOriginal;
    }
  }

  function inicializar() {
    cargarMisPostulaciones();
  }

  inicializar();
});
