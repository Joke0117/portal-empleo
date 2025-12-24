<?php
if (isset($pattern)) {
?>

    <link rel="stylesheet" href="modulos/egresados/portal_empleo/Empresas/css/empresa_gestion_vacantes.css?<?php echo time(); ?>">
    <script src="modulos/egresados/portal_empleo/Empresas/js/empresa_gestion_vacantes.js?<?php echo time(); ?>"></script>

    <input type="hidden" name="codigo_empresa_global" id="codigo_empresa_global" value="<?php echo $_SESSION['codigo_origen'] ?? ''; ?>">
    <input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

    <div class="contenido-principal">

        <div class="seccion-principal">
            <button class="button_green" type="button" id="btn_nueva_vacante" style="margin-bottom: 20px;">+ Nueva Vacante</button>

            <div id="divFormVacante" style="display: none;">
                <h2>Crear / Editar Vacante</h2>
                <form name="formVacante" id="formVacante" method="post">
                    <input type="hidden" name="codigo_vacante" id="codigo_vacante">

                    <div class="form-grid">
                        <p>
                            <label class="req">Código SPE:</label>
                            <input type="text" name="codigo_vacante_spe" id="codigo_vacante_spe" maxlength="20" placeholder="Código único asignado">
                        </p>
                        <p>
                            <label class="req">Título de la Vacante:</label>
                            <input type="text" name="titulo" id="titulo" maxlength="200">
                        </p>
                        <p class="full-width">
                            <label class="req">Descripción Detallada:</label>
                            <textarea name="descripcion" id="descripcion" rows="5" maxlength="4000"></textarea>
                        </p>
                        <p>
                            <label class="req">Cargo:</label>
                            <input type="text" name="cargo" id="cargo" maxlength="300">
                        </p>
                        <p>
                            <label class="req">Cantidad de Puestos:</label>
                            <input type="number" name="cantidad" id="cantidad" min="1" value="1">
                        </p>
                        <p>
                            <label class="req">Meses de Experiencia Req.:</label>
                            <input type="number" name="experiencia_meses" id="experiencia_meses" min="0" value="0">
                        </p>
                        <p>
                            <label class="req">Nivel Educativo Requerido:</label>
                            <select name="codigo_nivel_estudio" id="codigo_nivel_estudio">
                                <option value="">Seleccione...</option>
                            </select>
                        </p>
                        <p>
                            <label class="req">Disciplina/Profesion</label>
                            <select name="disciplina_profesion" id="select_programa" required>
                                <option value="">Seleccione una opción</option>
                            </select>
                        </p>
                        <p>
                            <label class="req">Tipo de Contrato:</label>
                            <select name="codigo_tipo_contrato" id="codigo_tipo_contrato">
                                <option value="">Seleccione...</option>
                            </select>
                        </p>
                        <p>
                            <label>Sector Económico:</label>
                            <select name="codigo_sector_economico" id="codigo_sector_economico">
                                <option value="">Seleccione...</option>
                            </select>
                        </p>
                        <p>
                            <label class="req">Tipo de Salario:</label>
                            <select name="tipo_salario" id="tipo_salario">
                                <option value="">Seleccione...</option>
                                <option value="ABSOLUTO">Valor Absoluto</option>
                                <option value="RANGO">Rango Salarial</option>
                                <option value="A_CONVENIR">A Convenir</option>
                            </select>
                        </p>
                        <p>
                            <label>Salario Mínimo (COP):</label>
                            <input type="number" name="salario_min" id="salario_min" min="0" placeholder="Ej: 1500000">
                        </p>
                        <p>
                            <label>Salario Máximo (COP):</label>
                            <input type="number" name="salario_max" id="salario_max" min="0" placeholder="Ej: 3000000">
                        </p>
                        <p>
                            <label>Salario Texto:</label>
                            <input type="text" name="salario_texto" id="salario_texto" readonly placeholder="Se llena si es 'A convenir'">
                        </p>
                        <p>
                            <label class="req">Fecha Publicación:</label>
                            <input type="date" name="fecha_publicacion" id="fecha_publicacion">
                        </p>
                        <p>
                            <label class="req">Fecha Cierre:</label>
                            <input type="date" name="fecha_cierre" id="fecha_cierre">
                        </p>
                        <p>
                            <label class="req">Departamento:</label>
                            <select name="departamento" id="departamento">
                                <option value="">Seleccione...</option>
                            </select>
                        </p>
                        <p class="full-width">
                            <label class="req">Municipios de Trabajo:</label>
                            <select name="municipios[]" id="municipios" multiple size="5" class="multi-select">
                            </select>
                            <small>Mantén presionada la tecla Ctrl (o Cmd en Mac) para seleccionar varios.</small>
                        </p>

                        <p class="checkbox-group">
                            <label for="teletrabajo">Permite Teletrabajo:</label>
                            <input type="checkbox" name="teletrabajo" id="teletrabajo" value="1">
                        </p>
                        <p class="checkbox-group">
                            <label for="discapacidad">Apto para Discapacidad:</label>
                            <input type="checkbox" name="discapacidad" id="discapacidad" value="1">
                        </p>
                        <p class="checkbox-group">
                            <label for="confidencialidad">Confidencial (Ocultar Empresa):</label>
                            <input type="checkbox" name="confidencialidad" id="confidencialidad" value="1">
                        </p>
                        <p class="checkbox-group">
                            <label for="excepcion_publicacion">Excepción Publicación SPE:</label>
                            <input type="checkbox" name="excepcion_publicacion" id="excepcion_publicacion" value="1">
                        </p>
                        <p class="full-width">
                            <label>URL Detalle (Opcional):</label>
                            <input type="url" name="url_detalle" id="url_detalle" maxlength="1000" placeholder="https://...">
                        </p>


                        <input type="hidden" name="codigo_tipo_documento" id="codigo_tipo_documento">
                        <input type="hidden" name="documento_identidad" id="documento_identidad">
                        <input type="hidden" name="nombre" id="nombre">

                    </div>

                    <div class="form-button-group">
                        <button class="button_blue" type="button" id="btn_guardar_vacante">Guardar Vacante</button>
                        <button class="button_red" type="button" id="btn_cancelar_vacante">Cancelar</button>
                    </div>
                </form>
            </div>

            <h2>Mis Vacantes Creadas</h2>
            <table width="100%" border="0" id="tablaVacantes" class="tabla_2">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Cargo</th>
                        <th>Publicación</th>
                        <th>Vencimiento</th>
                        <th>Estado</th>
                        <th>Opciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="6">Cargando vacantes...</td>
                    </tr>
                </tbody>
            </table>
            <div id="paginacion_vacantes" class="paginacion" style="display: none;"></div>

        </div>
    </div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>