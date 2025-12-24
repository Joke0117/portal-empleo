<?php

if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/Empleo/css/empleo_exportacion_spe.css?<?php echo time(); ?>">
<script src="modulos/egresados/portal_empleo/Empleo/js/empleo_exportacion_spe.js?<?php echo time(); ?>"></script>

<input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

<div class="contenido-principal">

    <div class="seccion-principal">
        <h2>Generar Archivos Planos</h2>
        <form name="formExportacionSPE" id="formExportacionSPE" method="post" class="form-exportacion">
            <p>
                <label class="req" for="fecha_corte_exportacion">Fecha de Corte:</label>
                <input type="date" name="fecha_corte" id="fecha_corte_exportacion" required>
                <small>Se exportarán los datos registrados hasta esta fecha según normativa SPE.</small>
            </p>

             <div class="form-button-group">
                <button class="button_blue" type="button" id="btn_exportar_vacantes">Exportar Vacantes</button>
                <button class="button_green" type="button" id="btn_exportar_oferentes">Exportar Oferentes (HV)</button>
            </div>
            <div id="mensaje_exportacion" class="mensaje-estado" style="display: none;"></div>
        </form>
    </div>

    <hr>

    <div class="seccion-principal">
        <h2>Historial de Exportaciones Generadas</h2>
        <div id="contenedor_historial">
            <p id="mensaje_cargando_historial">Cargando historial...</p>
            <table width="100%" border="0" id="tablaHistorialExportaciones" class="tabla_2" style="display: none;">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Fecha Corte</th>
                        <th>Nombre Archivo</th>
                        <th>Registros</th>
                        <th>Estado</th>
                        <th>Fecha Generación</th>
                        <th>Mensaje</th>
                        <th>Descargar</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Filas se cargarán dinámicamente -->
                </tbody>
            </table>
             <div id="paginacion_historial" class="paginacion" style="display: none;"></div>
        </div>
    </div>

</div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>