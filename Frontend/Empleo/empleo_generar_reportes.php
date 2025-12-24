<?php

if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/Empleo/css/empleo_generar_reportes.css?<?php echo time(); ?>">
<script src="modulos/egresados/portal_empleo/Empleo/js/empleo_generar_reportes.js?<?php echo time(); ?>"></script>

<input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

<div class="contenido-principal">

    <div class="seccion-filtros">
        <h2>Filtros del Reporte</h2>
        <form name="formFiltrosReporte" id="formFiltrosReporte" method="get">
            <div class="grupo-filtro">
                <p>
                    <label for="filtro_fecha_desde">Fecha Postulación Desde:</label>
                    <input type="date" name="fecha_desde" id="filtro_fecha_desde">
                </p>
                <p>
                    <label for="filtro_fecha_hasta">Fecha Postulación Hasta:</label>
                    <input type="date" name="fecha_hasta" id="filtro_fecha_hasta">
                </p>
                <p>
                    <label for="filtro_empresa">Empresa:</label>
                    <select name="empresa" id="filtro_empresa">
                        <option value="">Todas las empresas...</option>
                    </select>
                </p>
            </div>
            <div class="grupo-filtro">
                 <p>
                    <label for="filtro_municipio">Municipio Vacante:</label>
                    <select name="municipio" id="filtro_municipio">
                        <option value="">Todos los municipios...</option>
                    </select>
                </p>
                <p>
                    <label for="filtro_estado">Estado Postulación:</label>
                    <select name="estado" id="filtro_estado">
                        <option value="">Todos los estados...</option>
                        <option value="1">Aplicada</option>
                        <option value="2">Preseleccionada</option>
                        <option value="3">Remitida</option>
                        <option value="4">Citada</option>
                        <option value="5">Contratada</option>
                        <option value="6">Descartada</option>
                        <option value="7">Retirada</option>
                    </select>
                </p>
            </div>

            <div class="form-button-group">
                <button class="button_blue" type="submit" id="btn_generar_reporte">Generar Reporte</button>
                <button class="button_red" type="reset" id="btn_limpiar_reporte">Limpiar Filtros</button>
                <button class="button_green" type="button" id="btn_exportar_csv" style="display: none;">Exportar a CSV</button>
            </div>
        </form>
    </div>

    <hr>

    <div class="seccion-resultados">
        <h2>Resultados del Reporte (<span id="contador_resultados_reporte">0</span>)</h2>
        <div id="contenedor_tabla_reporte">
            <p id="mensaje_cargando_reporte" style="display: none;">Generando reporte...</p>
            <p id="mensaje_vacio_reporte">Seleccione filtros y presione "Generar Reporte".</p>
            <table width="100%" border="0" id="tablaReporteColocacion" class="tabla_2" style="display: none;">
                <thead>
                    <tr>
                        <th>Egresado</th>
                        <th>Vacante</th>
                        <th>Empresa</th>
                        <th>Fecha Postulación</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>

</div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>