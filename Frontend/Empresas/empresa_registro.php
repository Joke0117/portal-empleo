<?php
if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/Empresas/css/empresa_registro.css?<?php echo time(); ?>">
<script src="modulos/egresados/portal_empleo/Empresas/js/empresa_registro.js?<?php echo time(); ?>"></script>

<div class="contenido-principal">

    <div class="seccion-principal">
        <form name="formRegistroEmpresa" id="formRegistroEmpresa" method="post">

            <div class="form-grid">
                <p>
                    <label class="req">Razón Social:</label>
                    <input type="text" name="nombre" id="nombre" maxlength="150" required>
                </p>
                <p>
                    <label class="req">Tipo Documento:</label>
                    <select name="codigo_tipo_documento" id="codigo_tipo_documento" required>
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">NIT / Documento:</label>
                    <input type="text" name="nit" id="nit" maxlength="20" required>
                </p>
                 <p>
                    <label>Representante Legal:</label>
                    <input type="text" name="representante_legal" id="representante_legal" maxlength="150">
                </p>
                 <p>
                    <label>Dirección Principal:</label>
                    <input type="text" name="direccion" id="direccion" maxlength="200">
                </p>
                <p>
                    <label>Teléfono Principal:</label>
                    <input type="text" name="telefono" id="telefono" maxlength="30">
                </p>
                 <p>
                    <label class="req">Correo Electrónico Principal:</label>
                    <input type="email" name="email" id="email" maxlength="255" required>
                </p>
                 <p>
                    <label>Página Web:</label>
                    <input type="url" name="pagina_web" id="pagina_web" maxlength="255" placeholder="https://...">
                </p>
                <p>
                    <label class="req">Sector Económico:</label>
                    <select name="codigo_sector_produccion" id="codigo_sector_produccion" required>
                         <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">País Domicilio:</label>
                    <select name="codigo_pais" id="codigo_pais_empresa" class="select-dependiente" data-dependiente-depto="codigo_departamento_empresa" required>
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">Departamento Domicilio:</label>
                    <select name="codigo_departamento" id="codigo_departamento_empresa" class="select-dependiente" data-dependiente-municipio="codigo_municipio_empresa" required>
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">Municipio Domicilio:</label>
                    <select name="codigo_municipio" id="codigo_municipio_empresa" required>
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label>Código Barrio (Opcional):</label>
                    <input type="text" name="codigo_barrio" id="codigo_barrio" placeholder="Código si aplica">
                </p>

                <p class="checkbox-group full-width">
                     <input type="checkbox" name="politica_tratamiento_aceptada" id="politica_tratamiento_aceptada" value="1" required>
                     <label class="req" for="politica_tratamiento_aceptada">Acepto la política de tratamiento de datos</label>
                 </p>
            </div>

             <div class="form-button-group">
                <button class="button_blue" type="submit" id="btn_registrar_empresa">Registrar Empresa</button>
            </div>
        </form>
    </div>

</div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>