<?php
header('Content-Type: text/html; charset=utf-8');
mb_internal_encoding('UTF-8');
ini_set('default_charset', 'UTF-8');
if (isset($pattern)) {
?>

    <link rel="stylesheet" href="modulos/egresados/portal_empleo/Egresados/css/egresado_mis_postulaciones.css?<?php echo time(); ?>">
    <script src="modulos/egresados/portal_empleo/Egresados/js/egresado_mis_postulaciones.js?<?php echo time(); ?>"></script>

    <input type="hidden" name="codigo_egresado_global" id="codigo_egresado_global" value="<?php echo $_SESSION['codigo_origen'] ?? ''; ?>">
    <input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

    <div class="contenido-principal">

        <div class="seccion-principal">
            <h2>Historial de Aplicaciones</h2>

            <p id="mensaje_cargando_postulaciones">Cargando postulaciones...</p>

            <table width="100%" border="0" id="tablaMisPostulaciones" class="tabla_2" style="display: none;">
                <thead>
                    <tr>
                        <th>Vacante</th>
                        <th>Empresa</th>
                        <th>Fecha de Postulación</th>
                        <th>Estado Actual</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>

    </div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>