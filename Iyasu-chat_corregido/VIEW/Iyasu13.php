<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: Iyasu6.php");
    exit;
}
$admin = $_SESSION['admin'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="icon" type="image/png" href="../ASSETS/IMG/Logo.png">
<title>Módulo Administrador - Iyasu</title>
<link rel="stylesheet" href="../ASSETS/css/estilo13.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"> 
<style>
    .error-message {
        color: red;
        font-size: 0.9em;
        margin-top: -10px;
        margin-bottom: 10px;
    }
</style>
</head>
<body>

<nav class="menu caja2">
    <button class="btn-ham">☰</button>
    <ul class="lista" id="menu-lista">
        <li class="titulo-menu menu-item"><a href="#">Panel Admin</a></li>
        
<div class="profile-pic-container">
    <?php
    // Obtener la foto de perfil del administrador actual - CORREGIDO
    $foto_perfil = '../ASSETS/IMG/Foto predeterminada.png';
    
    // Verificar si hay una foto de perfil en la sesión
    if (!empty($admin['foto_perfil_url'])) {
        $ruta_foto = $admin['foto_perfil_url'];
        
        // Si la ruta empieza con '/', quitamos la barra inicial
        if (strpos($ruta_foto, '/') === 0) {
            $ruta_foto = ltrim($ruta_foto, '/');
        }
        
        // Construir la ruta completa
        $ruta_completa = '../' . $ruta_foto;
        
        // Verificar si el archivo existe
        if (file_exists($ruta_completa)) {
            $foto_perfil = $ruta_completa;
        } else {
            // Si no existe, intentar rutas alternativas
            $rutas_alternativas = [
                '../ASSETS/UPLOADS/PROFILE_PICS/' . basename($ruta_foto),
                '../' . $ruta_foto,
                $ruta_foto
            ];
            
            foreach ($rutas_alternativas as $ruta_alt) {
                if (file_exists($ruta_alt)) {
                    $foto_perfil = $ruta_alt;
                    break;
                }
            }
        }
    }
    ?>
    <img id="profile-pic-display" src="<?php echo $foto_perfil; ?>" alt="Foto de perfil" 
         onerror="this.src='../ASSETS/IMG/Foto predeterminada.png'">
    <label for="profile-pic-upload-input" class="profile-pic-upload">+</label>
    <input type="file" id="profile-pic-upload-input" accept="image/*" style="display:none;" data-upload-url="../CONTROLLER/upload_foto_perfil_admin.php">
</div>

        <p class="welcome-message">Bienvenid@, <strong><?php echo htmlspecialchars($admin['nombre']); ?></strong></p>

        <li class="menu-item gris">
            <a href="../VIEW/Iyasu15.php" class="menu-link">Muro</a>
            <ul class="submenu">
                <li><a href="../VIEW/Iyasu15.php">Muro</a></li>
                <li><a href="#" id="openPostModal">Nueva publicación</a></li>
                <li><a href="#" id="openManagePostsModal">Gestionar publicaciones</a></li>
            </ul>
        </li>

        <li class="menu-item">
            <a href="../CONTROLLER/logout.php" class="logout-link">Cerrar sesión</a>
        </li>
    </ul>
</nav>

<h1>Módulo Administrador - Iyasu</h1>

<p class="greeting">Bienvenid@, <strong><?php echo htmlspecialchars($admin['nombre']); ?></strong></p>

<nav>
    <button id="tab-users" class="active">Usuarios</button>
    <button id="tab-patients">Pacientes</button>
    <button id="tab-admins">Administradores</button>
    <button id="tab-specialists">Especialistas</button>
    <button id="tab-reports">Reportes</button>
    <button id="tab-my-profile">Mi Perfil</button> <!-- NUEVA PESTAÑA -->
</nav>

<div class="container">

    <section id="section-users">
        <input type="text" id="searchUsers" placeholder="Buscar usuarios por nombre o correo..." class="search-bar" />
        <table>
            <thead>
                <tr>
                    <th>Nickname</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="usersTableBody">
            </tbody>
        </table>

        <form id="editUserForm" class="hidden">
            <h3>Editar Usuario General</h3>
            <input type="hidden" id="editUserId" />
            <label for="editUserName">Nickname</label>
            <input type="text" id="editUserName" required maxlength="30" />
            <label for="editUserEmail">Email</label>
            <input type="email" id="editUserEmail" required maxlength="40" />
            <span class="error-message" id="editUserEmailError" style="display:none;">Formato de correo inválido.</span>
            <label for="editUserRole">Rol</label>
            <select id="editUserRole" required>
                <option value="paciente">Paciente</option>
                <option value="profesional">Profesional</option>
                <option value="administrador">Administrador</option>
            </select>
            <label for="editUserStatus">Estado</label>
            <select id="editUserStatus" required>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
                <option value="pendiente">Pendiente</option>
            </select>
            <button type="submit">Guardar cambios</button>
            <button type="button" id="cancelEditUser">Cancelar</button>
        </form>

        <form id="newUserForm">
            <h3>Registrar nuevo usuario</h3>

            <label for="newUserName">Nickname:</label>
            <input type="text" id="newUserName" required maxlength="30">

            <label for="newUserEmail">Correo Electrónico:</label>
            <input type="email" id="newUserEmail" required maxlength="40">
            <span class="error-message" id="newUserEmailError" style="display:none;">Formato de correo inválido.</span>

            <div class="form-group">
    <label for="newUserPassword">Contraseña:</label>
    <div class="password-input-container"> 
        <input type="password" id="newUserPassword" name="password" required 
       pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[^a-zA-Z0-9\s]).{8,}" 
       title="Mínimo 8 caracteres, al menos 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial (no alfanumérico).">
        <i class="fas fa-eye toggle-password" data-target="newUserPassword"></i>
    </div>
</div>

<div class="form-group">
    <label for="confirmNewUserPassword">Confirmar Contraseña:</label>
    <div class="password-input-container">
        <input type="password" id="confirmNewUserPassword" name="confirm_password" required>
        <i class="fas fa-eye toggle-password" data-target="confirmNewUserPassword"></i>
    </div>
    <p id="passwordMismatch" class="error-message" style="display: none;">Las contraseñas no coinciden.</p>
</div>

            <label for="newUserTipoDoc">Tipo de Documento:</label>
            <select id="newUserTipoDoc" required>
                <option value="">Seleccione</option>
                <option value="CC">Cédula de Ciudadanía</option>
                <option value="TI">Tarjeta de Identidad</option>
                <option value="CE">Cédula de Extranjería</option>
                <option value="PA">Pasaporte</option>
                <option value="RC">Registro Civil</option>
                <option value="PEP">PEP</option>
                <option value="Otro">Otro</option>
            </select>

            <label for="newUserDocNum">Número de Documento:</label>
            <input type="text" id="newUserDocNum" required pattern="[0-9]+" title="Solo números." maxlength="15" />
            <span class="error-message" id="newUserDocNumError" style="display:none;">Longitud o formato de documento incorrecto.</span>

            <label for="newUserRole">Rol:</label>
            <select id="newUserRole" required>
                <option value="">Seleccione un rol</option>
                <option value="paciente">Paciente</option>
                <option value="profesional">Profesional</option>
                <option value="administrador">Administrador</option>
            </select>

            <div id="pacienteFields" class="role-fields hidden">
                <h4>Datos Específicos del Paciente (Opcional)</h4>
                <label for="newPacienteNombres">Nombres:</label>
                <input type="text" id="newPacienteNombres" maxlength="50">
                <span class="error-message" id="newPacienteNombresError" style="display:none;">Solo se permiten letras.</span>

                <label for="newPacienteApellidos">Apellidos:</label>
                <input type="text" id="newPacienteApellidos" maxlength="50">
                <span class="error-message" id="newPacienteApellidosError" style="display:none;">Solo se permiten letras.</span>

                <label for="newPacienteFechaNacimiento">Fecha de Nacimiento:</label>
                <input type="date" id="newPacienteFechaNacimiento">
                <span class="error-message" id="newPacienteFechaNacimientoError" style="display:none;">Fecha de nacimiento inválida (debe ser mayor de 8 años y no en el futuro).</span>

                <label for="newPacienteEdad">Edad:</label>
                <input type="text" id="newPacienteEdad" readonly>

                <label for="newPacienteTelefono">Teléfono:</label>
                <input type="tel" id="newPacienteTelefono" maxlength="10">

                <label for="newPacienteCurso">Curso:</label>
                <select id="newPacienteCurso">
                    <option value="">Seleccione un curso</option>
                    <option value="8">Octavo</option>
                    <option value="9">Noveno</option>
                    <option value="10">Décimo</option>
                    <option value="11">Once</option>
                </select>

                <label for="newPacienteJornada">Jornada:</label>
                <select id="newPacienteJornada">
                    <option value="">Seleccione una jornada</option>
                    <option value="Mañana">Mañana</option>
                    <option value="Tarde">Tarde</option>
                    <option value="Fines de Semana">Fines de Semana</option>
                </select>

                <label for="newPacienteDomicilio">Domicilio:</label>
                <input type="text" id="newPacienteDomicilio" maxlength="100">

                <label for="newPacienteAcudiente">Nombre Acudiente:</label>
                <input type="text" id="newPacienteAcudiente" maxlength="50">
                <span class="error-message" id="newPacienteAcudienteError" style="display:none;">Solo se permiten letras.</span>

                <label for="newPacienteTelAcudiente">Teléfono Acudiente:</label>
                <input type="tel" id="newPacienteTelAcudiente" maxlength="10">
            </div>

            <div id="profesionalFields" class="role-fields hidden">
                <h4>Datos Específicos del Profesional (Opcional)</h4>
                <label for="newProfesionalNombres">Nombres:</label>
                <input type="text" id="newProfesionalNombres" maxlength="50">
                <span class="error-message" id="newProfesionalNombresError" style="display:none;">Solo se permiten letras.</span>

                <label for="newProfesionalApellidos">Apellidos:</label>
                <input type="text" id="newProfesionalApellidos" maxlength="50">
                <span class="error-message" id="newProfesionalApellidosError" style="display:none;">Solo se permiten letras.</span>

                <label for="newProfesionalDomicilio">Domicilio:</label>
                <input type="text" id="newProfesionalDomicilio" maxlength="100">

                <label for="newProfesionalTelefono">Teléfono:</label>
                <input type="tel" id="newProfesionalTelefono" maxlength="10">

                <label for="newProfesionalEspecialidad">Especialidad:</label>
                <input type="text" id="newProfesionalEspecialidad" maxlength="50">

                <label for="newProfesionalCargo">Cargo:</label>
                <input type="text" id="newProfesionalCargo" maxlength="50">

                <label for="newProfesionalJornada">Jornada:</label>
                <select id="newProfesionalJornada">
                    <option value="">Seleccione una jornada</option>
                    <option value="Mañana">Mañana</option>
                    <option value="Tarde">Tarde</option>
                    <option value="Fines de Semana">Fines de Semana</option>
                </select>

                <label for="newProfesionalLicencia">Número de Licencia:</label>
                <input type="number" id="newProfesionalLicencia" maxlength="20">
            </div>

            <div id="administradorFields" class="role-fields hidden">
                <h4>Datos Específicos del Administrador (Opcional)</h4>
                <label for="newAdminNombres">Nombres:</label>
                <input type="text" id="newAdminNombres" maxlength="50">
                <span class="error-message" id="newAdminNombresError" style="display:none;">Solo se permiten letras.</span>

                <label for="newAdminApellidos">Apellidos:</label>
                <input type="text" id="newAdminApellidos" maxlength="50">
                <span class="error-message" id="newAdminApellidosError" style="display:none;">Solo se permiten letras.</span>

                <label for="newAdminCargo">Cargo:</label>
                <input type="text" id="newAdminCargo" maxlength="50">
            </div>

            <button type="submit">Registrar Usuario</button>
        </form>
    </section>

    <section id="section-patients" class="hidden">
        <input type="text" id="searchPatients" placeholder="Buscar pacientes por nombre o correo..." class="search-bar" />
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Documento</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="patientsTableBody">
            </tbody>
        </table>

        <form id="editPatientForm" class="hidden">
            <h3>Editar Paciente (Completo)</h3>
            <input type="hidden" id="editPatientId" />

            <label for="editPatientNickname">Nickname:</label>
            <input type="text" id="editPatientNickname" required maxlength="30">

            <label for="editPatientEmail">Correo Electrónico:</label>
            <input type="email" id="editPatientEmail" required maxlength="40">
            <span class="error-message" id="editPatientEmailError" style="display:none;">Formato de correo inválido.</span>

            <label for="editPatientTipoDoc">Tipo de Documento:</label>
            <select id="editPatientTipoDoc" required>
                <option value="">Seleccione</option>
                <option value="CC">Cédula de Ciudadanía</option>
                <option value="TI">Tarjeta de Identidad</option>
                <option value="CE">Cédula de Extranjería</option>
                <option value="PA">Pasaporte</option>
                <option value="RC">Registro Civil</option>
                <option value="PEP">PEP</option>
                <option value="Otro">Otro</option>
            </select>

            <label for="editPatientDocNum">Número de Documento:</label>
            <input type="text" id="editPatientDocNum" required pattern="[0-9]+" title="Solo números." maxlength="15" />
            <span class="error-message" id="editPatientDocNumError" style="display:none;">Longitud o formato de documento incorrecto.</span>

            <label for="editPatientStatus">Estado:</label>
            <select id="editPatientStatus" required>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
                <option value="pendiente">Pendiente</option>
            </select>

            <h4>Datos Específicos del Paciente</h4>
            <label for="editPacienteNombres">Nombres:</label>
            <input type="text" id="editPacienteNombres" maxlength="50">
            <span class="error-message" id="editPacienteNombresError" style="display:none;">Solo se permiten letras.</span>

            <label for="editPacienteApellidos">Apellidos:</label>
            <input type="text" id="editPacienteApellidos" maxlength="50">
            <span class="error-message" id="editPacienteApellidosError" style="display:none;">Solo se permiten letras.</span>

            <label for="editPacienteFechaNacimiento">Fecha de Nacimiento:</label>
            <input type="date" id="editPacienteFechaNacimiento">
            <span class="error-message" id="editPacienteFechaNacimientoError" style="display:none;">Fecha de nacimiento inválida (debe ser mayor de 8 años y no en el futuro).</span>


            <label for="editPacienteEdad">Edad:</label>
            <input type="text" id="editPacienteEdad" readonly>

            <label for="editPacienteTelefono">Teléfono:</label>
            <input type="tel" id="editPacienteTelefono" maxlength="10">

            <label for="editPacienteCurso">Curso:</label>
            <select id="editPacienteCurso">
                <option value="">Seleccione un curso</option>
                <option value="8">Octavo</option>
                <option value="9">Noveno</option>
                <option value="10">Décimo</option>
                <option value="11">Once</option>
            </select>

            <label for="editPacienteJornada">Jornada:</label>
            <select id="editPacienteJornada">
                <option value="">Seleccione una jornada</option>
                <option value="Mañana">Mañana</option>
                <option value="Tarde">Tarde</option>
                <option value="Fines de Semana">Fines de Semana</option>
            </select>

            <label for="editPacienteDomicilio">Domicilio:</label>
            <input type="text" id="editPacienteDomicilio" maxlength="100">

            <label for="editPacienteAcudiente">Nombre Acudiente:</label>
            <input type="text" id="editPacienteAcudiente" maxlength="50">
            <span class="error-message" id="editPacienteAcudienteError" style="display:none;">Solo se permiten letras.</span>

            <label for="editPacienteTelAcudiente">Teléfono Acudiente:</label>
            <input type="tel" id="editPacienteTelAcudiente" maxlength="10">

            <button type="submit">Guardar cambios Paciente</button>
            <button type="button" id="cancelEditPatient">Cancelar</button>
        </form>
    </section>

    <section id="section-admins" class="hidden">
        <input type="text" id="searchAdmins" placeholder="Buscar administradores por nombre o correo..." class="search-bar" />
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Tipo Doc.</th>
                    <th>Documento</th>
                    <th>Cargo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="adminsTableBody">
            </tbody>
        </table>

        <form id="editAdminForm" class="hidden">
            <h3>Editar Administrador (Completo)</h3>
            <input type="hidden" id="editAdminId" />

            <label for="editAdminNickname">Nickname:</label>
            <input type="text" id="editAdminNickname" required maxlength="30">

            <label for="editAdminEmail">Correo Electrónico:</label>
            <input type="email" id="editAdminEmail" required maxlength="40">
            <span class="error-message" id="editAdminEmailError" style="display:none;">Formato de correo inválido.</span>

            <label for="editAdminTipoDoc">Tipo de Documento:</label>
            <select id="editAdminTipoDoc" required>
                <option value="">Seleccione</option>
                <option value="CC">Cédula de Ciudadanía</option>
                <option value="TI">Tarjeta de Identidad</option>
                <option value="CE">Cédula de Extranjería</option>
                <option value="PA">Pasaporte</option>
                <option value="RC">Registro Civil</option>
                <option value="PEP">PEP</option>
                <option value="Otro">Otro</option>
            </select>

            <label for="editAdminDocNum">Número de Documento:</label>
            <input type="text" id="editAdminDocNum" required pattern="[0-9]+" title="Solo números." maxlength="15" />
            <span class="error-message" id="editAdminDocNumError" style="display:none;">Longitud o formato de documento incorrecto.</span>

            <label for="editAdminStatus">Estado:</label>
            <select id="editAdminStatus" required>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
                <option value="pendiente">Pendiente</option>
            </select>

            <h4>Datos Específicos del Administrador</h4>
            <label for="editAdminNombres">Nombres:</label>
            <input type="text" id="editAdminNombres" maxlength="50">
            <span class="error-message" id="editAdminNombresError" style="display:none;">Solo se permiten letras.</span>

            <label for="editAdminApellidos">Apellidos:</label>
            <input type="text" id="editAdminApellidos" maxlength="50">
            <span class="error-message" id="editAdminApellidosError" style="display:none;">Solo se permiten letras.</span>

            <label for="editAdminCargo">Cargo:</label>
            <input type="text" id="editAdminCargo" maxlength="50">

            <button type="submit">Guardar cambios Administrador</button>
            <button type="button" id="cancelEditAdmin">Cancelar</button>
        </form>
    </section>

    <section id="section-specialists" class="hidden">
        <input type="text" id="searchSpecialists" placeholder="Buscar especialistas por nombre o correo..." class="search-bar" />
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Documento</th>
                    <th>Especialidad</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="specialistsTableBody">
            </tbody>
        </table>

        <form id="editSpecialistForm" class="hidden">
            <h3>Editar Especialista (Completo)</h3>
            <input type="hidden" id="editSpecialistId" />

            <label for="editSpecialistNickname">Nickname:</label>
            <input type="text" id="editSpecialistNickname" required maxlength="30" />
            <label for="editSpecialistEmail">Email:</label>
            <input type="email" id="editSpecialistEmail" required maxlength="40" />
            <span class="error-message" id="editSpecialistEmailError" style="display:none;">Formato de correo inválido.</span>
            
            <label for="editSpecialistTipoDoc">Tipo de Documento:</label>
            <select id="editSpecialistTipoDoc" required>
                <option value="">Seleccione</option>
                <option value="CC">Cédula de Ciudadanía</option>
                <option value="TI">Tarjeta de Identidad</option>
                <option value="CE">Cédula de Extranjería</option>
                <option value="PA">Pasaporte</option>
                <option value="RC">Registro Civil</option>
                <option value="PEP">PEP</option>
                <option value="Otro">Otro</option>
            </select>
            <label for="editSpecialistDocNum">Número de Documento:</label>
            <input type="text" id="editSpecialistDocNum" required pattern="[0-9]+" title="Solo números." maxlength="15" />
            <span class="error-message" id="editSpecialistDocNumError" style="display:none;">Longitud o formato de documento incorrecto.</span>

            <label for="editSpecialistStatus">Estado:</label>
            <select id="editSpecialistStatus" required>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
                <option value="pendiente">Pendiente</option>
            </select>

            <h4>Datos Específicos del Profesional</h4>
            <label for="editProfesionalNombres">Nombres:</label>
            <input type="text" id="editProfesionalNombres" maxlength="50">
            <span class="error-message" id="editProfesionalNombresError" style="display:none;">Solo se permiten letras.</span>

            <label for="editProfesionalApellidos">Apellidos:</label>
            <input type="text" id="editProfesionalApellidos" maxlength="50">
            <span class="error-message" id="editProfesionalApellidosError" style="display:none;">Solo se permiten letras.</span>

            <label for="editProfesionalDomicilio">Domicilio:</label>
            <input type="text" id="editProfesionalDomicilio" maxlength="100">

            <label for="editProfesionalTelefono">Teléfono:</label>
            <input type="tel" id="editProfesionalTelefono" maxlength="10">

            <label for="editProfesionalEspecialidad">Especialidad:</label>
            <input type="text" id="editProfesionalEspecialidad" maxlength="50">

            <label for="editProfesionalCargo">Cargo:</label>
            <input type="text" id="editProfesionalCargo" maxlength="50">

            <label for="editProfesionalJornada">Jornada:</label>
            <input type="text" id="editProfesionalJornada" maxlength="100">

            <label for="editProfesionalLicencia">Número de Licencia:</label>
            <input type="number" id="editProfesionalLicencia" maxlength="20">

            <button type="submit">Guardar cambios Especialista</button>
            <button type="button" id="cancelEditSpecialist">Cancelar</button>
        </form>
    </section>

<section id="section-my-profile" class="hidden">
    <h2>Mi Perfil de Administrador</h2>
    <div id="perfil-msg" class="message-area" style="margin-top: 10px;"></div>

    <form id="editMyAdminForm" style="margin-top: 20px; border: 1px solid #ccc; padding: 15px; border-radius: 8px;">
        <h3>Mis Datos Personales</h3>
        
        <!-- Mensajes de perfil -->
        <div id="perfil-edit-msg" class="message-area" style="margin-bottom: 15px;"></div>

        <!-- Foto de perfil -->
        <div class="photo-upload-card" style="max-width: 300px; margin: 0 auto;">
            <h3><i class="fas fa-camera"></i> Foto de Perfil</h3>
            
            <div class="profile-img-container" style="width: 150px; height: 150px; margin: 0 auto 15px;">
                <img id="myProfileImgPreview" src="<?php echo $foto_perfil; ?>" 
                     alt="Foto de Perfil" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%; border: 3px solid var(--color-primary-blue);">
            </div>
            
            <div class="upload-controls" style="text-align: center;">
                <label for="fileMyFotoPerfil" class="btn-secondary" style="display: inline-block; margin-bottom: 10px; cursor: pointer;">
                    <i class="fas fa-edit"></i> Cambiar Foto
                </label>
                <input type="file" id="fileMyFotoPerfil" name="foto_perfil" accept="image/jpeg, image/png" style="display: none;">
                <button type="button" id="btnSubirMyFoto" class="btn-primary" disabled style="width: 100%;">
                    <i class="fas fa-cloud-upload-alt"></i> Subir Foto
                </button>
            </div>
            <p id="mensajeMyFotoPerfil" style="font-size: 0.85rem; margin-top: 10px; text-align: center;"></p>
        </div>

        <!-- Campos del formulario -->
        <input type="hidden" id="editMyAdminId" value="<?php echo htmlspecialchars($admin['id_usuario'] ?? ''); ?>" />

        <label for="editMyAdminNombres">Nombres:</label>
        <input type="text" id="editMyAdminNombres" required maxlength="50" 
               pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" 
               title="Solo se permiten letras y espacios" 
               value="<?php echo htmlspecialchars($admin['nombres'] ?? ''); ?>" />

        <label for="editMyAdminApellidos">Apellidos:</label>
        <input type="text" id="editMyAdminApellidos" maxlength="50" 
               pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" 
               title="Solo se permiten letras y espacios"
               value="<?php echo htmlspecialchars($admin['apellidos'] ?? ''); ?>" />

        <label for="editMyAdminNickname">Nickname:</label>
        <input type="text" id="editMyAdminNickname" value="<?php echo htmlspecialchars($admin['nickname'] ?? ''); ?>" readonly style="background-color: #f5f5f5;" />

        <label for="editMyAdminEmail">Correo Electrónico:</label>
        <div class="email-with-button-container">
            <div class="email-input-wrapper">
                <input type="email" id="editMyAdminEmail" required maxlength="100" 
                       value="<?php echo htmlspecialchars($admin['correo_electronico'] ?? ''); ?>" 
                       readonly class="email-input-full" />
            </div>
            <small style="color: var(--color-text-light); font-size: 0.85rem;">
                Para cambiar tu email, haz clic en el botón "Cambiar"
            </small>
            <button type="button" id="btnCambiarMyEmail" class="btn-secondary" style="white-space: nowrap; padding: 10px 15px;">
                <i class="fas fa-edit"></i> Cambiar
            </button>
        </div>

        <label for="editMyAdminCargo">Cargo:</label>
        <input type="text" id="editMyAdminCargo" maxlength="50" 
               value="<?php echo htmlspecialchars($admin['cargo'] ?? ''); ?>" />

        <button type="submit" style="margin-top: 15px; padding: 12px 30px; width: 100%;" class="btn-primary">
            <i class="fas fa-save"></i> Guardar Cambios del Perfil
        </button>
    </form>

    <!-- Modal para cambio de email -->
    <div id="modalMyCambioEmail" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 25px; border-radius: 10px; width: 90%; max-width: 500px;">
            <h3 style="margin-top: 0; color: var(--color-primary-blue);">
                <i class="fas fa-envelope"></i> Cambiar Correo Electrónico
            </h3>
            
            <form id="formMyCambioEmail">
                <div class="form-group">
                    <label for="nuevoMyEmail" style="display: block; margin-bottom: 5px; font-weight: 600;">Nuevo Correo Electrónico:</label>
                    <input type="email" id="nuevoMyEmail" required maxlength="100" 
                           placeholder="Ingresa tu nuevo correo electrónico"
                           style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;" />
                </div>
                
                <div id="mensajeMyCambioEmail" class="message-area" style="margin: 15px 0; min-height: 20px; font-size: 14px;"></div>
                
                <div class="modal-actions" style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn-secondary" onclick="cerrarModalMyCambioEmail()" style="padding: 10px 20px;">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn-primary" style="padding: 10px 20px;">
                        <i class="fas fa-paper-plane"></i> Solicitar Cambio
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Sección de opciones de cuenta -->
    <div class="perfil-card" style="margin-top: 30px;">
        <div class="opciones-cuenta">
            <h3>Opciones de Cuenta</h3>
            
            <!-- Cambiar Contraseña -->
            <section id="cambiarContrasenaSection">
                <h4><i class="fas fa-lock"></i> Cambiar Contraseña</h4>
                <form id="formMyCambiarContrasena">
                    
                    <label for="currentMyPassword">Contraseña Actual:</label>
                    <div class="password-input-container">
                        <input type="password" id="currentMyPassword" name="current_password" required placeholder="Escribe tu contraseña actual" maxlength="100" />
                        <i class="fas fa-eye toggle-password" data-target="currentMyPassword"></i>
                    </div>
                    
                    <label for="newMyPassword">Nueva Contraseña:</label>
                    <div class="password-input-container">
                        <input type="password" id="newMyPassword" name="new_password" required placeholder="Escribe tu nueva contraseña" maxlength="100" />
                        <i class="fas fa-eye toggle-password" data-target="newMyPassword"></i>
                    </div>
                    
                    <label for="confirmNewMyPassword">Confirmar Nueva Contraseña:</label>
                    <div class="password-input-container">
                        <input type="password" id="confirmNewMyPassword" name="confirm_new_password" required placeholder="Repite la nueva contraseña" maxlength="100" />
                        <i class="fas fa-eye toggle-password" data-target="confirmNewMyPassword"></i>
                    </div>
                    
                    <button type="submit" id="btnMyCambiarContrasena"><i class="fas fa-key"></i> Actualizar Contraseña</button>
                </form>
                <p id="mensajeMyCambioContrasena" class="status-msg" style="margin-top: 10px; font-size: 0.9rem; font-weight: 600;"></p>
            </section>
            
            <!-- Recuperar Contraseña -->
            <section id="olvideMyContrasenaSection" style="margin-top: 20px;">
                <h4>¿Olvidaste tu Contraseña?</h4>
                <p style="font-size: 0.9rem;">Si no recuerdas tu contraseña, usa esta opción:</p>
                <button id="btnMyOlvideContrasena" type="button" class="btn-secondary">
                    <i class="fas fa-question-circle"></i> Enviar Enlace de Recuperación
                </button>
                <div id="recuperarMyContrasenaForm" style="display: none; margin-top: 10px; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    <form id="formMyRecuperacion">
                        <input type="email" id="emailMyRecuperar" placeholder="Email registrado" required />
                        <button type="submit" id="btnMyRecuperar" style="margin-top: 5px;">Enviar código</button>
                    </form>
                    <p id="mensajeMyRecuperacion" class="status-msg" style="margin-top: 10px; font-size: 0.9rem; font-weight: 600;"></p>
                </div>
            </section>
            
            <!-- Inhabilitar Cuenta -->
            <button id="inhabilitarMyCuenta" class="danger" style="margin-top: 20px; background: var(--color-error); color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer;">
                <i class="fas fa-user-slash"></i> Inhabilitar Cuenta
            </button>
        </div>
    </div>
</section>
    
<section id="section-reports" class="hidden">
    <input type="text" id="searchReports" placeholder="Buscar reportes..." class="search-bar" />
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Alias Reportado</th> 
                <th>Tipo</th> 
                <th>Motivo</th> 
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody id="reportsTableBody">
            </tbody>
    </table>

    <div id="reportDetailsSection" class="details-section hidden">
        <button id="closeReportDetails" class="close-details-btn">&times;</button>
        <div id="reportDetailsContent">
            Cargando detalles del reporte...
        </div>
    </div>
</section>
</div>

<div id="modalNuevaPublicacion" class="modal">
    <div class="modal-contenido">
        <span class="cerrar-modal">&times;</span>
        <h2>Crear Nueva Publicación</h2>
        <form id="formNuevaPublicacion" action="../CONTROLLER/procesar_publicacion.php" method="POST">
            <label for="encabezado">Encabezado (Opcional):</label>
            <input type="text" id="encabezado" name="encabezado" maxlength="255">

            <label for="mensaje">Mensaje:</label>
            <textarea id="mensaje" name="mensaje" rows="5" required></textarea>

            <button type="submit">Publicar</button>
        </form>
    </div>
</div>

<div id="modalGestionPublicaciones" class="modal">
    <div class="modal-contenido">
        <span class="cerrar-modal">&times;</span>
        <h2>Gestionar Publicaciones</h2>
        <div id="listaPublicaciones">
            Cargando publicaciones...
        </div>
    </div>
</div>

<script src="../ASSETS/js/script2.js"></script>
<script src="../ASSETS/js/script13.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Función genérica para validar campos de solo letras
        const validateLettersOnly = (inputElement, errorElement) => {
            inputElement.addEventListener('input', () => {
                const value = inputElement.value;
                const filteredValue = value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]/g, '');
                inputElement.value = filteredValue;

                if (value !== filteredValue) {
                    errorElement.style.display = 'inline';
                } else {
                    errorElement.style.display = 'none';
                }
            });
        };

        // Aplica la validación a los campos de nombres y apellidos
        const nameFields = [
            { input: document.getElementById('newPacienteNombres'), error: document.getElementById('newPacienteNombresError') },
            { input: document.getElementById('newPacienteApellidos'), error: document.getElementById('newPacienteApellidosError') },
            { input: document.getElementById('newPacienteAcudiente'), error: document.getElementById('newPacienteAcudienteError') },
            { input: document.getElementById('newProfesionalNombres'), error: document.getElementById('newProfesionalNombresError') },
            { input: document.getElementById('newProfesionalApellidos'), error: document.getElementById('newProfesionalApellidosError') },
            { input: document.getElementById('newAdminNombres'), error: document.getElementById('newAdminNombresError') },
            { input: document.getElementById('newAdminApellidos'), error: document.getElementById('newAdminApellidosError') },
            { input: document.getElementById('editPacienteNombres'), error: document.getElementById('editPacienteNombresError') },
            { input: document.getElementById('editPacienteApellidos'), error: document.getElementById('editPacienteApellidosError') },
            { input: document.getElementById('editPacienteAcudiente'), error: document.getElementById('editPacienteAcudienteError') },
            { input: document.getElementById('editProfesionalNombres'), error: document.getElementById('editProfesionalNombresError') },
            { input: document.getElementById('editProfesionalApellidos'), error: document.getElementById('editProfesionalApellidosError') },
            { input: document.getElementById('editAdminNombres'), error: document.getElementById('editAdminNombresError') },
            { input: document.getElementById('editAdminApellidos'), error: document.getElementById('editAdminApellidosError') }
        ];

        nameFields.forEach(field => {
            if (field.input && field.error) {
                validateLettersOnly(field.input, field.error);
            }
        });

        // Validación de Tipo de Documento y Número
        const docTypeSelects = [
            { select: document.getElementById('newUserTipoDoc'), input: document.getElementById('newUserDocNum'), error: document.getElementById('newUserDocNumError') },
            { select: document.getElementById('editPatientTipoDoc'), input: document.getElementById('editPatientDocNum'), error: document.getElementById('editPatientDocNumError') },
            { select: document.getElementById('editAdminTipoDoc'), input: document.getElementById('editAdminDocNum'), error: document.getElementById('editAdminDocNumError') },
            { select: document.getElementById('editSpecialistTipoDoc'), input: document.getElementById('editSpecialistDocNum'), error: document.getElementById('editSpecialistDocNumError') }
        ];

        const updateMaxLength = (selectElement, inputElement, errorElement) => {
            const docType = selectElement.value;
            let maxLength = 15; // Valor por defecto
            let pattern = '[0-9]+';

            switch(docType) {
                case 'CC':
                case 'CE':
                    maxLength = 10;
                    break;
                case 'TI':
                    maxLength = 11;
                    break;
                case 'PA':
                    maxLength = 12;
                    break;
                case 'RC':
                    maxLength = 12;
                    break;
                case 'PEP':
                    maxLength = 15;
                    break;
                case 'Otro':
                    maxLength = 20;
                    pattern = '[a-zA-Z0-9]+';
                    break;
            }
            
            inputElement.maxLength = maxLength;
            inputElement.pattern = pattern;
            inputElement.title = `Solo números. Longitud máxima: ${maxLength}`;

            validateDocNumber(inputElement, errorElement, maxLength);
        };

        const validateDocNumber = (inputElement, errorElement, maxLength) => {
            const value = inputElement.value;
            const isValid = value.length <= maxLength && /^[0-9]+$/.test(value);
            
            if (value === '') {
                errorElement.style.display = 'none';
                inputElement.classList.remove('error');
            } else if (!isValid) {
                errorElement.style.display = 'inline';
                inputElement.classList.add('error');
            } else {
                errorElement.style.display = 'none';
                inputElement.classList.remove('error');
            }
        };

        docTypeSelects.forEach(field => {
            if (field.select && field.input && field.error) {
                field.select.addEventListener('change', () => updateMaxLength(field.select, field.input, field.error));
                field.input.addEventListener('input', () => {
                    field.input.value = field.input.value.replace(/\s/g, '');
                    validateDocNumber(field.input, field.error, field.input.maxLength);
                });
                updateMaxLength(field.select, field.input, field.error);
            }
        });

        // Función genérica para validar campos de solo números
        const validateNumbersOnly = (inputElement) => {
            inputElement.addEventListener('input', () => {
                const value = inputElement.value;
                const filteredValue = value.replace(/[^0-9]/g, '');
                inputElement.value = filteredValue;

                if (value.length > 10) {
                    inputElement.value = value.slice(0, 10);
                }
            });
        };

        // Aplica la validación a los campos de teléfono
        const phoneFields = [
            document.getElementById('newPacienteTelefono'),
            document.getElementById('newPacienteTelAcudiente'),
            document.getElementById('newProfesionalTelefono'),
            document.getElementById('editPacienteTelefono'),
            document.getElementById('editPacienteTelAcudiente'),
            document.getElementById('editProfesionalTelefono')
        ];

        phoneFields.forEach(input => {
            if (input) {
                validateNumbersOnly(input);
            }
        });

        // Validación y Cálculo de Edad del Paciente
        const newPacienteFechaNacimiento = document.getElementById('newPacienteFechaNacimiento');
        const newPacienteEdad = document.getElementById('newPacienteEdad');
        const newPacienteFechaNacimientoError = document.getElementById('newPacienteFechaNacimientoError');
        const editPacienteFechaNacimiento = document.getElementById('editPacienteFechaNacimiento');
        const editPacienteEdad = document.getElementById('editPacienteEdad');
        const editPacienteFechaNacimientoError = document.getElementById('editPacienteFechaNacimientoError');

        const calculateAge = (dateOfBirth) => {
            const today = new Date();
            const birthDate = new Date(dateOfBirth);
            let age = today.getFullYear() - birthDate.getFullYear();
            const monthDifference = today.getMonth() - birthDate.getMonth();
            if (monthDifference < 0 || (monthDifference === 0 && today.getDate() < birthDate.getDate())) {
                age--;
            }
            return age;
        };

        const validateAndSetAge = (dateInput, ageInput, errorElement) => {
            const dateValue = dateInput.value;
            if (dateValue) {
                const age = calculateAge(dateValue);
                const today = new Date();
                const birthDate = new Date(dateValue);

                if (birthDate > today || age < 8) {
                    errorElement.style.display = 'inline';
                    dateInput.classList.add('error');
                    ageInput.value = '';
                    return;
                }
                
                errorElement.style.display = 'none';
                dateInput.classList.remove('error');
                ageInput.value = age;
            } else {
                ageInput.value = '';
                errorElement.style.display = 'none';
                dateInput.classList.remove('error');
            }
        };

        if (newPacienteFechaNacimiento && newPacienteEdad && newPacienteFechaNacimientoError) {
            newPacienteFechaNacimiento.addEventListener('change', () => validateAndSetAge(newPacienteFechaNacimiento, newPacienteEdad, newPacienteFechaNacimientoError));
        }

        if (editPacienteFechaNacimiento && editPacienteEdad && editPacienteFechaNacimientoError) {
            editPacienteFechaNacimiento.addEventListener('change', () => validateAndSetAge(editPacienteFechaNacimiento, editPacienteEdad, editPacienteFechaNacimientoError));
        }

        // Validación de Contraseña
        const newPassword = document.getElementById('newUserPassword');
        const confirmPassword = document.getElementById('confirmNewUserPassword');
        const passwordMismatch = document.getElementById('passwordMismatch');

        if (newPassword && confirmPassword && passwordMismatch) {
            const checkPasswordMatch = () => {
                if (newPassword.value !== confirmPassword.value) {
                    passwordMismatch.style.display = 'block';
                } else {
                    passwordMismatch.style.display = 'none';
                }
            };
            newPassword.addEventListener('input', checkPasswordMatch);
            confirmPassword.addEventListener('input', checkPasswordMatch);
        }
    });
</script>

</body>
</html>