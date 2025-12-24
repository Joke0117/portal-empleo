<?php
if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/css/mi_archivo.css?1">
<script src="modulos/egresados/portal_empleo/js/mi_archivo.js?1"></script>

<form name="formulario" id="formulario" method="post">
    <input type="hidden" name="codigo_tabla" id="codigo_tabla">
    <p>
        <label class="req">Campo 1:</label>
        <input type="text" name="campo_1" id="campo_1">
    </p>
    <p>
        <label>Campo 2:</label>
        <input type="text" name="campo_2" id="campo_2">
    </p>
    <p>
        <button class="button_blue" type="button" id="btn_enviar">Enviar</button>
    </p>
</form>

<table width="95%" border="1" id="tabla" class="tabla_2">
    <thead>
        <tr>
            <th>Campo 1</th>
            <th>Campo 2</th>
            <th>Opciones</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Valor 1</td>
            <td>Valor 2</td>
            <td>
                <a href="#" onclick="editar(0); return false;">
                    <img src="iconos/editar.png" title="Editar" height="18px" width="18px">
                </a>
                <a href="#" onclick="eliminar(0); return false;">
                    <img src="iconos/eliminar.png" title="Eliminar" height="18px" width="18px">
                </a>
            </td>
        </tr>
    </tbody>
</table>

<?php
} else {
    echo "Acceso no Autorizado";
}
?>