<?php
header('Content-Type: text/html; charset=utf-8');
mb_internal_encoding('UTF-8');
ini_set('default_charset', 'UTF-8');
if (isset($pattern)) {
?>

    <link rel="stylesheet" href="modulos/egresados/portal_empleo/Egresados/css/egresado_hoja_vida.css?<?php echo time(); ?>">
    <script src="modulos/egresados/portal_empleo/Egresados/js/egresado_hoja_vida.js?<?php echo time(); ?>"></script>

    <input type="hidden" name="codigo_egresado_global" id="codigo_egresado_global" value="<?php echo $_SESSION['codigo_origen'] ?? ''; ?>">
    <input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

    <div class="contenido-principal">

        <div class="hoja-vida-seccion seccion-lectura">
            <h2>Datos del Egresado (INCA)</h2>
            <p>
                <label>Nombre Completo:</label>
                <span id="profile_nombre_lectura">Cargando...</span>
            </p>
            <p>
                <label>Documento Identidad:</label>
                <span id="profile_documento_lectura">Cargando...</span>
            </p>
        </div>

        <hr class="separador-hr">

        <div class="hoja-vida-seccion">
            <h2>Datos Personales</h2>
            <form name="formDatosPersonales" id="formDatosPersonales" method="post">
                <input type="hidden" name="codigo_perfil_dp" id="codigo_perfil_dp">

                <p>
                    <label class="req">Fecha de Nacimiento:</label>
                    <input type="date" name="fecha_nacimiento" id="fecha_nacimiento">
                </p>
                <p>
                    <label class="req">País de Nacimiento:</label>
                    <select name="codigo_pais_nacimiento" id="codigo_pais_nacimiento" class="select-dependiente" data-dependiente-depto="codigo_departamento_nacimiento">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">Departamento de Nacimiento:</label>
                    <select name="codigo_departamento_nacimiento" id="codigo_departamento_nacimiento" class="select-dependiente" data-dependiente-municipio="codigo_municipio_nacimiento">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">Municipio de Nacimiento:</label>
                    <select name="codigo_municipio_nacimiento" id="codigo_municipio_nacimiento">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">Sexo (Género):</label>
                    <select name="codigo_genero" id="codigo_genero">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">País de Residencia:</label>
                    <select name="codigo_pais_residencia" id="codigo_pais_residencia" class="select-dependiente" data-dependiente-depto="codigo_departamento_residencia">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">Departamento de Residencia:</label>
                    <select name="codigo_departamento_residencia" id="codigo_departamento_residencia" class="select-dependiente" data-dependiente-municipio="codigo_municipio_residencia">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">Municipio de Residencia:</label>
                    <select name="codigo_municipio_residencia" id="codigo_municipio_residencia">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
                <p>
                    <label class="req">Teléfono Móvil:</label>
                    <input type="text" name="telefono_movil" id="telefono_movil" maxlength="30">
                </p>
                <p>
                    <label>Teléfono Fijo:</label>
                    <input type="text" name="telefono_fijo" id="telefono_fijo" maxlength="30">
                </p>
                <p>
                    <label class="req">Correo Electrónico:</label>
                    <input type="email" name="email" id="email" maxlength="255">
                </p>
                <p>
                    <label class="req">Perfil Profesional:</label>

                    <textarea name="perfil_profesional" id="perfil_profesional" rows="3"></textarea>
                </p>
            </form>
        </div>

        <hr class="separador-hr">

        <div class="hoja-vida-seccion">
            <h2>Formación Académica</h2>
            <button class="button_green" type="button" id="btn_nueva_formacion" style="margin-bottom: 10px;">Agregar Formación</button>

            <div id="divFormFormacion" style="display: none;">
                <form name="formFormacion" id="formFormacion" method="post">
                    <input type="hidden" name="codigo_formacion" id="codigo_formacion">
                    <p>
                        <label class="req">Nivel Educativo:</label>
                    <div class="form-input-wrapper">
                        <select name="codigo_nivel_estudio" id="codigo_nivel_estudio">
                            <option value="">Seleccione...</option>
                        </select>
                    </div>
                    </p>
                    <p>
                        <label class="req">Institución</label>
                    <div class="form-input-wrapper">
                        <input type="text" id="institucion_formacion" name="institucion" class="form-control" placeholder="Nombre de la institución">
                    </div>
                    </p>
                    <p>
                        <label class="req">Título de formación académica:</label>
                    <div class="form-input-wrapper">
                        <input type="text" name="titulo" id="titulo_formacion" maxlength="200" placeholder="Titulo académico">
                    </div>
                    </p>
                    <p>
                        <label class="req">Fecha de Finalización:</label>
                    <div class="form-input-wrapper">
                        <input type="date" name="fecha_finalizacion" id="fecha_finalizacion_formacion">
                    </div>
                    </p>
                    <p>
                        <label class="req">País:</label>
                    <div class="form-input-wrapper">
                        <select name="codigo_pais" id="codigo_pais_formacion">
                            <option value="">Seleccione...</option>
                        </select>
                    </div>
                    </p>
                    <p>
                        <label class="req">Profesión (si aplica):</label>
                    <div class="form-input-wrapper">
                        <input type="text" name="profesion" id="profesion_formacion" maxlength="150" placeholder="Escriba NA si no aplica">
                    </div>
                    </p>
                    <p>
                    <div class="form-button-group">
                        <button class="button_blue" type="button" id="btn_guardar_formacion">Guardar Formación</button>
                        <button class="button_red" type="button" id="btn_cancelar_formacion">Cancelar</button>
                    </div>
                    </p>
                </form>
            </div>

            <table id="tablaFormacion" class="tabla_2">
                <thead>
                    <tr>
                        <th>Nivel Educativo</th>
                        <th>Título</th>
                        <th>Fecha Finalización</th>
                        <th>País</th>
                        <th>Profesión</th>
                        <th>Opciones</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>

        <hr class="separador-hr">

        <div class="hoja-vida-seccion">
            <h2>Experiencia Laboral</h2>

            <div class="checkbox-wrapper-experiencia">
                <input type="checkbox" id="check_sin_experiencia">
                <label for="check_sin_experiencia">No cuento con experiencia laboral</label>
            </div>

            <div id="contenedor_experiencia_laboral">
                <button class="button_green" type="button" id="btn_nueva_experiencia" style="margin-bottom: 10px;">Agregar Experiencia</button>

                <div id="divFormExperiencia" style="display: none;">
                    <form name="formExperiencia" id="formExperiencia" method="post">
                        <input type="hidden" name="codigo_experiencia" id="codigo_experiencia">
                        <p>
                            <label>Perfil (Resumen del Rol):</label>
                        <div class="form-input-wrapper">
                            <textarea name="perfil" id="perfil_experiencia" rows="3"></textarea>
                        </div>
                        </p>
                        <p>
                            <label>Nombre de la empresa:</label>
                        <div class="form-input-wrapper">
                            <input type="text" name="empresa" id="nombre_empresa" maxlength="150">
                        </div>
                        </p>
                        <p>
                            <label>Nombre del Cargo:</label>
                        <div class="form-input-wrapper">
                            <input type="text" name="nombre_cargo" id="nombre_cargo_experiencia" maxlength="150">
                        </div>
                        </p>
                        <p>
                            <label>Ocupación:</label>
                        <div class="form-input-wrapper">
                            <input type="text" name="ocupacion" id="ocupacion_experiencia" maxlength="150">
                        </div>
                        </p>
                        <p>
                            <label>País:</label>
                        <div class="form-input-wrapper">
                            <select name="codigo_pais" id="codigo_pais_experiencia" class="select-dependiente" data-dependiente-depto="codigo_departamento_experiencia">
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                        </p>
                        <p>
                            <label>Departamento:</label>
                        <div class="form-input-wrapper">
                            <select name="codigo_departamento" id="codigo_departamento_experiencia" class="select-dependiente" data-dependiente-municipio="codigo_municipio_experiencia">
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                        </p>
                        <p>
                            <label>Municipio:</label>
                        <div class="form-input-wrapper">
                            <select name="codigo_municipio" id="codigo_municipio_experiencia">
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                        </p>
                        <p>
                            <label>Fecha de Inicio:</label>
                        <div class="form-input-wrapper">
                            <input type="date" name="fecha_inicio" id="fecha_inicio_experiencia">
                        </div>
                        </p>
                        <p>
                        <div class="form-input-wrapper">
                            <label for="trabajo_actual_experiencia">Trabaja actualmente en esta empresa</label>
                            <input type="checkbox" id="trabajo_actual_experiencia">
                        </div>
                        </p>
                        <p>
                            <label>Fecha de Fin:</label>
                        <div class="form-input-wrapper">
                            <input type="date" name="fecha_finalizacion" id="fecha_fin_experiencia">
                        </div>
                        </p>
                        <p>
                            <label>Total Tiempo (Meses):</label>
                        <div class="form-input-wrapper">
                            <input type="number" name="total_meses" id="total_meses_experiencia" min="0" disabled>
                        </div>
                        </p>
                        <p>
                            <label>Funciones Principales:</label>
                        <div class="form-input-wrapper">
                            <textarea name="funciones" id="funciones_experiencia" rows="4"></textarea>
                        </div>
                        </p>
                        <p>
                        <div class="form-button-group">
                            <button class="button_blue" type="button" id="btn_guardar_experiencia">Guardar Experiencia</button>
                            <button class="button_red" type="button" id="btn_cancelar_experiencia">Cancelar</button>
                        </div>
                        </p>
                    </form>
                </div>

                <table id="tablaExperiencia" class="tabla_2">
                    <thead>
                        <tr>
                            <th>Cargo</th>
                            <th>Ocupación</th>
                            <th>País</th>
                            <th>Fecha Inicio</th>
                            <th>Fecha Fin</th>
                            <th>Opciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>

        
        <div class="hoja-vida-seccion">
            <h2>Condiciones de la oferta de mano de obra</h2>
            <form name="formCondiciones" id="formCondiciones" method="post">
                <p>
                    <label class="req">Aspiración Salarial:</label>
                    <select name="codigo_aspiracion_salarial" id="codigo_aspiracion_salarial">
                        <option value="">Seleccione...</option>
                    </select>
                </p>
            </form>
        </div>

        <div class="hoja-vida-seccion seccion-terminos">
            <div class="checkbox-wrapper-terminos">
                <input type="checkbox" id="check_acepta_terminos" name="acepta_terminos" value="1">
                <label for="check_acepta_terminos" class="req">
                    Autorizo el tratamiento de mis datos personales conforme a la <strong>Ley 1581 de 2012</strong> y al
                   <!-- class="link-normas" onclick="mostrarModalNormas()" -->
                    <a href="https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=49981" >Esquema de Operación de Servicios</a>.
                </label>
            </div>
        </div>

        <div id="modalNormas" class="modal-normas">
            <div class="modal-contenido">
                <span class="cerrar-modal" onclick="cerrarModalNormas()">&times;</span>
                <h2>Esquema de Operación de Servicios</h2>
                <p>
                    Aquí se describen los lineamientos y condiciones bajo los cuales se realiza el tratamiento de datos personales conforme a la Ley 1581 de 2012. Este esquema establece los principios de legalidad, finalidad, libertad, veracidad, acceso y seguridad en el manejo de la información.
                </p>
                <ul>
                    <li>Artículo 525: Principios generales de protección.</li>
                    <li>Artículo 526: Derechos de los titulares de datos.</li>
                    <li>Artículo 527: Obligaciones de los responsables del tratamiento.</li>
                </ul>
                <p>Para más información, consulta la normativa oficial publicada por el gobierno colombiano.</p>
            </div>
        </div>


        <div class="hoja-vida-seccion seccion-guardado-general">
            <button class="button_blue button_grande" type="button" id="btn_guardar_hoja_vida">Guardar Hoja de Vida</button>
        </div>

    </div>
<?php
} else {
    echo "Acceso no Autorizado";
}
?>