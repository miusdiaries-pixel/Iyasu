<?php
// procesar_publicacion.php - Lógica Unificada para Administrador, Profesional y Paciente
session_start();

// Asegúrate de que esta ruta sea correcta para tu archivo de conexión a la base de datos
require_once("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Obtener datos del formulario
    $encabezado = isset($_POST['encabezado']) ? htmlspecialchars(trim($_POST['encabezado'])) : '';
    $mensaje = htmlspecialchars(trim($_POST['mensaje']));

    // 2. Obtener datos clave de la sesión
    $id_usuario = isset($_SESSION['id_usuario']) ? (int)$_SESSION['id_usuario'] : null;
    $rol_usuario = isset($_SESSION['rol']) ? $_SESSION['rol'] : null;

    // 3. Validación y Redirección de Error Básico
    if (!$id_usuario || !$rol_usuario) {
        // Redirigir al login si no hay sesión válida.
        // Utiliza tu página de login: Iyasu6.php
        header("Location: ../VIEW/Iyasu6.php?error=sesion_invalida"); 
        exit();
    }
    
    // Determinar la vista de origen para manejar errores de validación y BD
    $vista_origen = match($rol_usuario) {
        'administrador' => 'Iyasu13.php', // Módulo de Administradores
        'profesional' => 'Iyasu10.php',    // Módulo de Especialistas
        'paciente' => 'Iyasu7.php',       // Módulo de Pacientes
        default => 'Iyasu6.php',           // Login
    };

    if (empty($mensaje)) {
        header("Location: ../VIEW/" . $vista_origen . "?error=mensaje_vacio");
        exit();
    }

    // 4. Determinar el estado y asignar IDs para la inserción
    
    // Obtener la fecha y hora actuales del servidor
    $fecha_publicacion = date("Y-m-d");
    $hora_publicacion = date("H:i:s");
    
    // Construir el contenido final (con etiquetas HTML para formato)
    $contenido_final = !empty($encabezado) ? "<h3>" . $encabezado . "</h3><p>" . $mensaje . "</p>" : "<p>" . $mensaje . "</p>";

    // Inicializar todos los ID de autor a NULL (CLAVE para la base de datos)
    $id_admin_autor = NULL;
    $id_prof_autor = NULL;
    $id_paciente_autor = NULL;
    $estado_inicial = "pendiente"; // Estado por defecto
    $vista_destino = "../VIEW/Iyasu15.php?success=publicacion_exitosa"; // Muro principal

    switch ($rol_usuario) {
        case 'administrador':
            $id_admin_autor = $id_usuario;
            $estado_inicial = "activa"; // Publicación inmediata
            $vista_destino = "../VIEW/Iyasu13.php?success=publicacion_exitosa"; // Redirigir al módulo de administrador
            break;

        case 'profesional':
            $id_prof_autor = $id_usuario;
            $estado_inicial = "activa"; // Publicación inmediata
            $vista_destino = "../VIEW/Iyasu10.php?success=publicacion_exitosa"; // Redirigir al módulo de especialista
            break;

        case 'paciente':
            // CLAVE: Asignamos el ID al campo del paciente.
            $id_paciente_autor = $id_usuario; 
            $estado_inicial = "pendiente"; // Requiere aprobación (Alerta JS activada aquí)
            $vista_destino = "../VIEW/Iyasu7.php?success=publicacion_pendiente"; // Redirige al módulo de pacientes
            break;

        default:
            // Rol no permitido para publicar
            header("Location: ../VIEW/Iyasu6.php?error=rol_no_permitido"); // Redirige al login
            exit();
    }

    // 5. Preparar la consulta SQL con la lista COMPLETA de campos de autor (soluciona el problema de fechas)
    $sql = "INSERT INTO publicacion (contenido, fecha_publicacion, hora_publicacion, id_administrador_autor, id_profesional_autor, id_paciente_autor, estado) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conexion->prepare($sql)) {
        // bind_param: s (contenido), s (fecha), s (hora), i (admin), i (prof), i (paciente), s (estado)
        $stmt->bind_param("sssiiss", 
            $contenido_final, 
            $fecha_publicacion, 
            $hora_publicacion, 
            $id_admin_autor, 
            $id_prof_autor, 
            $id_paciente_autor, 
            $estado_inicial
        );

        // 6. Ejecutar la consulta
        if ($stmt->execute()) {
            // Redirigir al destino específico
            header("Location: " . $vista_destino);
            exit();
        } else {
            // Error de base de datos
            error_log("Error al insertar publicación: " . $stmt->error);
            header("Location: ../VIEW/" . $vista_origen . "?error=error_bd");
            exit();
        }

        $stmt->close();
    } else {
        // Error de preparación de consulta
        error_log("Error en la preparación de la consulta: " . $conexion->error);
        header("Location: ../VIEW/" . $vista_origen . "?error=error_preparar_consulta");
        exit();
    }

} else {
    header("Location: ../VIEW/Iyasu6.php?error=acceso_invalido"); // Redirige al login
    exit();
}
?>