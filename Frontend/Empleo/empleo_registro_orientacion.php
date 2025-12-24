<?php
if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/Empleo/css/empleo_registro_orientacion.css?<?php echo time(); ?>">
<script src="modulos/egresados/portal_empleo/Empleo/js/empleo_registro_orientacion.js?<?php echo time(); ?>"></script>

<input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

<div class="contenido-principal">

    <div class="titulo-principal-wrapper">
        <h1>Orientación Impartida</h1>
    </div>

    <div class="seccion-principal">
        <form name="formRegistroOrientacion" id="formRegistroOrientacion" method="post">

            <div class="form-grid">
                <p>
                    <label class="req" for="codigo_egresado">Código Egresado:</label>
                    <input type="number" name="codigo_egresado" id="codigo_egresado" required placeholder="Ingrese el código del egresado">
                    </p>
                <p>
                    <label class="req" for="tipo">Tipo de Orientación:</label>
                    <input type="text" name="tipo" id="tipo" maxlength="50" required placeholder="Ej: Empleabilidad, Ocupacional">
                </p>
                <p>
                    <label class="req" for="modalidad">Modalidad:</label>
                    <select name="modalidad" id="modalidad" required>
                        <option value="">Seleccione...</option>
                        <option value="PRESENCIAL">Presencial</option>
                        <option value="VIRTUAL">Virtual</option>
                    </select>
                </p>
                <p>
                    <label class="req" for="fecha">Fecha y Hora:</label>
                    <input type="datetime-local" name="fecha" id="fecha" required>
                </p>
                <p class="full-width">
                    <label for="notas">Notas / Observaciones:</label>
                    <textarea name="notas" id="notas" rows="4"></textarea>
                </p>
            </div>

             <div class="form-button-group">
                <button class="button_blue" type="submit" id="btn_registrar_orientacion">Registrar Orientación</button>
            </div>
        </form>
    </div>

</div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>