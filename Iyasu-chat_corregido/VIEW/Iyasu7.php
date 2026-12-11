<?php
session_start();
// Asegúrate de que esta comprobación sea robusta.
if (!isset($_SESSION['id_paciente'])) {
    header("Location: Iyasu6.php");
    exit();
}
$id_paciente_sesion = $_SESSION['id_paciente'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iyasu para pacientes</title>

    <link rel="stylesheet" href="../ASSETS/CSS/estilo7.css">
    <link rel="icon" type="image/png" href="../ASSETS/IMG/Logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"> 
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
                        <h1>Iyasu para pacientes</h1>
                    </a>
                </div>
            </div>
            <div class="header-actions"> 
                <button id="btnVerChats" type="button" onclick="location.href='vistas-chat/usuarios.php'">
                    <i class="fas fa-comments"></i> Chats
                </button>
                <button id="btnCerrarSesion" type="button" onclick="location.href='../CONTROLLER/logout.php'">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </button>
            </div>
        </div>
    </header>

    <nav>
        <button class="tab-btn active" data-target="perfil-agenda">
            <i class="fas fa-home"></i> Mi Perfil y Agenda
        </button>
        <button class="tab-btn" data-target="solicitarCita" id="tabSolicitarCita">
            <i class="fas fa-calendar-plus"></i> Solicitar Cita
        </button>
        <button class="tab-btn" data-target="citas">
            <i class="fas fa-notes-medical"></i> Mis Citas
        </button>
        <button class="tab-btn" data-target="muro">
            <i class="fas fa-chalkboard"></i> Muro
        </button>
    </nav>

    <main>
        <section id="perfil-agenda" class="content-section active">
            
            <div class="agenda-layout">
                <div class="perfil-card">
                    <h2><i class="fas fa-user-circle"></i> Mi Perfil</h2>
                    <p id="perfilWarning" class="obligatorio-warning" style="display: none;">
                        ⚠️ Todos los campos son <b>obligatorios</b> para solicitar una cita.
                    </p>
                    <form id="formPerfil">
                        
                        <label for="nombrePaciente">Nombres: *</label>
                        <input type="text" id="nombrePaciente" name="nombres" placeholder="Escribe tus nombres" required 
                            maxlength="50" pattern="[A-Za-zñÑáéíóúÁÉÍÓÚ\s]+" title="Solo letras y espacios." />

                        <label for="apellidosPaciente">Apellidos: *</label>
                        <input type="text" id="apellidosPaciente" name="apellidos" placeholder="Escribe tus apellidos" required 
                            maxlength="50" pattern="[A-Za-zñÑáéíóúÁÉÍÓÚ\s]+" title="Solo letras y espacios." />

                        <label for="nicknamePaciente">Nickname:</label>
                        <input type="text" id="nicknamePaciente" name="nickname" disabled placeholder="Nombre de usuario" />

                        <label for="tipoDocumentoPaciente">Tipo de Documento:</label>
                        <input type="text" id="tipoDocumentoPaciente" name="tipo_documento" disabled placeholder="TI, CC, etc." />
                        
                        <label for="documentoPaciente">Número de Documento:</label>
                        <input type="text" id="documentoPaciente" name="documento" disabled placeholder="Número de documento" />

                        <label for="emailPaciente">Email: *</label>
                        <input type="email" id="emailPaciente" name="correo_electronico" placeholder="Escribe tu correo electrónico" required 
                            maxlength="100" />

                        <label for="telefonoPaciente">Teléfono: *</label>
                        <input type="tel" id="telefonoPaciente" name="telefono" placeholder="Escribe tu teléfono de contacto" required 
                            maxlength="10" pattern="\d{10}" title="Solo números, 10 dígitos." /> 

                        <label for="fechaNacimientoPaciente">Fecha de Nacimiento: *</label>
                        <input type="date" id="fechaNacimientoPaciente" name="fecha_nacimiento" required />
                        
                        <label for="edadPaciente">Edad:</label>
                        <input type="text" id="edadPaciente" disabled placeholder="Edad" />

                        <label for="domicilioPaciente">Domicilio: *</label>
<input type="text" id="domicilioPaciente" name="domicilio" placeholder="Escribe tu dirección de domicilio" required 
    maxlength="100" title="Letras, números, y caracteres básicos de dirección."/>

                        <label for="cursoPaciente">Curso: *</label>
                        <select id="cursoPaciente" name="curso" required>
                            <option value="">Seleccione un curso</option>
                            <option value="9">Noveno</option><option value="10">Décimo</option><option value="11">Once</option>
                        </select>

                        <label for="jornadaPaciente">Jornada: *</label>
                        <select id="jornadaPaciente" name="jornada" required>
                            <option value="">Selecciona una jornada</option>
                            <option value="Mañana">Mañana</option>
                            <option value="Tarde">Tarde</option>
                            <option value="Fines de Semana">Fines de Semana</option>
                        </select>

                        <label for="nombreAcudiente">Nombre Acudiente: *</label>
                        <input type="text" id="nombreAcudiente" name="nombre_acudiente" placeholder="Escribe el nombre de tu acudiente" required 
                            maxlength="100" pattern="[A-Za-zñÑáéíóúÁÉÍÓÚ\s]+" title="Solo letras y espacios."/>

                        <label for="telefonoAcudiente">Teléfono Acudiente: *</label>
                        <input type="tel" id="telefonoAcudiente" name="telefono_acudiente" placeholder="Escribe el teléfono de tu acudiente" required 
                            maxlength="10" pattern="\d{10}" title="Solo números, 10 dígitos." />
                        
                        <button type="submit" id="btnGuardarPerfil"><i class="fas fa-save"></i> Guardar Perfil</button>
                    </form>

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
                            
                            <section id="olvideContrasenaSection" style="margin-top: 20px;">
                                <h4>¿Olvidaste tu Contraseña?</h4>
                                <p style="font-size: 0.9rem;">Si no recuerdas tu contraseña, usa esta opción:</p>
                                <button id="btnOlvideContrasena" type="button" class="btn-secondary">
    <i class="fas fa-question-circle"></i> Enviar Enlace de Recuperación
</button>
                                <div id="recuperarContrasenaForm" style="display: none; margin-top: 10px; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                                    <form id="formRecuperacionIyasu7">
                                        <input type="email" id="emailRecuperar" placeholder="Ingresa tu email registrado" maxlength="100" required />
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

                </div>

                <div class="agenda-card">
                    <h2><i class="fas fa-calendar-check"></i> Mi Agenda</h2>

                <div class="photo-upload-card">
    <h3><i class="fas fa-camera"></i> Foto de Perfil</h3>
    
    <!-- Botón de subir foto MOVIDO ARRIBA del contenedor -->
    <div class="upload-controls-top">
        <label for="fileFotoPerfil" class="upload-icon" title="Cambiar Foto">
            <i class="fas fa-edit"></i> Cambiar Foto
        </label>
    </div>
    
    <!-- Contenedor de la imagen (sin el botón dentro) -->
    <div class="profile-img-container">
        <img id="profileImgPreview" src="/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png" alt="Foto de Perfil">
    </div>
    
    <form id="formFotoPerfil" enctype="multipart/form-data">
        <input type="file" id="fileFotoPerfil" name="foto_perfil" accept="image/jpeg, image/png" required style="display: none;">
        <button type="submit" id="btnSubirFoto" class="btn-primary" disabled>
            <i class="fas fa-cloud-upload-alt"></i> Subir Foto
        </button>
        <p id="mensajeFotoPerfil" style="font-size: 0.85rem; margin-top: 10px;"></p>
    </form>
</div>

                    <div class="agenda-section">
                        <h3>Recordatorios</h3>
                        <ul id="recordatorios">
                            </ul>
                    </div>

                    <div class="agenda-section">
                        <h3>Citas Completadas</h3>
                        <ul id="citasCompletadas">
                            </ul>
                    </div>

                <!-- NUEVA SECCIÓN: Recomendaciones -->
<div class="agenda-section">
    <h3><i class="fas fa-stethoscope"></i> Recomendaciones</h3>
    <div id="recomendaciones">
        <p><i class="fas fa-spinner fa-spin"></i> Cargando recomendaciones...</p>
    </div>
</div>

                </div>
            </div>
        </section>

<section id="muro" class="content-section">
    <h2>Muro</h2> 

    <div id="modalNuevaPublicacion" class="modal">
        <div class="modal-contenido">
            <h3>Crear Nueva Publicación</h3>
            <p>Comparte tus experiencias. Todas las publicaciones de pacientes son revisadas por un especialista antes de ser activadas.</p>
            
            <form id="formNuevaPublicacion" action="../CONTROLLER/procesar_publicacion.php" method="POST" onsubmit="return validarPublicacion(event);"> 
    
    <div class="form-group">
        <label for="encabezado">Encabezado (Opcional):</label>
        <input type="text" id="encabezado" name="encabezado" maxlength="255">
    </div>
    
    <div class="form-group">
        <label for="mensaje">Mensaje:</label>
        <textarea id="mensaje" name="mensaje" rows="5" required></textarea>
    </div>

    <div id="validacionMuroError" style="color: var(--color-error); font-weight: 600; margin-top: 10px; display: none;"></div>

    <button type="submit" class="btn-primary enviar-muro-btn">Enviar para Aprobación</button> 
</form>
            
            <button id="btnMuroSimple" class="btn-muro-simple">
                <a href="../VIEW/Iyasu15.php">Ir al muro</a>
            </button>
        </div>
    </div>
</section>

        <section id="solicitarCita" class="content-section">
            <h2><i class="fas fa-search-medical"></i> 1. Selecciona Fecha y Hora</h2>
            <div class="cita-paso1">
                <label for="fechaCita">Fecha: *</label>
                <input type="date" id="fechaCita" min="" required />
                <label for="horaCita">Hora: *</label>
                <select id="horaCita" disabled required>
                    <option value="">Seleccione una fecha</option>
                </select>
                <button id="btnBuscarEspecialistas" disabled>
                    <i class="fas fa-search"></i> Buscar Especialistas Disponibles
                </button>
            </div>

            <h2 id="tituloPaso2" style="display: none;"><i class="fas fa-user-md"></i> 2. Selecciona un Especialista Disponible</h2>
            <div id="listaEspecialistasDisponibles">
                <p id="mensajeEspecialistas">Selecciona fecha y hora para buscar disponibilidad.</p>
            </div>
        </section>

        <section id="citas" class="content-section">
            <div class="citas-container">
                <div class="citas-list">
                    <h2><i class="fas fa-clock"></i> Citas Pendientes</h2>
                    <ul id="citasPendientes">
                        </ul>
                </div>
                <div class="citas-list">
                    <h2><i class="fas fa-history"></i> Historial de Citas</h2>
                    <ul id="listaCitas">
                        </ul>
                </div>
            </div>
        </section>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../ASSETS/JS/script7.js"></script>
</body>
</html>