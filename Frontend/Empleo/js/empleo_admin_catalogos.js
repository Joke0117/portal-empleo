document.addEventListener('DOMContentLoaded', function() {
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empleo/ajax/';
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;

    if (!usuarioSistemaGlobal) {
        console.error("Error: Falta información del usuario Prestador.");
        mostrarError('No se pudo inicializar la página. Falta información del usuario.');
        return;
    }

    const selectCatalogoGestion = document.getElementById('select_catalogo_gestion');
    const btnNuevoItem = document.getElementById('btn_nuevo_item');
    const divFormCatalogoItem = document.getElementById('divFormCatalogoItem');
    const formCatalogoItem = document.getElementById('formCatalogoItem');
    const tituloFormItemH3 = document.getElementById('titulo_form_item');
    const inputItemId = document.getElementById('item_id');
    const inputCatalogoKey = document.getElementById('catalogo_key');
    const inputItemNombre = document.getElementById('item_nombre');
    const inputItemDescripcion = document.getElementById('item_descripcion');
    const selectItemCodigoPais = document.getElementById('item_codigo_pais');
    const selectItemCodigoDepto = document.getElementById('item_codigo_departamento');
    const campoNombreP = document.getElementById('campo_nombre');
    const campoDescripcionP = document.getElementById('campo_descripcion');
    const campoCodigoPaisP = document.getElementById('campo_codigo_pais');
    const campoCodigoDeptoP = document.getElementById('campo_codigo_departamento');
    const btnGuardarItem = document.getElementById('btn_guardar_item');
    const btnCancelarItem = document.getElementById('btn_cancelar_item');

    const contenedorTabla = document.getElementById('contenedor_tabla_catalogo');
    const tablaItems = document.getElementById('tablaCatalogoItems');
    const tablaItemsBody = tablaItems.querySelector('tbody');
    const mensajeInicialP = document.getElementById('mensaje_inicial_catalogo');
    const mensajeCargandoP = document.getElementById('mensaje_cargando_catalogo');
    const headerTextoTh = document.getElementById('header_texto');
    const headerPadre1Th = document.getElementById('header_padre_1');
    const headerPadre2Th = document.getElementById('header_padre_2');


    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = {
            method: method,
            headers: { 'Accept': 'application/json' },
        };

        if (data) {
             if (method === 'POST' || method === 'PUT' || method === 'PATCH') {
                 options.headers['Content-Type'] = 'application/json';
                 options.body = JSON.stringify(data);
            } else { // GET or DELETE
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

     function resetearFormularioItem() {
        formCatalogoItem.reset();
        inputItemId.value = '';
        inputCatalogoKey.value = selectCatalogoGestion.value; // Mantener el catálogo actual
        // Ocultar campos dependientes por defecto
        campoDescripcionP.style.display = 'none';
        campoCodigoPaisP.style.display = 'none';
        campoCodigoDeptoP.style.display = 'none';
        campoNombreP.style.display = 'block'; // Mostrar nombre por defecto
        // Asegurar que los selects dependientes estén limpios
        llenarSelect(selectItemCodigoPais, [], null, true);
        llenarSelect(selectItemCodigoDepto, [], null, true);
    }

    function configurarFormularioParaCatalogo(catalogoKey) {
         resetearFormularioItem();
         inputCatalogoKey.value = catalogoKey;

         // Configurar campos visibles y requeridos según el catálogo
         if (catalogoKey === 'aspiracion_salarial') {
             campoNombreP.style.display = 'none'; // Ocultar campo 'nombre'
             campoDescripcionP.style.display = 'block'; // Mostrar campo 'descripcion'
             campoDescripcionP.querySelector('label').classList.add('req');
             campoNombreP.querySelector('label').classList.remove('req');
             inputItemDescripcion.required = true;
             inputItemNombre.required = false;
         } else {
             campoNombreP.style.display = 'block';
             campoDescripcionP.style.display = 'none';
             campoNombreP.querySelector('label').classList.add('req');
             campoDescripcionP.querySelector('label').classList.remove('req');
             inputItemNombre.required = true;
             inputItemDescripcion.required = false;
         }

         if (catalogoKey === 'departamentos') {
             campoCodigoPaisP.style.display = 'block';
             selectItemCodigoPais.required = true;
             cargarCatalogoParaSelect('paises', 'item_codigo_pais'); // Cargar Paises
         } else {
              campoCodigoPaisP.style.display = 'none';
              selectItemCodigoPais.required = false;
         }

         if (catalogoKey === 'municipios') {
             campoCodigoPaisP.style.display = 'block'; // Necesitamos país para cargar deptos
             campoCodigoDeptoP.style.display = 'block';
             selectItemCodigoPais.required = true;
             selectItemCodigoDepto.required = true;
             cargarCatalogoParaSelect('paises', 'item_codigo_pais'); // Cargar Paises
         } else {
              // Si no es municipio, ocultamos depto (país ya se maneja arriba)
              if (catalogoKey !== 'departamentos') {
                 campoCodigoPaisP.style.display = 'none';
                 selectItemCodigoPais.required = false;
              }
              campoCodigoDeptoP.style.display = 'none';
              selectItemCodigoDepto.required = false;
         }
    }

    async function cargarCatalogoParaSelect(catalogoKey, selectId, filtro = {}) {
        try {
            const result = await llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: catalogoKey, ...filtro });
            if (result && result.resultado === 1) {
                 const valueField = catalogoKey === 'paises' ? 'codigo_pais' : (catalogoKey === 'departamentos' ? 'codigo_departamento' : 'codigo');
                llenarSelect(selectId, result.data, null, true, 'nombre', valueField);
            }
        } catch (error) { console.error(`Error cargando ${catalogoKey} para select ${selectId}:`, error); }
    }


    async function cargarItemsCatalogo(catalogoKey) {
        mensajeInicialP.style.display = 'none';
        tablaItems.style.display = 'none';
        mensajeCargandoP.style.display = 'block';
        tablaItemsBody.innerHTML = '';
        btnNuevoItem.style.display = 'inline-block';
        ocultarFormulario(divFormCatalogoItem);

        configurarHeadersTabla(catalogoKey);

        try {
            const resultado = await llamarAjaxPHP('cargar_catalogo_items.php', 'GET', { catalogo: catalogoKey });
            if (resultado && resultado.resultado === 1 && resultado.data) {
                 renderizarTablaItems(resultado.data, catalogoKey);
                 if (resultado.data.length > 0) {
                     tablaItems.style.display = 'table';
                 } else {
                     tablaItemsBody.innerHTML = '<tr><td colspan="5">Este catálogo está vacío.</td></tr>';
                     tablaItems.style.display = 'table';
                 }
            } else {
                 mostrarError(resultado.message || `Error al cargar ítems de ${catalogoKey}.`);
                 tablaItemsBody.innerHTML = '<tr><td colspan="5">Error al cargar ítems.</td></tr>';
                 tablaItems.style.display = 'table';
            }
        } catch (error) {
            console.error(`Error cargando items de ${catalogoKey}:`, error);
            mostrarError(`Error al cargar ítems: ${error.message}`);
             tablaItemsBody.innerHTML = '<tr><td colspan="5">Error de conexión al cargar ítems.</td></tr>';
             tablaItems.style.display = 'table';
        } finally {
            mensajeCargandoP.style.display = 'none';
        }
    }

    function configurarHeadersTabla(catalogoKey) {
         // Reset headers
         headerTextoTh.textContent = 'Nombre / Descripción';
         headerPadre1Th.style.display = 'none'; headerPadre1Th.textContent = '';
         headerPadre2Th.style.display = 'none'; headerPadre2Th.textContent = '';

         if (catalogoKey === 'aspiracion_salarial') {
             headerTextoTh.textContent = 'Descripción';
         } else if (catalogoKey === 'departamentos') {
             headerPadre1Th.style.display = 'table-cell';
             headerPadre1Th.textContent = 'País';
         } else if (catalogoKey === 'municipios') {
             headerPadre1Th.style.display = 'table-cell';
             headerPadre1Th.textContent = 'País';
             headerPadre2Th.style.display = 'table-cell';
             headerPadre2Th.textContent = 'Departamento';
         }
    }

    function renderizarTablaItems(items, catalogoKey) {
        tablaItemsBody.innerHTML = '';
        items.forEach(item => {
            const row = tablaItemsBody.insertRow();
            let padre1HTML = '';
            let padre2HTML = '';

            // Adaptar para mostrar información de padres si aplica
            if (catalogoKey === 'departamentos' && item.pais_nombre) {
                 padre1HTML = `<td data-label="País">${item.pais_nombre}</td>`;
            } else {
                 padre1HTML = `<td data-label="${headerPadre1Th.textContent}" style="display: ${headerPadre1Th.style.display};"></td>`;
            }
            if (catalogoKey === 'municipios') {
                padre1HTML = `<td data-label="País">${item.pais_nombre || ''}</td>`;
                padre2HTML = `<td data-label="Departamento">${item.departamento_nombre || ''}</td>`;
            } else {
                 padre2HTML = `<td data-label="${headerPadre2Th.textContent}" style="display: ${headerPadre2Th.style.display};"></td>`;
            }


            row.innerHTML = `
                <td data-label="Código">${item.codigo || ''}</td>
                <td data-label="${headerTextoTh.textContent}">${item.nombre || ''}</td>
                ${padre1HTML}
                ${padre2HTML}
                <td data-label="Opciones">
                    <button class="btn-editar-item" data-item='${JSON.stringify(item)}'>✏️</button>
                    <button class="btn-eliminar-item" data-id="${item.codigo}">❌</button>
                </td>
            `;
        });
    }

    function llenarFormularioItem(itemData, catalogoKey) {
         configurarFormularioParaCatalogo(catalogoKey);
         inputItemId.value = itemData.codigo || ''; // El ID real del ítem

         if (catalogoKey === 'aspiracion_salarial') {
             inputItemDescripcion.value = itemData.nombre || ''; // 'nombre' aquí es la descripción en realidad
         } else {
             inputItemNombre.value = itemData.nombre || '';
         }

         // Llenar campos dependientes si existen
         if (catalogoKey === 'departamentos' && itemData.codigo_pais) {
            selectItemCodigoPais.value = itemData.codigo_pais;
         }
         if (catalogoKey === 'municipios') {
            selectItemCodigoPais.value = itemData.codigo_pais || '';
            // Disparar carga de deptos y luego seleccionar el correcto
            selectItemCodigoPais.dispatchEvent(new Event('change'));
            // Esperar un poco para que carguen los deptos y luego seleccionar
            setTimeout(() => {
                 selectItemCodigoDepto.value = itemData.codigo_departamento || '';
            }, 300); // Ajustar delay si es necesario
         }


         tituloFormItemH3.textContent = 'Editar Ítem';
         mostrarFormulario(divFormCatalogoItem);
         btnNuevoItem.style.display = 'none'; // Ocultar botón "Nuevo"
    }


    selectCatalogoGestion.addEventListener('change', function() {
        const catalogoSeleccionado = this.value;
        if (catalogoSeleccionado) {
            cargarItemsCatalogo(catalogoSeleccionado);
        } else {
            mensajeInicialP.style.display = 'block';
            tablaItems.style.display = 'none';
            mensajeCargandoP.style.display = 'none';
            btnNuevoItem.style.display = 'none';
            ocultarFormulario(divFormCatalogoItem);
            tablaItemsBody.innerHTML = '';
        }
    });

    btnNuevoItem.addEventListener('click', function() {
        const catalogoSeleccionado = selectCatalogoGestion.value;
        if (catalogoSeleccionado) {
            configurarFormularioParaCatalogo(catalogoSeleccionado);
            tituloFormItemH3.textContent = 'Crear Nuevo Ítem';
            mostrarFormulario(divFormCatalogoItem);
            btnNuevoItem.style.display = 'none'; // Ocultar mientras el form está abierto
        }
    });

    btnCancelarItem.addEventListener('click', function() {
        ocultarFormulario(divFormCatalogoItem);
        btnNuevoItem.style.display = 'inline-block'; // Mostrar de nuevo
    });

    formCatalogoItem.addEventListener('submit', async function(e) {
        e.preventDefault();
        btnGuardarItem.disabled = true;
        btnCancelarItem.disabled = true;

        const itemId = inputItemId.value;
        const catalogoKey = inputCatalogoKey.value;
        const formData = new FormData(formCatalogoItem);
        const data = Object.fromEntries(formData.entries());

        // Asegurar que solo se envíe 'nombre' o 'descripcion' según el catálogo
        if (catalogoKey === 'aspiracion_salarial') {
            data.nombre = data.descripcion; // Mapear descripción a nombre si API espera 'nombre'
            delete data.descripcion;
        } else {
            delete data.descripcion;
        }
        // Incluir usuario sistema (requerido por store/update)
        data.usuario_sistema = usuarioSistemaGlobal;

        try {
            let resultado;
            let scriptPHP;
            let method;

            if (itemId) { // Actualizar
                scriptPHP = `actualizar_catalogo_item.php?catalogo=${catalogoKey}&id=${itemId}&usuario_sistema=${usuarioSistemaGlobal}`;
                method = 'PUT';
                 // Eliminar IDs del body si van en URL
                delete data.item_id;
                delete data.catalogo_key;
                resultado = await llamarAjaxPHP(scriptPHP, method, data);
            } else { // Crear
                scriptPHP = `crear_catalogo_item.php?catalogo=${catalogoKey}`;
                method = 'POST';
                 // Eliminar IDs del body si van en URL
                delete data.item_id;
                // catalogo_key no se envía a la API
                delete data.catalogo_key;
                resultado = await llamarAjaxPHP(scriptPHP, method, data);
            }

            if (resultado && resultado.resultado === 1) {
                mostrarMensaje(resultado.message || `Ítem ${itemId ? 'actualizado' : 'creado'} con éxito.`);
                ocultarFormulario(divFormCatalogoItem);
                btnNuevoItem.style.display = 'inline-block';
                await cargarItemsCatalogo(catalogoKey); // Recargar tabla
            } else {
                 mostrarError(resultado.message || `Error al ${itemId ? 'actualizar' : 'crear'} el ítem.`);
            }

        } catch (error) {
            console.error(`Error guardando ítem de ${catalogoKey}:`, error);
            mostrarError(`Error al guardar: ${error.message}`);
        } finally {
            btnGuardarItem.disabled = false;
            btnCancelarItem.disabled = false;
        }

    });

     tablaItemsBody.addEventListener('click', async function(e) {
        const targetButton = e.target.closest('button');
        if (!targetButton) return;

        const catalogoKey = selectCatalogoGestion.value;
        const itemId = targetButton.dataset.id;

        if (targetButton.classList.contains('btn-editar-item')) {
             const dataString = targetButton.dataset.item;
             if (dataString) {
                 try {
                     const itemData = JSON.parse(dataString);
                     llenarFormularioItem(itemData, catalogoKey);
                 } catch (err) { mostrarError("Error al leer datos para editar."); }
             }
        } else if (targetButton.classList.contains('btn-eliminar-item')) {
            if (itemId && confirm(`¿Está seguro de que desea desactivar este ítem (ID: ${itemId}) del catálogo ${catalogoKey}?`)) {
                targetButton.disabled = true;
                try {
                    const scriptPHP = `eliminar_catalogo_item.php?catalogo=${catalogoKey}&id=${itemId}&usuario_sistema=${usuarioSistemaGlobal}`;
                    const resultado = await llamarAjaxPHP(scriptPHP, 'DELETE');
                    if (resultado && resultado.resultado === 1) {
                        mostrarMensaje(resultado.message || 'Ítem desactivado.');
                        await cargarItemsCatalogo(catalogoKey); // Recargar
                    } else {
                        mostrarError(resultado.message || 'No se pudo desactivar.');
                        targetButton.disabled = false;
                    }
                } catch (error) {
                     console.error(`Error eliminando ítem ${itemId} de ${catalogoKey}:`, error);
                     mostrarError(`Error al desactivar: ${error.message}`);
                     targetButton.disabled = false;
                }
            }
        }
    });

    // Listener para selects dependientes DENTRO DEL FORMULARIO
    formCatalogoItem.addEventListener('change', async function(event) {
         if (event.target.id === 'item_codigo_pais' && inputCatalogoKey.value === 'municipios') {
             await cargarCatalogoParaSelect('departamentos', 'item_codigo_departamento', { codigo_pais: event.target.value });
         }
    });


    function inicializar() {
        // No cargar ningún catálogo al inicio, esperar selección
    }

    inicializar();

});