<?php
// Habilita la visualización de errores solo en desarrollo
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'conexion.php';

header('Content-Type: application/json'); // Indicar que la respuesta será JSON

// Verifica si la solicitud es de tipo POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Validar y sanitizar los datos del formulario
    $nombre = htmlspecialchars(trim($_POST['name']));
    $correo = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $asunto = htmlspecialchars(trim($_POST['subject']));
    $mensaje = htmlspecialchars(trim($_POST['message']));

    // Si algún campo obligatorio está vacío, enviar una respuesta de error
    if (empty($nombre) || empty($correo) || empty($asunto) || empty($mensaje)) {
        echo json_encode(['success' => false, 'message' => 'Por favor, completa todos los campos del formulario.']);
        exit;
    }

    // Preparar la consulta SQL para evitar inyección SQL
    $sql = "INSERT INTO mensajes_contacto (nombre, correo_electronico, asunto, mensaje) VALUES (?, ?, ?, ?)";
    
    if ($stmt = mysqli_prepare($conexion, $sql)) {
        mysqli_stmt_bind_param($stmt, "ssss", $nombre, $correo, $asunto, $mensaje);
        
        if (mysqli_stmt_execute($stmt)) {
            // Éxito: enviar una respuesta JSON
            echo json_encode(['success' => true, 'message' => 'Mensaje enviado con éxito.']);
        } else {
            // Error en la ejecución
            echo json_encode(['success' => false, 'message' => 'Error al ejecutar la consulta: ' . mysqli_stmt_error($stmt)]);
        }

        mysqli_stmt_close($stmt);
    } else {
        // Error en la preparación de la consulta
        echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta: ' . mysqli_error($conexion)]);
    }
    
    // Cerrar la conexión
    mysqli_close($conexion);
} else {
    // Si no es una solicitud POST, enviar una respuesta de error
    echo json_encode(['success' => false, 'message' => 'Método de solicitud no permitido.']);
}
?>