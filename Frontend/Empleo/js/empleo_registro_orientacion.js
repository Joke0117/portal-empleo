document.addEventListener('DOMContentLoaded', function() {
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empleo/ajax/';
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;

    if (!usuarioSistemaGlobal) {
        console.error("Error: Falta información del usuario Prestador.");
        mostrarError('No se pudo inicializar la página. Falta información del usuario.');
        return;
    }

    const formRegistroOrientacion = document.getElementById('formRegistroOrientacion');
    const btnRegistrarOrientacion = document.getElementById('btn_registrar_orientacion');

    async function llamarAjaxPHP(scriptPHP, method = 'POST', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: { 'Accept': 'application/json' },
        };

        if (data && method === 'POST') {
             const formData = new FormData();
             for (const key in data) {
                 if (data[key] !== null && data[key] !== undefined) {
                     // Formatear fecha y hora para que coincida con Y-m-d H:i:s si es necesario
                     if (key === 'fecha' && data[key].includes('T')) {
                         formData.append(key, data[key].replace('T', ' ') + ':00'); // Añadir segundos
                     } else {
                         formData.append(key, data[key]);
                     }
                 } else {
                     formData.append(key, '');
                 }
             }
             options.body = formData;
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

    function mostrarMensaje(mensaje, tipo = 'success') {
        console.log(`Mensaje (${tipo}): ${mensaje}`);
        alert(mensaje);
    }
    function mostrarError(mensaje) { mostrarMensaje(mensaje, 'error'); }

    formRegistroOrientacion.addEventListener('submit', async function(e) {
        e.preventDefault();
        btnRegistrarOrientacion.disabled = true;

        const formData = new FormData(formRegistroOrientacion);
        const data = Object.fromEntries(formData.entries());

        data.usuario_sistema = usuarioSistemaGlobal;

        // Formatear fecha y hora local a YYYY-MM-DD HH:MM:SS
        if (data.fecha) {
             try {
                // Input datetime-local da 'YYYY-MM-DDTHH:MM'
                const localDate = new Date(data.fecha + ':00'); // Añadir segundos para parsear
                 if (!isNaN(localDate)) {
                     // Formato simple YYYY-MM-DD HH:MM:SS (ojo con zona horaria si API espera UTC)
                     const year = localDate.getFullYear();
                     const month = String(localDate.getMonth() + 1).padStart(2, '0');
                     const day = String(localDate.getDate()).padStart(2, '0');
                     const hours = String(localDate.getHours()).padStart(2, '0');
                     const minutes = String(localDate.getMinutes()).padStart(2, '0');
                     const seconds = String(localDate.getSeconds()).padStart(2, '0');
                     data.fecha = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
                 } else {
                      throw new Error('Fecha inválida');
                 }
             } catch(err) {
                 mostrarError('El formato de fecha y hora no es válido.');
                 btnRegistrarOrientacion.disabled = false;
                 return;
             }
        } else {
             mostrarError('La fecha y hora son obligatorias.');
             btnRegistrarOrientacion.disabled = false;
             return;
        }


        try {
            const resultado = await llamarAjaxPHP('registrar_orientacion.php', 'POST', data);

            if (resultado && resultado.resultado === 1) {
                mostrarMensaje(resultado.message || 'Orientación registrada con éxito.');
                formRegistroOrientacion.reset();
            } else {
                mostrarError(resultado.message || 'Error al registrar la orientación.');
            }
        } catch (error) {
            console.error("Error registrando orientación:", error);
            mostrarError(`Error en el registro: ${error.message}`);
        } finally {
            btnRegistrarOrientacion.disabled = false;
        }
    });

    function inicializar() {
       // Podrías pre-llenar la fecha actual si lo deseas
       try {
           const now = new Date();
           now.setMinutes(now.getMinutes() - now.getTimezoneOffset()); // Ajusta a la zona horaria local
           now.setSeconds(0); // Elimina segundos para el input
           const fechaInput = document.getElementById('fecha');
           if (fechaInput) {
                fechaInput.value = now.toISOString().slice(0,16); // Formato YYYY-MM-DDTHH:MM
           }
       } catch(e) { console.warn("No se pudo pre-llenar la fecha"); }

    }

    inicializar();

});