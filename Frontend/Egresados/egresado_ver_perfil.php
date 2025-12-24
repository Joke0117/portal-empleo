<?php
header('Content-Type: text/html; charset=utf-8');
mb_internal_encoding('UTF-8');
ini_set('default_charset', 'UTF-8');
if (isset($pattern)) {
?>

    <link rel="stylesheet" href="modulos/egresados/portal_empleo/Egresados/css/egresado_ver_perfil.css?<?php echo time(); ?>">
    <script src="modulos/egresados/portal_empleo/Egresados/js/egresado_ver_perfil.js?<?php echo time(); ?>"></script>

    <input type="hidden" name="codigo_egresado_global" id="codigo_egresado_global" value="<?php echo $_SESSION['codigo_origen'] ?? ''; ?>">
    <input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

    <div class="contenido-principal-perfil">

        <div class="perfil-header">
            <h1 id="perfil_nombre_completo">Cargando...</h1>
            <p id="perfil_email_telefono">Cargando...</p>

            <button id="btn_buscar_vacante" aria-label="Buscar vacante">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                    <path d="M15.5 14h-.79l-.28-.27a6.471 6.471 0 0 0 1.48-5.34C15.11 5.59 12.52 3 9.5 3S3.89 5.59 3.89 8.39c0 2.8 2.59 5.39 5.61 5.39 1.61 0 3.06-.66 4.09-1.73l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z" />
                </svg>
            </button>

            <button id="btn_descargar" aria-label="Descargar">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                    <path d="M5 20h14v-2H5v2zm7-18L5.33 9h3.67v4h6V9h3.67L12 2z" />
                </svg>
            </button>

            <button id="btn_editar_perfil" aria-label="Editar">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                    <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1.003 1.003 0 0 0 0-1.42l-2.34-2.34a1.003 1.003 0 0 0-1.42 0l-1.83 1.83 3.75 3.75 1.84-1.82z" />
                </svg>
            </button>
        </div>
        <div class="perfil-seccion perfil-resumen-general">
            <div class="resumen-item">
                <strong>Aspiración Salarial</strong>
                <span id="resumen_aspiracion">Cargando...</span>
            </div>
            <div class="resumen-item">
                <strong>Experiencia Total</strong>
                <span id="resumen_experiencia_total">Cargando...</span>
            </div>
            <div class="resumen-item">
                <strong>Último Nivel Educativo</strong>
                <span id="codigo_nivel_estudio">Cargando...</span>
            </div>
        </div>
        <div class="perfil-seccion">
            <h2>Resumen Profesional</h2>
            <p id="perfil_resumen">Cargando...</p>
        </div>

        <div class="perfil-seccion">
            <h2>Experiencia Laboral</h2>
            <div id="lista_experiencia">
                <p>Cargando...</p>
            </div>
        </div>

        <div class="perfil-seccion">
            <h2>Formación Académica</h2>
            <div id="lista_formacion">
                <p>Cargando...</p>
            </div>
        </div>

        <div class="perfil-seccion">
            <h2>Datos Personales</h2>
            <div class="perfil-datos-grid">
                <div><strong>Fecha de Nacimiento:</strong> <span id="perfil_fecha_nacimiento"></span></div>
                <div><strong>Género:</strong> <span id="perfil_genero"></span></div>
                <div><strong>País de Nacimiento:</strong> <span id="perfil_pais_nacimiento"></span></div>
                <div><strong>Municipio de Nacimiento:</strong> <span id="perfil_municipio_nacimiento"></span></div>
                <div><strong>País de Residencia:</strong> <span id="perfil_pais_residencia"></span></div>
                <div><strong>Municipio de Residencia:</strong> <span id="perfil_municipio_residencia"></span></div>
                <div><strong>Teléfono Fijo:</strong> <span id="perfil_telefono_fijo"></span></div>
            </div>
        </div>

    </div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>