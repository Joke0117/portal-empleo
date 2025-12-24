<?php
if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/Empresas/css/empresa_perfil.css?<?php echo time(); ?>">
<script src="modulos/egresados/portal_empleo/Empresas/js/empresa_perfil.js?<?php echo time(); ?>"></script>

<input type="hidden" name="codigo_empresa_global" id="codigo_empresa_global" value="<?php echo $_SESSION['codigo_origen'] ?? ''; ?>">
<input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

<div class="contenido-principal">

    <div class="seccion-principal">
        <h2>Datos Principales</h2>
        <form name="formPerfilEmpresa" id="formPerfilEmpresa" method="post">
            <div class="form-grid">
                <p>
                    <label class="req">Razón Social:</label>
                    <input type="text" name="razon_social" id="razon_social" maxlength="150">
                </p>
                <p>
                    <label class="req">Tipo Documento:</label>
                    <select name="codigo_tipo_documento" id="codigo_tipo_documento">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">NIT / Documento:</label>
                    <input type="text" name="nit" id="nit" maxlength="20">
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
                    <label>Correo Electrónico Principal:</label>
                    <input type="email" name="email" id="email" maxlength="255">
                </p>
                 <p>
                    <label>Página Web:</label>
                    <input type="url" name="web" id="web" maxlength="255" placeholder="https://...">
                </p>
                <p>
                    <label>Sector Económico:</label>
                    <select name="codigo_sector_economico" id="codigo_sector_economico">
                         <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label>País Domicilio:</label>
                    <select name="codigo_pais" id="codigo_pais_empresa" class="select-dependiente" data-dependiente-depto="codigo_departamento_empresa">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label>Departamento Domicilio:</label>
                    <select name="codigo_departamento" id="codigo_departamento_empresa" class="select-dependiente" data-dependiente-municipio="codigo_municipio_empresa">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label>Municipio Domicilio:</label>
                    <select name="codigo_municipio" id="codigo_municipio_empresa">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                
            </div>
             <div class="form-button-group">
                <button class="button_blue" type="button" id="btn_guardar_perfil">Guardar Cambios del Perfil</button>
            </div>
        </form>
    </div>

    <hr>

    <div class="seccion-principal">
        <h2>Sedes Adicionales</h2>
        <button class="button_green" type="button" id="btn_nueva_sede" style="margin-bottom: 20px;">+ Nueva Sede</button>

        <div id="divFormSede" style="display: none;">
            <h3>Crear / Editar Sede</h3>
            <form name="formSede" id="formSede" method="post">
                <input type="hidden" name="codigo_sede" id="codigo_sede">
                <div class="form-grid-condensed">
                    <p>
                        <label class="req">Nombre Sede:</label>
                        <input type="text" name="nombre" id="nombre_sede" maxlength="100">
                    </p>
                    <p>
                        <label>País:</label>
                        <select name="codigo_pais" id="codigo_pais_sede" class="select-dependiente" data-dependiente-depto="codigo_departamento_sede">
                            <option value="">Seleccione...</option>
                        </select>
                    </p>
                    <p>
                        <label>Departamento:</label>
                        <select name="codigo_departamento" id="codigo_departamento_sede" class="select-dependiente" data-dependiente-municipio="codigo_municipio_sede">
                            <option value="">Seleccione...</option>
                        </select>
                    </p>
                    <p>
                        <label>Municipio:</label>
                        <select name="codigo_municipio" id="codigo_municipio_sede">
                            <option value="">Seleccione...</option>
                        </select>
                    </p>
                     <p>
                        <label>Dirección:</label>
                        <input type="text" name="direccion" id="direccion_sede" maxlength="200">
                    </p>
                    <p>
                        <label>Teléfono:</label>
                        <input type="text" name="telefono" id="telefono_sede" maxlength="30">
                    </p>
                </div>
                 <div class="form-button-group">
                    <button class="button_blue" type="button" id="btn_guardar_sede">Guardar Sede</button>
                    <button class="button_red" type="button" id="btn_cancelar_sede">Cancelar</button>
                </div>
            </form>
        </div>

        <table width="100%" border="0" id="tablaSedes" class="tabla_2">
            <thead>
                <tr>
                    <th>Nombre Sede</th>
                    <th>Municipio</th>
                    <th>Dirección</th>
                    <th>Teléfono</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr><td colspan="5">Cargando sedes...</td></tr>
            </tbody>
        </table>
    </div>

    <hr>

    <div class="seccion-principal">
        <h2>Funcionarios de Contacto</h2>
         <button class="button_green" type="button" id="btn_nuevo_funcionario" style="margin-bottom: 20px;">+ Nuevo Funcionario</button>

         <div id="divFormFuncionario" style="display: none;">
             <h3>Crear / Editar Funcionario</h3>
             <form name="formFuncionario" id="formFuncionario" method="post">
                 <input type="hidden" name="codigo_empresa_funcionario" id="codigo_empresa_funcionario">
                 <div class="form-grid-condensed">
                     <p>
                        <label class="req">Nombres:</label>
                        <input type="text" name="nombres" id="nombres_funcionario" maxlength="100">
                    </p>
                    <p>
                        <label class="req">Apellidos:</label>
                        <input type="text" name="apellidos" id="apellidos_funcionario" maxlength="100">
                    </p>
                    <p>
                        <label>Cargo:</label>
                        <input type="text" name="cargo" id="cargo_funcionario" maxlength="100">
                    </p>
                     <p>
                        <label class="req">Email:</label>
                        <input type="email" name="email" id="email_funcionario" maxlength="255">
                    </p>
                    <p>
                        <label>Teléfono:</label>
                        <input type="text" name="telefono" id="telefono_funcionario" maxlength="30">
                    </p>
                 </div>
                 <div class="form-button-group">
                    <button class="button_blue" type="button" id="btn_guardar_funcionario">Guardar Funcionario</button>
                    <button class="button_red" type="button" id="btn_cancelar_funcionario">Cancelar</button>
                </div>
             </form>
         </div>

         <table width="100%" border="0" id="tablaFuncionarios" class="tabla_2">
             <thead>
                 <tr>
                    <th>Nombre Completo</th>
                    <th>Cargo</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Opciones</th>
                 </tr>
             </thead>
             <tbody>
                  <tr><td colspan="5">Cargando funcionarios...</td></tr>
             </tbody>
         </table>
    </div>

</div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>