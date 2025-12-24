<?php
if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/Empresas/css/empresa_busqueda_oferentes.css?<?php echo time(); ?>">
<script src="modulos/egresados/portal_empleo/Empresas/js/empresa_busqueda_oferentes.js?<?php echo time(); ?>"></script>

<input type="hidden" name="codigo_empresa_global" id="codigo_empresa_global" value="<?php echo $_SESSION['codigo_origen'] ?? ''; ?>">
<input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

<div class="contenido-principal">
    
    <div class="seccion-filtros">
        <h2>Filtros de Búsqueda</h2>
        <form name="formFiltrosOferentes" id="formFiltrosOferentes" method="get">
            <div class="grupo-filtro">
                <p>
                    <label>Palabra Clave:</label>
                    <input type="text" name="palabra_clave" id="filtro_palabra_clave" placeholder="Nombre, apellido, perfil...">
                </p>
                <p>
                    <label>Nivel Educativo:</label>
                    <select name="nivel_estudio" id="filtro_nivel_estudio">
                        <option value="">Cualquier nivel...</option>
                    </select>
                </p>
                <p>
                    <label>Profesión:</label>
                    <input type="text" name="profesion" id="filtro_profesion" placeholder="Ej: Ingeniería de Sistemas">
                </p>

            </div>

            <div class="grupo-filtro">
                 <p>
                    <label>Experiencia Mínima (Meses):</label>
                    <input type="number" name="experiencia_min" id="filtro_experiencia_min" min="0" placeholder="Ej: 12">
                </p>
                <p>
                    <label>País Residencia:</label>
                    <select name="codigo_pais" id="filtro_pais" class="select-dependiente" data-dependiente-depto="filtro_departamento">
                        <option value="">Cualquier país...</option>
                    </select>
                </p>
                <p>
                    <label>Departamento Residencia:</label>
                    <select name="codigo_departamento" id="filtro_departamento" class="select-dependiente" data-dependiente-municipio="filtro_municipio">
                        <option value="">Cualquier depto...</option>
                    </select>
                </p>
                <p>
                    <label>Municipio Residencia:</label>
                    <select name="municipio" id="filtro_municipio">
                        <option value="">Cualquier municipio...</option>
                    </select>
                </p>
            </div>

            <div class="grupo-filtro">
                 <p>
                    <label>Aspiración Salarial Máx. (COP):</label>
                    <input type="number" name="aspiracion_max" id="filtro_aspiracion_max" min="0" placeholder="Ej: 2500000">
                </p>
                <p class="checkbox-group">
                    <label for="filtro_teletrabajo">Dispuesto a Teletrabajo:</label>
                    <input type="checkbox" name="teletrabajo" id="filtro_teletrabajo" value="1">
                     <small>(Funcionalidad pendiente)</small>
                </p>
            </div>

            <div class="form-button-group">
                <button class="button_blue" type="submit" id="btn_buscar_oferentes">Buscar Egresados</button>
                <button class="button_red" type="reset" id="btn_limpiar_oferentes">Limpiar Filtros</button>
            </div>
        </form>
    </div>

    <hr>

    <div class="seccion-resultados">
        <h2>Resultados de Búsqueda (<span id="contador_resultados_oferentes">0</span>)</h2>
        <div id="lista_oferentes">
            <p id="mensaje_cargando_oferentes" style="display: none;">Buscando egresados...</p>
            <p id="mensaje_vacio_oferentes">Utiliza los filtros y presiona Buscar.</p>
            </div>

        <div id="paginacion_oferentes" class="paginacion" style="display: none;">
            </div>
    </div>

</div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>