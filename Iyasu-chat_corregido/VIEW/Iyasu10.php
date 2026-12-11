<?php
session_start();
// Asegúrate de que esta ruta sea correcta para tu archivo de conexión
include_once "../CONTROLLER/conexion.php";

if (!isset($_SESSION['id_profesional'])) {
    header("Location: Iyasu6.php");
    exit();
}
$profesional_id = $_SESSION['id_profesional'];

// Obtener el estado actual de disponibilidad general del profesional
$esta_disponible = 1; // Valor por defecto en caso de error o no encontrado
if (isset($conexion) && $conexion instanceof mysqli) {
    $stmt_disponibilidad = $conexion->prepare("SELECT esta_disponible_para_citas FROM profesional WHERE id_usuario = ?");
    if ($stmt_disponibilidad) {
        $stmt_disponibilidad->bind_param("i", $profesional_id);
        $stmt_disponibilidad->execute();
        $stmt_disponibilidad->bind_result($esta_disponible);
        $stmt_disponibilidad->fetch();
        $stmt_disponibilidad->close();
    } else {
        error_log("Error al preparar la consulta de disponibilidad en Iyasu10.php: " . $conexion->error);
    }
} else {
    error_log("Error: La conexión a la base de datos no está disponible en Iyasu10.php.");
}

// Cargar los horarios guardados del profesional desde la BD
$horarios_guardados = [];
if (isset($conexion) && $conexion instanceof mysqli) {
    $stmt_horarios = $conexion->prepare("SELECT dia_semana, hora_inicio, hora_fin FROM disponibilidad_profesional WHERE id_profesional = ? ORDER BY FIELD(dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), hora_inicio");
    if ($stmt_horarios) {
        $stmt_horarios->bind_param("i", $profesional_id);
        $stmt_horarios->execute();
        $result_horarios = $stmt_horarios->get_result();
        while ($fila = $result_horarios->fetch_assoc()) {
            $horarios_guardados[] = $fila;
        }
        $stmt_horarios->close();
    } else {
        error_log("Error al cargar horarios en Iyasu10.php: " . $conexion->error);
    }
}

// Cargar datos del perfil completo del profesional (para pre-llenar el formulario de perfil)
$perfil_data = [
    'nickname' => '',
    'correo_electronico' => '',
    'tipo_documento' => '',
    'documento' => '',
    'estado' => 'activo', // Default
    'nombres' => '',
    'apellidos' => '',
    'domicilio' => '',
    'telefono' => '',
    'especialidad' => '',
    'cargo' => '',
    'jornada' => '',
    'num_licencia' => ''
];
if (isset($conexion) && $conexion instanceof mysqli) {
    $stmt_perfil = $conexion->prepare("
        SELECT u.nickname, u.correo_electronico, u.tipo_documento, u.documento, u.estado,
               p.nombres, p.apellidos, p.domicilio, p.telefono, p.especialidad, p.cargo, p.jornada, p.num_licencia
        FROM usuario u
        LEFT JOIN profesional p ON u.id_usuario = p.id_usuario
        WHERE u.id_usuario = ? AND u.rol = 'profesional'
    ");
    if ($stmt_perfil) {
        $stmt_perfil->bind_param("i", $profesional_id);
        $stmt_perfil->execute();
        $result_perfil = $stmt_perfil->get_result();
        if ($fila_perfil = $result_perfil->fetch_assoc()) {
            // Asegúrate de que los campos numéricos que vienen como '0' o texto vacíos se interpreten como vacío en el formulario
            foreach ($fila_perfil as $key => $value) {
                if ($value === '0' || $value === '' || is_null($value)) {
                    $perfil_data[$key] = '';
                } else {
                    $perfil_data[$key] = $value;
                }
            }
        }
        $stmt_perfil->close();
    } else {
        error_log("Error al cargar perfil en Iyasu10.php: " . $conexion->error);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Iyasu para profesionales</title>
    <link rel="stylesheet" href="../ASSETS/CSS/estilo10.css">
    <link rel="icon" type="image/png" href="../ASSETS/IMG/Logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos adicionales para las nuevas funcionalidades */
        .cita-acciones {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        
        .btn-completar, .btn-recomendaciones, .btn-historia {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }
        
        .btn-completar {
            background-color: #28a745;
            color: white;
        }
        
        .btn-completar:hover {
            background-color: #218838;
        }
        
        .btn-recomendaciones {
            background-color: #17a2b8;
            color: white;
        }
        
        .btn-recomendaciones:hover {
            background-color: #138496;
        }
        
        .btn-historia {
            background-color: #6f42c1;
            color: white;
        }
        
        .btn-historia:hover {
            background-color: #5a359c;
        }
        
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        
        .modal-content {
            background: white;
            padding: 25px;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .large-modal {
            max-width: 800px;
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
        
        .btn-info {
            background-color: #17a2b8;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .btn-info:hover {
            background-color: #138496;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .cita-info {
            flex: 1;
        }
        
        .historia-clinica-section {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
    </style>
</head>
<body>
<header>
        <div class="header-container">
            <div class="logo-titulo">
                <div class="circle">
                    <a href="../VIEW/Iyasu1.php">
                        <img src="../ASSETS/IMG/Logo.png" alt="Logo">
                    </a>
                </div>
                <div class="titulo">
                    <a href="../VIEW/Iyasu1.php">
                        <h1>Iyasu para profesionales</h1>
                    </a>
                </div>
            </div>
    <div style="display: flex; gap: 10px; align-items: center;">
        <button id="btn-send-reminder">Enviar Recordatorio</button>
        <button id="btn-logout" class="btn-secondary" style="background: var(--color-accent-pink);">
            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
        </button>
    </div>
</header>
    <nav>
    <button class="tab-btn active" data-target="solicitudes">Solicitudes de Citas</button>
    <button class="tab-btn" data-target="agenda">Agenda</button>
    <button class="tab-btn" data-target="perfil">Perfil y Disponibilidad</button>
    <button class="tab-btn" type="button" onclick="location.href='vistas-chat/usuarios.php'">Chat con Paciente</button>
    <button class="tab-btn" data-target="mis-pacientes">Mis Pacientes</button> <!-- Unificada -->
    <button class="tab-btn" data-target="publicaciones">Crear Publicación</button>
    <button class="tab-btn" data-target="muro">Muro</button>
    <button class="tab-btn" data-target="historias-clinicas">Historias Clínicas</button>
</nav>
    <main>
        <section id="solicitudes" class="active">
            <h2>Solicitudes de Citas Entrantes</h2>
            <ul id="lista-solicitudes">
                <li>Cargando solicitudes...</li>
            </ul>
        </section>

        <section id="agenda">
            <h2>Agenda</h2>
            <h3>Citas Próximas</h3>
            <ul id="citas-proximas"><li>Cargando citas próximas...</li></ul>
            <h3>Citas Pendientes</h3>
            <ul id="citas-pendientes"><li>Cargando citas pendientes...</li></ul>
            <h3>Citas Cumplidas</h3>
            <ul id="citas-cumplidas"><li>Cargando citas cumplidas...</li></ul>
        </section>

        <section id="perfil">
            <h2>Perfil Profesional y Disponibilidad</h2>
            <div id="perfil-msg" class="message-area" style="margin-top: 10px;"></div>

            <form id="editSpecialistForm" style="margin-top: 20px; border: 1px solid #ccc; padding: 15px; border-radius: 8px;">
    <h3>Mi perfil</h3>
    <input type="hidden" id="editSpecialistId" value="<?php echo htmlspecialchars($profesional_id); ?>" />

            <!-- Agregar este div para mensajes -->
    <div id="perfil-edit-msg" class="message-area" style="margin-bottom: 15px;"></div>

                <div class="photo-upload-card" style="max-width: 300px; margin: 0 auto;">
    <h3><i class="fas fa-camera"></i> Foto de Perfil</h3>
    
    <div class="profile-img-container" style="width: 150px; height: 150px; margin: 0 auto 15px;">
        <img id="profileImgPreview" src="../ASSETS/IMG/Foto predeterminada.png" 
             alt="Foto de Perfil" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%; border: 3px solid var(--color-primary-blue);">
    </div>
    
    <div class="upload-controls" style="text-align: center;">
        <label for="fileFotoPerfil" class="btn-secondary" style="display: inline-block; margin-bottom: 10px; cursor: pointer;">
            <i class="fas fa-edit"></i> Cambiar Foto
        </label>
        <input type="file" id="fileFotoPerfil" name="foto_perfil" accept="image/jpeg, image/png" style="display: none;">
        <button type="button" id="btnSubirFoto" class="btn-primary" disabled style="width: 100%;">
            <i class="fas fa-cloud-upload-alt"></i> Subir Foto
        </button>
    </div>
    <p id="mensajeFotoPerfil" style="font-size: 0.85rem; margin-top: 10px; text-align: center;"></p>
</div>

                    <h4>Datos de perfil</h4>
    
     <label for="editProfesionalNombres">Nombres:</label>
<input type="text" id="editProfesionalNombres" required maxlength="50" 
       pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" 
       title="Solo se permiten letras y espacios" 
       onkeypress="return soloLetras(event)"
       onpaste="return false"
       value="<?php echo htmlspecialchars($perfil_data['nombres']); ?>" />

    <label for="editProfesionalApellidos">Apellidos:</label>
<input type="text" id="editProfesionalApellidos" maxlength="50" 
       pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" 
       title="Solo se permiten letras y espacios"
       onkeypress="return soloLetras(event)"
       onpaste="return false"
       value="<?php echo htmlspecialchars($perfil_data['apellidos']); ?>" />


    <label for="editSpecialistNickname">Nickname:</label>
    <input type="text" id="editSpecialistNickname" value="<?php echo htmlspecialchars($perfil_data['nickname']); ?>" readonly style="background-color: #f5f5f5;" />

    <label for="editSpecialistTipoDoc">Tipo de Documento:</label>
    <select id="editSpecialistTipoDoc" required disabled style="background-color: #f5f5f5;">
        <option value="">Seleccione</option>
        <option value="CC" <?php echo ($perfil_data['tipo_documento'] == 'CC') ? 'selected' : ''; ?>>Cédula de Ciudadanía</option>
        <option value="TI" <?php echo ($perfil_data['tipo_documento'] == 'TI') ? 'selected' : ''; ?>>Tarjeta de Identidad</option>
        <option value="CE" <?php echo ($perfil_data['tipo_documento'] == 'CE') ? 'selected' : ''; ?>>Cédula de Extranjería</option>
        <option value="PA" <?php echo ($perfil_data['tipo_documento'] == 'PA') ? 'selected' : ''; ?>>Pasaporte</option>
        <option value="RC" <?php echo ($perfil_data['tipo_documento'] == 'RC') ? 'selected' : ''; ?>>Registro Civil</option>
    </select>

    <label for="editSpecialistDocNum">Número de Documento:</label>
    <input type="number" id="editSpecialistDocNum" value="<?php echo htmlspecialchars($perfil_data['documento']); ?>" readonly style="background-color: #f5f5f5;" />

<label for="editSpecialistEmail">Email:</label>
<div class="email-with-button-container">
    <div class="email-input-wrapper">
        <input type="email" id="editSpecialistEmail" required maxlength="100" 
               value="<?php echo htmlspecialchars($perfil_data['correo_electronico']); ?>" 
               readonly class="email-input-full" />
    </div>
    <small style="color: var(--color-text-light); font-size: 0.85rem;">
        Para cambiar tu email, haz clic en el botón "Cambiar"
    </small>
        <button type="button" id="btnCambiarEmail" class="btn-secondary" style="white-space: nowrap; padding: 10px 15px;">
        <i class="fas fa-edit"></i> Cambiar
    </button>
</div>

<label for="editProfesionalDomicilio">Domicilio:</label>
<input type="text" id="editProfesionalDomicilio" maxlength="100" pattern="[A-Za-z0-9áéíóúÁÉÍÓÚñÑ\s#\-\.]+" title="Formato de dirección válido" 
       value="<?php echo htmlspecialchars($perfil_data['domicilio']); ?>" 
       style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 15px;" />

<label for="editProfesionalTelefono">Teléfono:</label>
<input type="tel" id="editProfesionalTelefono" maxlength="10" pattern="[0-9]+" 
       title="Solo se permiten números" 
       onkeypress="return soloNumeros(event)"
       onpaste="return false"
       value="<?php echo htmlspecialchars($perfil_data['telefono']); ?>" 
       style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 15px;" />

<label for="editProfesionalEspecialidad">Especialidad:</label>
<input type="text" id="editProfesionalEspecialidad" required maxlength="100" 
       pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" 
       title="Solo se permiten letras y espacios"
       onkeypress="return soloLetras(event)"
       onpaste="return false"
       value="<?php echo htmlspecialchars($perfil_data['especialidad']); ?>" 
       style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 15px;" />

<label for="editProfesionalCargo">Cargo:</label>
<input type="text" id="editProfesionalCargo" maxlength="100" 
       pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" 
       title="Solo se permiten letras y espacios"
       onkeypress="return soloLetras(event)"
       onpaste="return false"
       value="<?php echo htmlspecialchars($perfil_data['cargo']); ?>" 
       style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 15px;" />

<label for="editProfesionalJornada">Jornada:</label>
<input type="text" id="editProfesionalJornada" maxlength="100" 
       pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" 
       title="Solo se permiten letras y espacios"
       onkeypress="return soloLetras(event)"
       onpaste="return false"
       value="<?php echo htmlspecialchars($perfil_data['jornada']); ?>" 
       style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 15px;" />

<label for="editProfesionalLicencia">Número de Licencia:</label>
<input type="number" id="editProfesionalLicencia" 
       value="<?php echo htmlspecialchars($perfil_data['num_licencia']); ?>" 
       style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; margin-bottom: 15px;" />

<button type="submit" style="margin-top: 15px; padding: 12px 30px; width: 100%;" class="btn-primary">
    <i class="fas fa-save"></i> Guardar Cambios del Perfil
</button>
</form>

<!-- Modal para cambio de email -->
<div id="modalCambioEmail" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
    <div class="modal-content" style="background: white; padding: 25px; border-radius: 10px; width: 90%; max-width: 500px;">
        <h3 style="margin-top: 0; color: var(--color-primary-blue);">
            <i class="fas fa-envelope"></i> Cambiar Correo Electrónico
        </h3>
        
        <form id="formCambioEmail">
            <div class="form-group">
                <label for="nuevoEmail" style="display: block; margin-bottom: 5px; font-weight: 600;">Nuevo Correo Electrónico:</label>
                <input type="email" id="nuevoEmail" required maxlength="100" 
                       placeholder="Ingresa tu nuevo correo electrónico"
                       style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" />
            </div>
            
            <div id="mensajeCambioEmail" class="message-area" style="margin: 15px 0; min-height: 20px; font-size: 14px;"></div>
            
            <div class="modal-actions" style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" class="btn-secondary" onclick="cerrarModalCambioEmail()" style="padding: 10px 20px;">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="submit" class="btn-primary" style="padding: 10px 20px;">
                    <i class="fas fa-paper-plane"></i> Solicitar Cambio
                </button>
            </div>
        </form>
    </div>
</div>
            <div style="margin-top: 30px; border: 1px solid #ccc; padding: 15px; border-radius: 8px;">
                <h3>Disponibilidad General para Citas</h3>
                <p style="display: flex; align-items: center; justify-content: space-between;">
                    Estado: <strong id="estado-disponibilidad-texto"><?php echo ($esta_disponible) ? 'Disponible' : 'No Disponible'; ?></strong>
                    <label class="switch">
                        <input type="checkbox" id="toggle-disponibilidad" <?php echo ($esta_disponible) ? 'checked' : ''; ?>>
                        <span class="slider round"></span>
                    </label>
                </p>
                <div id="disponibilidad-msg" class="message-area" style="margin-top: 10px;"></div>

                <hr style="margin: 20px 0;">

                <h3>Disponibilidad Horaria Específica (Agenda)</h3>
                <form id="addHorarioForm">
                    <label for="horarioDia">Día:</label>
                    <select id="horarioDia" required>
                        <option value="">Seleccione el día</option>
                        <option value="Lunes">Lunes</option>
                        <option value="Martes">Martes</option>
                        <option value="Miércoles">Miércoles</option>
                        <option value="Jueves">Jueves</option>
                        <option value="Viernes">Viernes</option>
                        <option value="Sábado">Sábado</option>
                        <option value="Domingo">Domingo</option>
                    </select>
                    <label for="horarioInicio">Hora Inicio:</label>
                    <input type="time" id="horarioInicio" required />
                    <label for="horarioFin">Hora Fin:</label>
                    <input type="time" id="horarioFin" required />
                    <button type="submit" style="margin-top: 10px;">Añadir Horario</button>
                </form>

                <h4 style="margin-top: 20px;">Tus Horarios Agregados:</h4>
                <ul id="lista-horarios">
                    <li>Cargando horarios...</li>
                </ul>
            </div>

            <div class="perfil-card">
                <div class="opciones-cuenta">
                    <h3>Opciones de Cuenta</h3>
                    
                    <section id="cambiarContrasenaSection">
                        <h4><i class="fas fa-lock"></i> Cambiar Contraseña</h4>
                        <form id="formCambiarContrasena">
                            
                            <label for="currentPassword">Contraseña Actual:</label>
                            <div class="password-input-container">
                                <input type="password" id="currentPassword" name="current_password" required placeholder="Escribe tu contraseña actual" maxlength="100" />
                                <i class="fas fa-eye toggle-password" data-target="currentPassword"></i>
                            </div>
                            
                            <label for="newPassword">Nueva Contraseña:</label>
                            <div class="password-input-container">
                                <input type="password" id="newPassword" name="new_password" required placeholder="Escribe tu nueva contraseña" maxlength="100" />
                                <i class="fas fa-eye toggle-password" data-target="newPassword"></i>
                            </div>
                            
                            <label for="confirmNewPassword">Confirmar Nueva Contraseña:</label>
                            <div class="password-input-container">
                                <input type="password" id="confirmNewPassword" name="confirm_new_password" required placeholder="Repite la nueva contraseña" maxlength="100" />
                                <i class="fas fa-eye toggle-password" data-target="confirmNewPassword"></i>
                            </div>
                            
                            <button type="submit" id="btnCambiarContrasena"><i class="fas fa-key"></i> Actualizar Contraseña</button>
                        </form>
                        <p id="mensajeCambioContrasena" class="status-msg" style="margin-top: 10px; font-size: 0.9rem; font-weight: 600;"></p>
                    </section>
                    
                    <!-- En Iyasu10.php, reemplaza esta sección: -->
<section id="olvideContrasenaSection" style="margin-top: 20px;">
    <h4>¿Olvidaste tu Contraseña?</h4>
    <p style="font-size: 0.9rem;">Si no recuerdas tu contraseña, usa esta opción:</p>
    <button id="btnOlvideContrasena" type="button" class="btn-secondary">
        <i class="fas fa-question-circle"></i> Enviar Enlace de Recuperación
    </button>
    <div id="recuperarContrasenaForm" style="display: none; margin-top: 10px; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
        <form id="formRecuperacionIyasu7">
            <input type="email" id="emailRecuperar" placeholder="Email registrado" required />
            <button type="submit" id="btnRecuperar" style="margin-top: 5px;">Enviar código</button>
        </form>
        <p id="mensajeRecuperacion" class="status-msg" style="margin-top: 10px; font-size: 0.9rem; font-weight: 600;"></p>
    </div>
</section>
                    
                    <button id="inhabilitarCuenta" class="danger">
                        <i class="fas fa-user-slash"></i> Inhabilitar Cuenta
                    </button>
                </div>
            </div>
        </section>
        
        <section id="mis-pacientes">
    <h2>Mis Pacientes</h2>
    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
        <div>
            <h3>Lista de Pacientes</h3>
            <ul id="pacientes-list">
                <li>Cargando lista de pacientes...</li>
            </ul>
        </div>
        <div>
            <h3>Información del Paciente</h3>
            <div id="info-paciente-detalle" style="background: #f8f9fa; padding: 20px; border-radius: 8px; min-height: 200px;">
                <p>Selecciona un paciente para ver su información.</p>
            </div>
        </div>
    </div>
</section>

        <section id="chat">
        </section>

        <section id="publicaciones">
            <h2><i class="fas fa-edit"></i> Crear Nueva Publicación</h2>
            
            <div class="publicacion-form-container">
                <div class="publicacion-info">
                    <p><i class="fas fa-info-circle"></i> Como profesional, tus publicaciones se activan inmediatamente en el muro.</p>
                </div>
                
                <form id="formNuevaPublicacionProfesional" action="../CONTROLLER/procesar_publicacion.php" method="POST" onsubmit="return validarPublicacionProfesional(event);">
                    <div class="form-group">
                        <label for="encabezadoProfesional">Encabezado (Opcional):</label>
                        <input type="text" id="encabezadoProfesional" name="encabezado" maxlength="255" placeholder="Título opcional para tu publicación">
                    </div>
                    
                    <div class="form-group">
                        <label for="mensajeProfesional">Mensaje: *</label>
                        <textarea id="mensajeProfesional" name="mensaje" rows="6" required 
                                  placeholder="Comparte información útil, consejos, reflexiones o anuncios con la comunidad..."></textarea>
                        <div class="contador-caracteres">
                            <span id="contadorProfesional">0</span>/1000 caracteres
                        </div>
                    </div>

                    <div id="validacionPublicacionError" style="color: var(--color-error); font-weight: 600; margin-top: 10px; display: none;"></div>

                    <button type="submit" class="btn-primary">
                        <i class="fas fa-paper-plane"></i> Publicar Inmediatamente
                    </button>
                </form>
                
                <div class="publicacion-actions" style="margin-top: 20px;">
                    <button class="btn-secondary" onclick="location.href='../VIEW/Iyasu15.php'">
                        <i class="fas fa-eye"></i> Ver Muro Principal
                    </button>
                </div>
            </div>
        </section>

        <section id="muro">
            <h2>Muro - Publicaciones Pendientes de Aprobación</h2>
            <div id="muro-msg" class="message-area" style="margin-top: 10px;"></div>
            <ul id="publicaciones-muro-list">
                <li>Cargando publicaciones pendientes...</li>
            </ul>
        </section>

        <section id="historias-clinicas">
            <h2><i class="fas fa-file-medical"></i> Gestión de Historias Clínicas</h2>
            <div class="historia-clinica-section">
                <h3>Citas con Historias Clínicas</h3>
                <p>Selecciona una cita completada para gestionar la historia clínica o ver las recomendaciones.</p>
                <div id="lista-citas-historia">
                    <p>Cargando citas...</p>
                </div>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Variables PHP pasadas a JavaScript
        const profesionalId = <?php echo json_encode($profesional_id); ?>;
        const initialHorarios = <?php echo json_encode($horarios_guardados); ?>;
        const initialPerfilData = <?php echo json_encode($perfil_data); ?>;
    </script>
    <script src="../ASSETS/JS/script10.js"></script>
    <script>
        // Funcionalidades adicionales para el panel profesional
        document.addEventListener('DOMContentLoaded', function() {
            // Cargar citas para historias clínicas
            if (document.getElementById('historias-clinicas').classList.contains('active')) {
                cargarCitasHistoriaClinica();
            }
        });

       // Función para cargar citas para historias clínicas (mejorada)
async function cargarCitasHistoriaClinica() {
    const container = document.getElementById('lista-citas-historia');
    container.innerHTML = '<p><i class="fas fa-spinner fa-spin"></i> Cargando citas...</p>';

    try {
        const response = await fetch('../CONTROLLER/get_citas_profesional.php');
        const data = await response.json();

        if (data.status === 'success' && data.citas && data.citas.length > 0) {
            container.innerHTML = '';
            
            // Filtrar solo citas completadas
            const citasCompletadas = data.citas.filter(c => c.estado === 'completada');
            
            if (citasCompletadas.length === 0) {
                container.innerHTML = '<p>No hay citas completadas para gestionar historias clínicas.</p>';
                return;
            }

            citasCompletadas.forEach(cita => {
                const card = document.createElement('div');
                card.className = 'cita-card';
                card.style.border = '1px solid #ddd';
                card.style.padding = '15px';
                card.style.margin = '10px 0';
                card.style.borderRadius = '8px';
                card.style.backgroundColor = '#f9f9f9';

                // Formatear nombre completo del paciente
                const nombrePaciente = `${cita.paciente_nombre || ''} ${cita.paciente_apellido || ''}`.trim();
                
                // Crear objeto cita compatible con las funciones de modal
                const citaParaModal = {
                    id_cita: cita.id_cita,
                    id_paciente: cita.id_paciente,
                    paciente: nombrePaciente,
                    fecha_hora: `${cita.fecha} ${cita.hora}`,
                    estado: cita.estado
                };

                card.innerHTML = `
                    <div class="cita-info">
                        <h4>${nombrePaciente} - ${cita.fecha} ${cita.hora}</h4>
                        <p><strong>Estado:</strong> ${cita.estado}</p>
                    </div>
                    <div class="cita-acciones">
                        <button class="btn-recomendaciones" onclick="mostrarModalRecomendaciones(${JSON.stringify(citaParaModal).replace(/"/g, '&quot;')})">
                            <i class="fas fa-stethoscope"></i> Recomendaciones
                        </button>
                        <button class="btn-historia" onclick="mostrarModalHistoriaClinica(${JSON.stringify(citaParaModal).replace(/"/g, '&quot;')})">
                            <i class="fas fa-file-medical"></i> Historia Clínica
                        </button>
                    </div>
                `;

                container.appendChild(card);
            });
        } else {
            container.innerHTML = '<p>No hay citas disponibles.</p>';
        }
    } catch (error) {
        console.error('Error al cargar citas:', error);
        container.innerHTML = '<p>Error al cargar las citas.</p>';
    }
}
    </script>
    <script>
function soloLetras(event) {
    const charCode = event.which ? event.which : event.keyCode;
    const charStr = String.fromCharCode(charCode);
    
    // Permitir teclas de control (backspace, tab, etc.)
    if (charCode === 8 || charCode === 9 || charCode === 13 || charCode === 32) {
        return true;
    }
    
    // Solo permitir letras y espacios
    if (!/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]$/.test(charStr)) {
        event.preventDefault();
        return false;
    }
    return true;
}

// Prevenir pegado en los campos
document.addEventListener('DOMContentLoaded', function() {
    const camposSoloLetras = document.querySelectorAll('input[pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\\s]+"]');
    camposSoloLetras.forEach(campo => {
        campo.addEventListener('paste', function(e) {
            e.preventDefault();
            return false;
        });
    });
});
</script>
<script>
function soloNumeros(event) {
    const charCode = event.which ? event.which : event.keyCode;
    
    // Permitir teclas de control (backspace, tab, etc.)
    if (charCode === 8 || charCode === 9 || charCode === 13) {
        return true;
    }
    
    // Solo permitir números (0-9)
    if (charCode < 48 || charCode > 57) {
        event.preventDefault();
        return false;
    }
    return true;
}

// Prevenir pegado en el campo de teléfono
document.addEventListener('DOMContentLoaded', function() {
    const telefonoInput = document.getElementById('editProfesionalTelefono');
    if (telefonoInput) {
        telefonoInput.addEventListener('paste', function(e) {
            e.preventDefault();
            // Opcional: pegar solo números
            const pastedText = (e.clipboardData || window.clipboardData).getData('text');
            const numbersOnly = pastedText.replace(/\D/g, '');
            document.execCommand('insertText', false, numbersOnly);
            return false;
        });
    }
});
</script>
<style>
.password-input-container {
    position: relative;
    display: flex;
    align-items: center;
}

.password-input-container input {
    padding-right: 40px;
    width: 100%;
}

.toggle-password {
    position: absolute;
    right: 10px;
    cursor: pointer;
    color: #666;
}

.toggle-password:hover {
    color: #333;
}
</style>

<script>
// Función para toggle de contraseñas
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.toggle-password').forEach(icon => {
        icon.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const passwordInput = document.getElementById(targetId);
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Cambiar icono
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    });
});
</script>
</body>
</html>