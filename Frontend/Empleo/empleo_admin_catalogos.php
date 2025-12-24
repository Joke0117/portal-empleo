<?php

if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/Empleo/css/empleo_admin_catalogos.css?<?php echo time(); ?>">
<script src="modulos/egresados/portal_empleo/Empleo/js/empleo_admin_catalogos.js?<?php echo time(); ?>"></script>

<input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

<div class="contenido-principal">

    <div class="titulo-principal-wrapper">
        <h1>Administración de Catálogos</h1>
    </div>

    <div class="seccion-principal">
        <div class="selector-catalogo">
            <label for="select_catalogo_gestion">Seleccionar Catálogo:</label>
            <select id="select_catalogo_gestion">
                <option value="">Seleccione...</option>
                <option value="paises">Países</option>
                <option value="departamentos">Departamentos</option>
                <option value="municipios">Municipios</option>
                <option value="genero">Género</option>
                <option value="tipo_documento">Tipos de Documento</option>
                <option value="tipo_contrato">Tipos de Contrato</option>
                <option value="nivel_estudio">Niveles de Estudio</option>
                <option value="sector_economico">Sectores Económicos</option>
                <option value="estado_vacante">Estados de Vacante</option>
                <option value="estado_postulacion">Estados de Postulación</option>
                <option value="aspiracion_salarial">Rangos de Aspiración Salarial</option>
            </select>
            <button class="button_green" type="button" id="btn_nuevo_item" style="display: none;">+ Nuevo Ítem</button>
        </div>

        <div id="divFormCatalogoItem" style="display: none; margin-top: 20px;">
            <h3 id="titulo_form_item">Crear / Editar Ítem</h3>
            <form name="formCatalogoItem" id="formCatalogoItem" method="post">
                <input type="hidden" name="item_id" id="item_id">
                <input type="hidden" name="catalogo_key" id="catalogo_key">
                <div class="form-grid-condensed">
                    <p id="campo_nombre">
                        <label class="req" for="item_nombre">Nombre:</label>
                        <input type="text" name="nombre" id="item_nombre" maxlength="255" required>
                    </p>
                    <p id="campo_descripcion" style="display: none;">
                        <label class="req" for="item_descripcion">Descripción:</label>
                        <input type="text" name="descripcion" id="item_descripcion" maxlength="255">
                    </p>
                    <p id="campo_codigo_pais" style="display: none;">
                        <label class="req" for="item_codigo_pais">País:</label>
                        <select name="codigo_pais" id="item_codigo_pais">
                            <option value="">Seleccione...</option>
                        </select>
                    </p>
                     <p id="campo_codigo_departamento" style="display: none;">
                        <label class="req" for="item_codigo_departamento">Departamento:</label>
                        <select name="codigo_departamento" id="item_codigo_departamento">
                            <option value="">Seleccione...</option>
                        </select>
                    </p>

                </div>
                 <div class="form-button-group">
                    <button class="button_blue" type="submit" id="btn_guardar_item">Guardar Ítem</button>
                    <button class="button_red" type="button" id="btn_cancelar_item">Cancelar</button>
                </div>
            </form>
        </div>

        <div id="contenedor_tabla_catalogo" style="margin-top: 25px;">
             <p id="mensaje_inicial_catalogo">Seleccione un catálogo para ver sus ítems.</p>
             <p id="mensaje_cargando_catalogo" style="display: none;">Cargando ítems...</p>
             <table width="100%" border="0" id="tablaCatalogoItems" class="tabla_2" style="display: none;">
                <thead>
                    <tr>
                        <th>Código / ID</th>
                        <th id="header_texto">Nombre / Descripción</th>
                        <th id="header_padre_1" style="display: none;"></th>
                        <th id="header_padre_2" style="display: none;"></th>
                        <th>Opciones</th>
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