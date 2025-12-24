<?php
if (isset($pattern)) {
?>

<link rel="stylesheet" href="modulos/egresados/portal_empleo/Empleo/css/empleo_remision_hv.css?<?php echo time(); ?>">
<script src="modulos/egresados/portal_empleo/Empleo/js/empleo_remision_hv.js?<?php echo time(); ?>"></script>

<input type="hidden" name="usuario_sistema_global" id="usuario_sistema_global" value="<?php echo $_SESSION['codigo_usuario'] ?? ''; ?>">

<div class="contenido-principal">

    <div class="seccion-principal">
        
        <!-- Filtros y búsqueda -->
        <div class="filtros-container">
            <!-- <div class="filtro-item filtro-estado">
                <label for="filtro_estado">Estado:</label>
                <select id="filtro_estado" class="filtro-select">
                    <option value="">Todas</option>
                    <option value="1">Aplicadas (Estado 1)</option>
                    <option value="2" selected>Preseleccionadas (Estado 2)</option>
                    <option value="3">Remitidas (Estado 3)</option>
                </select>
            </div> -->
            <div class="filtro-item filtro-buscar">
                <label for="buscar_postulante">Buscar:</label>
                <input type="text" id="buscar_postulante" placeholder="Nombre, documento, email..." class="input-buscar">
            </div>
            <div class="filtro-stats">
                <span class="stat-badge">
                    <strong id="contador_pendientes">0</strong> Pendientes
                </span>
            </div>
        </div>

        <!-- Tabla de postulaciones aplicadas -->
        <div class="tabla-wrapper">
            <table width="100%" border="0" id="tablaValidacionHV" class="tabla_2">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Egresado</th>
                        <th>Empresa</th>
                        <th>Vacante</th>
                        <th>Fecha Postulación</th>
                        <th>Experiencia Requerida</th>
                        <th style="width: 280px; text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 60px 20px;">
                            <div class="estado-carga">
                                <div class="spinner-load"></div>
                                <p>Cargando postulaciones...</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Mensaje cuando no hay datos -->
        <div id="mensaje_sin_datos" style="display: none; text-align: center; padding: 60px 20px;">
            <div style="font-size: 3rem; margin-bottom: 20px; opacity: 0.3;">📋</div>
            <h3 style="color: #64748b; font-weight: 500; margin-bottom: 10px;">No hay postulaciones pendientes</h3>
            <p style="color: #94a3b8;">Las postulaciones de los egresados aparecerán aquí para su validación.</p>
        </div>

    </div>

</div>

<!-- Modal para ver Hoja de Vida del Egresado -->
<div id="modalVerHV" class="modal">
    <div class="modal-contenido modal-grande">
        <div class="modal-header">
            <h2>📄 Hoja de Vida - <span id="nombre_egresado_modal"></span></h2>
            <button class="modal-close" id="cerrarModalHV">&times;</button>
        </div>
        <div class="modal-body" id="contenidoHV">
            <div style="text-align: center; padding: 60px;">
                <div class="spinner-load"></div>
                <p>Cargando hoja de vida...</p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="button_blue" id="btn_cerrar_hv">Cerrar</button>
        </div>
    </div>
</div>

<!-- Modal para ver Detalles de la Vacante -->
<div id="modalVerVacante" class="modal">
    <div class="modal-contenido">
        <div class="modal-header">
            <h2>💼 Detalles de la Vacante</h2>
            <button class="modal-close" id="cerrarModalVacante">&times;</button>
        </div>
        <div class="modal-body" id="contenidoVacante">
            <div style="text-align: center; padding: 60px;">
                <div class="spinner-load"></div>
                <p>Cargando información de la vacante...</p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="button_blue" id="btn_cerrar_vacante">Cerrar</button>
        </div>
    </div>
</div>

<!-- Modal para Validación y Remisión -->
<div id="modalValidacion" class="modal">
    <div class="modal-contenido">
        <div class="modal-header">
            <h2>✅ Validar y Remitir Hoja de Vida</h2>
            <button class="modal-close" id="cerrarModalValidacion">&times;</button>
        </div>
        <div class="modal-body" id="contenidoValidacion">
            
            <!-- Información del candidato -->
            <div class="info-candidato">
                <h3>Candidato</h3>
                <div class="candidato-datos">
                    <p><strong>Nombre:</strong> <span id="val_nombre_egresado">-</span></p>
                    <p><strong>Email:</strong> <span id="val_email_egresado">-</span></p>
                    <p><strong>Teléfono:</strong> <span id="val_telefono_egresado">-</span></p>
                </div>
            </div>

            <!-- Información de la vacante -->
            <div class="info-vacante">
                <h3>Vacante</h3>
                <div class="vacante-datos">
                    <p><strong>Empresa:</strong> <span id="val_empresa">-</span></p>
                    <p><strong>Cargo:</strong> <span id="val_cargo">-</span></p>
                    <p><strong>Ubicación:</strong> <span id="val_ubicacion">-</span></p>
                </div>
            </div>

            <!-- Checklist de validación -->
            <div class="validacion-checklist">
                <h3>Lista de Verificación</h3>
                <label class="check-item">
                    <input type="checkbox" id="check_experiencia" class="check-validacion">
                    <span>Cumple con la experiencia requerida</span>
                </label>
                <label class="check-item">
                    <input type="checkbox" id="check_formacion" class="check-validacion">
                    <span>Cumple con la formación académica</span>
                </label>
                <label class="check-item">
                    <input type="checkbox" id="check_competencias" class="check-validacion">
                    <span>Posee las competencias necesarias</span>
                </label>
                <label class="check-item">
                    <input type="checkbox" id="check_perfil" class="check-validacion">
                    <span>El perfil coincide con la vacante</span>
                </label>
            </div>

            <!-- Observaciones -->
            <div class="observaciones-box">
                <label for="observaciones_validacion">Observaciones de la validación:</label>
                <textarea id="observaciones_validacion" rows="4" placeholder="Añade comentarios sobre la validación (opcional)..."></textarea>
            </div>

            <!-- Resultado de validación -->
            <div class="resultado-validacion" id="resultado_validacion" style="display: none;">
                <div class="alerta-success">
                    <strong>✓ Validación completa</strong>
                    <p>Todos los requisitos han sido verificados. Puedes proceder a remitir la HV a la empresa.</p>
                </div>
            </div>

        </div>
        <div class="modal-footer">
            <button class="button_red" id="btn_rechazar_validacion">❌ Rechazar HV</button>
            <button class="button_green" id="btn_remitir_validacion" disabled>✅ Remitir a Empresa</button>
        </div>
    </div>
</div>

<!-- Modal de Rechazo -->
<div id="modalRechazo" class="modal">
    <div class="modal-contenido modal-pequeno">
        <div class="modal-header">
            <h2>❌ Rechazar Hoja de Vida</h2>
            <button class="modal-close" id="cerrarModalRechazo">&times;</button>
        </div>
        <div class="modal-body">
            <div class="alerta-warning">
                <strong>⚠️ Atención</strong>
                <p>Esta HV será rechazada y NO será remitida a la empresa. El egresado será notificado.</p>
            </div>
            <label for="motivo_rechazo" style="margin-top: 20px; display: block;">
                <strong>Motivo del rechazo:</strong> <span style="color: #dc3545;">*</span>
            </label>
            <textarea id="motivo_rechazo" rows="4" placeholder="Ejemplo: No cumple con los años de experiencia requeridos..." required></textarea>
        </div>
        <div class="modal-footer">
            <button class="button_blue" id="btn_cancelar_rechazo">Cancelar</button>
            <button class="button_red" id="btn_confirmar_rechazo">Confirmar Rechazo</button>
        </div>
    </div>
</div>

<?php
} else {
    echo "Acceso no Autorizado";
}
?>