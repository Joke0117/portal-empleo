<?php

if (isset($pattern)) {
    ?>
    <meta charset="UTF-8">
    <link rel="stylesheet"
        href="modulos/egresados/portal_empleo/Egresados/css/egresado_dashboard.css?<?php echo time(); ?>">
    <script src="modulos/egresados/portal_empleo/Egresados/js/egresado_dashboard.js?<?php echo time(); ?>"></script>
    <input type="hidden" name="codigo_egresado_global" id="codigo_egresado_global"
        value="<?php echo $_SESSION['codigo_origen'] ?? ''; ?>">
    <input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global"
        value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">
    <!-- En el <head> de tu PHP -->
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css' rel='stylesheet' />
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/locales/es.global.min.js'></script>
    <!--  -->
    <div class="contenido-principal dashboard-container">

        <aside class="dashboard-sidebar">
            <h3>Portal de Empleo</h3>
            <nav class="dashboard-nav">
                <ul>
                    <li>
                        <a href="pattern.php?form=2326" class="active">
                            <i class="fa fa-user"></i> Ver Mi Perfil
                        </a>
                    </li>
                    <li>
                        <a href="pattern.php?form=2308">
                            <i class="fa fa-pencil"></i> Editar Hoja de Vida
                        </a>
                    </li>
                    <li>
                        <a href="pattern.php?form=2311">
                            <i class="fa fa-search"></i> Buscar Vacantes
                        </a>
                    </li>
                    <li>
                        <a href="pattern.php?form=2323">
                            <i class="fa fa-file-text"></i> Mis Postulaciones
                        </a>
                    </li>
                    <li>
                        <a href="#" id="btn_descargar_pdf">
                            <i class="fa fa-download"></i> Descargar HV
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="sidebar-footer">
                <p>Bienvenido/a, <span id="sidebar_nombre_egresado">...</span></p>
            </div>
        </aside>

        <main class="profile-main">
            <div class="profile-grid">

                <section class="profile-col-left">
                    <div class="profile-pic-wrapper">
                        <i class="fa fa-user" id="profile_pic_icon"></i>
                    </div>
                    <h1 id="profile_nombre">Cargando...</h1>
                    <p id="profile_documento"></p>
                    <p id="profile_email"></p>

                    <div class="profile-section">
                        <h2>Sobre Mí</h2>
                        <p id="profile_sobre_mi" class="profile-content">Cargando perfil profesional...</p>
                    </div>

                    <div class="profile-section">
                        <h2> Aspiración Salarial</h2>
                        <p id="profile_aspiracion" class="profile-content">Cargando...</p>
                    </div>
                </section>

                <section class="profile-col-right">

                    <div class="profile-section">
                        <h2><i class="fa fa-briefcase"></i> Experiencia Laboral</h2>
                        <ul id="profile_lista_experiencia" class="profile-list">
                            <li>Cargando experiencias...</li>
                        </ul>
                    </div>

                    <div class="profile-section">
                        <h2><i class="fa fa-graduation-cap"></i> Educación</h2>
                        <ul id="profile_lista_educacion" class="profile-list">
                            <li>Cargando formación...</li>
                        </ul>
                    </div>

                </section>
            </div>
        </main>

        <a href="#" id="btn_solicitar_orientacion" class="help-float-button">
            <svg class="help-icon" viewBox="0 0 24 24">
                <path
                    d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10zM9 14H7v-2h2v2zm4 0h-2v-2h2v2zm4 0h-2v-2h2v2zm-8 4H7v-2h2v2zm4 0h-2v-2h2v2zm4 0h-2v-2h2v2z" />
            </svg>
        </a>

        <!-- Modal de Solicitud de Orientación -->
        <div id="modal-orientaciones" class="modal-orientaciones" style="display: none;">
            <div class="modal-orientaciones-overlay"></div>
            <div class="modal-orientaciones-contenido">
                <button class="modal-orientaciones-cerrar" aria-label="Cerrar">x</button>
                <h2>📅 Mi Calendario</h2>
                <div id="calendario-orientaciones"></div>

                <div class="proximas-citas">
                    <h3>📋 Próximas Citas</h3>
                    <ul id="lista-proximas-citas">
                        <li>Cargando citas...</li>
                    </ul>
                </div>
            </div>
        </div>
        <!-- Fin del Modal -->
    </div>

    <?php
} else {
    echo "Acceso no Autorizado";
}
?>