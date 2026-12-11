<?php
// cambiar_estado_publicacion.php
session_start();
require_once 'conexion.php';

header('Content-Type: application/json');

// Verificar que es una solicitud POST y que el usuario está autenticado
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_publicacion']) && isset($_POST['estado'])) {
    
    // Verificar que el usuario es un profesional (puedes ajustar según tus necesidades)
    if (!isset($_SESSION['id_profesional'])) {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado. Solo profesionales pueden moderar publicaciones.']);
        exit();
    }

    $id_publicacion = filter_var($_POST['id_publicacion'], FILTER_SANITIZE_NUMBER_INT);
    $nuevo_estado = $_POST['estado']; // 'activa' o 'inactiva'

    // Validar el nuevo estado
    if (!in_array($nuevo_estado, ['activa', 'inactiva'])) {
        echo json_encode(['success' => false, 'message' => 'Estado inválido.']);
        exit();
    }

    $sql = "UPDATE publicacion SET estado = ? WHERE id_publicacion = ?";
    if ($stmt = $conexion->prepare($sql)) {
        $stmt->bind_param("si", $nuevo_estado, $id_publicacion);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Publicación ' . ($nuevo_estado === 'activa' ? 'aprobada' : 'rechazada') . ' correctamente.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el estado: ' . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Error en la preparación de la consulta: ' . $conexion->error]);
    }

    $conexion->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida.']);
}
?>