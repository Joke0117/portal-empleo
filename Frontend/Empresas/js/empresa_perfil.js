document.addEventListener('DOMContentLoaded', function () {
    // -------------------------------------------------------------------
    // 1. CONSTANTES Y REFERENCIAS GLOBALES
    // -------------------------------------------------------------------
    const codigoEmpresaGlobal = document.getElementById('codigo_empresa_global')?.value;
    const usuarioSistemaGlobal = document.getElementById('usuario_sistema_global')?.value;
    const ajaxBaseUrl = 'modulos/egresados/portal_empleo/Empresas/ajax/';

    if (!codigoEmpresaGlobal || !usuarioSistemaGlobal) {
        console.error("Error Crítico: Faltan variables de sesión (empresa o usuario).");
        mostrarError('No se pudo inicializar el módulo. Faltan datos de sesión.');
        return;
    }

    // Formularios y Botones - PERFIL
    const formPerfil = document.getElementById('formPerfilEmpresa');
    const btnGuardarPerfil = document.getElementById('btn_guardar_perfil');

    // Formularios y Botones - SEDES
    const formSede = document.getElementById('formSede');
    const divFormSede = document.getElementById('divFormSede');
    const btnNuevaSede = document.getElementById('btn_nueva_sede');
    const btnGuardarSede = document.getElementById('btn_guardar_sede');
    const btnCancelarSede = document.getElementById('btn_cancelar_sede');
    const tbodySedes = document.getElementById('tablaSedes').querySelector('tbody');

    // Formularios y Botones - FUNCIONARIOS
    const formFuncionario = document.getElementById('formFuncionario');
    const divFormFuncionario = document.getElementById('divFormFuncionario');
    const btnNuevoFuncionario = document.getElementById('btn_nuevo_funcionario');
    const btnGuardarFuncionario = document.getElementById('btn_guardar_funcionario');
    const btnCancelarFuncionario = document.getElementById('btn_cancelar_funcionario');
    const tbodyFuncionarios = document.getElementById('tablaFuncionarios').querySelector('tbody');

    // -------------------------------------------------------------------
    // 2. UTILIDADES Y AJAX (PUENTE PHP)
    // -------------------------------------------------------------------
    async function llamarAjaxPHP(scriptPHP, method = 'GET', data = null) {
        let url = ajaxBaseUrl + scriptPHP;
        const options = { method: method, headers: { 'Accept': 'application/json' } };

        if (data) {
            if (method === 'POST') {
                const formData = new FormData();
                for (const key in data) if (data[key] !== null && data[key] !== undefined) formData.append(key, data[key]);
                options.body = formData;
            } else if (method === 'PUT') {
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(data);
            } else {
                const params = new URLSearchParams();
                for (const key in data) if (data[key] !== null && data[key] !== undefined) params.append(key, data[key]);
                if (params.toString()) url += `?${params.toString()}`;
            }
        }

        try {
            const response = await fetch(url, options);
            const text = await response.text();
            let json = null;
            try { json = JSON.parse(text); } 
            catch (e) { 
                console.error("Respuesta no es JSON:", text); 
                throw new Error("Error de formato en respuesta del servidor."); 
            }
            
            if (!response.ok) throw new Error(json.message || `Error HTTP ${response.status}`);
            return json; // Retorna el objeto JSON directamente
        } catch (error) {
            console.error(`Fallo en ${scriptPHP}:`, error);
            throw error;
        }
    }

    function mostrarFormulario(div) { div.style.display = 'block'; }
    function ocultarFormulario(div) { div.style.display = 'none'; }
    
    function resetearFormulario(form) { 
        form.reset(); 
        // Limpiar hiddens excepto los globales
        form.querySelectorAll('input[type="hidden"]').forEach(input => {
            if (input.id !== 'codigo_empresa_global' && input.id !== 'usuario_sistema_global') {
                input.value = '';
            }
        });
    }

    function mostrarMensaje(msg) { alert(msg); }
    function mostrarError(msg) { alert("Error: " + msg); }

    /**
     * Llena un select con datos.
     */
    function llenarSelect(selectId, data, valorSeleccionado = null) {
        const select = typeof selectId === 'string' ? document.getElementById(selectId) : selectId;
        if (!select) return;

        // Guardar la primera opción (usualmente "Seleccione...")
        const primeraOpcion = select.options[0] ? select.options[0].outerHTML : '<option value="">Seleccione...</option>';
        select.innerHTML = primeraOpcion;

        if (data && data.length > 0) {
            data.forEach(item => {
                const option = document.createElement('option');
                option.value = item.codigo;
                option.textContent = item.nombre || item.descripcion || item.titulo || 'Sin Nombre';
                
                // Comparación flexible (string vs int)
                if (valorSeleccionado != null && String(item.codigo) === String(valorSeleccionado)) {
                    option.selected = true;
                }
                select.appendChild(option);
            });
        }
    }

    // -------------------------------------------------------------------
    // 3. GESTIÓN DE CATÁLOGOS (PAÍS -> DEPTO -> MUNICIPIO)
    // -------------------------------------------------------------------
    
    async function cargarCatalogo(nombre, filtros = {}) {
        try {
            const res = await llamarAjaxPHP('cargar_catalogo.php', 'GET', { catalogo: nombre, ...filtros });
            return (res && res.resultado === 1) ? res.data : [];
        } catch (e) { return []; }
    }

    /**
     * Función Maestra para llenar la cascada de ubicación.
     * Sirve tanto para el Perfil como para el Modal de Sedes.
     */
    async function cargarCascadaUbicacion(
        idSelectPais, idSelectDepto, idSelectMuni, 
        valPais, valDepto, valMuni
    ) {
        // 1. Seleccionar País
        const elPais = document.getElementById(idSelectPais);
        if(elPais) elPais.value = valPais || '169'; // Default Colombia
        
        const paisActual = elPais ? elPais.value : '169';

        // 2. Cargar Departamentos basado en el País
        const deptos = await cargarCatalogo('departamentos', { codigo_pais: paisActual });
        llenarSelect(idSelectDepto, deptos, valDepto);

        // 3. Si hay departamento seleccionado, Cargar Municipios
        if (valDepto) {
            const munis = await cargarCatalogo('municipios', { codigo_departamento: valDepto });
            llenarSelect(idSelectMuni, munis, valMuni);
        } else {
            // Limpiar municipio si no hay depto
            llenarSelect(idSelectMuni, []);
        }
    }

    async function cargarCatalogosIndependientes() {
        const [paises, tiposDoc, sectores] = await Promise.all([
            cargarCatalogo('paises'),
            cargarCatalogo('tipo_documento'),
            cargarCatalogo('sector_economico')
        ]);
        
        llenarSelect('codigo_pais_empresa', paises);
        llenarSelect('codigo_pais_sede', paises);
        llenarSelect('codigo_tipo_documento', tiposDoc);
        llenarSelect('codigo_sector_economico', sectores);
    }

    // Listener Genérico para cambios en selects (Cascada en vivo)
    document.addEventListener('change', async function(e) {
        // Si cambia un País -> Cargar Deptos
        if (e.target.dataset.dependienteDepto) {
            const targetId = e.target.dataset.dependienteDepto;
            const codigoPais = e.target.value;
            const deptos = await cargarCatalogo('departamentos', { codigo_pais: codigoPais });
            llenarSelect(targetId, deptos);
            
            // Limpiar el nieto (Municipio)
            const muniId = document.getElementById(targetId)?.dataset.dependienteMunicipio;
            if(muniId) llenarSelect(muniId, []);
        }
        
        // Si cambia un Depto -> Cargar Municipios
        if (e.target.dataset.dependienteMunicipio) {
            const targetId = e.target.dataset.dependienteMunicipio;
            const codigoDepto = e.target.value;
            const munis = await cargarCatalogo('municipios', { codigo_departamento: codigoDepto });
            llenarSelect(targetId, munis);
        }
    });

    // -------------------------------------------------------------------
    // 4. LOGICA DE CARGA Y LLENADO DE DATOS
    // -------------------------------------------------------------------

    async function llenarFormularioPerfil(data) {
        console.log("Llenando Perfil con:", data);
        
        // Campos Simples
        formPerfil.razon_social.value = data.razon_social || data.nombre || '';
        formPerfil.nit.value = data.nit || '';
        if(formPerfil.representante_legal) formPerfil.representante_legal.value = data.representante_legal || '';
        formPerfil.direccion.value = data.direccion || '';
        formPerfil.telefono.value = data.telefono || '';
        formPerfil.email.value = data.email || '';
        formPerfil.web.value = data.web || data.pagina_web || '';
        
        if(formPerfil.codigo_tipo_documento) formPerfil.codigo_tipo_documento.value = data.codigo_tipo_documento || '';
        if(formPerfil.codigo_sector_economico) formPerfil.codigo_sector_economico.value = data.codigo_sector_economico || data.codigo_sector_produccion || '';

        // UBICACIÓN EMPRESA (Cascada)
        // Nota: data.codigo_ciudad es el municipio.
        // Necesitamos data.codigo_departamento (Agregado en el controller)
        await cargarCascadaUbicacion(
            'codigo_pais_empresa', 
            'codigo_departamento_empresa', 
            'codigo_municipio_empresa',
            data.codigo_pais, 
            data.codigo_departamento, 
            data.codigo_municipio // o data.codigo_ciudad
        );
    }

    function actualizarTablaSedes(sedes) {
        tbodySedes.innerHTML = '';
        if (!sedes || sedes.length === 0) {
            tbodySedes.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No hay sedes registradas.</td></tr>';
            return;
        }
        sedes.forEach(s => {
            if (s.codigo_estado == 0) return; // Omitir eliminados
            const row = tbodySedes.insertRow();
            row.innerHTML = `
                <td>${s.nombre}</td>
                <td>${s.municipio_nombre || s.codigo_municipio || 'N/A'}</td>
                <td>${s.direccion}</td>
                <td>${s.telefono}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-info btn-editar-sede" data-json='${JSON.stringify(s)}' title="Editar">
                        ✏️
                    </button>
                    <button type="button" class="btn btn-sm btn-danger btn-eliminar-sede" data-id="${s.codigo_sede}" title="Eliminar">
                        🗑️
                    </button>
                </td>`;
        });
    }

    function actualizarTablaFuncionarios(funcionarios) {
        tbodyFuncionarios.innerHTML = '';
        if (!funcionarios || funcionarios.length === 0) {
            tbodyFuncionarios.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No hay funcionarios registrados.</td></tr>';
            return;
        }
        funcionarios.forEach(f => {
            if (f.codigo_estado == 0) return;
            const row = tbodyFuncionarios.insertRow();
            const nombreCompleto = `${f.nombres} ${f.apellidos}`;
            const telefonos = [f.telefono_movil, f.telefono_fijo].filter(Boolean).join(' / ');
            
            row.innerHTML = `
                <td>${nombreCompleto}</td>
                <td>${f.cargo || ''}</td>
                <td>${f.email || ''}</td>
                <td>${telefonos}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-info btn-editar-funcionario" data-json='${JSON.stringify(f)}' title="Editar">
                        ✏️
                    </button>
                    <button type="button" class="btn btn-sm btn-danger btn-eliminar-funcionario" data-id="${f.codigo_empresa_funcionario}" title="Eliminar">
                        🗑️
                    </button>
                </td>`;
        });
    }

    // -------------------------------------------------------------------
    // 5. INICIALIZACIÓN
    // -------------------------------------------------------------------
    async function inicializar() {
        console.log("Inicializando módulo de empresa...");
        try {
            await cargarCatalogosIndependientes(); // Carga Paises, Tipos Doc, Sectores

            // Cargar datos del perfil
            const res = await llamarAjaxPHP('cargar_perfil_empresa.php', 'GET', { codigo_empresa: codigoEmpresaGlobal });
            
            if (res.resultado === 1 && res.data) {
                await llenarFormularioPerfil(res.data);
                actualizarTablaSedes(res.data.sedes);
                actualizarTablaFuncionarios(res.data.funcionarios);
            } else {
                console.warn("No se encontraron datos de la empresa o error en respuesta:", res);
            }
        } catch (error) {
            console.error("Error fatal en inicialización:", error);
        }
    }

    // -------------------------------------------------------------------
    // 6. MANEJADORES DE EVENTOS (BOTONES)
    // -------------------------------------------------------------------

    // GUARDAR PERFIL
    btnGuardarPerfil.addEventListener('click', async () => {
        const formData = new FormData(formPerfil);
        const data = Object.fromEntries(formData.entries());
        
        // Forzar envío de checks/radios si es necesario
        btnGuardarPerfil.disabled = true;
        try {
            const res = await llamarAjaxPHP('actualizar_perfil_empresa.php', 'PUT', data);
            if (res.resultado === 1) {
                mostrarMensaje(res.mensaje || "Perfil actualizado correctamente.");
                if(res.data) await llenarFormularioPerfil(res.data);
            } else {
                mostrarError(res.mensaje);
            }
        } catch (e) { mostrarError(e.message); }
        finally { btnGuardarPerfil.disabled = false; }
    });

    // ---------------------- SEDES ----------------------
    btnNuevaSede.addEventListener('click', () => {
        resetearFormulario(formSede);
        // Resetear selectores de ubicación de sede
        llenarSelect('codigo_departamento_sede', []);
        llenarSelect('codigo_municipio_sede', []);
        
        mostrarFormulario(divFormSede);
        btnNuevaSede.style.display = 'none';
        
        // Scroll suave hacia el formulario
        divFormSede.scrollIntoView({ behavior: 'smooth' });
    });

    btnCancelarSede.addEventListener('click', () => {
        ocultarFormulario(divFormSede);
        resetearFormulario(formSede);
        btnNuevaSede.style.display = 'inline-block';
    });

    btnGuardarSede.addEventListener('click', async () => {
        const formData = new FormData(formSede);
        const data = Object.fromEntries(formData.entries());
        
        // Agregar datos globales obligatorios
        data.codigo_empresa = codigoEmpresaGlobal;
        data.usuario_sistema = usuarioSistemaGlobal;

        const esEdicion = !!data.codigo_sede;
        const script = esEdicion ? 'actualizar_sede.php' : 'crear_sede.php';
        const metodo = esEdicion ? 'PUT' : 'POST';

        btnGuardarSede.disabled = true;
        try {
            const res = await llamarAjaxPHP(script, metodo, data);
            if (res.resultado === 1) {
                mostrarMensaje(res.mensaje);
                ocultarFormulario(divFormSede);
                resetearFormulario(formSede);
                btnNuevaSede.style.display = 'inline-block';
                
                // Recargar solo la tabla de sedes desde el servidor para estar sincronizados
                // O usar res.data si el backend devuelve el array actualizado, pero usualmente devuelve solo el objeto.
                // Lo mejor es recargar el perfil completo o insertar manual. Por simplicidad recargamos perfil.
                const perfilRes = await llamarAjaxPHP('cargar_perfil_empresa.php', 'GET', { codigo_empresa: codigoEmpresaGlobal });
                if(perfilRes.data) actualizarTablaSedes(perfilRes.data.sedes);

            } else {
                mostrarError(res.mensaje);
            }
        } catch (e) { mostrarError(e.message); }
        finally { btnGuardarSede.disabled = false; }
    });

    // Eventos Tabla Sedes (Editar / Eliminar)
    tbodySedes.addEventListener('click', async (e) => {
        const btnEdit = e.target.closest('.btn-editar-sede');
        const btnDel = e.target.closest('.btn-eliminar-sede');

        if (btnEdit) {
            const data = JSON.parse(btnEdit.dataset.json);
            // Llenar campos simples
            formSede.codigo_sede.value = data.codigo_sede;
            formSede.nombre.value = data.nombre;
            formSede.direccion.value = data.direccion;
            formSede.telefono.value = data.telefono;

            // Llenar Cascada Ubicación Sede
            await cargarCascadaUbicacion(
                'codigo_pais_sede', 
                'codigo_departamento_sede', 
                'codigo_municipio_sede',
                data.codigo_pais, 
                data.codigo_departamento, 
                data.codigo_municipio
            );

            mostrarFormulario(divFormSede);
            btnNuevaSede.style.display = 'none';
            divFormSede.scrollIntoView({ behavior: 'smooth' });
        }

        if (btnDel) {
            if (!confirm('¿Está seguro de eliminar esta sede?')) return;
            const id = btnDel.dataset.id;
            try {
                const res = await llamarAjaxPHP('eliminar_sede.php', 'DELETE', { 
                    codigo_sede: id, 
                    codigo_empresa: codigoEmpresaGlobal,
                    usuario_sistema: usuarioSistemaGlobal
                });
                if (res.resultado === 1) {
                    mostrarMensaje("Sede eliminada.");
                    btnDel.closest('tr').remove();
                } else { mostrarError(res.mensaje); }
            } catch (e) { mostrarError(e.message); }
        }
    });

    // ---------------------- FUNCIONARIOS ----------------------
    // (Lógica análoga a Sedes)
    
    btnNuevoFuncionario.addEventListener('click', () => {
        resetearFormulario(formFuncionario);
        mostrarFormulario(divFormFuncionario);
        btnNuevoFuncionario.style.display = 'none';
        divFormFuncionario.scrollIntoView({ behavior: 'smooth' });
    });

    btnCancelarFuncionario.addEventListener('click', () => {
        ocultarFormulario(divFormFuncionario);
        resetearFormulario(formFuncionario);
        btnNuevoFuncionario.style.display = 'inline-block';
    });

    btnGuardarFuncionario.addEventListener('click', async () => {
        const formData = new FormData(formFuncionario);
        const data = Object.fromEntries(formData.entries());
        
        data.codigo_empresa = codigoEmpresaGlobal;
        data.usuario_sistema = usuarioSistemaGlobal;

        const esEdicion = !!data.codigo_empresa_funcionario;
        const script = esEdicion ? 'actualizar_funcionario.php' : 'crear_funcionario.php';
        const metodo = esEdicion ? 'PUT' : 'POST';

        btnGuardarFuncionario.disabled = true;
        try {
            const res = await llamarAjaxPHP(script, metodo, data);
            if (res.resultado === 1) {
                mostrarMensaje(res.mensaje);
                ocultarFormulario(divFormFuncionario);
                resetearFormulario(formFuncionario);
                btnNuevoFuncionario.style.display = 'inline-block';
                
                const perfilRes = await llamarAjaxPHP('cargar_perfil_empresa.php', 'GET', { codigo_empresa: codigoEmpresaGlobal });
                if(perfilRes.data) actualizarTablaFuncionarios(perfilRes.data.funcionarios);
            } else { mostrarError(res.mensaje); }
        } catch (e) { mostrarError(e.message); }
        finally { btnGuardarFuncionario.disabled = false; }
    });

    tbodyFuncionarios.addEventListener('click', async (e) => {
        const btnEdit = e.target.closest('.btn-editar-funcionario');
        const btnDel = e.target.closest('.btn-eliminar-funcionario');

        if (btnEdit) {
            const data = JSON.parse(btnEdit.dataset.json);
            formFuncionario.codigo_empresa_funcionario.value = data.codigo_empresa_funcionario;
            formFuncionario.nombres.value = data.nombres;
            formFuncionario.apellidos.value = data.apellidos;
            formFuncionario.cargo.value = data.cargo;
            formFuncionario.email.value = data.email;
            formFuncionario.telefono.value = data.telefono_movil || data.telefono_fijo || data.telefono || '';

            mostrarFormulario(divFormFuncionario);
            btnNuevoFuncionario.style.display = 'none';
            divFormFuncionario.scrollIntoView({ behavior: 'smooth' });
        }

        if (btnDel) {
            if (!confirm('¿Eliminar funcionario?')) return;
            const id = btnDel.dataset.id;
            try {
                const res = await llamarAjaxPHP('eliminar_funcionario.php', 'DELETE', { 
                    codigo_empresa_funcionario: id, 
                    codigo_empresa: codigoEmpresaGlobal,
                    usuario_sistema: usuarioSistemaGlobal
                });
                if (res.resultado === 1) {
                    mostrarMensaje("Funcionario eliminado.");
                    btnDel.closest('tr').remove();
                } else { mostrarError(res.mensaje); }
            } catch (e) { mostrarError(e.message); }
        }
    });

    // ARRANCAR EL SISTEMA
    inicializar();
});