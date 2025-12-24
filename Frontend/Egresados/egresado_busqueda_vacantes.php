<?php
header('Content-Type: text/html; charset=utf-8');
mb_internal_encoding('UTF-8');
ini_set('default_charset', 'UTF-8');
if (isset($pattern)) {
?>

    <link rel="stylesheet" href="modulos/egresados/portal_empleo/Egresados/css/egresado_busqueda_vacantes.css?<?php echo time(); ?>">
    <script src="modulos/egresados/portal_empleo/Egresados/js/egresado_busqueda_vacantes.js?<?php echo time(); ?>"></script>

    <input type="hidden" name="codigo_egresado_global" id="codigo_egresado_global" value="<?php echo $_SESSION['codigo_origen'] ?? ''; ?>">
    <input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

    <div class="contenido-principal">

        <div class="seccion-filtros">
            <h2>Filtros de Búsqueda</h2>
            <form name="formFiltrosVacantes" id="formFiltrosVacantes" method="get">
                <div class="grupo-filtro">
                    <p>
                        <label>Palabra Clave / Cargo:</label>
                        <input type="text" name="palabra_clave" id="filtro_palabra_clave" placeholder="Título, descripción, o cargo">
                    </p>
                    <p>
                        <label>Nivel Educativo:</label>
                        <select name="nivel_estudio" id="filtro_nivel_estudio">
                            <option value="">Todos los niveles...</option>
                        </select>
                    </p>
                    <p>
                        <label>Tipo de Contrato:</label>
                        <select name="tipo_contrato" id="filtro_tipo_contrato">
                            <option value="">Todos los tipos...</option>
                        </select>
                    </p>
                    <p>
                        <label>Sector Económico:</label>
                        <select name="sector" id="filtro_sector">
                            <option value="">Todos los sectores...</option>
                        </select>
                    </p>
                    <p>
                        <label>Salario Mínimo (COP):</label>
                        <input type="number" name="salario_min" id="filtro_salario_min" min="0" placeholder="Ej: 1500000">
                    </p>
                    <p>
                        <label>Salario Máximo (COP):</label>
                        <input type="number" name="salario_max" id="filtro_salario_max" min="0" placeholder="Ej: 3000000">
                    </p>
                </div>

                <div class="grupo-filtro">
                    <h3>Ubicación</h3>
                    <p>
                        <label>País:</label>
                        <select name="codigo_pais" id="filtro_pais" class="select-dependiente" data-dependiente-depto="filtro_departamento">
                            <option value="">Cualquier país...</option>
                        </select>
                    </p>
                    <p>
                        <label>Departamento:</label>
                        <select name="codigo_departamento" id="filtro_departamento" class="select-dependiente" data-dependiente-municipio="filtro_municipio">
                            <option value="">Cualquier depto...</option>
                        </select>
                    </p>
                    <p>
                        <label>Municipio:</label>
                        <select name="codigo_municipio" id="filtro_municipio">
                            <option value="">Cualquier municipio...</option>
                        </select>
                    </p>
                </div>

                <div class="grupo-filtro">
                    <h3>Otras Opciones</h3>
                    <p class="checkbox-group">
                        <label for="filtro_teletrabajo">Permite Teletrabajo:</label>
                        <input type="checkbox" name="teletrabajo" id="filtro_teletrabajo" value="1">
                    </p>
                    <p class="checkbox-group">
                        <label for="filtro_discapacidad">Apto para Discapacidad:</label>
                        <input type="checkbox" name="discapacidad" id="filtro_discapacidad" value="1">
                    </p>
                </div>

                <div class="form-button-group">
                    <button class="button_blue" type="submit" id="btn_buscar">Buscar Vacantes</button>
                    <button class="button_red" type="reset" id="btn_limpiar">Limpiar Filtros</button>
                </div>
            </form>
        </div>

        <hr>

        <div class="seccion-resultados">
            <h2>Resultados de Búsqueda (<span id="contador_resultados">0</span>)</h2>
            <div id="lista_vacantes">
                <p id="mensaje_cargando" style="display: none;">Cargando vacantes...</p>
                <p id="mensaje_vacio">Usa los filtros y presiona Buscar.</p>
            </div>

            <div id="paginacion_vacantes" class="paginacion" style="display: none;">
            </div>

        </div>

    </div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>