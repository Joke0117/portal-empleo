<?php
if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/Empresas/css/empresa_ver_postulantes.css?<?php echo time(); ?>">
<script src="modulos/egresados/portal_empleo/Empresas/js/empresa_ver_postulantes.js?<?php echo time(); ?>"></script>

<input type="hidden" name="codigo_empresa_global" id="codigo_empresa_global" value="<?php echo $_SESSION['codigo_origen'] ?? ''; ?>">
<input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">
<input type="hidden" name="codigo_vacante_actual" id="codigo_vacante_actual" value="<?php echo $_GET['codigo_vacante'] ?? ''; ?>">

<div class="contenido-principal">

    <div class="titulo-principal-wrapper">
        <h1>Postulantes de la Vacante <span id="titulo_vacante_header"></span></h1>
        <p><a href="?modulo=Empresas&opcion=empresa_vacantes" id="link_volver_vacantes">← Volver a Mis Vacantes</a></p>
    </div>

    <div class="seccion-principal">
        
        <!-- Barra de herramientas -->
        <div class="toolbar">
            <div class="toolbar-left">
                <input type="text" id="buscar_postulante" placeholder="Buscar por nombre, email o documento..." class="input-buscar">
                <select id="filtro_estado" class="select-filtro">
                    <option value="">Todos los estados</option>
                    <option value="1">Aplicada</option>
                    <option value="2">Preseleccionada</option>
                    <option value="3">Remitida</option>
                    <option value="4">Citada</option>
                    <option value="5">Contratada</option>
                    <option value="6">Descartada</option>
                    <option value="7">Retirada</option>
                </select>
            </div>
            <div class="toolbar-right">
                <span id="contador_postulantes" class="contador-info">0 postulantes</span>
            </div>
        </div>

        <!-- Tabla de postulantes -->
        <table width="100%" border="0" id="tablaPostulantes" class="tabla_2">
            <thead>
                <tr>
                    <th>Postulante</th>
                    <th>Contacto</th>
                    <th>Fecha Postulación</th>
                    <th>Estado</th>
                    <th style="width: 200px; text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="5" style="text-align: center; padding: 40px;">Cargando postulantes...</td></tr>
            </tbody>
        </table>

    </div>

</div>

<!-- Modal para ver perfil completo -->
<div id="modalPerfil" class="modal">
    <div class="modal-contenido">
        <div class="modal-header">
            <h2>Perfil del Postulante</h2>
            <button class="modal-close" id="cerrarModal">&times;</button>
        </div>
        <div class="modal-body" id="contenidoPerfil">
            <div style="text-align: center; padding: 40px;">
                <div class="spinner"></div>
                <p>Cargando perfil...</p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="button_red" id="btn_rechazar_modal">Rechazar</button>
            <button class="button_green" id="btn_preseleccionar_modal">Preseleccionar</button>
        </div>
    </div>
</div>

<?php
} else {
    echo "Acceso no Autorizado";
}
?>