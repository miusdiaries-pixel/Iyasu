-- Creación y selección de la base de datos
DROP DATABASE IF EXISTS Iyasu;
CREATE DATABASE Iyasu;
USE Iyasu;

-- --------------------------------------------------------
-- ESTRUCTURA DE TABLAS
-- --------------------------------------------------------

-- Tabla usuario: Centraliza la información del login y el estado general.
CREATE TABLE usuario (
    id_usuario BIGINT AUTO_INCREMENT PRIMARY KEY,
    documento INT UNSIGNED NOT NULL,
    tipo_documento VARCHAR(10) NOT NULL,
    correo_electronico VARCHAR(255) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    nickname VARCHAR(50) NOT NULL,
    rol ENUM('paciente', 'profesional', 'administrador') DEFAULT 'paciente',
    estado ENUM('pendiente', 'activo', 'inhabilitado') DEFAULT 'activo',
    foto_perfil_url VARCHAR(255) DEFAULT '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png',
    UNIQUE (documento, tipo_documento)
);

-- Tabla administrador: Los detalles específicos del rol de administrador.
CREATE TABLE administrador (
    id_usuario BIGINT PRIMARY KEY,
    nombres VARCHAR(200) NOT NULL,
    apellidos VARCHAR(200),
    cargo TEXT,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

-- Tabla paciente: Los detalles específicos del rol de paciente.
CREATE TABLE paciente (
    id_usuario BIGINT PRIMARY KEY,
    nombres VARCHAR(200) NOT NULL,
    apellidos VARCHAR(200),
    fecha_nacimiento DATE,
    edad INT UNSIGNED,
    telefono BIGINT UNSIGNED,
    curso INT UNSIGNED,
    jornada VARCHAR(50),
    domicilio VARCHAR(50),
    nombre_acudiente VARCHAR(200),
    telefono_acudiente BIGINT UNSIGNED,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

-- Tabla profesional: Los detalles específicos del rol de profesional.
CREATE TABLE profesional (
    id_usuario BIGINT PRIMARY KEY,
    nombres VARCHAR(200) NOT NULL,
    apellidos VARCHAR(200),
    domicilio VARCHAR(50),
    telefono BIGINT UNSIGNED,
    especialidad TEXT NOT NULL,
    cargo TEXT,
    jornada VARCHAR(50),
    num_licencia INT UNSIGNED,
    esta_disponible_para_citas TINYINT(1) DEFAULT 1,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

-- Tabla publicacion: Las publicaciones pueden ser hechas por administradores o profesionales.
CREATE TABLE publicacion (
    id_publicacion BIGINT AUTO_INCREMENT PRIMARY KEY,
    contenido TEXT NOT NULL,
    fecha_publicacion DATE NOT NULL,
    hora_publicacion TIME NOT NULL,
    id_administrador_autor BIGINT,
    id_profesional_autor BIGINT,
    id_paciente_autor BIGINT,
    estado ENUM('activa', 'inactiva', 'pendiente') DEFAULT 'activa' NOT NULL,
    FOREIGN KEY (id_administrador_autor) REFERENCES administrador(id_usuario) ON DELETE SET NULL,
    FOREIGN KEY (id_profesional_autor) REFERENCES profesional(id_usuario) ON DELETE SET NULL,
    FOREIGN KEY (id_paciente_autor) REFERENCES paciente(id_usuario) ON DELETE SET NULL
);

-- Tabla citas: Citas entre paciente y profesional.
CREATE TABLE citas (
    id_cita BIGINT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    id_paciente BIGINT NOT NULL,
    id_profesional BIGINT NOT NULL,
    estado ENUM('solicitada', 'confirmada', 'cancelada', 'completada', 'reprogramada') DEFAULT 'solicitada' NOT NULL,
    FOREIGN KEY (id_paciente) REFERENCES paciente(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_profesional) REFERENCES profesional(id_usuario) ON DELETE CASCADE
);

-- Tabla agenda: Recordatorios/eventos relacionados con citas o usuarios.
CREATE TABLE agenda (
    id_agenda BIGINT AUTO_INCREMENT PRIMARY KEY,
    titulo_cita VARCHAR(100) NOT NULL,
    estado_recordatorio VARCHAR(20),
    id_cita BIGINT,
    id_usuario BIGINT NOT NULL,
    FOREIGN KEY (id_cita) REFERENCES citas(id_cita) ON DELETE SET NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

-- Tabla invitado: Para usuarios no registrados o con acceso limitado.
CREATE TABLE invitado (
    id_invitado BIGINT AUTO_INCREMENT PRIMARY KEY,
    personaje VARCHAR(50) NOT NULL,
    nickname VARCHAR(100) NOT NULL,
    edad INT UNSIGNED NOT NULL,
    fecha_ingreso DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_pareja BIGINT DEFAULT NULL,
    ultima_actividad DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabla reporte: Reportes hechos por usuarios sobre otros usuarios o invitados.
CREATE TABLE reporte (
    id_reporte BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_usuario BIGINT,
    id_invitado BIGINT DEFAULT NULL,
    invitado_nickname_hist VARCHAR(100),
    invitado_personaje_hist VARCHAR(50),
    invitado_edad_hist INT UNSIGNED,
    tipo_reporte VARCHAR(100),
    descripcion TEXT,
    fecha_reporte DATETIME DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('pendiente','resuelto','cerrado') DEFAULT 'pendiente',
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_invitado) REFERENCES invitado(id_invitado) ON DELETE SET NULL ON UPDATE CASCADE
);

-- Tabla para almacenar los tokens de restablecimiento de contraseña
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario BIGINT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

-- Tabla para la disponibilidad de los profesionales
CREATE TABLE disponibilidad_profesional (
    id_disponibilidad BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_profesional BIGINT NOT NULL,
    dia_semana ENUM('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo') NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    FOREIGN KEY (id_profesional) REFERENCES profesional(id_usuario) ON DELETE CASCADE,
    UNIQUE (id_profesional, dia_semana, hora_inicio, hora_fin)
);

-- Tabla de chat para usuarios invitados (pingüinos)
CREATE TABLE mensajes_chat (
    id_mensaje BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_emisor BIGINT NOT NULL,
    id_receptor BIGINT NOT NULL,
    mensaje TEXT NOT NULL,
    fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- La tabla mensajes_anonimo usa claves foráneas a 'invitado'.
CREATE TABLE mensajes_anonimo (
    id_mensaje_annon BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_envia BIGINT(20) NOT NULL,
    id_recibe BIGINT(20) NOT NULL,
    globo TEXT NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP(),
    FOREIGN KEY (id_envia) REFERENCES invitado (id_invitado) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_recibe) REFERENCES invitado (id_invitado) ON DELETE CASCADE ON UPDATE CASCADE
);

-- Tabla para registrar bloqueos y reportes entre usuarios invitados
CREATE TABLE bloqueos_reportes (
    id_bloqueo BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_usuario_origen BIGINT DEFAULT NULL,
    id_usuario_destino BIGINT DEFAULT NULL,
    tipo_accion ENUM('skip', 'reporte', 'bloqueo') NOT NULL,
    motivo_reporte VARCHAR(255) DEFAULT NULL,
    descripcion_reporte TEXT DEFAULT NULL,
    fecha_accion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario_origen) REFERENCES invitado(id_invitado) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (id_usuario_destino) REFERENCES invitado(id_invitado) ON DELETE SET NULL ON UPDATE CASCADE,
    UNIQUE (id_usuario_origen, id_usuario_destino)
);

-- Tabla para almacenar los tokens de verificación de cambio de correo electrónico
CREATE TABLE email_changes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario BIGINT NOT NULL,
    new_email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE
);

-- Tabla para recomendaciones después de cada cita
CREATE TABLE recomendaciones_citas (
    id_recomendacion BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_cita BIGINT NOT NULL,
    id_profesional BIGINT NOT NULL,
    id_paciente BIGINT NOT NULL,
    recomendaciones TEXT NOT NULL,
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cita) REFERENCES citas(id_cita) ON DELETE CASCADE,
    FOREIGN KEY (id_profesional) REFERENCES profesional(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_paciente) REFERENCES paciente(id_usuario) ON DELETE CASCADE
);

-- --------------------------------------------------------
-- INSERCIÓN DE DATOS INICIALES
-- --------------------------------------------------------

-- Inserción de usuarios: Administrador, Profesional y Paciente
INSERT INTO usuario (id_usuario, documento, tipo_documento, correo_electronico, contrasena, nickname, rol, estado, foto_perfil_url) VALUES
(1, 1016834260, 'CC', 'luisav0801@gmail.com', '$2y$10$E.xkVHujGrlWTlMC/0LB.OLc.95ZBuKKjU1SXX4KFIewhQXqFQF/m', 'Pinky Pingu', 'administrador', 'activo', '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png'),
(2, 1111111111, 'CC', 'profejuan@gmail.com', '$2y$10$RXMuEjP9dZVgGqj7j4Kh7.kkW/21jMPyyL38STlSC6VSU5kmcr0KG', 'Profe Juan', 'profesional', 'activo', '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png'),
(3, 1111111112, 'CC', 'paciente123@gmail.com', '$2y$10$V8QTWq/je/rpqTIjxxvYe.k8Hkph6V.Fj3xoULmr80vY0S5lxWuKu', 'Paciente Uno', 'paciente', 'activo', '/Iyasu-chat_corregido/ASSETS/IMG/Foto predeterminada.png');

-- Inserción de datos detallados del administrador
INSERT INTO administrador (id_usuario, nombres, apellidos, cargo) VALUES
(1, 'Luisa', 'Valderrama', 'Administrador Principal del Sistema');

-- Inserción de datos detallados del profesional (id_usuario = 2)
INSERT INTO profesional (id_usuario, nombres, apellidos, domicilio, telefono, especialidad, cargo, jornada, num_licencia, esta_disponible_para_citas) VALUES
(2, 'Juan', 'Prieto', 'Carrera 10 # 20-30', 3001234567, 'Psicología Clínica', 'Psicólogo General', 'Mañana', 987654, 1);

-- Inserción de datos detallados del paciente (id_usuario = 3)
INSERT INTO paciente (id_usuario, nombres, apellidos, fecha_nacimiento, edad, telefono, curso, jornada, domicilio, nombre_acudiente, telefono_acudiente) VALUES
(3, 'Ana', 'Gómez', '2005-10-25', 19, 3109876543, 11, 'Tarde', 'Calle 5 # 15-25', 'Marta López', 3201112233);

-- Tabla para historias clínicas (específica para psicología y terapias)
CREATE TABLE historias_clinicas (
    id_historia BIGINT AUTO_INCREMENT PRIMARY KEY,
    id_cita BIGINT NOT NULL,
    id_profesional BIGINT NOT NULL,
    id_paciente BIGINT NOT NULL,
    
    -- Datos demográficos
    fecha_consulta DATE NOT NULL,
    motivo_consulta TEXT NOT NULL,
    
    -- Historia actual
    historia_enfermedad_actual TEXT,
    
    -- Antecedentes
    antecedentes_personales TEXT,
    antecedentes_familiares TEXT,
    
    -- Evaluación psicológica
    estado_mental TEXT,
    evaluacion_cognitiva TEXT,
    evaluacion_afectiva TEXT,
    evaluacion_conductual TEXT,
    
    -- Diagnóstico (según DSM-5 o CIE-10)
    impresion_diagnostica TEXT,
    diagnostico_principal VARCHAR(500),
    diagnosticos_secundarios TEXT,
    
    -- Plan terapéutico
    objetivos_terapeuticos TEXT,
    intervencion_realizada TEXT,
    recomendaciones TEXT,
    proxima_cita DATE,
    
    -- Control de cambios
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (id_cita) REFERENCES citas(id_cita) ON DELETE CASCADE,
    FOREIGN KEY (id_profesional) REFERENCES profesional(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_paciente) REFERENCES paciente(id_usuario) ON DELETE CASCADE
);