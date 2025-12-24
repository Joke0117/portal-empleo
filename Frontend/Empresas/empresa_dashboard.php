<?php

if (isset($pattern)) {
?>

    <link rel="stylesheet" href="modulos/egresados/portal_empleo/Empresas/css/empresa_dashboard.css?<?php echo time(); ?>">
    <script src="modulos/egresados/portal_empleo/Empresas/js/empresa_dashboard.js?<?php echo time(); ?>"></script>

    <input type="hidden" name="codigo_empresa_global" id="codigo_empresa_global" value="<?php echo $_SESSION['codigo_origen'] ?? '1'; ?>">
    <input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

    <div class="contenido-principal">

        <div class="seccion-principal">
            <div class="dashboard-grid-stats">
                <a href="?modulo=Empresas&opcion=empresa_vacantes" class="stat-card" id="card_vacantes_activas">
                    <span class="stat-icon">📋</span>
                    <span class="stat-number" id="stat_vacantes_activas">0</span>
                    <span class="stat-label">Vacantes Activas</span>
                </a>

                <a href="?modulo=Empresas&opcion=empresa_vacantes&filtro=nuevos" class="stat-card" id="card_postulantes_nuevos">
                    <span class="stat-icon">👥</span>
                    <span class="stat-number" id="stat_postulantes_nuevos">0</span>
                    <span class="stat-label">Nuevos Postulantes</span>
                </a>

                <a href="?modulo=Empresas&opcion=empresa_vacantes&filtro=preseleccionados" class="stat-card" id="card_preseleccionados">
                    <span class="stat-icon">⭐</span>
                    <span class="stat-number" id="stat_preseleccionados">0</span>
                    <span class="stat-label">Preseleccionados</span>
                </a>

                <a href="?modulo=Empresas&opcion=empresa_vacantes&filtro=remitidos" class="stat-card" id="card_remitidos">
                    <span class="stat-icon">📤</span>
                    <span class="stat-number" id="stat_remitidos">0</span>
                    <span class="stat-label">Candidatos Remitidos</span>
                </a>
            </div>
        </div>

        <div class="seccion-principal dashboard-quick-actions">
            <h2>Acciones Rápidas</h2>
           <button class="btn-line-blue" id="btn_accion_crear_vacante">Crear Nueva Vacante</button>
            <button class="button_green" id="btn_accion_buscar_oferentes">Buscar Egresados</button>
            <button class="button_yellow" id="btn_accion_perfil_empresa" name="btn_accion_perfil_empresa">Perfil Empresa</button>
            <button class="button_orange" id="btn_accion_recursos_apoyo" name="btn_accion_recursos_apoyo">Ver Recursos de Apoyo</button>
        </div>

        <hr>

        <div class="seccion-principal">
            <h2>Postulantes Recientes</h2>

            <p id="mensaje_cargando_postulantes">Cargando actividad reciente...</p>

            <table width="100%" border="0" id="tablaPostulantesRecientes" class="tabla_2" style="display: none;">
                <thead>
                    <tr>
                        <th>Egresado</th>
                        <th>Vacante Aplicada</th>
                        <th>Fecha de Postulación</th>
                        <th>Estado Actual</th>
                        <th style="width: 150px; text-align: center;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
            <div class="form-button-group" style="text-align: right; border-top: none; margin-top: 15px;">
                <a href="?modulo=Empresas&opcion=empresa_vacantes" id="link_ver_todas_postulaciones" class="link-ver-mas">Ver todas las vacantes &rarr;</a>
            </div>
        </div>

    </div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>