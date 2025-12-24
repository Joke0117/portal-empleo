<?php

if (isset($pattern)) {
?>

    <link rel="stylesheet" href="modulos/egresados/portal_empleo/Empleo/css/empleo_moderacion_vacantes.css?<?php echo time(); ?>">
    <script src="modulos/egresados/portal_empleo/Empleo/js/empleo_moderacion_vacantes.js?<?php echo time(); ?>"></script>

    <input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

    <div class="contenido-principal">

        <div class="seccion-principal">
            <!-- <h2>Vacantes Pendientes / Listado General</h2> -->

            <form name="formFiltrosModeracion" id="formFiltrosModeracion" class="filtros-moderacion">
                <p>
                    <label for="filtro_estado">Filtrar por Estado:</label>
                    <select name="filtro_estado" id="filtro_estado">
                        <option value="">Todos los Estados</option>
                        <option value="1">Pendiente</option>
                        <option value="2">Aceptada</option>
                        <option value="3">Cerrada</option>
                        <option value="4">Desactivada</option>
                        <option value="0">Borrado/Inactivo</option>
                    </select>
                </p>
                <p>
                    <label for="filtro_empresa">Buscar por Empresa:</label>
                    <input type="text" id="filtro_empresa" name="filtro_empresa" placeholder="Nombre o NIT">
                </p>
                <p>
                    <button type="submit" class="button_blue" id="btn_filtrar_vacantes">Filtrar</button>
                    <button type="reset" class="button_red" id="btn_limpiar_filtros">Limpiar</button>
                </p>
            </form>

            <table width="100%" border="0" id="tablaVacantesModeracion" class="tabla_2">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Empresa</th>
                        <th>Cargo</th>
                        <th>Fecha Creación/Pub.</th>
                        <th>Estado Actual</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="6">Cargando vacantes...</td>
                    </tr>
                </tbody>
            </table>

            <div id="paginacion_vacantes_mod" class="paginacion" style="display: none;"></div>
        </div>

        <!-- MODAL MEJORADO -->
        <div id="modalCambiarEstado" class="modal-oculto">
            <div class="modal-contenido">
                <span class="modal-cerrar" id="btn_cerrar_modal">&times;</span>

                <h2>Detalles de Vacante</h2>

                <form name="formCambiarEstado" id="formCambiarEstado">
                    <input type="hidden" name="codigo_vacante_modal" id="codigo_vacante_modal">

                    <!-- Información de Solo Lectura -->
                    <div class="modal-info-section">
                        <div class="info-row">
                            <label>Título:</label>
                            <span id="modal_titulo_vacante" class="info-value">-</span>
                        </div>

                        <div class="info-row">
                            <label>Empresa:</label>
                            <span id="modal_nombre_empresa" class="info-value">-</span>
                        </div>

                        <div class="info-row">
                            <label>Cargo:</label>
                            <span id="modal_cargo_vacante" class="info-value">-</span>
                        </div>

                        <div class="info-row">
                            <label>Descripción:</label>
                            <div id="modal_descripcion_vacante" class="info-value-block">-</div>
                        </div>

                        <div class="info-row-grid">
                            <div class="info-col">
                                <label>Tipo de Salario:</label>
                                <span id="modal_tipo_salario" class="info-value">-</span>
                            </div>
                            <div class="info-col">
                                <label>Salario Mínimo:</label>
                                <span id="modal_salario_min" class="info-value">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Campo Editable: Estado -->
                    <div class="modal-edit-section">
                        <p>
                            <label for="nuevo_estado" class="req">Cambiar Estado:</label>
                            <select name="codigo_estado" id="nuevo_estado" required>
                                <option value="">Seleccione...</option>
                                <option value="2">Aceptar/Publicar</option>
                                <option value="3">Cerrar</option>
                                <option value="4">Desactivar</option>
                                <option value="1">Revertir a Pendiente</option>
                                <option value="0">Marcar como Borrado</option>
                            </select>
                        </p>
                    </div>

                    <div class="form-button-group">
                        <button type="button" class="button_blue" id="btn_guardar_estado">Guardar Estado</button>
                        <button type="button" class="button_red" id="btn_cancelar_modal">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>